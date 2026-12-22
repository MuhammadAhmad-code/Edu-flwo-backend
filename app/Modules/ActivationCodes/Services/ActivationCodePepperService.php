<?php

namespace App\Modules\ActivationCodes\Services;

use RuntimeException;

final class ActivationCodePepperService
{
    public function activeVersion(): int
    {
        return (int) config('eduflow.activation_codes.active_pepper_version', 1);
    }

    public function normalizeCode(string $rawCode): string
    {
        return strtoupper(preg_replace('/[\s-]+/', '', trim($rawCode)) ?? '');
    }

    public function hashForVersion(string $rawCode, ?int $version = null): string
    {
        $targetVersion = $version ?? $this->activeVersion();
        $rawPepper = $this->decodePepperForVersion($targetVersion);

        return hash_hmac('sha256', $this->normalizeCode($rawCode), $rawPepper);
    }

    /**
     * Returns candidate [pepper_version => code_hash] pairs ordered from active/newest to oldest
     * so existing codes remain verifiable after pepper rotation or APP_KEY rotation.
     *
     * @return array<int, string>
     */
    public function candidateHashes(string $rawCode): array
    {
        $peppers = (array) config('eduflow.activation_codes.peppers', []);
        krsort($peppers, SORT_NUMERIC);

        $normalized = $this->normalizeCode($rawCode);
        $candidates = [];

        foreach ($peppers as $version => $encodedPepper) {
            if (! is_string($encodedPepper) || $encodedPepper === '') {
                continue;
            }
            $candidates[(int) $version] = hash_hmac(
                'sha256',
                $normalized,
                $this->decodeBase64Pepper($encodedPepper, (int) $version)
            );
        }

        if ($candidates === []) {
            throw new RuntimeException('No activation-code peppers are configured.');
        }

        return $candidates;
    }

    private function decodePepperForVersion(int $version): string
    {
        $peppers = (array) config('eduflow.activation_codes.peppers', []);
        $encoded = $peppers[$version] ?? null;

        if (! is_string($encoded) || $encoded === '') {
            throw new RuntimeException("Activation-code pepper version {$version} is not configured.");
        }

        return $this->decodeBase64Pepper($encoded, $version);
    }

    private function decodeBase64Pepper(string $encoded, int $version): string
    {
        if (! str_starts_with($encoded, 'base64:')) {
            throw new RuntimeException("Activation-code pepper v{$version} must use base64: prefix.");
        }

        $decoded = base64_decode(substr($encoded, 7), true);
        if ($decoded === false || strlen($decoded) < 32) {
            throw new RuntimeException("Activation-code pepper v{$version} must decode to at least 32 bytes.");
        }

        return $decoded;
    }
}
