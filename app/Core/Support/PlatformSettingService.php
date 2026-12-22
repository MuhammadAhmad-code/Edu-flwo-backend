<?php

namespace App\Core\Support;

use App\Modules\Administration\Models\PlatformSetting;
use Illuminate\Support\Facades\Auth;

final class PlatformSettingService
{
    public function get(string $key, mixed $default = null): mixed
    {
        $setting = PlatformSetting::query()->find($key);

        if ($setting === null) {
            return $default;
        }

        return $setting->value ?? $default;
    }

    public function set(string $key, mixed $value, string $group = 'general', ?int $actorId = null): PlatformSetting
    {
        return PlatformSetting::query()->updateOrCreate(
            ['key' => $key],
            [
                'value' => $value,
                'group' => $group,
                'updated_by' => $actorId ?? Auth::id(),
                'updated_at' => now(),
            ]
        );
    }

    public function allGrouped(): array
    {
        return PlatformSetting::query()
            ->orderBy('group')
            ->orderBy('key')
            ->get()
            ->groupBy('group')
            ->map(fn ($items) => $items->mapWithKeys(fn (PlatformSetting $s) => [$s->key => $s->value]))
            ->toArray();
    }
}
