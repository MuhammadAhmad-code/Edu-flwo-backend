<?php

namespace App\Modules\Exams\Http\Controllers;

use App\Core\Support\ApiResponse;
use App\Http\Controllers\Controller;
use App\Modules\Courses\Models\Course;
use App\Modules\Exams\Models\Exam;
use App\Modules\Exams\Models\ExamAttempt;
use App\Modules\Exams\Models\ExamQuestion;
use App\Modules\Exams\Models\QuestionBankItem;
use App\Modules\Exams\Services\ExamEngineService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ExamController extends Controller
{
    public function __construct(private readonly ExamEngineService $engine) {}

    public function courseExams(Course $course): JsonResponse
    {
        Gate::authorize('accessContent', $course);

        $exams = Exam::query()
            ->where('course_id', $course->id)
            ->where('is_published', true)
            ->withCount('questions')
            ->get();

        return ApiResponse::success($exams);
    }

    public function startAttempt(Request $request, Exam $exam): JsonResponse
    {
        Gate::authorize('accessContent', $exam->course);

        $attempt = $this->engine->startOrResumeAttempt($exam, $request->user());
        $exam->load('questions.bankItem');

        $questionsMap = $exam->questions->keyBy('id');
        $orderedQuestions = collect($attempt->question_order_json ?? [])
            ->map(function (int $eqId) use ($questionsMap, $exam) {
                $eq = $questionsMap->get($eqId);
                if (! $eq || ! $eq->bankItem) {
                    return null;
                }
                $options = $eq->bankItem->options_json;
                if ($exam->shuffle_options && is_array($options)) {
                    shuffle($options);
                }

                return [
                    'exam_question_id' => $eq->id,
                    'points' => $eq->points,
                    'question_text' => $eq->bankItem->question_text,
                    'options' => $options,
                ];
            })
            ->filter()
            ->values();

        return ApiResponse::created([
            'attempt' => $attempt,
            'exam' => [
                'id' => $exam->id,
                'title' => $exam->title,
                'duration_minutes' => $exam->duration_minutes,
            ],
            'questions' => $orderedQuestions,
        ], 'تم بدء الامتحان.');
    }

    public function saveAnswers(Request $request, ExamAttempt $attempt): JsonResponse
    {
        if ($attempt->user_id !== $request->user()->id) {
            return ApiResponse::error('Forbidden.', 403, 'FORBIDDEN');
        }

        $validated = $request->validate([
            'answers' => ['required', 'array', 'min:1'],
            'answers.*.exam_question_id' => ['required', 'integer', 'exists:exam_questions,id'],
            'answers.*.selected_option_id' => ['nullable', 'string', 'max:40'],
        ]);

        $this->engine->saveAnswers($attempt, $validated['answers']);

        return ApiResponse::success(null, 'تم حفظ الإجابات.');
    }

    public function submit(Request $request, ExamAttempt $attempt): JsonResponse
    {
        if ($attempt->user_id !== $request->user()->id) {
            return ApiResponse::error('Forbidden.', 403, 'FORBIDDEN');
        }

        $graded = $this->engine->submitAndGrade($attempt);

        return ApiResponse::success($this->formatResult($graded), 'تم تسليم وتصحيح الامتحان.');
    }

    public function result(Request $request, ExamAttempt $attempt): JsonResponse
    {
        if ($attempt->user_id !== $request->user()->id && ! $request->user()->hasRole('admin')) {
            return ApiResponse::error('Forbidden.', 403, 'FORBIDDEN');
        }

        return ApiResponse::success($this->formatResult($attempt->load(['answers', 'exam.questions.bankItem'])));
    }

    public function studentHistory(Request $request): JsonResponse
    {
        $attempts = ExamAttempt::query()
            ->where('user_id', $request->user()->id)
            ->with('exam:id,title,course_id')
            ->latest()
            ->paginate(20);

        return ApiResponse::paginated($attempts);
    }

    // Teacher endpoints
    public function teacherQuestionBank(Request $request): JsonResponse
    {
        $items = QuestionBankItem::query()
            ->where('teacher_id', $request->user()->id)
            ->latest()
            ->paginate(20);

        return ApiResponse::paginated($items);
    }

    public function storeQuestionBank(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'grade_id' => ['required', 'integer', 'exists:grades,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'question_text' => ['required', 'string', 'min:5'],
            'options_json' => ['required', 'array', 'min:2', 'max:6'],
            'options_json.*.id' => ['required', 'string', 'max:40'],
            'options_json.*.text' => ['required', 'string', 'max:500'],
            'correct_option_id' => ['required', 'string', 'max:40'],
            'explanation' => ['nullable', 'string', 'max:3000'],
            'difficulty' => ['nullable', 'in:easy,medium,hard'],
            'tags_json' => ['nullable', 'array'],
        ]);

        $item = QuestionBankItem::query()->create([
            'teacher_id' => $request->user()->id,
            'grade_id' => $validated['grade_id'],
            'subject_id' => $validated['subject_id'],
            'question_text' => $validated['question_text'],
            'options_json' => $validated['options_json'],
            'correct_option_id' => $validated['correct_option_id'],
            'explanation' => $validated['explanation'] ?? null,
            'difficulty' => $validated['difficulty'] ?? 'medium',
            'tags_json' => $validated['tags_json'] ?? [],
        ]);

        return ApiResponse::created($item, 'تمت إضافة السؤال إلى بنك الأسئلة.');
    }

    public function storeExam(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'title' => ['required', 'string', 'min:3', 'max:200'],
            'instructions' => ['nullable', 'string', 'max:2000'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:360'],
            'max_attempts' => ['required', 'integer', 'min:1', 'max:20'],
            'pass_percentage' => ['required', 'integer', 'min:1', 'max:100'],
            'shuffle_questions' => ['nullable', 'boolean'],
            'shuffle_options' => ['nullable', 'boolean'],
            'show_answers_policy' => ['nullable', 'in:never,after_submit,after_close'],
            'is_published' => ['nullable', 'boolean'],
            'questions' => ['required', 'array', 'min:1'],
            'questions.*.question_bank_item_id' => ['required', 'integer', 'exists:question_bank_items,id'],
            'questions.*.points' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $course = Course::query()->findOrFail($validated['course_id']);
        Gate::authorize('manage', $course);

        $exam = Exam::query()->create([
            'course_id' => $course->id,
            'teacher_id' => $request->user()->id,
            'title' => $validated['title'],
            'instructions' => $validated['instructions'] ?? null,
            'duration_minutes' => $validated['duration_minutes'],
            'max_attempts' => $validated['max_attempts'],
            'pass_percentage' => $validated['pass_percentage'],
            'shuffle_questions' => (bool) ($validated['shuffle_questions'] ?? true),
            'shuffle_options' => (bool) ($validated['shuffle_options'] ?? true),
            'show_answers_policy' => $validated['show_answers_policy'] ?? 'after_submit',
            'is_published' => (bool) ($validated['is_published'] ?? true),
        ]);

        foreach ($validated['questions'] as $index => $q) {
            ExamQuestion::query()->create([
                'exam_id' => $exam->id,
                'question_bank_item_id' => $q['question_bank_item_id'],
                'points' => $q['points'] ?? 1,
                'sort_order' => $index + 1,
            ]);
        }

        return ApiResponse::created($exam->load('questions'), 'تم إنشاء الامتحان بنجاح.');
    }

    private function formatResult(ExamAttempt $attempt): array
    {
        $exam = $attempt->exam;
        $showAnswers = $exam && $exam->show_answers_policy === 'after_submit' && $attempt->status === 'submitted';

        return [
            'attempt_id' => $attempt->id,
            'exam_id' => $attempt->exam_id,
            'status' => $attempt->status,
            'score_obtained' => $attempt->score_obtained,
            'max_score' => $attempt->max_score,
            'percentage' => $attempt->percentage,
            'passed' => $attempt->passed,
            'submitted_at' => $attempt->submitted_at?->toIso8601String(),
            'breakdown' => $showAnswers ? $attempt->answers->map(function ($a) use ($exam) {
                $eq = $exam->questions->firstWhere('id', $a->exam_question_id);

                return [
                    'exam_question_id' => $a->exam_question_id,
                    'selected_option_id' => $a->selected_option_id,
                    'is_correct' => $a->is_correct,
                    'points_awarded' => $a->points_awarded,
                    'correct_option_id' => $eq?->bankItem?->correct_option_id,
                    'explanation' => $eq?->bankItem?->explanation,
                ];
            }) : [],
        ];
    }
}
