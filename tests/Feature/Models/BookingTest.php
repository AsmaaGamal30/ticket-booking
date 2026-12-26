<?php

namespace Tests\Feature\Models;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\Seat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    public function test_booking_created_from_a_user_is_pending_and_linked_to_its_seat(): void
    {
        $user = User::factory()->create();
        $seat = Seat::factory()->create();

        $booking = $user->bookings()->create(['seat_id' => $seat->id, 'price_cents' => 5000]);

        $this->assertSame('pending', $booking->status);
        $this->assertTrue($booking->seat->is($seat));
        $this->assertTrue($booking->user->is($user));
    }

    public function test_active_payment_ignores_failed_payments(): void
    {
        $booking = Booking::factory()->create();
        Payment::factory()->for($booking)->failed()->create();
        $completedPayment = Payment::factory()->for($booking)->completed()->create();

        $activePayment = $booking->activePayment;

        $this->assertTrue($activePayment->is($completedPayment));
        $this->assertCount(2, $booking->payments);
    }
}
