<?php

namespace App\Modules\ActivationCodes\Http\Controllers;

use App\Core\Support\ApiResponse;
use App\Http\Controllers\Controller;
use App\Modules\ActivationCodes\Models\ActivationCode;
use App\Modules\ActivationCodes\Services\ActivationCodeService;
use App\Modules\Courses\Models\Course;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class ActivationCodeController extends Controller
{
    public function __construct(private readonly ActivationCodeService $service) {}

    public function redeem(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'min:6', 'max:64'],
        ]);

        try {
            $enrollment = $this->service->redeem(
                $request->user(),
                $validated['code'],
                $request->ip()
            );

            return ApiResponse::created(
                $enrollment->load('course:id,title,slug'),
                'تم تفعيل الكورس بنجاح.'
            );
        } catch (ConflictHttpException $e) {
            return ApiResponse::error($e->getMessage(), 409, 'ALREADY_ENROLLED_ACTIVE');
        }
    }

    public function adminIndex(Request $request): JsonResponse
    {
        $codes = ActivationCode::query()
            ->with(['course:id,title', 'creator:id,name'])
            ->latest()
            ->paginate(20);

        $items = collect($codes->items())->map(fn (ActivationCode $c) => [
            'id' => $c->id,
            'masked_code' => "{$c->code_prefix}-****-{$c->code_last4}",
            'pepper_version' => $c->pepper_version,
            'batch_name' => $c->batch_name,
            'course' => $c->course,
            'max_uses' => $c->max_uses,
            'used_count' => $c->used_count,
            'expires_at' => $c->expires_at?->toIso8601String(),
            'is_active' => $c->is_active,
            'created_at' => $c->created_at?->toIso8601String(),
        ]);

        return ApiResponse::paginated($codes, $items);
    }

    public function adminGenerate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100'],
            'max_uses' => ['nullable', 'integer', 'min:1', 'max:500'],
            'batch_name' => ['nullable', 'string', 'max:120'],
            'expires_at' => ['nullable', 'date', 'after:now'],
        ]);

        $course = Course::query()->findOrFail($validated['course_id']);
        $codes = $this->service->generateBatch(
            course: $course,
            admin: $request->user(),
            quantity: (int) $validated['quantity'],
            maxUses: (int) ($validated['max_uses'] ?? 1),
            batchName: $validated['batch_name'] ?? null,
            expiresAt: isset($validated['expires_at']) ? now()->parse($validated['expires_at']) : null,
        );

        return ApiResponse::created([
            'warning' => 'يتم عرض أكواد التفعيل لمرة واحدة فقط ولا يتم حفظها كنص صريح في قاعدة البيانات.',
            'codes' => $codes,
        ], 'تم إنشاء أكواد التفعيل بنجاح.');
    }

    public function adminToggle(ActivationCode $activationCode): JsonResponse
    {
        $activationCode->forceFill(['is_active' => ! $activationCode->is_active])->save();

        return ApiResponse::success([
            'id' => $activationCode->id,
            'is_active' => $activationCode->is_active,
        ], 'تم تحديث حالة الكود.');
    }
}
