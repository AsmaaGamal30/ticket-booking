<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

/**
 * Simulates a payment provider. No money is moved.
 */
class FakePaymentGateway implements PaymentGateway
{
    public const string DECLINED_TOKEN = 'tok_declined';

    private const string REFERENCE_PREFIX = 'fake_';

    public function charge(int $amountCents, string $paymentToken, string $idempotencyKey): ?string
    {
        if ($paymentToken === self::DECLINED_TOKEN) {
            return null;
        }

        return self::REFERENCE_PREFIX.hash('sha256', $idempotencyKey);
    }

    public function refund(string $gatewayReference): void
    {
        if (! str_starts_with($gatewayReference, self::REFERENCE_PREFIX)) {
            throw new InvalidArgumentException("Unknown gateway reference: {$gatewayReference}");
        }

        Log::info('Fake payment refunded', ['gateway_reference' => $gatewayReference]);
    }
}
