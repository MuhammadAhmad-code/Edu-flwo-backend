<?php

namespace App\Modules\ActivationCodes\Services;

use App\Core\Support\AuditLogger;
use App\Models\User;
use App\Modules\ActivationCodes\Models\ActivationCode;
use App\Modules\ActivationCodes\Models\ActivationCodeRedemption;
use App\Modules\Courses\Models\Course;
use App\Modules\Courses\Models\Enrollment;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class ActivationCodeService
{
    public function __construct(private readonly ActivationCodePepperService $pepperService) {}

    /**
     * Generate a batch of activation codes. Plaintext codes are returned ONCE to the authorized
     * admin at generation time and are NEVER persisted in plaintext in the database or audit logs.
     *
     * @return array<int, array{id: int, code: string, masked: string, pepper_version: int}>
     */
    public function generateBatch(
        Course $course,
        User $admin,
        int $quantity,
        int $maxUses = 1,
        ?string $batchName = null,
        ?\DateTimeInterface $expiresAt = null,
    ): array {
        $version = $this->pepperService->activeVersion();
        $created = [];

        DB::transaction(function () use ($course, $admin, $quantity, $maxUses, $batchName, $expiresAt, $version, &$created): void {
            for ($i = 0; $i < $quantity; $i++) {
                $raw = $this->generateReadableCode();
                $normalized = $this->pepperService->normalizeCode($raw);

                $model = ActivationCode::query()->create([
                    'pepper_version' => $version,
                    'code_hash' => $this->pepperService->hashForVersion($normalized, $version),
                    'code_prefix' => substr($normalized, 0, 4),
                    'code_last4' => substr($normalized, -4),
                    'batch_name' => $batchName,
                    'course_id' => $course->id,
                    'max_uses' => $maxUses,
                    'used_count' => 0,
                    'expires_at' => $expiresAt,
                    'is_active' => true,
                    'created_by' => $admin->id,
                ]);

                $created[] = [
                    'id' => $model->id,
                    'code' => $raw,
                    'masked' => "{$model->code_prefix}-****-{$model->code_last4}",
                    'pepper_version' => $version,
                ];
            }

            AuditLogger::log(
                action: 'activation_codes.batch_generated',
                auditableType: Course::class,
                auditableId: $course->id,
                newValues: [
                    'quantity' => $quantity,
                    'max_uses' => $maxUses,
                    'batch_name' => $batchName,
                    'pepper_version' => $version,
                ],
                actorId: $admin->id,
                actorRole: 'admin',
            );
        });

        return $created;
    }

    public function redeem(User $student, string $rawCode, ?string $ipAddress = null): Enrollment
    {
        $candidates = $this->pepperService->candidateHashes($rawCode);

        return DB::transaction(function () use ($student, $candidates, $ipAddress): Enrollment {
            $code = ActivationCode::query()
                ->where(function ($query) use ($candidates): void {
                    foreach ($candidates as $version => $hash) {
                        $query->orWhere(function ($q) use ($version, $hash): void {
                            $q->where('pepper_version', $version)->where('code_hash', $hash);
                        });
                    }
                })
                ->lockForUpdate()
                ->first();

            if (! $code) {
                throw new UnprocessableEntityHttpException('كود التفعيل غير صحيح.');
            }

            if (! $code->is_active) {
                throw new UnprocessableEntityHttpException('كود التفعيل غير مفعل حالياً.');
            }

            if ($code->expires_at !== null && $code->expires_at->isPast()) {
                throw new UnprocessableEntityHttpException('انتهت صلاحية كود التفعيل.');
            }

            if ($code->used_count >= $code->max_uses) {
                throw new UnprocessableEntityHttpException('تم استنفاد الحد الأقصى لاستخدام هذا الكود.');
            }

            $alreadyRedeemedSameCode = ActivationCodeRedemption::query()
                ->where('activation_code_id', $code->id)
                ->where('user_id', $student->id)
                ->exists();

            if ($alreadyRedeemedSameCode) {
                throw new ConflictHttpException('لقد قمت باستخدام هذا الكود مسبقاً.');
            }

            // CRITICAL BUSINESS RULE: Reject if student already has an active enrollment for the same course
            // WITHOUT consuming the activation code or incrementing used_count.
            $hasActiveEnrollment = Enrollment::query()
                ->where('user_id', $student->id)
                ->where('course_id', $code->course_id)
                ->where('status', 'active')
                ->where(function ($q): void {
                    $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
                })
                ->lockForUpdate()
                ->exists();

            if ($hasActiveEnrollment) {
                throw new ConflictHttpException('أنت مشترك بالفعل في هذا الكورس، ولم يتم استهلاك كود التفعيل.');
            }

            $redemption = ActivationCodeRedemption::query()->create([
                'activation_code_id' => $code->id,
                'user_id' => $student->id,
                'course_id' => $code->course_id,
                'redeemed_at' => now(),
                'ip_address' => $ipAddress,
            ]);

            $code->increment('used_count');

            $course = $code->course;
            $expiresAt = $course?->access_duration_days !== null
                ? now()->addDays($course->access_duration_days)
                : null;

            return Enrollment::query()->create([
                'user_id' => $student->id,
                'course_id' => $code->course_id,
                'source' => 'activation_code',
                'activation_code_redemption_id' => $redemption->id,
                'status' => 'active',
                'granted_at' => now(),
                'expires_at' => $expiresAt,
            ]);
        });
    }

    public function activeCountForPepperVersion(int $version): int
    {
        return ActivationCode::query()
            ->where('pepper_version', $version)
            ->where('is_active', true)
            ->whereColumn('used_count', '<', 'max_uses')
            ->where(function ($q): void {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->count();
    }

    private function generateReadableCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $chars = '';
        for ($i = 0; $i < 12; $i++) {
            $chars .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return sprintf('EDF-%s-%s-%s', substr($chars, 0, 4), substr($chars, 4, 4), substr($chars, 8, 4));
    }
}
