<?php

namespace App\Jobs;

use App\Models\Payment;
use App\Services\PaymentGateway;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Tries;

#[Tries(5)]
#[Backoff([10, 60, 300, 900])]
class RefundPayment implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(public Payment $payment) {}

    /**
     * Execute the job.
     */
    public function handle(PaymentGateway $gateway): void
    {
        if ($this->payment->status !== 'completed' || $this->payment->refunded_at !== null) {
            return;
        }

        $gateway->refund($this->payment->gateway_reference);

        $this->payment->update(['refunded_at' => now()]);
    }
}
