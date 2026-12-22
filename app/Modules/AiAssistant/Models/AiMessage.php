<?php

namespace App\Modules\AiAssistant\Models;

use Illuminate\Database\Eloquent\Model;

class AiMessage extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'conversation_id',
        'role',
        'content',
        'grounding_sources_json',
        'input_tokens',
        'output_tokens',
        'model_name',
        'provider_name',
        'estimated_cost_micros',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'grounding_sources_json' => 'array',
            'input_tokens' => 'integer',
            'output_tokens' => 'integer',
            'estimated_cost_micros' => 'integer',
            'created_at' => 'datetime',
        ];
    }
}
