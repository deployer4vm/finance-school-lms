<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use SynApps\Modules\Academy\Models\AcademyResource;
use SynApps\Modules\Academy\Models\Course;
use SynApps\Modules\Academy\Services\CourseEditorialAccess;
use SynApps\Modules\Academy\Services\FormattedContent;
use SynApps\Modules\Commerce\Models\Order;
use Throwable;
use VmEngine\SynAuth\Models\UserActivity;

class ResourceAdminController extends Controller
{
    public function __construct(private CourseEditorialAccess $access) {}

    public function index(Request $request): View
    {
        $actor = $this->access->actor($request, 'academy.operations.read');
        $canEdit = $actor->can('academy.operations.update');
        $canEditPrice = $canEdit && $actor->can('commerce.catalog.update');
        $resources = AcademyResource::latest('id')->paginate(20);
        $slug = $request->validate(['edit' => ['nullable', 'string', 'max:120']])['edit'] ?? null;
        $resource = $slug ? AcademyResource::where('slug', $slug)->firstOrFail() : null;
        $courses = Course::query()->inCatalog()->with('publishedVersion')->orderBy('slug')->get();

        return view('academy::backend.resources', compact('resources', 'resource', 'canEdit', 'canEditPrice', 'courses'));
    }

    public function save(Request $request, ?string $slug = null): RedirectResponse
    {
        $actor = $this->access->actor($request, 'academy.operations.update');
        if ($request->hasAny(['ebook_price', 'ebook_sales_open'])) {
            abort_unless($actor->can('commerce.catalog.update'), 403);
        }
        $livePublish = $request->input('kind') === 'live' && $request->input('status') === 'published';
        $data = $request->validate([
            'slug' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', ...($slug === null ? ['unique:academy_resources,slug'] : [Rule::in([$slug])])],
            'kind' => ['required', Rule::in(array_keys(AcademyResource::KINDS))],
            'title' => ['required', 'string', 'max:160'],
            'summary' => ['nullable', 'string', 'max:1000'],
            'content' => ['nullable', 'string', 'max:20000'],
            'content_html' => ['nullable', 'string', 'max:180000'],
            'status' => ['required', Rule::in(AcademyResource::STATUSES)],
            'access_course_id' => ['nullable', 'integer', 'min:1'],
            'attachment' => ['nullable', 'file', 'mimetypes:application/pdf', 'max:20480'],
            'ebook_preview' => ['nullable', Rule::prohibitedIf($request->input('kind') !== 'ebook'), 'file', 'mimetypes:application/pdf', 'max:10240'],
            'remove_ebook_preview' => ['sometimes', 'required', 'boolean'],
            'ebook_page_count' => ['nullable', 'integer', 'min:1', 'max:'.AcademyResource::MAX_EBOOK_PAGES],
            'download_enabled' => ['sometimes', 'required', 'boolean'],
            'ebook_price' => ['nullable', 'integer', 'between:1,1000000000'],
            'ebook_sales_open' => ['sometimes', 'required', 'boolean'],
            'join_url' => ['nullable', Rule::requiredIf($livePublish), 'url:https', 'max:2048'],
            'host_required' => ['sometimes', 'required', 'boolean'],
            'starts_at' => ['nullable', Rule::requiredIf($livePublish), 'date'],
            'ends_at' => ['nullable', Rule::requiredIf($livePublish), 'date', 'after:starts_at'],
        ]);
        if (isset($data['access_course_id']) && ! Course::query()->inCatalog()->whereKey($data['access_course_id'])->exists()) {
            throw ValidationException::withMessages(['access_course_id' => 'Select a published course.']);
        }

        $uploads = [];
        try {
            foreach (['attachment' => AcademyResource::PDF_DIRECTORY, 'ebook_preview' => AcademyResource::PREVIEW_DIRECTORY] as $field => $directory) {
                if ($request->hasFile($field)) {
                    $path = $request->file($field)->store($directory, 'local');
                    abort_if($path === false, 503, 'The resource file could not be stored.');
                    $uploads[$field] = $path;
                }
            }

            $replacedFiles = DB::transaction(function () use ($slug, $data, $uploads, $actor): array {
                $record = $slug === null ? new AcademyResource : AcademyResource::where('slug', $slug)->lockForUpdate()->firstOrFail();
                $path = $uploads['attachment'] ?? null;
                $attachment = $path ?? $record->attachment_path;
                if ($data['kind'] === 'ebook' && $data['status'] === 'published' && $attachment === null) {
                    throw ValidationException::withMessages(['attachment' => 'Upload a PDF before publishing an e-book.']);
                }

                $pageCount = $path === null ? $record->ebook_page_count : null;
                if (array_key_exists('ebook_page_count', $data)) {
                    $pageCount = $data['ebook_page_count'];
                }

                $isLive = $data['kind'] === 'live';
                if (! $isLive && $record->kind === 'live' && $record->liveRegistrations()->exists()) {
                    throw ValidationException::withMessages(['kind' => 'A live session with registrations must keep its type.']);
                }
                $isEbook = $data['kind'] === 'ebook';
                $preview = $this->previewPath($record, $isEbook, $uploads, (bool) ($data['remove_ebook_preview'] ?? false));
                $replacedFiles = array_filter([
                    AcademyResource::PDF_DIRECTORY => $attachment !== $record->attachment_path ? $record->attachment_path : null,
                    AcademyResource::PREVIEW_DIRECTORY => $preview !== $record->ebook_preview_path ? $record->ebook_preview_path : null,
                ]);

                $price = $record->ebook_price_minor;
                if ($isEbook && array_key_exists('ebook_price', $data)) {
                    $price = $data['ebook_price'] === null ? null : (int) $data['ebook_price'] * 100;
                }
                if (! $isEbook && ($price !== null || ($record->exists && Order::where('academy_resource_id', $record->id)->exists()))) {
                    throw ValidationException::withMessages(['kind' => 'An e-book with a price or order history must keep its type.']);
                }
                if ($price !== null && isset($data['access_course_id'])) {
                    throw ValidationException::withMessages(['access_course_id' => 'A standalone e-book purchase cannot require a course.']);
                }
                $salesOpen = $price === null || (bool) ($data['ebook_sales_open'] ?? $record->ebook_sales_open ?? true);
                $changed = $price !== $record->ebook_price_minor || ($price !== null && $salesOpen !== $record->ebook_sales_open);

                $record->fill([
                    'slug' => $data['slug'], 'kind' => $data['kind'], 'title' => $data['title'],
                    'summary' => $data['summary'] ?? null, 'content' => $data['content'] ?? null,
                    'content_html' => FormattedContent::html($data, 'content', $record),
                    'status' => $data['status'], 'access_course_id' => $data['access_course_id'] ?? null,
                    'attachment_path' => $attachment,
                    'ebook_preview_path' => $preview,
                    'ebook_price_minor' => $price,
                    'ebook_sales_open' => $salesOpen,
                    'ebook_page_count' => $data['kind'] === 'ebook' ? $pageCount : null,
                    'download_enabled' => $data['kind'] !== 'ebook' || ($data['download_enabled'] ?? $record->download_enabled ?? true),
                    'join_url' => $isLive ? ($data['join_url'] ?? null) : null,
                    'starts_at' => $isLive ? ($data['starts_at'] ?? null) : null,
                    'ends_at' => $isLive ? ($data['ends_at'] ?? null) : null,
                    'host_required' => $isLive && (bool) ($data['host_required'] ?? $record->host_required),
                    'room_opened_at' => $isLive ? $record->room_opened_at : null,
                    'room_closed_at' => $isLive ? $record->room_closed_at : null,
                ]);
                if ($isLive && $record->isDirty(['starts_at', 'ends_at', 'join_url', 'host_required'])) {
                    $record->room_opened_at = null;
                    $record->room_closed_at = null;
                }
                $record->save();

                if ($changed) {
                    UserActivity::create([
                        'user_id' => $actor->id, 'action' => 'commerce.ebook.offer.updated', 'module' => 'commerce', 'feature' => 'catalog',
                        'description' => 'E-book pricing or sales availability updated.',
                        'metadata' => ['resource_id' => $record->id, 'price_minor' => $price, 'sales_open' => $salesOpen],
                    ]);
                }

                return $replacedFiles;
            }, 3);
        } catch (Throwable $exception) {
            if ($uploads !== []) {
                Storage::disk('local')->delete(array_values($uploads));
            }
            throw $exception;
        }

        foreach ($replacedFiles as $directory => $path) {
            if (str_starts_with($path, $directory.'/') && ! str_contains($path, '..')) {
                Storage::disk('local')->delete($path);
            }
        }

        return redirect()->route('backend.academy.resources.index', ['edit' => $data['slug']])->with('success', 'Resource saved.');
    }

    /** @param array<string, string> $uploads */
    private function previewPath(AcademyResource $resource, bool $isEbook, array $uploads, bool $remove): ?string
    {
        $preview = $uploads['ebook_preview'] ?? null;
        if ($preview === null) {
            return $isEbook && ! $remove && ! isset($uploads['attachment']) ? $resource->ebook_preview_path : null;
        }

        $full = $uploads['attachment'] ?? $resource->availablePdfPath();
        if ($remove || $full === null) {
            throw ValidationException::withMessages(['ebook_preview' => 'Keep the full PDF attached and choose either upload or remove for the preview.']);
        }

        $disk = Storage::disk('local');
        if (hash_file('sha256', $disk->path($preview)) === hash_file('sha256', $disk->path($full))) {
            throw ValidationException::withMessages(['ebook_preview' => 'Upload a separate excerpt PDF for the preview.']);
        }

        return $preview;
    }
}
