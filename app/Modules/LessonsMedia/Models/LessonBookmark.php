<?php

namespace App\Modules\LessonsMedia\Models;

use Illuminate\Database\Eloquent\Model;

class LessonBookmark extends Model
{
    protected $fillable = [
        'user_id',
        'lesson_id',
        'timestamp_seconds',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'timestamp_seconds' => 'integer',
        ];
    }
}
