<?php

namespace Tests\Feature;

use App\Jobs\RefundPayment;
use App\Models\Payment;
use App\Services\PaymentGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
