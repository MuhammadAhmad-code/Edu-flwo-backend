<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AuthAndRbacTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_student_registration_assigns_only_student_role_and_supports_sanctum_me(): void
    {
        $gradeId = \App\Modules\SubjectsGrades\Models\Grade::query()->firstOrFail()->id;

        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'أحمد محمد',
            'email' => 'ahmed@example.com',
            'password' => 'SecretPass123',
            'password_confirmation' => 'SecretPass123',
            'grade_id' => $gradeId,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.roles.0', 'student');

        $this->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'ahmed@example.com');
    }

    public function test_mobile_token_and_admin_authorization_enforcement(): void
    {
        $student = User::factory()->create(['email' => 's@example.com', 'password' => 'SecretPass123']);
        $student->assignRole('student');

        $tokenRes = $this->postJson('/api/v1/auth/mobile/token', [
            'identifier' => 's@example.com',
            'password' => 'SecretPass123',
            'device_name' => 'Expo-Android',
        ])->assertOk();

        $token = $tokenRes->json('data.token');
        $this->assertNotEmpty($token);

        // Student blocked from admin endpoints
        $this->withToken($token)
            ->getJson('/api/v1/admin/analytics/overview')
            ->assertForbidden();

        // Admin allowed
        $admin = User::factory()->create(['email' => 'admin@example.com']);
        $admin->assignRole('admin');
        $this->actingAs($admin)
            ->getJson('/api/v1/admin/analytics/overview')
            ->assertOk()
            ->assertJsonPath('data.total_students', 1);
    }
}
