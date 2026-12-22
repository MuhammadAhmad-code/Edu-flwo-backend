<?php

namespace App\Modules\TeacherApplications\Services;

use App\Core\Support\AuditLogger;
use App\Models\User;
use App\Modules\TeacherApplications\Models\TeacherApplication;
use App\Modules\Teachers\Models\TeacherProfile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

final class TeacherApplicationService
{
    public function submit(User $user, array $data, ?UploadedFile $cvFile = null): TeacherApplication
    {
        $hasPending = TeacherApplication::query()
            ->where('user_id', $user->id)
            ->whereIn('status', ['pending', 'under_review'])
            ->exists();

        if ($hasPending) {
            throw new ConflictHttpException('لديك طلب انضمام قيد المراجعة بالفعل.');
        }

        $cvPath = null;
        if ($cvFile !== null) {
            $disk = (string) config('eduflow.teacher_cv.disk', 'private');
            $directory = 'teacher-applications/'.Str::uuid()->toString();
            $filename = Str::uuid()->toString().'.pdf';
            $cvPath = $cvFile->storeAs($directory, $filename, $disk);
        }

        return DB::transaction(function () use ($user, $data, $cvPath): TeacherApplication {
            $application = TeacherApplication::query()->create([
                'user_id' => $user->id,
                'full_name' => $data['full_name'],
                'phone' => $data['phone'],
                'email' => $data['email'],
                'bio' => $data['bio'],
                'cv_file_path' => $cvPath,
                'sample_video_url' => $data['sample_video_url'] ?? null,
                'status' => 'pending',
            ]);

            $application->grades()->sync($data['grade_ids']);
            $application->subjects()->sync($data['subject_ids']);

            return $application->load(['grades', 'subjects']);
        });
    }

    public function approve(TeacherApplication $application, User $admin): TeacherApplication
    {
        if ($application->status === 'approved') {
            throw new ConflictHttpException('تمت الموافقة على هذا الطلب مسبقاً.');
        }

        return DB::transaction(function () use ($application, $admin): TeacherApplication {
            $application->loadMissing(['applicant', 'grades', 'subjects']);
            $oldStatus = $application->status;

            $application->forceFill([
                'status' => 'approved',
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
                'rejection_reason' => null,
            ])->save();

            $applicant = $application->applicant;
            $applicant->assignRole('teacher', $admin->id);

            $baseSlug = Str::slug($application->full_name) ?: 'teacher';
            $slug = "{$baseSlug}-{$applicant->id}";

            $teacherProfile = TeacherProfile::query()->updateOrCreate(
                ['user_id' => $applicant->id],
                [
                    'slug' => $slug,
                    'bio' => $application->bio,
                    'status' => 'approved',
                    'is_verified' => true,
                ]
            );

            $teacherProfile->grades()->sync($application->grades->pluck('id')->all());
            $teacherProfile->subjects()->sync($application->subjects->pluck('id')->all());

            AuditLogger::log(
                action: 'teacher_application.approved',
                auditableType: TeacherApplication::class,
                auditableId: $application->id,
                oldValues: ['status' => $oldStatus],
                newValues: ['status' => 'approved', 'teacher_user_id' => $applicant->id],
                actorId: $admin->id,
                actorRole: 'admin',
            );

            return $application->fresh(['grades', 'subjects', 'applicant']);
        });
    }

    public function reject(TeacherApplication $application, User $admin, string $reason): TeacherApplication
    {
        return DB::transaction(function () use ($application, $admin, $reason): TeacherApplication {
            $oldStatus = $application->status;

            $application->forceFill([
                'status' => 'rejected',
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
                'rejection_reason' => $reason,
            ])->save();

            AuditLogger::log(
                action: 'teacher_application.rejected',
                auditableType: TeacherApplication::class,
                auditableId: $application->id,
                oldValues: ['status' => $oldStatus],
                newValues: ['status' => 'rejected', 'rejection_reason' => $reason],
                actorId: $admin->id,
                actorRole: 'admin',
            );

            return $application->fresh(['grades', 'subjects']);
        });
    }

    public function streamPrivateCv(TeacherApplication $application)
    {
        $disk = (string) config('eduflow.teacher_cv.disk', 'private');

        if (! $application->cv_file_path || ! Storage::disk($disk)->exists($application->cv_file_path)) {
            abort(404, 'ملف السيرة الذاتية غير موجود.');
        }

        return Storage::disk($disk)->response($application->cv_file_path, 'cv.pdf', [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="cv.pdf"',
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
