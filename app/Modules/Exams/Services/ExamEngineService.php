<?php

namespace App\Modules\Exams\Services;

use App\Models\User;
use App\Modules\Exams\Models\Exam;
use App\Modules\Exams\Models\ExamAnswer;
use App\Modules\Exams\Models\ExamAttempt;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class ExamEngineService
{
    public function startOrResumeAttempt(Exam $exam, User $student): ExamAttempt
    {
        if (! $exam->is_published) {
            throw new UnprocessableEntityHttpException('الامتحان غير متاح حالياً.');
        }

        $existingInProgress = ExamAttempt::query()
            ->where('exam_id', $exam->id)
            ->where('user_id', $student->id)
            ->where('status', 'in_progress')
            ->first();

        if ($existingInProgress) {
            return $existingInProgress;
        }

        $attemptsCount = ExamAttempt::query()
            ->where('exam_id', $exam->id)
            ->where('user_id', $student->id)
            ->count();

        if ($attemptsCount >= $exam->max_attempts) {
            throw new ConflictHttpException('لقد استنفدت الحد الأقصى لمحاولات هذا الامتحان.');
        }

        $questions = $exam->questions()->with('bankItem')->get();
        if ($questions->isEmpty()) {
            throw new UnprocessableEntityHttpException('لا توجد أسئلة مضافة لهذا الامتحان.');
        }

        $order = $questions->pluck('id')->all();
        if ($exam->shuffle_questions) {
            shuffle($order);
        }

        return ExamAttempt::query()->create([
            'exam_id' => $exam->id,
            'user_id' => $student->id,
            'attempt_number' => $attemptsCount + 1,
            'question_order_json' => $order,
            'status' => 'in_progress',
            'started_at' => now(),
            'max_score' => (int) $questions->sum('points'),
        ]);
    }

    public function saveAnswers(ExamAttempt $attempt, array $answers): void
    {
        if ($attempt->status !== 'in_progress') {
            throw new ConflictHttpException('تم تسليم هذه المحاولة بالفعل.');
        }

        DB::transaction(function () use ($attempt, $answers): void {
            foreach ($answers as $row) {
                ExamAnswer::query()->updateOrCreate(
                    [
                        'attempt_id' => $attempt->id,
                        'exam_question_id' => $row['exam_question_id'],
                    ],
                    [
                        'selected_option_id' => $row['selected_option_id'],
                    ]
                );
            }
        });
    }

    public function submitAndGrade(ExamAttempt $attempt): ExamAttempt
    {
        if ($attempt->status !== 'in_progress') {
            return $attempt->load(['answers', 'exam']);
        }

        return DB::transaction(function () use ($attempt): ExamAttempt {
            $exam = $attempt->exam()->with('questions.bankItem')->firstOrFail();
            $answersByQuestion = $attempt->answers()->get()->keyBy('exam_question_id');

            $scoreObtained = 0;
            $maxScore = 0;

            foreach ($exam->questions as $examQuestion) {
                $maxScore += $examQuestion->points;
                $bankItem = $examQuestion->bankItem;
                $answer = $answersByQuestion->get($examQuestion->id);

                $isCorrect = $answer !== null
                    && $bankItem !== null
                    && $answer->selected_option_id === $bankItem->correct_option_id;

                $pointsAwarded = $isCorrect ? $examQuestion->points : 0;
                $scoreObtained += $pointsAwarded;

                ExamAnswer::query()->updateOrCreate(
                    [
                        'attempt_id' => $attempt->id,
                        'exam_question_id' => $examQuestion->id,
                    ],
                    [
                        'selected_option_id' => $answer?->selected_option_id,
                        'is_correct' => $isCorrect,
                        'points_awarded' => $pointsAwarded,
                    ]
                );
            }

            $percentage = $maxScore > 0 ? round(($scoreObtained / $maxScore) * 100, 2) : 0.0;
            $passed = $percentage >= $exam->pass_percentage;

            $attempt->forceFill([
                'status' => 'submitted',
                'submitted_at' => now(),
                'score_obtained' => $scoreObtained,
                'max_score' => $maxScore,
                'percentage' => $percentage,
                'passed' => $passed,
            ])->save();

            return $attempt->fresh(['answers', 'exam']);
        });
    }
}
