<?php

namespace App\Modules\ActivationCodes\Models;

use App\Models\User;
use App\Modules\Courses\Models\Course;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivationCodeRedemption extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'activation_code_id',
        'user_id',
        'course_id',
        'redeemed_at',
        'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'redeemed_at' => 'datetime',
        ];
    }

    public function activationCode(): BelongsTo
    {
        return $this->belongsTo(ActivationCode::class, 'activation_code_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id');
    }
}
