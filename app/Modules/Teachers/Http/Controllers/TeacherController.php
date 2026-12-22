<?php

namespace App\Modules\Teachers\Http\Controllers;

use App\Core\Support\ApiResponse;
use App\Http\Controllers\Controller;
use App\Modules\Courses\Models\Course;
use App\Modules\Courses\Models\Enrollment;
use App\Modules\Payments\Models\TeacherEarning;
use App\Modules\Teachers\Models\TeacherProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TeacherController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = TeacherProfile::query()
            ->where('status', 'approved')
            ->with(['user:id,name', 'grades:id,name_ar,name_en', 'subjects:id,name_ar,name_en']);

        if ($request->filled('grade_id')) {
            $gradeId = (int) $request->input('grade_id');
            $query->whereHas('grades', fn ($q) => $q->where('grades.id', $gradeId));
        }

        if ($request->filled('subject_id')) {
            $subjectId = (int) $request->input('subject_id');
            $query->whereHas('subjects', fn ($q) => $q->where('subjects.id', $subjectId));
        }

        $teachers = $query->paginate(20);

        $items = collect($teachers->items())->map(fn (TeacherProfile $t) => [
            'user_id' => $t->user_id,
            'name' => $t->user?->name,
            'slug' => $t->slug,
            'headline' => $t->headline,
            'bio' => $t->bio,
            'years_experience' => $t->years_experience,
            'is_verified' => $t->is_verified,
            'grades' => $t->grades->map(fn ($g) => ['id' => $g->id, 'name_ar' => $g->name_ar, 'name_en' => $g->name_en]),
            'subjects' => $t->subjects->map(fn ($s) => ['id' => $s->id, 'name_ar' => $s->name_ar, 'name_en' => $s->name_en]),
        ]);

        return ApiResponse::paginated($teachers, $items);
    }

    public function show(string $slug): JsonResponse
    {
        $teacher = TeacherProfile::query()
            ->where('slug', $slug)
            ->where('status', 'approved')
            ->with([
                'user:id,name',
                'grades:id,name_ar,name_en',
                'subjects:id,name_ar,name_en',
                'courses' => fn ($q) => $q->where('status', 'published')->with(['grade:id,name_ar', 'subject:id,name_ar']),
            ])
            ->firstOrFail();

        return ApiResponse::success([
            'user_id' => $teacher->user_id,
            'name' => $teacher->user?->name,
            'slug' => $teacher->slug,
            'headline' => $teacher->headline,
            'bio' => $teacher->bio,
            'years_experience' => $teacher->years_experience,
            'is_verified' => $teacher->is_verified,
            'grades' => $teacher->grades,
            'subjects' => $teacher->subjects,
            'courses' => $teacher->courses,
        ]);
    }

    public function dashboard(Request $request): JsonResponse
    {
        $teacherId = $request->user()->id;

        $courseIds = Course::query()->where('teacher_id', $teacherId)->pluck('id');
        $activeEnrollments = Enrollment::query()->whereIn('course_id', $courseIds)->where('status', 'active')->count();
        $earningsTotalPiasters = (int) TeacherEarning::query()->where('teacher_id', $teacherId)->sum('teacher_net_piasters');

        return ApiResponse::success([
            'courses_count' => $courseIds->count(),
            'published_courses_count' => Course::query()->where('teacher_id', $teacherId)->where('status', 'published')->count(),
            'active_students_count' => $activeEnrollments,
            'total_net_earnings_piasters' => $earningsTotalPiasters,
        ]);
    }

    public function students(Request $request): JsonResponse
    {
        $teacherId = $request->user()->id;
        $courseIds = Course::query()->where('teacher_id', $teacherId)->pluck('id');

        // Strict minor privacy: expose ONLY student name, course title, enrollment status, never phone/email/IP.
        $enrollments = Enrollment::query()
            ->whereIn('course_id', $courseIds)
            ->with(['student:id,name', 'course:id,title'])
            ->latest('granted_at')
            ->paginate(20);

        $items = collect($enrollments->items())->map(fn (Enrollment $e) => [
            'enrollment_id' => $e->id,
            'student_name' => $e->student?->name,
            'course_id' => $e->course_id,
            'course_title' => $e->course?->title,
            'status' => $e->status,
            'granted_at' => $e->granted_at?->toIso8601String(),
        ]);

        return ApiResponse::paginated($enrollments, $items);
    }

    public function earnings(Request $request): JsonResponse
    {
        $earnings = TeacherEarning::query()
            ->where('teacher_id', $request->user()->id)
            ->latest()
            ->paginate(20);

        return ApiResponse::paginated($earnings);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'headline' => ['nullable', 'string', 'max:180'],
            'bio' => ['nullable', 'string', 'max:3000'],
            'years_experience' => ['nullable', 'integer', 'min:0', 'max:60'],
        ]);

        $profile = TeacherProfile::query()->where('user_id', $request->user()->id)->firstOrFail();
        $profile->fill($validated)->save();

        return ApiResponse::success($profile->fresh(), 'تم تحديث الملف الشخصي للمعلم.');
    }
}
