<?php

namespace Tests\Unit;

use App\Core\Support\Money;
use App\Modules\ActivationCodes\Services\ActivationCodePepperService;
use App\Modules\AiAssistant\Services\PiiRedactor;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class ActivationCodePepperAndMoneyTest extends TestCase
{
    public function test_money_commission_split_uses_integer_piasters(): void
    {
        $split = Money::splitCommission(25000, 1500); // 250 EGP at 15.00%

        $this->assertSame(25000, $split['gross_amount_piasters']);
        $this->assertSame(1500, $split['commission_rate_bps']);
        $this->assertSame(3750, $split['platform_commission_piasters']);
        $this->assertSame(21250, $split['teacher_net_piasters']);
    }

    public function test_versioned_pepper_supports_rotation_and_decodes_base64(): void
    {
        $v1 = 'base64:'.base64_encode(str_repeat('A', 32));
        $v2 = 'base64:'.base64_encode(str_repeat('B', 32));

        Config::set('eduflow.activation_codes.active_pepper_version', 2);
        Config::set('eduflow.activation_codes.peppers', [1 => $v1, 2 => $v2]);

        $service = new ActivationCodePepperService();
        $v1Hash = $service->hashForVersion('EDF-AB12-CD34-EF56', 1);
        $candidates = $service->candidateHashes('edf-ab12-cd34-ef56');

        $this->assertArrayHasKey(2, $candidates);
        $this->assertArrayHasKey(1, $candidates);
        $this->assertSame($v1Hash, $candidates[1]);
        $this->assertNotSame($candidates[2], $candidates[1]);
    }

    public function test_pii_redactor_strips_emails_and_egyptian_phones(): void
    {
        $redactor = new PiiRedactor();
        $cleaned = $redactor->redact('تواصل معي على student@example.com أو 01012345678 لشرح الدرس.');

        $this->assertStringNotContainsString('student@example.com', $cleaned);
        $this->assertStringNotContainsString('01012345678', $cleaned);
        $this->assertStringContainsString('[REDACTED_EMAIL]', $cleaned);
        $this->assertStringContainsString('[REDACTED_PHONE]', $cleaned);
    }
}
