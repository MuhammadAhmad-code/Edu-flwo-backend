<?php

namespace App\Core\Contracts;

interface AiProviderInterface
{
    public function driverName(): string;

    public function isConfigured(): bool;

    /**
     * Generate an educational assistant reply grounded on approved lesson context.
     *
     * @param  array<int, array{role: string, content: string}>  $messages
     * @return array{content: string, model: string, input_tokens: int, output_tokens: int, estimated_cost_micros: int}
     */
    public function generateReply(array $messages, string $curriculumContext): array;
}
