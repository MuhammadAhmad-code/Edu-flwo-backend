<?php

namespace App\Modules\TeacherApplications\Models;

use App\Models\User;
use App\Modules\SubjectsGrades\Models\Grade;
use App\Modules\SubjectsGrades\Models\Subject;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class TeacherApplication extends Model
{
    protected $fillable = [
        'user_id',
        'full_name',
        'phone',
        'email',
        'bio',
        'cv_file_path',
        'sample_video_url',
        'status',
        'reviewed_by',
        'reviewed_at',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
        ];
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function grades(): BelongsToMany
    {
        return $this->belongsToMany(Grade::class, 'teacher_application_grades', 'teacher_application_id', 'grade_id');
    }

    public function subjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class, 'teacher_application_subjects', 'teacher_application_id', 'subject_id');
    }
}
