<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class AcademyResource extends Model
{
    public const KINDS = ['guide' => 'Guide', 'faq' => 'FAQ', 'ebook' => 'E-book', 'live' => 'Live Session', 'campaign' => 'Campaign'];

    public const STATUSES = ['draft', 'published', 'archived'];

    public const MAX_EBOOK_PAGES = 10000;

    public const PDF_DIRECTORY = 'academy-resources';

    public const PREVIEW_DIRECTORY = 'academy-ebook-previews';

    protected $table = 'academy_resources';

    protected $fillable = [
        'slug', 'kind', 'title', 'summary', 'content', 'content_html', 'status', 'access_course_id',
        'attachment_path', 'join_url', 'starts_at', 'ends_at', 'ebook_page_count', 'download_enabled', 'ebook_price_minor', 'ebook_sales_open', 'ebook_preview_path', 'host_required', 'room_opened_at', 'room_closed_at',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime', 'ends_at' => 'immutable_datetime',
            'host_required' => 'boolean', 'room_opened_at' => 'immutable_datetime', 'room_closed_at' => 'immutable_datetime',
            'ebook_page_count' => 'integer', 'download_enabled' => 'boolean',
            'ebook_price_minor' => 'integer', 'ebook_sales_open' => 'boolean',
        ];
    }

    #[Scope]
    protected function inLibrary(Builder $query): void
    {
        $query->where('status', 'published')
            ->where(fn (Builder $resources) => $resources->whereNull('access_course_id')->orWhereHas('accessCourse', fn (Builder $courses) => $courses->inCatalog()));
    }

    #[Scope]
    protected function ebooksForSale(Builder $query): void
    {
        $query->inLibrary()->where('kind', 'ebook')->where('ebook_price_minor', '>', 0)
            ->where('ebook_sales_open', true)->whereNotNull('attachment_path');
    }

    public function availablePdfPath(): ?string
    {
        return $this->availableFile($this->attachment_path, self::PDF_DIRECTORY);
    }

    public function availablePreviewPath(): ?string
    {
        return $this->kind === 'ebook' ? $this->availableFile($this->ebook_preview_path, self::PREVIEW_DIRECTORY) : null;
    }

    private function availableFile(?string $path, string $directory): ?string
    {
        return $path && str_starts_with($path, $directory.'/') && ! str_contains($path, '..')
            && Storage::disk('local')->exists($path) ? $path : null;
    }

    public function allowsDownload(): bool
    {
        return $this->kind !== 'ebook' || $this->download_enabled;
    }

    public function ebookEdition(): ?string
    {
        return $this->kind === 'ebook' && $this->attachment_path ? hash('sha256', $this->attachment_path) : null;
    }

    public function savedEbookPage(?int $page, ?string $edition): ?int
    {
        if ($page === null || $edition === null || $this->ebookEdition() !== $edition) {
            return null;
        }

        return min($page, $this->ebook_page_count ?? self::MAX_EBOOK_PAGES);
    }

    public function liveJoinWindowOpen(): bool
    {
        $now = now();

        return $this->starts_at?->subMinutes($this->host_required ? 15 : 0)->lte($now) && $this->ends_at?->gt($now);
    }

    public function liveRoomOpen(): bool
    {
        return $this->liveJoinWindowOpen() && $this->join_url !== null && (
            ! $this->host_required || ($this->room_opened_at !== null && $this->room_closed_at === null)
        );
    }

    public function liveRoomState(): string
    {
        return match (true) {
            $this->ends_at?->lte(now()) => 'Session ended',
            ! $this->liveJoinWindowOpen() => 'Scheduled',
            $this->liveRoomOpen() => 'Room open',
            $this->room_closed_at !== null => 'Room closed',
            default => 'Waiting for host',
        };
    }

    public function liveRegistrations(): HasMany
    {
        return $this->hasMany(LiveSessionRegistration::class, 'resource_id');
    }

    public function accessCourse(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'access_course_id');
    }
}
