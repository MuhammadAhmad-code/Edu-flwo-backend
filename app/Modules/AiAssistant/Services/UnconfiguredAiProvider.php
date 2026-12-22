<?php

namespace App\Modules\AiAssistant\Services;

use App\Core\Contracts\AiProviderInterface;
use RuntimeException;

final class UnconfiguredAiProvider implements AiProviderInterface
{
    public function driverName(): string
    {
        return 'unconfigured';
    }

    public function isConfigured(): bool
    {
        return false;
    }

    public function generateReply(array $messages, string $curriculumContext): array
    {
        throw new RuntimeException('AI provider is pending configuration and commercial quota approval.');
    }
}
