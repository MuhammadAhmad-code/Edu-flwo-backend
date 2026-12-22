<?php

namespace App\Modules\Exams\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class QuestionBankItem extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'teacher_id',
        'grade_id',
        'subject_id',
        'question_text',
        'question_image_path',
        'options_json',
        'correct_option_id',
        'explanation',
        'difficulty',
        'tags_json',
    ];

    protected function casts(): array
    {
        return [
            'options_json' => 'array',
            'tags_json' => 'array',
        ];
    }
}
