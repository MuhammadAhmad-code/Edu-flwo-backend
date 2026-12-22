<?php

namespace App\Modules\Exams\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamAttempt extends Model
{
    protected $fillable = [
        'exam_id',
        'user_id',
        'attempt_number',
        'question_order_json',
        'status',
        'started_at',
        'submitted_at',
        'score_obtained',
        'max_score',
        'percentage',
        'passed',
    ];

    protected function casts(): array
    {
        return [
            'attempt_number' => 'integer',
            'question_order_json' => 'array',
            'started_at' => 'datetime',
            'submitted_at' => 'datetime',
            'score_obtained' => 'integer',
            'max_score' => 'integer',
            'percentage' => 'float',
            'passed' => 'boolean',
        ];
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class, 'exam_id');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(ExamAnswer::class, 'attempt_id');
    }
}
