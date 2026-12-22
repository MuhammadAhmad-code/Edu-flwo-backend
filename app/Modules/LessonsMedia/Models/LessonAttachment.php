<?php

namespace App\Modules\LessonsMedia\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LessonAttachment extends Model
{
    protected $fillable = [
        'lesson_id',
        'title',
        'file_path',
        'mime_type',
        'file_size_bytes',
        'is_downloadable',
    ];

    protected function casts(): array
    {
        return [
            'file_size_bytes' => 'integer',
            'is_downloadable' => 'boolean',
        ];
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class, 'lesson_id');
    }
}
