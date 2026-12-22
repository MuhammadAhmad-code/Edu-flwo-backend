<?php

namespace App\Modules\TeacherApplications\Http\Controllers;

use App\Core\Support\ApiResponse;
use App\Core\Support\AuditLogger;
use App\Http\Controllers\Controller;
use App\Modules\TeacherApplications\Http\Resources\TeacherApplicationResource;
use App\Modules\TeacherApplications\Models\TeacherApplication;
use App\Modules\TeacherApplications\Services\TeacherApplicationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AdminTeacherApplicationController extends Controller
{
    public function __construct(private readonly TeacherApplicationService $service) {}

    public function index(Request $request): JsonResponse
    {
        $query = TeacherApplication::query()
            ->with(['grades', 'subjects', 'applicant:id,name,email,phone'])
            ->latest();

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        $paginator = $query->paginate(20);

        return ApiResponse::paginated($paginator, TeacherApplicationResource::collection($paginator->items()));
    }

    public function show(TeacherApplication $application): JsonResponse
    {
        Gate::authorize('review', TeacherApplication::class);

        return ApiResponse::success(
            new TeacherApplicationResource($application->load(['grades', 'subjects']))
        );
    }

    public function downloadCv(Request $request, TeacherApplication $application)
    {
        Gate::authorize('viewAdminCv', $application);

        AuditLogger::log(
            action: 'teacher_application.cv_viewed',
            auditableType: TeacherApplication::class,
            auditableId: $application->id,
            newValues: ['application_owner_id' => $application->user_id],
            actorId: $request->user()->id,
            actorRole: 'admin',
            request: $request,
        );

        return $this->service->streamPrivateCv($application);
    }

    public function approve(Request $request, TeacherApplication $application): JsonResponse
    {
        Gate::authorize('review', TeacherApplication::class);

        $updated = $this->service->approve($application, $request->user());

        return ApiResponse::success(new TeacherApplicationResource($updated), 'تمت الموافقة على طلب المعلم بنجاح.');
    }

    public function reject(Request $request, TeacherApplication $application): JsonResponse
    {
        Gate::authorize('review', TeacherApplication::class);

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $updated = $this->service->reject($application, $request->user(), $validated['rejection_reason']);

        return ApiResponse::success(new TeacherApplicationResource($updated), 'تم رفض طلب المعلم.');
    }
}
