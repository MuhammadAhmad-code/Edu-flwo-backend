<?php

namespace App\Modules\Payments\Models;

use Illuminate\Database\Eloquent\Model;

class TeacherEarning extends Model
{
    protected $fillable = [
        'teacher_id',
        'enrollment_id',
        'order_id',
        'gross_amount_piasters',
        'commission_rate_bps',
        'platform_commission_piasters',
        'teacher_net_piasters',
        'status',
        'payout_id',
    ];

    protected function casts(): array
    {
        return [
            'gross_amount_piasters' => 'integer',
            'commission_rate_bps' => 'integer',
            'platform_commission_piasters' => 'integer',
            'teacher_net_piasters' => 'integer',
        ];
    }
}
