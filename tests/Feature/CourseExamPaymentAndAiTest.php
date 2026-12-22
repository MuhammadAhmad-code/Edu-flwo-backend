<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Courses\Models\Course;
use App\Modules\Courses\Models\CourseSection;
use App\Modules\Courses\Models\Enrollment;
use App\Modules\LessonsMedia\Models\Lesson;
use App\Modules\SubjectsGrades\Models\Grade;
use App\Modules\SubjectsGrades\Models\Subject;
use App\Modules\Teachers\Models\TeacherProfile;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CourseExamPaymentAndAiTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_course_ownership_exam_grading_pending_order_and_ai_unconfigured(): void
    {
        $teacher1 = User::factory()->create();
        $teacher1->assignRole('teacher');
        TeacherProfile::query()->create(['user_id' => $teacher1->id, 'slug' => 't-a', 'status' => 'approved', 'is_verified' => true]);

        $teacher2 = User::factory()->create();
        $teacher2->assignRole('teacher');
        TeacherProfile::query()->create(['user_id' => $teacher2->id, 'slug' => 't-b', 'status' => 'approved', 'is_verified' => true]);

        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $student = User::factory()->create();
        $student->assignRole('student');

        $gradeId = Grade::query()->firstOrFail()->id;
        $subjectId = Subject::query()->firstOrFail()->id;

        // Teacher 1 creates course; teacher 2 cannot mutate it
        $courseRes = $this->actingAs($teacher1)->postJson('/api/v1/teacher/courses', [
            'grade_id' => $gradeId,
            'subject_id' => $subjectId,
            'title' => 'فيزياء الصف الأول الثانوي',
            'price_piasters' => 20000,
        ])->assertCreated();

        $courseId = $courseRes->json('data.id');
        $this->actingAs($teacher2)->putJson("/api/v1/teacher/courses/{$courseId}", ['title' => 'تعديل غير مصرح'])->assertForbidden();

        // Admin publishes
        $this->actingAs($admin)->postJson("/api/v1/admin/courses/{$courseId}/approve")->assertOk();

        // Pending order stays pending (never faked as paid)
        $this->actingAs($student)->postJson('/api/v1/orders', ['course_id' => $courseId])
            ->assertCreated()
            ->assertJsonPath('data.order.status', 'pending')
            ->assertJsonPath('data.gateway_configured', false);

        // Unenrolled student cannot access lesson playback token
        $section = CourseSection::query()->create(['course_id' => $courseId, 'title' => 'الوحدة 1', 'sort_order' => 1]);
        $lesson = Lesson::query()->create([
            'section_id' => $section->id,
            'course_id' => $courseId,
            'title' => 'الدرس الأول',
            'lesson_type' => 'video',
            'sort_order' => 1,
        ]);
        $this->actingAs($student)->postJson("/api/v1/lessons/{$lesson->id}/playback-token")->assertForbidden();

        // Enroll student and verify exam engine + AI abstraction
        Enrollment::query()->create([
            'user_id' => $student->id,
            'course_id' => $courseId,
            'source' => 'admin_grant',
            'status' => 'active',
        ]);

        $qRes = $this->actingAs($teacher1)->postJson('/api/v1/teacher/question-bank', [
            'grade_id' => $gradeId,
            'subject_id' => $subjectId,
            'question_text' => 'ما وحدة قياس القوة؟',
            'options_json' => [
                ['id' => 'a', 'text' => 'نيوتن'],
                ['id' => 'b', 'text' => 'جول'],
            ],
            'correct_option_id' => 'a',
            'explanation' => 'القوة تقاس بالنيوتن.',
        ])->assertCreated();

        $examRes = $this->actingAs($teacher1)->postJson('/api/v1/teacher/exams', [
            'course_id' => $courseId,
            'title' => 'اختبار الوحدة 1',
            'duration_minutes' => 15,
            'max_attempts' => 2,
            'pass_percentage' => 50,
            'questions' => [['question_bank_item_id' => $qRes->json('data.id'), 'points' => 5]],
        ])->assertCreated();

        $examId = $examRes->json('data.id');
        $attemptRes = $this->actingAs($student)->postJson("/api/v1/exams/{$examId}/attempts")->assertCreated();
        $attemptId = $attemptRes->json('data.attempt.id');
        $eqId = $attemptRes->json('data.questions.0.exam_question_id');

        $this->actingAs($student)->putJson("/api/v1/exam-attempts/{$attemptId}/answers", [
            'answers' => [['exam_question_id' => $eqId, 'selected_option_id' => 'a']],
        ])->assertOk();

        $this->actingAs($student)->postJson("/api/v1/exam-attempts/{$attemptId}/submit")
            ->assertOk()
            ->assertJsonPath('data.score_obtained', 5)
            ->assertJsonPath('data.passed', true);

        // AI Assistant returns clean 503 pending configuration
        $convId = $this->actingAs($student)->postJson('/api/v1/ai/conversations', ['course_id' => $courseId])
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($student)->postJson("/api/v1/ai/conversations/{$convId}/messages", ['content' => 'اشرح لي هذا الدرس'])
            ->assertStatus(503)
            ->assertJsonPath('error_code', 'AI_PROVIDER_UNCONFIGURED');
    }
}
