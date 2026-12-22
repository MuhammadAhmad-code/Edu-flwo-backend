<?php

namespace App\Core\Contracts;

interface PaymentGatewayInterface
{
    public function driverName(): string;

    public function isConfigured(): bool;

    /**
     * Initiate an external checkout session when an approved gateway is configured.
     *
     * @return array{status: string, checkout_url: string|null, gateway_reference: string|null, message: string}
     */
    public function initiateCheckout(int $orderId, string $orderNumber, int $amountPiasters, string $currency): array;

    public function verifyWebhookSignature(string $rawPayload, array $headers): bool;
}
