<?php

namespace App\Modules\Administration\Http\Controllers;

use App\Core\Support\ApiResponse;
use App\Core\Support\AuditLogger;
use App\Core\Support\PlatformSettingService;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Administration\Models\AuditLog;
use App\Modules\Courses\Models\Course;
use App\Modules\Payments\Models\Order;
use App\Modules\Payments\Models\TeacherEarning;
use App\Modules\SubjectsGrades\Models\Grade;
use App\Modules\SubjectsGrades\Models\Subject;
use App\Modules\TeacherApplications\Models\TeacherApplication;
use App\Modules\Teachers\Models\TeacherProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminController extends Controller
{
    public function __construct(private readonly PlatformSettingService $settings) {}

    public function analyticsOverview(): JsonResponse
    {
        $studentsCount = User::query()->whereHas('roles', fn ($q) => $q->where('name', 'student'))->count();
        $teachersCount = TeacherProfile::query()->where('status', 'approved')->count();
        $pendingAppsCount = TeacherApplication::query()->whereIn('status', ['pending', 'under_review'])->count();
        $coursesCount = Course::query()->count();
        $publishedCoursesCount = Course::query()->where('status', 'published')->count();
        $paidOrdersSum = (int) Order::query()->where('status', 'paid')->sum('amount_piasters');
        $commissionSum = (int) TeacherEarning::query()->sum('platform_commission_piasters');
        $teacherNetSum = (int) TeacherEarning::query()->sum('teacher_net_piasters');

        $recentTransactions = Order::query()
            ->with(['student:id,name', 'course:id,title'])
            ->latest()
            ->limit(10)
            ->get();

        return ApiResponse::success([
            'total_students' => $studentsCount,
            'total_teachers' => $teachersCount,
            'pending_teacher_applications' => $pendingAppsCount,
            'total_courses' => $coursesCount,
            'published_courses' => $publishedCoursesCount,
            'sales_total_piasters' => $paidOrdersSum,
            'platform_commission_piasters' => $commissionSum,
            'teacher_earnings_piasters' => $teacherNetSum,
            'recent_transactions' => $recentTransactions,
        ]);
    }

    public function users(Request $request): JsonResponse
    {
        $users = User::query()
            ->with('roles:id,name,display_name_ar')
            ->latest()
            ->paginate(20);

        return ApiResponse::paginated($users);
    }

    public function updateUserStatus(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:active,suspended,pending'],
        ]);

        $oldStatus = $user->status;
        $user->forceFill(['status' => $validated['status']])->save();

        AuditLogger::log(
            action: 'user.status_updated',
            auditableType: User::class,
            auditableId: $user->id,
            oldValues: ['status' => $oldStatus],
            newValues: ['status' => $validated['status']],
            actorId: $request->user()->id,
            actorRole: 'admin',
            request: $request,
        );

        return ApiResponse::success($user, 'تم تحديث حالة المستخدم.');
    }

    public function payments(): JsonResponse
    {
        $orders = Order::query()
            ->with(['student:id,name', 'course:id,title', 'transactions'])
            ->latest()
            ->paginate(20);

        return ApiResponse::paginated($orders);
    }

    public function commissions(): JsonResponse
    {
        $earnings = TeacherEarning::query()->latest()->paginate(20);

        return ApiResponse::paginated($earnings);
    }

    public function storeSubject(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name_ar' => ['required', 'string', 'max:100'],
            'name_en' => ['required', 'string', 'max:100'],
            'icon' => ['nullable', 'string', 'max:60'],
            'grade_ids' => ['nullable', 'array'],
            'grade_ids.*' => ['integer', 'exists:grades,id'],
        ]);

        $subject = Subject::query()->create([
            'name_ar' => $validated['name_ar'],
            'name_en' => $validated['name_en'],
            'slug' => Str::slug($validated['name_en']).'-'.Str::lower(Str::random(4)),
            'icon' => $validated['icon'] ?? null,
            'is_active' => true,
        ]);

        if (! empty($validated['grade_ids'])) {
            $subject->grades()->sync($validated['grade_ids']);
        }

        return ApiResponse::created($subject->load('grades'), 'تمت إضافة المادة الدراسية.');
    }

    public function toggleGrade(Grade $grade): JsonResponse
    {
        $grade->forceFill(['is_active' => ! $grade->is_active])->save();

        return ApiResponse::success($grade, 'تم تحديث حالة الصف الدراسي.');
    }

    public function settings(): JsonResponse
    {
        return ApiResponse::success($this->settings->allGrouped());
    }

    public function updateSettings(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'key' => ['required', 'string', 'max:120'],
            'value' => ['nullable'],
            'group' => ['nullable', 'string', 'max:60'],
        ]);

        $old = $this->settings->get($validated['key']);
        $updated = $this->settings->set(
            $validated['key'],
            $validated['value'] ?? null,
            $validated['group'] ?? 'general',
            $request->user()->id
        );

        AuditLogger::log(
            action: 'platform_setting.updated',
            auditableType: null,
            auditableId: null,
            oldValues: ['key' => $validated['key'], 'value' => $old],
            newValues: ['key' => $validated['key'], 'value' => $updated->value],
            actorId: $request->user()->id,
            actorRole: 'admin',
            request: $request,
        );

        return ApiResponse::success($updated, 'تم تحديث الإعداد بنجاح.');
    }

    public function auditLogs(): JsonResponse
    {
        $logs = AuditLog::query()->latest('created_at')->paginate(30);

        return ApiResponse::paginated($logs);
    }
}
