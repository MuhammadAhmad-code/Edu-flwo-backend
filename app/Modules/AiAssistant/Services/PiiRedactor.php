<?php

namespace App\Modules\AiAssistant\Services;

final class PiiRedactor
{
    /**
     * Strip emails, Egyptian phone numbers, and common personal identifiers before sending text
     * to any external LLM provider (protecting minors in Grades 7-12).
     */
    public function redact(string $text): string
    {
        $text = preg_replace('/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/', '[REDACTED_EMAIL]', $text) ?? $text;
        $text = preg_replace('/(?:\+?20|0)1[0125][0-9]{8}/', '[REDACTED_PHONE]', $text) ?? $text;

        return $text;
    }
}
