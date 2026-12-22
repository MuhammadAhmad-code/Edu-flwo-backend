<?php

namespace App\Modules\Courses\Http\Controllers;

use App\Core\Support\ApiResponse;
use App\Http\Controllers\Controller;
use App\Modules\Courses\Models\Course;
use App\Modules\Courses\Models\CourseSection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class TeacherCourseController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $courses = Course::query()
            ->where('teacher_id', $request->user()->id)
            ->with(['grade:id,name_ar', 'subject:id,name_ar'])
            ->withCount(['sections', 'lessons', 'enrollments' => fn ($q) => $q->where('status', 'active')])
            ->latest()
            ->paginate(20);

        return ApiResponse::paginated($courses);
    }

    public function store(Request $request): JsonResponse
    {
        Gate::authorize('create', Course::class);

        $validated = $request->validate([
            'grade_id' => ['required', 'integer', 'exists:grades,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'title' => ['required', 'string', 'min:4', 'max:200'],
            'short_description' => ['nullable', 'string', 'max:400'],
            'description' => ['nullable', 'string', 'max:10000'],
            'price_piasters' => ['required', 'integer', 'min:0'],
        ]);

        $slug = Str::slug($validated['title']) ?: 'course';
        $uniqueSlug = "{$slug}-".Str::lower(Str::random(6));

        $course = Course::query()->create([
            'teacher_id' => $request->user()->id,
            'grade_id' => $validated['grade_id'],
            'subject_id' => $validated['subject_id'],
            'title' => $validated['title'],
            'slug' => $uniqueSlug,
            'short_description' => $validated['short_description'] ?? null,
            'description' => $validated['description'] ?? null,
            'price_piasters' => $validated['price_piasters'],
            'currency' => 'EGP',
            'status' => 'draft',
        ]);

        return ApiResponse::created($course->load(['grade', 'subject']), 'تم إنشاء الكورس كمسودة.');
    }

    public function show(Course $course): JsonResponse
    {
        Gate::authorize('manage', $course);

        return ApiResponse::success(
            $course->load(['grade', 'subject', 'sections.lessons.attachments'])
        );
    }

    public function update(Request $request, Course $course): JsonResponse
    {
        Gate::authorize('manage', $course);

        $validated = $request->validate([
            'grade_id' => ['sometimes', 'integer', 'exists:grades,id'],
            'subject_id' => ['sometimes', 'integer', 'exists:subjects,id'],
            'title' => ['sometimes', 'string', 'min:4', 'max:200'],
            'short_description' => ['sometimes', 'nullable', 'string', 'max:400'],
            'description' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'price_piasters' => ['sometimes', 'integer', 'min:0'],
        ]);

        $course->fill($validated)->save();

        return ApiResponse::success($course->fresh(['grade', 'subject']), 'تم تحديث الكورس.');
    }

    public function submitForReview(Course $course): JsonResponse
    {
        Gate::authorize('manage', $course);

        if ($course->status === 'published') {
            return ApiResponse::error('الكورس منشور بالفعل.', 409, 'ALREADY_PUBLISHED');
        }

        $course->forceFill(['status' => 'pending_review'])->save();

        return ApiResponse::success($course, 'تم إرسال الكورس للمراجعة.');
    }

    public function storeSection(Request $request, Course $course): JsonResponse
    {
        Gate::authorize('manage', $course);

        $validated = $request->validate([
            'title' => ['required', 'string', 'min:2', 'max:200'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $section = CourseSection::query()->create([
            'course_id' => $course->id,
            'title' => $validated['title'],
            'sort_order' => $validated['sort_order'] ?? ($course->sections()->count() + 1),
        ]);

        return ApiResponse::created($section, 'تم إضافة القسم بنجاح.');
    }
}
