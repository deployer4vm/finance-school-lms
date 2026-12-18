<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use SynApps\Modules\Academy\Models\AcademyResource;
use SynApps\Modules\Academy\Services\CourseAccess;
use SynApps\Modules\Academy\Services\LearningAccess;
use SynApps\Modules\Commerce\Models\Order;
use SynApps\Modules\Commerce\Services\OrderCheckout;
use VmEngine\SynAuth\Models\User;

class ResourceLibraryController extends Controller
{
    private const PDF_HEADERS = [
        'Content-Type' => 'application/pdf', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
    ];

    public function __construct(private CourseAccess $courses, private LearningAccess $learners, private OrderCheckout $checkout) {}

    public function index(Request $request): View
    {
        $kind = $request->validate(['kind' => ['nullable', Rule::in(array_keys(AcademyResource::KINDS))]])['kind'] ?? null;
        $resources = AcademyResource::query()->inLibrary()
            ->select(['id', 'slug', 'kind', 'title', 'summary', 'starts_at', 'ends_at', 'access_course_id', 'ebook_price_minor', 'ebook_sales_open'])
            ->when($kind, fn ($query) => $query->where('kind', $kind))
            ->latest('id')->paginate(12)->withQueryString();

        return view('academy::operations.library', compact('resources', 'kind'));
    }

    public function show(Request $request, string $slug): Response
    {
        $resource = $this->published($slug);
        $user = $request->user();
        $canAccess = $this->allowed($resource, $user);
        $registration = $canAccess && $user instanceof User && $resource->kind === 'live'
            ? $resource->liveRegistrations()->where('user_id', $user->id)->first() : null;

        $savedPage = $canAccess && $resource->ebookEdition() !== null ? $this->savedPage($resource, $user) : null;

        $canPurchase = ! $canAccess && $this->purchasable($resource, $user);
        $hasPreview = ! $canAccess && $resource->availablePreviewPath() !== null;

        return response()->view('academy::operations.resource', compact('resource', 'canAccess', 'registration', 'savedPage', 'canPurchase', 'hasPreview'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function myEbooks(Request $request): Response
    {
        $user = $this->learners->actor($request);
        $positions = DB::table('academy_ebook_positions')->where('user_id', $user->id)
            ->select('resource_id', 'edition', 'page', 'saved_at');
        $purchases = Order::activeEbookAccess($user->id)->select('academy_resource_id')
            ->selectRaw('MAX(access_starts_at) AS acquired_at')->groupBy('academy_resource_id');
        $ebooks = AcademyResource::query()->inLibrary()->where('kind', 'ebook')
            ->leftJoinSub($positions, 'ebook_positions', 'academy_resources.id', '=', 'ebook_positions.resource_id')
            ->leftJoinSub($purchases, 'ebook_purchases', 'academy_resources.id', '=', 'ebook_purchases.academy_resource_id')
            ->where(function (EloquentBuilder $books) use ($user): void {
                $books->whereNotNull('ebook_purchases.acquired_at')->orWhere(function (EloquentBuilder $read) use ($user): void {
                    $read->whereNotNull('ebook_positions.saved_at')->where(function (EloquentBuilder $eligible) use ($user): void {
                        $eligible->where(fn (EloquentBuilder $public) => $public->whereNull('ebook_price_minor')->whereNull('access_course_id'))
                            ->orWhereIn('access_course_id', $this->courses->accessibleCourseQuery($user));
                    });
                });
            })
            ->select('academy_resources.id', 'slug', 'kind', 'title', 'attachment_path', 'ebook_page_count',
                'ebook_positions.page as saved_page', 'ebook_positions.edition as saved_edition', 'ebook_purchases.acquired_at')
            ->orderByRaw('COALESCE(ebook_positions.saved_at, ebook_purchases.acquired_at) DESC')
            ->orderByDesc('academy_resources.id')->paginate(12);
        $pages = [];
        $available = [];
        foreach ($ebooks as $ebook) {
            $pages[$ebook->id] = $ebook->savedEbookPage($ebook->saved_page === null ? null : (int) $ebook->saved_page, $ebook->saved_edition);
            $available[$ebook->id] = $ebook->availablePdfPath() !== null;
        }

        return response()->view('academy::operations.my-ebooks', compact('ebooks', 'pages', 'available'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function download(Request $request, string $slug): StreamedResponse
    {
        $resource = $this->published($slug);
        abort_unless($this->allowed($resource, $request->user()), 403);
        abort_unless($resource->allowsDownload(), 403);
        $path = $this->pdfPath($resource);

        return Storage::disk('local')->download($path, $resource->slug.'.pdf', self::PDF_HEADERS);
    }

    public function read(Request $request, string $slug): Response
    {
        $resource = $this->ebook($slug, $request->user());
        $this->pdfPath($resource);
        $canSave = $this->canSavePosition($request->user());
        $page = $this->savedPage($resource, $request->user()) ?? 1;
        $document = route('academy.resources.document', [$resource->slug, $resource->ebookEdition()]).'#page='.$page;

        return response()->view('academy::operations.ebook-reader', compact('resource', 'canSave', 'page', 'document'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function preview(Request $request, string $slug): Response
    {
        $resource = $this->published($slug);
        abort_if($resource->availablePreviewPath() === null, 404);
        $document = route('academy.resources.preview-pdf', $slug);
        $isPreview = true;
        $canPurchase = $this->purchasable($resource, $request->user()) && ! $this->allowed($resource, $request->user());

        return response()->view('academy::operations.ebook-reader', compact('resource', 'canPurchase', 'document', 'isPreview'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function previewPdf(string $slug): BinaryFileResponse
    {
        $resource = $this->published($slug);
        $path = $resource->availablePreviewPath();
        abort_if($path === null, 404);

        return $this->inlinePdf($path, $resource->slug.'-preview.pdf');
    }

    public function document(Request $request, string $slug, string $edition): BinaryFileResponse
    {
        $resource = $this->ebook($slug, $request->user());
        abort_unless($resource->ebookEdition() === $edition, 404);

        return $this->inlinePdf($this->pdfPath($resource), $resource->slug.'.pdf');
    }

    public function savePosition(Request $request, string $slug): RedirectResponse
    {
        $user = $this->learners->actor($request);
        DB::transaction(function () use ($request, $slug, $user): void {
            $resource = $this->ebook($slug, $user, true);
            $data = $request->validate([
                'edition' => ['required', 'string', 'size:64'],
                'page' => ['required', 'integer', 'min:1', 'max:'.($resource->ebook_page_count ?? AcademyResource::MAX_EBOOK_PAGES)],
            ]);
            if ($resource->ebookEdition() !== $data['edition']) {
                throw ValidationException::withMessages(['page' => 'The PDF was replaced. Open the current edition before saving a page.']);
            }
            $this->pdfPath($resource);
            DB::table('academy_ebook_positions')->upsert([
                'resource_id' => $resource->id, 'user_id' => $user->id,
                'edition' => $data['edition'], 'page' => (int) $data['page'], 'saved_at' => now(),
            ], ['resource_id', 'user_id'], ['edition', 'page', 'saved_at']);
        }, 3);

        return redirect()->route('academy.resources.read', $slug)->with('success', 'Reading position saved.');
    }

    public function register(Request $request, string $slug): RedirectResponse
    {
        $user = $this->learners->actor($request);
        DB::transaction(function () use ($user, $slug): void {
            $resource = $this->liveSession($slug);
            abort_unless($this->allowed($resource, $user), 403);
            abort_unless($resource->ends_at?->isFuture(), 409, 'Registration is closed.');
            $resource->liveRegistrations()->firstOrCreate(['user_id' => $user->id], ['registered_at' => now()]);
        }, 3);

        return redirect()->route('academy.resources.show', $slug)->with('success', 'Registration saved.');
    }

    public function join(Request $request, string $slug): RedirectResponse
    {
        $user = $this->learners->actor($request);
        $recordJoin = $request->isMethod('POST');
        $url = DB::transaction(function () use ($slug, $user, $recordJoin): string {
            $resource = $this->liveSession($slug);
            abort_unless($resource->join_url, 404);
            abort_unless($this->allowed($resource, $user), 403);
            $registration = $resource->liveRegistrations()->where('user_id', $user->id)->first();
            abort_unless($registration !== null, 403);
            abort_unless($resource->liveRoomOpen(), 409, $resource->liveRoomState().'.');

            if ($recordJoin && $registration->first_join_at === null) {
                $registration->update(['first_join_at' => now()]);
            }

            return $resource->join_url;
        }, 3);

        return redirect()->away($url, 302, ['Cache-Control' => 'private, no-store', 'Referrer-Policy' => 'no-referrer']);
    }

    private function ebook(string $slug, ?User $user, bool $lock = false): AcademyResource
    {
        $resource = AcademyResource::query()->inLibrary()->with('accessCourse')->where('slug', $slug)->where('kind', 'ebook')
            ->when($lock, fn ($query) => $query->lockForUpdate())->firstOrFail();
        abort_unless($this->allowed($resource, $user), 403);
        abort_unless($resource->ebookEdition() !== null, 404);

        return $resource;
    }

    private function inlinePdf(string $path, string $filename): BinaryFileResponse
    {
        $response = response()->file(Storage::disk('local')->path($path), self::PDF_HEADERS);
        $response->headers->set('Cache-Control', self::PDF_HEADERS['Cache-Control']);

        return $response->setContentDisposition('inline', $filename);
    }

    private function pdfPath(AcademyResource $resource): string
    {
        $path = $resource->availablePdfPath();
        abort_if($path === null, 404, 'The PDF is unavailable.');

        return $path;
    }

    private function canSavePosition(?User $user): bool
    {
        return $user !== null && $user->isActive() && $user->canAccessFrontend();
    }

    private function savedPage(AcademyResource $resource, ?User $user): ?int
    {
        if (! $this->canSavePosition($user)) {
            return null;
        }

        $page = DB::table('academy_ebook_positions')->where('resource_id', $resource->id)
            ->where('user_id', $user->id)->where('edition', $resource->ebookEdition())->value('page');

        return $resource->savedEbookPage($page === null ? null : (int) $page, $resource->ebookEdition());
    }

    private function published(string $slug): AcademyResource
    {
        return AcademyResource::query()->inLibrary()->with('accessCourse')->where('slug', $slug)->firstOrFail();
    }

    private function purchasable(AcademyResource $resource, ?User $user): bool
    {
        return $resource->ebook_price_minor !== null && $resource->ebook_sales_open && $resource->availablePdfPath() !== null
            && $this->checkout->paidCheckoutEnabled() && ($user === null || $this->canSavePosition($user));
    }

    private function allowed(AcademyResource $resource, ?User $user): bool
    {
        if ($resource->ebook_price_minor === null && $resource->access_course_id === null) {
            return true;
        }

        return $this->canSavePosition($user) && (
            ($resource->kind === 'ebook' && Order::activeEbookAccess($user->id, $resource->id)->exists())
            || ($resource->accessCourse && $this->courses->allows($user, $resource->accessCourse))
        );
    }

    private function liveSession(string $slug): AcademyResource
    {
        return AcademyResource::query()->inLibrary()->with('accessCourse')->where('kind', 'live')->where('slug', $slug)
            ->lockForUpdate()->firstOrFail();
    }
}
