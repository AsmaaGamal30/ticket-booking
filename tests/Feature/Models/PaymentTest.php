<?php

namespace Tests\Feature\Models;

use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_payment_created_with_all_fields_is_pending_and_linked_to_its_booking(): void
    {
        $booking = Booking::factory()->create();

        $payment = Payment::create([
            'booking_id' => $booking->id,
            'amount_cents' => 5000,
            'idempotency_key' => 'key-1',
            'gateway_reference' => 'ref-1',
        ]);

        $this->assertSame('pending', $payment->status);
        $this->assertTrue($payment->booking->is($booking));
        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'amount_cents' => 5000,
            'idempotency_key' => 'key-1',
            'gateway_reference' => 'ref-1',
        ]);
    }
}
