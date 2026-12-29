<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Event;
use App\Models\Seat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class HoldSeatTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_hold_an_available_seat(): void
    {
        $this->freezeSecond();
        $user = Sanctum::actingAs(User::factory()->create());
        $event = Event::factory()->create(['price_cents' => 5050]);
        $seat = Seat::factory()->for($event)->create();

        $response = $this->postJson(route('events.bookings.store', $event), ['seat_id' => $seat->id]);

        $response->assertCreated()->assertExactJson([
            'message' => 'Seat held successfully',
            'booking_id' => Booking::sole()->id,
            'event_id' => $event->id,
            'seat_id' => $seat->id,
            'user_id' => $user->id,
            'price' => 50.5,
        ]);
        $seat->refresh();
        $this->assertSame('hold', $seat->status);
        $this->assertTrue($seat->held_until->equalTo(now()->addMinutes(15)));
        $this->assertDatabaseHas('bookings', [
            'seat_id' => $seat->id,
            'user_id' => $user->id,
            'status' => 'pending',
            'price_cents' => 5050,
        ]);
    }

    #[DataProvider('unavailableSeatStates')]
    public function test_rejects_an_unavailable_seat(string $state): void
    {
        Sanctum::actingAs(User::factory()->create());
        $seat = Seat::factory()->{$state}()->create();

        $response = $this->postJson(route('events.bookings.store', $seat->event), ['seat_id' => $seat->id]);

        $response->assertConflict();
        $this->assertDatabaseEmpty('bookings');
    }

    /**
     * @return array<string, array{string}>
     */
    public static function unavailableSeatStates(): array
    {
        return [
            'on hold' => ['onHold'],
            'booked' => ['booked'],
        ];
    }

    public function test_rejects_a_seat_of_another_event(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $event = Event::factory()->create();
        $otherSeat = Seat::factory()->create();

        $response = $this->postJson(route('events.bookings.store', $event), ['seat_id' => $otherSeat->id]);

        $response->assertNotFound();
        $this->assertSame('available', $otherSeat->fresh()->status);
    }

    public function test_requires_a_seat_id(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $response = $this->postJson(route('events.bookings.store', Event::factory()->create()));

        $response->assertJsonValidationErrors('seat_id');
    }

    public function test_guest_cannot_hold_a_seat(): void
    {
        $seat = Seat::factory()->create();

        $response = $this->postJson(route('events.bookings.store', $seat->event), ['seat_id' => $seat->id]);

        $response->assertUnauthorized();
        $this->assertSame('available', $seat->fresh()->status);
    }
}
