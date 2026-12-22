<?php

namespace App\Modules\LessonsMedia\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LessonProgress extends Model
{
    protected $table = 'lesson_progress';

    protected $fillable = [
        'user_id',
        'lesson_id',
        'course_id',
        'watched_seconds',
        'last_position_seconds',
        'is_completed',
        'completed_at',
        'last_accessed_at',
    ];

    protected function casts(): array
    {
        return [
            'watched_seconds' => 'integer',
            'last_position_seconds' => 'integer',
            'is_completed' => 'boolean',
            'completed_at' => 'datetime',
            'last_accessed_at' => 'datetime',
        ];
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class, 'lesson_id');
    }
}
