<?php

namespace App\Modules\Students\Http\Controllers;

use App\Core\Support\ApiResponse;
use App\Http\Controllers\Controller;
use App\Modules\Courses\Models\Course;
use App\Modules\Courses\Models\Enrollment;
use App\Modules\Exams\Models\ExamAttempt;
use App\Modules\LessonsMedia\Models\LessonProgress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentDashboardController extends Controller
{
    public function dashboard(Request $request): JsonResponse
    {
        $user = $request->user()->load('studentProfile.grade');

        $activeEnrollments = Enrollment::query()
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->with(['course.teacher.user:id,name', 'course.grade:id,name_ar', 'course.subject:id,name_ar'])
            ->withCount('course')
            ->latest('granted_at')
            ->get();

        $recentProgress = LessonProgress::query()
            ->where('user_id', $user->id)
            ->with(['lesson:id,course_id,title,duration_seconds', 'course:id,title,slug'])
            ->orderByDesc('last_accessed_at')
            ->limit(5)
            ->get();

        $recentExamResults = ExamAttempt::query()
            ->where('user_id', $user->id)
            ->where('status', 'submitted')
            ->with('exam:id,title,course_id')
            ->orderByDesc('submitted_at')
            ->limit(5)
            ->get();

        $completedLessonsThisWeek = LessonProgress::query()
            ->where('user_id', $user->id)
            ->where('is_completed', true)
            ->where('completed_at', '>=', now()->subDays(7))
            ->count();

        $gradeId = $user->studentProfile?->grade_id;
        $enrolledCourseIds = $activeEnrollments->pluck('course_id')->all();

        $recommended = Course::query()
            ->where('status', 'published')
            ->when($gradeId !== null, fn ($q) => $q->where('grade_id', $gradeId))
            ->when($enrolledCourseIds !== [], fn ($q) => $q->whereNotIn('id', $enrolledCourseIds))
            ->with(['teacher.user:id,name', 'grade:id,name_ar', 'subject:id,name_ar'])
            ->limit(4)
            ->get();

        return ApiResponse::success([
            'student' => [
                'name' => $user->name,
                'grade' => $user->studentProfile?->grade,
            ],
            'enrolled_courses' => $activeEnrollments,
            'continue_learning' => $recentProgress->first(),
            'recent_lessons' => $recentProgress,
            'recent_results' => $recentExamResults,
            'weekly_summary' => [
                'completed_lessons_7d' => $completedLessonsThisWeek,
                'active_courses_count' => $activeEnrollments->count(),
            ],
            'recommended_courses' => $recommended,
            'unread_notifications_count' => $user->unreadNotifications()->count(),
        ]);
    }

    public function enrollments(Request $request): JsonResponse
    {
        $enrollments = Enrollment::query()
            ->where('user_id', $request->user()->id)
            ->with(['course.teacher.user:id,name', 'course.grade:id,name_ar', 'course.subject:id,name_ar'])
            ->latest('granted_at')
            ->paginate(15);

        return ApiResponse::paginated($enrollments);
    }

    public function favorites(Request $request): JsonResponse
    {
        $favorites = $request->user()
            ->favoriteCourses()
            ->where('status', 'published')
            ->with(['teacher.user:id,name', 'grade:id,name_ar', 'subject:id,name_ar'])
            ->paginate(15);

        return ApiResponse::paginated($favorites);
    }
}
