<?php

namespace Tests\Feature;

use App\Jobs\RefundPayment;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Seat;
use App\Services\PaymentGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RefundPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_refunds_a_completed_payment_only_once(): void
    {
        $payment = Payment::factory()->completed()->create(['gateway_reference' => 'ref_1']);
        $this->mock(PaymentGateway::class)->shouldReceive('refund')->once()->with('ref_1');

        RefundPayment::dispatchSync($payment);
        RefundPayment::dispatchSync($payment->fresh());

        $this->assertNotNull($payment->fresh()->refunded_at);
    }

    public function test_cancelling_a_booking_paid_through_the_api_refunds_the_payment(): void
    {
        $booking = Booking::factory()->for(Seat::factory()->onHold())->create();
        Sanctum::actingAs($booking->user);
        $this->postJson(route('bookings.payments.store', $booking), [
            'payment_token' => 'tok_valid',
            'idempotency_key' => (string) Str::uuid(),
        ])->assertCreated();

        $this->deleteJson(route('bookings.destroy', $booking))->assertOk();

        $this->assertNotNull(Payment::sole()->refunded_at);
    }

    public function test_payment_is_not_marked_refunded_when_the_gateway_rejects_the_refund(): void
    {
        $payment = Payment::factory()->completed()->create(['gateway_reference' => 'unknown_1']);

        try {
            RefundPayment::dispatchSync($payment);
            $this->fail('The gateway should reject an unknown reference.');
        } catch (InvalidArgumentException) {
            $this->assertNull($payment->fresh()->refunded_at);
        }
    }
}
