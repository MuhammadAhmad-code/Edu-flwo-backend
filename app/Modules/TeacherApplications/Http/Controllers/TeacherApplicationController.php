<?php

namespace App\Modules\TeacherApplications\Http\Controllers;

use App\Core\Support\ApiResponse;
use App\Http\Controllers\Controller;
use App\Modules\TeacherApplications\Http\Requests\StoreTeacherApplicationRequest;
use App\Modules\TeacherApplications\Http\Resources\TeacherApplicationResource;
use App\Modules\TeacherApplications\Models\TeacherApplication;
use App\Modules\TeacherApplications\Services\TeacherApplicationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TeacherApplicationController extends Controller
{
    public function __construct(private readonly TeacherApplicationService $service) {}

    public function store(StoreTeacherApplicationRequest $request): JsonResponse
    {
        $application = $this->service->submit(
            $request->user(),
            $request->validated(),
            $request->file('cv_file')
        );

        return ApiResponse::created(new TeacherApplicationResource($application), 'تم إرسال طلب الانضمام للمراجعة بنجاح.');
    }

    public function myStatus(Request $request): JsonResponse
    {
        $applications = TeacherApplication::query()
            ->where('user_id', $request->user()->id)
            ->with(['grades', 'subjects'])
            ->latest()
            ->get();

        return ApiResponse::success(TeacherApplicationResource::collection($applications));
    }

    public function downloadOwnCv(Request $request, TeacherApplication $application)
    {
        Gate::authorize('viewOwnCv', $application);

        return $this->service->streamPrivateCv($application);
    }
}
