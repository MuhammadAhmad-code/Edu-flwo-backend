<?php

namespace App\Modules\LessonsMedia\Models;

use App\Modules\Courses\Models\Course;
use App\Modules\Courses\Models\CourseSection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lesson extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'section_id',
        'course_id',
        'title',
        'description',
        'lesson_type',
        'video_provider',
        'video_external_id',
        'duration_seconds',
        'is_free_preview',
        'sort_order',
        'is_published',
        'ai_context_summary',
    ];

    protected function casts(): array
    {
        return [
            'duration_seconds' => 'integer',
            'is_free_preview' => 'boolean',
            'sort_order' => 'integer',
            'is_published' => 'boolean',
        ];
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(CourseSection::class, 'section_id');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(LessonAttachment::class, 'lesson_id');
    }
}
