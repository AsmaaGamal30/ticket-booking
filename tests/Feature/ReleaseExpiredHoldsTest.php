<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\Seat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReleaseExpiredHoldsTest extends TestCase
{
    use RefreshDatabase;

    public function test_releases_only_expired_holds_and_keeps_their_history(): void
    {
        $expiredSeat = Seat::factory()->holdExpired()->create();
        $expiredBooking = Booking::factory()->for($expiredSeat)->create();
        $payment = Payment::factory()->for($expiredBooking)->failed()->create();
        $heldSeat = Seat::factory()->onHold()->create();
        $heldBooking = Booking::factory()->for($heldSeat)->create();

        $this->artisan('app:release-expired-holds')
            ->expectsOutput('Released 1 expired holds.')
            ->assertSuccessful();

        $this->assertSame('available', $expiredSeat->fresh()->status);
        $this->assertNull($expiredSeat->fresh()->held_until);
        $this->assertSame('expired', $expiredBooking->fresh()->status);
        $this->assertModelExists($payment);
        $this->assertSame('hold', $heldSeat->fresh()->status);
        $this->assertSame('pending', $heldBooking->fresh()->status);
    }

    public function test_does_not_release_a_seat_booked_after_the_expired_seats_were_loaded(): void
    {
        $seat = Seat::factory()->holdExpired()->create();
        $booking = Booking::factory()->for($seat)->create();
        $isConfirmed = false;
        DB::listen(function () use ($seat, $booking, &$isConfirmed): void {
            if (! $isConfirmed) {
                $isConfirmed = true;
                $booking->update(['status' => 'confirmed']);
                $seat->update(['status' => 'booked']);
            }
        });

        $this->artisan('app:release-expired-holds')->assertSuccessful();

        $this->assertTrue($isConfirmed);
        $this->assertSame('booked', $seat->fresh()->status);
        $this->assertSame('confirmed', $booking->fresh()->status);
    }
}
