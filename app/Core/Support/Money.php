<?php

namespace App\Core\Support;

use InvalidArgumentException;

final class Money
{
    public static function splitCommission(int $grossPiasters, int $commissionRateBps): array
    {
        if ($grossPiasters < 0) {
            throw new InvalidArgumentException('Gross amount cannot be negative.');
        }

        if ($commissionRateBps < 0 || $commissionRateBps > 10000) {
            throw new InvalidArgumentException('Commission rate in basis points must be between 0 and 10000.');
        }

        $commissionPiasters = intdiv($grossPiasters * $commissionRateBps, 10000);
        $teacherNetPiasters = $grossPiasters - $commissionPiasters;

        return [
            'gross_amount_piasters' => $grossPiasters,
            'commission_rate_bps' => $commissionRateBps,
            'platform_commission_piasters' => $commissionPiasters,
            'teacher_net_piasters' => $teacherNetPiasters,
        ];
    }

    public static function formatEgp(int $piasters): string
    {
        return number_format($piasters / 100, 2, '.', '').' EGP';
    }
}
