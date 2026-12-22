<?php

namespace App\Core\Contracts;

interface VideoProviderInterface
{
    public function driverName(): string;

    /**
     * Generate a short-lived signed playback descriptor for an authorized user.
     *
     * @return array{provider: string, video_id: string, playback_url: string|null, expires_at: string, watermark: array<string, mixed>, status: string}
     */
    public function createSignedPlayback(string $externalVideoId, int $userId, string $watermarkLabel): array;
}
