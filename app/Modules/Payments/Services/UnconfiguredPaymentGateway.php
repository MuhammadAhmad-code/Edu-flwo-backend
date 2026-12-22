<?php

namespace App\Modules\Payments\Services;

use App\Core\Contracts\PaymentGatewayInterface;

final class UnconfiguredPaymentGateway implements PaymentGatewayInterface
{
    public function driverName(): string
    {
        return 'unconfigured';
    }

    public function isConfigured(): bool
    {
        return false;
    }

    public function initiateCheckout(int $orderId, string $orderNumber, int $amountPiasters, string $currency): array
    {
        return [
            'status' => 'pending_gateway_configuration',
            'checkout_url' => null,
            'gateway_reference' => null,
            'message' => 'بوابة الدفع الإلكتروني قيد التهيئة ولم يتم تفعيل مزود دفع معتمد بعد.',
        ];
    }

    public function verifyWebhookSignature(string $rawPayload, array $headers): bool
    {
        return false;
    }
}
