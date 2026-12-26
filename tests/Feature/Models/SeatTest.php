<?php

namespace Tests\Feature\Models;

use App\Models\Booking;
use App\Models\Event;
use App\Models\Seat;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeatTest extends TestCase
{
    use RefreshDatabase;

    public function test_seat_created_from_an_event_is_available_and_has_a_date_hold(): void
    {
        $event = Event::create(['name' => 'Concert', 'price_cents' => 5000]);

        $seat = $event->seats()->create(['seat_number' => 'A-1', 'held_until' => '2027-01-01 10:00:00']);

        $this->assertSame('available', $seat->status);
        $this->assertSame('2027-01-01 10:00:00', $seat->fresh()->held_until->toDateTimeString());
        $this->assertTrue($seat->event->is($event));
    }

    public function test_active_booking_ignores_cancelled_and_expired_bookings(): void
    {
        $seat = Seat::factory()->create();
        Booking::factory()->for($seat)->cancelled()->create();
        Booking::factory()->for($seat)->expired()->create();
        $confirmedBooking = Booking::factory()->for($seat)->confirmed()->create();

        $activeBooking = $seat->activeBooking;

        $this->assertTrue($activeBooking->is($confirmedBooking));
        $this->assertCount(3, $seat->bookings);
    }

    public function test_rejects_a_second_active_booking_for_the_same_seat(): void
    {
        $seat = Seat::factory()->create();
        Booking::factory()->for($seat)->confirmed()->create();

        $this->expectException(UniqueConstraintViolationException::class);

        Booking::factory()->for($seat)->create();
    }
}
