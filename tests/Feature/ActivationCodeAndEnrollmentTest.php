<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\ActivationCodes\Models\ActivationCode;
use App\Modules\ActivationCodes\Services\ActivationCodeService;
use App\Modules\Courses\Models\Course;
use App\Modules\Courses\Models\Enrollment;
use App\Modules\SubjectsGrades\Models\Grade;
use App\Modules\SubjectsGrades\Models\Subject;
use App\Modules\Teachers\Models\TeacherProfile;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ActivationCodeAndEnrollmentTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_duplicate_active_enrollment_rejects_409_without_consuming_new_code(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $teacher = User::factory()->create();
        $teacher->assignRole('teacher');
        TeacherProfile::query()->create(['user_id' => $teacher->id, 'slug' => 't-1', 'status' => 'approved', 'is_verified' => true]);

        $course = Course::query()->create([
            'teacher_id' => $teacher->id,
            'grade_id' => Grade::query()->firstOrFail()->id,
            'subject_id' => Subject::query()->firstOrFail()->id,
            'title' => 'كورس الجبر المتقدم',
            'slug' => 'algebra-1',
            'price_piasters' => 15000,
            'status' => 'published',
        ]);

        $student = User::factory()->create();
        $student->assignRole('student');

        $service = app(ActivationCodeService::class);
        $codes = $service->generateBatch($course, $admin, 2, 1, 'Batch-1');

        // First redemption succeeds
        $this->actingAs($student)
            ->postJson('/api/v1/activation-codes/redeem', ['code' => $codes[0]['code']])
            ->assertCreated();

        // Second code redemption while active enrollment exists -> 409, code NOT consumed
        $this->actingAs($student)
            ->postJson('/api/v1/activation-codes/redeem', ['code' => $codes[1]['code']])
            ->assertStatus(409)
            ->assertJsonPath('error_code', 'ALREADY_ENROLLED_ACTIVE');

        $secondCode = ActivationCode::query()->findOrFail($codes[1]['id']);
        $this->assertSame(0, $secondCode->used_count);

        // Expire first enrollment -> student CAN repurchase/redeem second code cleanly
        Enrollment::query()->where('user_id', $student->id)->update(['status' => 'expired']);

        $this->actingAs($student)
            ->postJson('/api/v1/activation-codes/redeem', ['code' => $codes[1]['code']])
            ->assertCreated();

        $this->assertSame(1, $secondCode->fresh()->used_count);
    }
}
