<?php

namespace App\Modules\LessonsMedia\Http\Controllers;

use App\Core\Contracts\VideoProviderInterface;
use App\Core\Support\ApiResponse;
use App\Http\Controllers\Controller;
use App\Modules\Courses\Models\Course;
use App\Modules\Courses\Models\CourseSection;
use App\Modules\LessonsMedia\Models\Lesson;
use App\Modules\LessonsMedia\Models\LessonAttachment;
use App\Modules\LessonsMedia\Models\LessonBookmark;
use App\Modules\LessonsMedia\Models\LessonProgress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class LessonController extends Controller
{
    public function __construct(private readonly VideoProviderInterface $videoProvider) {}

    public function store(Request $request, CourseSection $section): JsonResponse
    {
        $course = $section->course;
        Gate::authorize('manage', $course);

        $validated = $request->validate([
            'title' => ['required', 'string', 'min:2', 'max:200'],
            'description' => ['nullable', 'string', 'max:5000'],
            'lesson_type' => ['required', 'in:video,pdf,article,mixed'],
            'video_external_id' => ['nullable', 'string', 'max:255'],
            'duration_seconds' => ['nullable', 'integer', 'min:0'],
            'is_free_preview' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'ai_context_summary' => ['nullable', 'string', 'max:15000'],
        ]);

        $lesson = Lesson::query()->create([
            'section_id' => $section->id,
            'course_id' => $course->id,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'lesson_type' => $validated['lesson_type'],
            'video_provider' => (string) config('eduflow.integrations.video_provider', 'mock'),
            'video_external_id' => $validated['video_external_id'] ?? null,
            'duration_seconds' => $validated['duration_seconds'] ?? 0,
            'is_free_preview' => (bool) ($validated['is_free_preview'] ?? false),
            'sort_order' => $validated['sort_order'] ?? ($section->lessons()->count() + 1),
            'is_published' => true,
            'ai_context_summary' => $validated['ai_context_summary'] ?? null,
        ]);

        return ApiResponse::created($lesson, 'تم إضافة الدرس بنجاح.');
    }

    public function uploadAttachment(Request $request, Lesson $lesson): JsonResponse
    {
        Gate::authorize('manage', $lesson->course);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'file' => ['required', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:10240'],
            'is_downloadable' => ['nullable', 'boolean'],
        ]);

        $disk = (string) config('eduflow.teacher_cv.disk', 'private');
        $file = $request->file('file');
        $path = $file->storeAs(
            "lesson-attachments/{$lesson->course_id}/{$lesson->id}",
            Str::uuid()->toString().'.pdf',
            $disk
        );

        $attachment = LessonAttachment::query()->create([
            'lesson_id' => $lesson->id,
            'title' => $validated['title'],
            'file_path' => $path,
            'mime_type' => 'application/pdf',
            'file_size_bytes' => $file->getSize() ?: 0,
            'is_downloadable' => (bool) ($validated['is_downloadable'] ?? true),
        ]);

        return ApiResponse::created($attachment, 'تم رفع المرفق التعليمي.');
    }

    public function show(Request $request, Course $course, Lesson $lesson): JsonResponse
    {
        if ($lesson->course_id !== $course->id) {
            abort(404);
        }

        if (! $lesson->is_free_preview) {
            Gate::authorize('accessContent', $course);
        }

        $lesson->load('attachments:id,lesson_id,title,mime_type,file_size_bytes,is_downloadable');
        $progress = LessonProgress::query()
            ->where('user_id', $request->user()->id)
            ->where('lesson_id', $lesson->id)
            ->first();

        $bookmarks = LessonBookmark::query()
            ->where('user_id', $request->user()->id)
            ->where('lesson_id', $lesson->id)
            ->orderBy('timestamp_seconds')
            ->get();

        return ApiResponse::success([
            'lesson' => $lesson,
            'progress' => $progress,
            'bookmarks' => $bookmarks,
        ]);
    }

    public function playbackToken(Request $request, Lesson $lesson): JsonResponse
    {
        if (! $lesson->is_free_preview) {
            Gate::authorize('accessContent', $lesson->course);
        }

        $user = $request->user();
        $watermark = "{$user->name} (#{$user->id})";

        $descriptor = $this->videoProvider->createSignedPlayback(
            $lesson->video_external_id ?: "lesson-{$lesson->id}",
            $user->id,
            $watermark
        );

        return ApiResponse::success($descriptor);
    }

    public function updateProgress(Request $request, Lesson $lesson): JsonResponse
    {
        Gate::authorize('accessContent', $lesson->course);

        $validated = $request->validate([
            'watched_seconds' => ['required', 'integer', 'min:0'],
            'last_position_seconds' => ['required', 'integer', 'min:0'],
            'is_completed' => ['nullable', 'boolean'],
        ]);

        $isCompleted = (bool) ($validated['is_completed'] ?? false);

        $progress = LessonProgress::query()->updateOrCreate(
            ['user_id' => $request->user()->id, 'lesson_id' => $lesson->id],
            [
                'course_id' => $lesson->course_id,
                'watched_seconds' => $validated['watched_seconds'],
                'last_position_seconds' => $validated['last_position_seconds'],
                'is_completed' => $isCompleted,
                'completed_at' => $isCompleted ? now() : null,
                'last_accessed_at' => now(),
            ]
        );

        return ApiResponse::success($progress, 'تم حفظ تقدم الدرس.');
    }

    public function downloadAttachment(Lesson $lesson, LessonAttachment $attachment)
    {
        if ($attachment->lesson_id !== $lesson->id) {
            abort(404);
        }

        if (! $lesson->is_free_preview) {
            Gate::authorize('accessContent', $lesson->course);
        }

        $disk = (string) config('eduflow.teacher_cv.disk', 'private');
        if (! Storage::disk($disk)->exists($attachment->file_path)) {
            abort(404);
        }

        return Storage::disk($disk)->response($attachment->file_path, Str::slug($attachment->title).'.pdf', [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    public function storeBookmark(Request $request, Lesson $lesson): JsonResponse
    {
        Gate::authorize('accessContent', $lesson->course);

        $validated = $request->validate([
            'timestamp_seconds' => ['required', 'integer', 'min:0'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $bookmark = LessonBookmark::query()->create([
            'user_id' => $request->user()->id,
            'lesson_id' => $lesson->id,
            'timestamp_seconds' => $validated['timestamp_seconds'],
            'note' => $validated['note'] ?? null,
        ]);

        return ApiResponse::created($bookmark, 'تم حفظ الإشارة المرجعية.');
    }

    public function destroyBookmark(Request $request, LessonBookmark $bookmark): JsonResponse
    {
        if ($bookmark->user_id !== $request->user()->id) {
            return ApiResponse::error('Forbidden.', 403, 'FORBIDDEN');
        }

        $bookmark->delete();

        return ApiResponse::success(null, 'تم حذف الإشارة المرجعية.');
    }
}
