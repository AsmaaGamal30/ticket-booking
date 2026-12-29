<?php

namespace App\Services;

interface PaymentGateway
{
    public function charge(int $amountCents, string $paymentToken, string $idempotencyKey): ?string;

    public function refund(string $gatewayReference): void;
}
