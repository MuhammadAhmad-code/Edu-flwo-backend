<?php

namespace Database\Seeders;

use App\Modules\Administration\Models\PlatformSetting;
use Illuminate\Database\Seeder;

class PlatformSettingSeeder extends Seeder
{
    public function run(): void
    {
        /*
         * Unresolved commercial policies remain explicitly null / unconfigured
         * until approved by the platform owner. Do not invent percentages or quotas.
         */
        $defaults = [
            ['key' => 'commission_default_bps', 'value' => null, 'group' => 'commerce'],
            ['key' => 'refund_window_days', 'value' => null, 'group' => 'commerce'],
            ['key' => 'refund_max_watch_percent', 'value' => null, 'group' => 'commerce'],
            ['key' => 'payout_schedule', 'value' => null, 'group' => 'commerce'],
            ['key' => 'payout_minimum_piasters', 'value' => null, 'group' => 'commerce'],
            ['key' => 'course_access_duration_days', 'value' => null, 'group' => 'courses'],
            ['key' => 'course_min_price_piasters', 'value' => null, 'group' => 'courses'],
            ['key' => 'course_max_price_piasters', 'value' => null, 'group' => 'courses'],
            ['key' => 'course_review_policy', 'value' => 'pending_moderation', 'group' => 'courses'],
            ['key' => 'ai_daily_request_limit', 'value' => null, 'group' => 'ai'],
            ['key' => 'ai_daily_token_limit', 'value' => null, 'group' => 'ai'],
            ['key' => 'ai_provider_status', 'value' => 'pending_configuration', 'group' => 'ai'],
            ['key' => 'payment_gateway_status', 'value' => 'pending_configuration', 'group' => 'payments'],
            ['key' => 'video_provider_status', 'value' => 'mock_development_only', 'group' => 'media'],
        ];

        foreach ($defaults as $setting) {
            PlatformSetting::query()->firstOrCreate(
                ['key' => $setting['key']],
                ['value' => $setting['value'], 'group' => $setting['group'], 'updated_at' => now()]
            );
        }
    }
}
