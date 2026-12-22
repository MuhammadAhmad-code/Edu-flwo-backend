<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Administration\Models\AuditLog;
use App\Modules\SubjectsGrades\Models\Grade;
use App\Modules\SubjectsGrades\Models\Subject;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TeacherApplicationCvSecurityTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_fake_pdf_is_rejected_by_magic_byte_validation(): void
    {
        Storage::fake('private');
        $user = User::factory()->create();
        $user->assignRole('student');

        $fakePdf = UploadedFile::fake()->createWithContent('malicious.pdf', 'MZ_NOT_A_REAL_PDF');

        $this->actingAs($user)
            ->postJson('/api/v1/teacher-applications', [
                'full_name' => 'أستاذ تجربة',
                'phone' => '01012345678',
                'email' => 't@example.com',
                'bio' => 'خبرة عشر سنوات في تدريس الفيزياء للمرحلة الثانوية.',
                'grade_ids' => [Grade::query()->firstOrFail()->id],
                'subject_ids' => [Subject::query()->firstOrFail()->id],
                'cv_file' => $fakePdf,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['cv_file']);
    }

    public function test_private_cv_access_and_admin_approval_workflow(): void
    {
        Storage::fake('private');
        $applicant = User::factory()->create();
        $applicant->assignRole('student');
        $otherUser = User::factory()->create();
        $otherUser->assignRole('student');
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $validPdf = UploadedFile::fake()->createWithContent('cv.pdf', "%PDF-1.4\n%Valid PDF body");

        $createRes = $this->actingAs($applicant)->postJson('/api/v1/teacher-applications', [
            'full_name' => 'أستاذ محمود',
            'phone' => '01098765432',
            'email' => 'mahmoud@example.com',
            'bio' => 'مدرس أول لغة عربية للمرحلتين الإعدادية والثانوية بخبرة 12 عاماً.',
            'grade_ids' => [Grade::query()->firstOrFail()->id],
            'subject_ids' => [Subject::query()->firstOrFail()->id],
            'cv_file' => $validPdf,
        ])->assertCreated();

        $appId = $createRes->json('data.id');

        // Another user cannot view owner CV or admin CV
        $this->actingAs($otherUser)->get("/api/v1/teacher-applications/{$appId}/cv")->assertForbidden();
        $this->actingAs($otherUser)->get("/api/v1/admin/teacher-applications/{$appId}/cv")->assertForbidden();

        // Owner can view own CV
        $this->actingAs($applicant)->get("/api/v1/teacher-applications/{$appId}/cv")->assertOk();

        // Admin can view CV and audit log is recorded
        $this->actingAs($admin)->get("/api/v1/admin/teacher-applications/{$appId}/cv")->assertOk();
        $this->assertTrue(AuditLog::query()->where('action', 'teacher_application.cv_viewed')->exists());

        // Admin approval grants teacher role and creates approved TeacherProfile
        $this->actingAs($admin)->postJson("/api/v1/admin/teacher-applications/{$appId}/approve")->assertOk();
        $this->assertTrue($applicant->fresh()->hasRole('teacher'));
        $this->assertSame('approved', $applicant->fresh()->teacherProfile->status);
    }
}
