<?php

namespace App\Jobs;

use App\Models\Booking;
use App\Notifications\BookingConfirmed;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Tries;

#[Tries(3)]
#[Backoff([10, 60])]
class SendBookingConfirmation implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(public Booking $booking) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        if ($this->booking->status !== 'confirmed') {
            return;
        }

        $this->booking->user->notify(new BookingConfirmed($this->booking));
    }
}
