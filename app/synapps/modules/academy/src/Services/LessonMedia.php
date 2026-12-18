<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Services;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use SynApps\Modules\Academy\Models\Lesson;

class LessonMedia
{
    public const MAX_UPLOAD_KB = 102400;

    public function types(string $type): array
    {
        return match ($type) {
            'video' => ['video/mp4', 'video/webm'],
            'audio' => ['audio/mpeg', 'audio/wav', 'audio/x-wav', 'audio/ogg', 'application/ogg'],
            'document' => ['application/pdf'],
            default => [],
        };
    }

    public function available(Lesson $lesson): bool
    {
        $asset = $lesson->asset;

        return $asset !== null && in_array($asset->mime_type, $this->types($lesson->type), true)
            && str_starts_with($asset->path, 'academy-materials/') && ! str_contains($asset->path, '..')
            && Storage::disk('local')->exists($asset->path);
    }

    public function response(Lesson $lesson): BinaryFileResponse
    {
        abort_unless($this->available($lesson), 404, 'File materi belum tersedia.');
        $response = response()->file(Storage::disk('local')->path($lesson->asset->path), [
            'Content-Type' => $lesson->asset->mime_type, 'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
        $response->setContentDisposition('inline', 'materi-'.$lesson->id.'.'.pathinfo($lesson->asset->path, PATHINFO_EXTENSION));

        return $response;
    }
}
