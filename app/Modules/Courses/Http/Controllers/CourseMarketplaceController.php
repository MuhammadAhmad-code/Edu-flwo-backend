<?php

namespace App\Modules\Courses\Http\Controllers;

use App\Core\Support\ApiResponse;
use App\Http\Controllers\Controller;
use App\Modules\Courses\Models\Course;
use App\Modules\Courses\Models\CourseReview;
use App\Modules\Courses\Models\Enrollment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CourseMarketplaceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Course::query()
            ->where('status', 'published')
            ->with(['teacher.user:id,name', 'grade:id,name_ar,name_en,slug', 'subject:id,name_ar,name_en,slug'])
            ->withCount(['lessons' => fn ($q) => $q->where('is_published', true)])
            ->withAvg(['reviews' => fn ($q) => $q->where('status', 'approved')], 'rating');

        if ($request->filled('q')) {
            $term = trim((string) $request->input('q'));
            $query->where(function ($q) use ($term): void {
                $q->where('title', 'like', "%{$term}%")
                    ->orWhere('short_description', 'like', "%{$term}%");
            });
        }

        if ($request->filled('grade_id')) {
            $query->where('grade_id', (int) $request->input('grade_id'));
        }

        if ($request->filled('subject_id')) {
            $query->where('subject_id', (int) $request->input('subject_id'));
        }

        if ($request->filled('teacher_id')) {
            $query->where('teacher_id', (int) $request->input('teacher_id'));
        }

        if ($request->filled('min_price')) {
            $query->where('price_piasters', '>=', (int) $request->input('min_price'));
        }

        if ($request->filled('max_price')) {
            $query->where('price_piasters', '<=', (int) $request->input('max_price'));
        }

        $sort = (string) $request->input('sort', 'latest');
        match ($sort) {
            'price_asc' => $query->orderBy('price_piasters', 'asc'),
            'price_desc' => $query->orderBy('price_piasters', 'desc'),
            default => $query->orderByDesc('published_at')->orderByDesc('id'),
        };

        $paginator = $query->paginate(12);

        $items = collect($paginator->items())->map(fn (Course $c) => [
            'id' => $c->id,
            'title' => $c->title,
            'slug' => $c->slug,
            'short_description' => $c->short_description,
            'price_piasters' => $c->price_piasters,
            'currency' => $c->currency,
            'lessons_count' => $c->lessons_count,
            'rating_avg' => $c->reviews_avg_rating !== null ? round((float) $c->reviews_avg_rating, 1) : null,
            'is_featured' => $c->is_featured,
            'teacher' => [
                'user_id' => $c->teacher_id,
                'name' => $c->teacher?->user?->name,
                'slug' => $c->teacher?->slug,
            ],
            'grade' => $c->grade,
            'subject' => $c->subject,
        ]);

        return ApiResponse::paginated($paginator, $items);
    }

    public function show(Request $request, string $slug): JsonResponse
    {
        $course = Course::query()
            ->where('slug', $slug)
            ->where('status', 'published')
            ->with([
                'teacher.user:id,name',
                'grade:id,name_ar,name_en,slug',
                'subject:id,name_ar,name_en,slug',
                'sections.lessons' => fn ($q) => $q->where('is_published', true)->select([
                    'id', 'section_id', 'course_id', 'title', 'lesson_type', 'duration_seconds', 'is_free_preview', 'sort_order',
                ]),
            ])
            ->withCount(['lessons' => fn ($q) => $q->where('is_published', true)])
            ->firstOrFail();

        $user = $request->user('sanctum');
        $isEnrolled = $user !== null && Gate::forUser($user)->allows('accessContent', $course);
        $isFavorite = $user !== null && $user->favoriteCourses()->where('courses.id', $course->id)->exists();

        return ApiResponse::success([
            'id' => $course->id,
            'title' => $course->title,
            'slug' => $course->slug,
            'short_description' => $course->short_description,
            'description' => $course->description,
            'price_piasters' => $course->price_piasters,
            'currency' => $course->currency,
            'access_duration_days' => $course->access_duration_days,
            'lessons_count' => $course->lessons_count,
            'is_enrolled' => $isEnrolled,
            'is_favorite' => $isFavorite,
            'teacher' => [
                'user_id' => $course->teacher_id,
                'name' => $course->teacher?->user?->name,
                'slug' => $course->teacher?->slug,
                'headline' => $course->teacher?->headline,
            ],
            'grade' => $course->grade,
            'subject' => $course->subject,
            'sections' => $course->sections,
        ]);
    }

    public function reviews(Course $course): JsonResponse
    {
        $reviews = CourseReview::query()
            ->where('course_id', $course->id)
            ->where('status', 'approved')
            ->with('author:id,name')
            ->latest()
            ->paginate(15);

        return ApiResponse::paginated($reviews);
    }

    public function addFavorite(Request $request, Course $course): JsonResponse
    {
        $request->user()->favoriteCourses()->syncWithoutDetaching([
            $course->id => ['created_at' => now()],
        ]);

        return ApiResponse::success(['is_favorite' => true], 'تمت إضافة الكورس إلى المفضلة.');
    }

    public function removeFavorite(Request $request, Course $course): JsonResponse
    {
        $request->user()->favoriteCourses()->detach($course->id);

        return ApiResponse::success(['is_favorite' => false], 'تمت إزالة الكورس من المفضلة.');
    }

    public function storeReview(Request $request, Course $course): JsonResponse
    {
        $enrolled = Enrollment::query()
            ->where('user_id', $request->user()->id)
            ->where('course_id', $course->id)
            ->where('status', 'active')
            ->exists();

        if (! $enrolled) {
            return ApiResponse::error('يجب الاشتراك في الكورس أولاً لإضافة تقييم.', 403, 'NOT_ENROLLED');
        }

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $review = CourseReview::query()->updateOrCreate(
            ['user_id' => $request->user()->id, 'course_id' => $course->id],
            [
                'rating' => $validated['rating'],
                'comment' => $validated['comment'] ?? null,
                'status' => 'pending',
            ]
        );

        return ApiResponse::created($review, 'تم استلام تقييمك وبانتظار المراجعة.');
    }
}
