<?php

namespace Tests\Feature\Models;

use App\Models\Booking;
use App\Models\Event;
use App\Models\Seat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventTest extends TestCase
{
    use RefreshDatabase;

    public function test_bookings_returns_only_bookings_for_seats_of_the_event(): void
    {
        $event = Event::factory()->create();
        $booking = Booking::factory()->for(Seat::factory()->for($event))->create();
        Booking::factory()->create();

        $bookingIds = $event->bookings->modelKeys();

        $this->assertSame([$booking->id], $bookingIds);
    }
}
