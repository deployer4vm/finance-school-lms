<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use SynApps\Modules\Academy\Models\Lesson;
use SynApps\Modules\Academy\Models\LessonAsset;
use SynApps\Modules\Academy\Services\CourseEditorialAccess;
use SynApps\Modules\Academy\Services\CourseEditorialWorkflow;
use SynApps\Modules\Academy\Services\LessonMedia;
use Throwable;

class LessonUploadController extends Controller
{
    public function upload(Request $request, string $publicId, string $moduleId, string $lessonId): RedirectResponse
    {
        $access = app(CourseEditorialAccess::class);
        $actor = $access->actor($request, 'academy.courses.update');
        $input = $request->validate(['version_id' => ['required', 'integer', 'min:1']]);
        $storedPath = null;
        try {
            DB::transaction(function () use ($request, $publicId, $moduleId, $lessonId, $access, $actor, $input, &$storedPath): void {
                $course = $access->scope($actor)->where('public_id', $publicId)->lockForUpdate()->firstOrFail();
                $workflow = app(CourseEditorialWorkflow::class);
                $version = $workflow->lockVersion($course, (int) $input['version_id']);
                $workflow->editable($version);
                $lesson = $version->modules()->findOrFail($moduleId)->lessons()->findOrFail($lessonId);
                $extensions = match ($lesson->type) {
                    'video' => 'mp4,webm', 'audio' => 'mp3,wav,ogg', 'document' => 'pdf', default => null,
                };
                abort_unless($extensions !== null, 422, 'Upload hanya untuk video, audio, dan dokumen PDF.');
                $request->validate(['material' => ['required', 'file', 'max:'.LessonMedia::MAX_UPLOAD_KB, 'mimetypes:'.implode(',', app(LessonMedia::class)->types($lesson->type)), 'extensions:'.$extensions]]);
                $file = $request->file('material');
                $storedPath = $file->store('academy-materials', 'local');
                abort_unless(is_string($storedPath) && $storedPath !== '', 503, 'File gagal disimpan. Coba lagi.');
                $name = mb_substr(preg_replace('/[\x00-\x1f\x7f]/u', '', basename(str_replace('\\', '/', $file->getClientOriginalName()))) ?: 'materi', 0, 180);
                $asset = LessonAsset::create(['path' => $storedPath, 'original_name' => $name, 'mime_type' => $file->getMimeType(), 'size_bytes' => $file->getSize(), 'created_by' => $actor->id]);
                $lesson->update(['asset_id' => $asset->id, 'config' => null]);
            });
        } catch (Throwable $exception) {
            if (is_string($storedPath) && $storedPath !== '') {
                Storage::disk('local')->delete($storedPath);
            }
            throw $exception;
        }

        return redirect()->route('backend.academy.courses.curriculum', $publicId)->with('status', 'Private lesson file uploaded.');
    }

    public function preview(Request $request, string $publicId, string $moduleId, string $lessonId): BinaryFileResponse
    {
        $access = app(CourseEditorialAccess::class);
        $actor = $access->actor($request, 'academy.courses.read');
        $course = $access->scope($actor, true)->where('public_id', $publicId)->firstOrFail();
        $lesson = Lesson::whereKey($lessonId)->where('course_module_id', $moduleId)
            ->whereHas('module.version', fn ($query) => $query->where('course_id', $course->id))->with('asset')->firstOrFail();

        return app(LessonMedia::class)->response($lesson);
    }
}
