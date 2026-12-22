<?php

namespace App\Modules\Courses\Http\Controllers;

use App\Core\Support\ApiResponse;
use App\Core\Support\AuditLogger;
use App\Http\Controllers\Controller;
use App\Modules\Courses\Models\Course;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AdminCourseController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('moderate', Course::class);

        $query = Course::query()
            ->with(['teacher.user:id,name', 'grade:id,name_ar', 'subject:id,name_ar'])
            ->latest();

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        $paginator = $query->paginate(20);

        return ApiResponse::paginated($paginator);
    }

    public function approve(Request $request, Course $course): JsonResponse
    {
        Gate::authorize('moderate', Course::class);

        $oldStatus = $course->status;
        $course->forceFill([
            'status' => 'published',
            'published_at' => $course->published_at ?? now(),
        ])->save();

        AuditLogger::log(
            action: 'course.published',
            auditableType: Course::class,
            auditableId: $course->id,
            oldValues: ['status' => $oldStatus],
            newValues: ['status' => 'published'],
            actorId: $request->user()->id,
            actorRole: 'admin',
            request: $request,
        );

        return ApiResponse::success($course, 'تم اعتماد ونشر الكورس بنجاح.');
    }

    public function reject(Request $request, Course $course): JsonResponse
    {
        Gate::authorize('moderate', Course::class);

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $oldStatus = $course->status;
        $course->forceFill(['status' => 'rejected'])->save();

        AuditLogger::log(
            action: 'course.rejected',
            auditableType: Course::class,
            auditableId: $course->id,
            oldValues: ['status' => $oldStatus],
            newValues: ['status' => 'rejected', 'reason' => $validated['reason'] ?? null],
            actorId: $request->user()->id,
            actorRole: 'admin',
            request: $request,
        );

        return ApiResponse::success($course, 'تم رفض الكورس.');
    }
}
