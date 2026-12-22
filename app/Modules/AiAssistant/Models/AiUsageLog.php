<?php

namespace App\Modules\AiAssistant\Models;

use Illuminate\Database\Eloquent\Model;

class AiUsageLog extends Model
{
    protected $fillable = [
        'user_id',
        'date_bucket',
        'requests_count',
        'total_tokens',
        'estimated_cost_micros',
    ];

    protected function casts(): array
    {
        return [
            'date_bucket' => 'date',
            'requests_count' => 'integer',
            'total_tokens' => 'integer',
            'estimated_cost_micros' => 'integer',
        ];
    }
}
