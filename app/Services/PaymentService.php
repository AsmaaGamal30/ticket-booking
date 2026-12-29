<?php

namespace App\Services;

use App\Jobs\RefundPayment;
use App\Jobs\SendBookingConfirmation;
use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    public function __construct(private PaymentGateway $gateway) {}

    public function pay(Booking $booking, string $paymentToken, string $idempotencyKey): Payment
    {
        $payment = $this->startPayment($booking, $idempotencyKey);

        if ($payment->status !== 'pending') {
            return $payment;
        }

        $gatewayReference = $this->gateway->charge($payment->amount_cents, $paymentToken, $idempotencyKey);

        return $this->settlePayment($payment, $gatewayReference);
    }

    private function startPayment(Booking $booking, string $idempotencyKey): Payment
    {
        return DB::transaction(function () use ($booking, $idempotencyKey): Payment {
            $seat = $booking->seat()->lockForUpdate()->firstOrFail();
            $booking->refresh();

            $existingPayment = Payment::where('idempotency_key', $idempotencyKey)->first();

            if ($existingPayment) {
                abort_if($existingPayment->booking_id !== $booking->id, 409, 'Idempotency key has already been used');

                return $existingPayment;
            }

            if ($booking->status !== 'pending' || $seat->status !== 'hold' || ! $seat->held_until?->isFuture()) {
                abort(409, 'Booking is no longer awaiting payment');
            }

            abort_if($booking->activePayment()->exists(), 409, 'A payment is already in progress');

            return $booking->payments()->create([
                'status' => 'pending',
                'amount_cents' => $booking->price_cents,
                'idempotency_key' => $idempotencyKey,
            ]);
        });
    }

    private function settlePayment(Payment $payment, ?string $gatewayReference): Payment
    {
        return DB::transaction(function () use ($payment, $gatewayReference): Payment {
            $booking = $payment->booking;
            $seat = $booking->seat()->lockForUpdate()->firstOrFail();
            $booking->refresh();
            $payment->refresh();

            if ($payment->status !== 'pending') {
                return $payment;
            }

            if ($gatewayReference === null) {
                $payment->update(['status' => 'failed']);

                return $payment;
            }

            $payment->update([
                'status' => 'completed',
                'gateway_reference' => $gatewayReference,
            ]);

            if ($booking->status !== 'pending') {
                RefundPayment::dispatch($payment)->afterCommit();

                return $payment;
            }

            $booking->update(['status' => 'confirmed']);

            $seat->update([
                'status' => 'booked',
                'held_until' => null,
            ]);

            SendBookingConfirmation::dispatch($booking)->afterCommit();

            return $payment;
        });
    }
}
