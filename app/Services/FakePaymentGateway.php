<?php

namespace App\Services;

/**
 * Simulates a payment provider. No money is moved.
 */
class FakePaymentGateway implements PaymentGateway
{
    public const string DECLINED_TOKEN = 'tok_declined';

    public function charge(int $amountCents, string $paymentToken, string $idempotencyKey): ?string
    {
        if ($paymentToken === self::DECLINED_TOKEN) {
            return null;
        }

        return 'fake_'.hash('sha256', $idempotencyKey);
    }

    public function refund(string $gatewayReference): void
    {
        //
    }
}
