<?php

namespace App\Modules\LessonsMedia\Services;

use App\Core\Contracts\VideoProviderInterface;
use Illuminate\Support\Facades\URL;

final class MockVideoProvider implements VideoProviderInterface
{
    public function driverName(): string
    {
        return 'mock';
    }

    public function createSignedPlayback(string $externalVideoId, int $userId, string $watermarkLabel): array
    {
        $expiresAt = now()->addMinutes(5);

        // Development-only placeholder descriptor; real video provider requires explicit approval.
        $signedDemoToken = URL::temporarySignedRoute(
            'api.v1.health',
            $expiresAt,
            ['uid' => $userId, 'vid' => $externalVideoId]
        );

        return [
            'provider' => 'mock',
            'video_id' => $externalVideoId,
            'playback_url' => $signedDemoToken,
            'expires_at' => $expiresAt->toIso8601String(),
            'watermark' => [
                'label' => $watermarkLabel,
                'user_id' => $userId,
                'timestamp' => now()->toIso8601String(),
            ],
            'status' => 'mock_development_only',
        ];
    }
}
