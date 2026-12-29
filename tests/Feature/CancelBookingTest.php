<?php

namespace Tests\Feature;

use App\Jobs\RefundPayment;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Seat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CancelBookingTest extends TestCase
{
    use RefreshDatabase;

    public function test_cancelling_a_pending_booking_frees_the_seat_and_keeps_its_history(): void
    {
        Queue::fake([RefundPayment::class]);
        $seat = Seat::factory()->onHold()->create();
        $booking = Booking::factory()->for($seat)->create();
        $payment = Payment::factory()->for($booking)->failed()->create();
        Sanctum::actingAs($booking->user);

        $response = $this->deleteJson(route('bookings.destroy', $booking));

        $response->assertOk();
        $this->assertSame('cancelled', $booking->fresh()->status);
        $this->assertModelExists($payment);
        $this->assertSame('available', $seat->fresh()->status);
        $this->assertNull($seat->fresh()->held_until);
        Queue::assertNotPushed(RefundPayment::class);
    }

    public function test_cancelling_a_paid_booking_refunds_the_completed_payment(): void
    {
        Queue::fake([RefundPayment::class]);
        $seat = Seat::factory()->booked()->create();
        $booking = Booking::factory()->for($seat)->confirmed()->create();
        Payment::factory()->for($booking)->failed()->create();
        $payment = Payment::factory()->for($booking)->completed()->create();
        Sanctum::actingAs($booking->user);

        $response = $this->deleteJson(route('bookings.destroy', $booking));

        $response->assertOk();
        $this->assertSame('available', $seat->fresh()->status);
        Queue::assertPushed(RefundPayment::class, fn (RefundPayment $job): bool => $job->payment->is($payment));
    }

    public function test_cancelling_an_expired_booking_leaves_the_new_owners_seat_booked(): void
    {
        $seat = Seat::factory()->booked()->create();
        $expiredBooking = Booking::factory()->for($seat)->expired()->create();
        Booking::factory()->for($seat)->confirmed()->create();
        Sanctum::actingAs($expiredBooking->user);

        $response = $this->deleteJson(route('bookings.destroy', $expiredBooking));

        $response->assertConflict();
        $this->assertSame('booked', $seat->fresh()->status);
    }

    public function test_user_cannot_cancel_another_users_booking(): void
    {
        $booking = Booking::factory()->create();
        Sanctum::actingAs(User::factory()->create());

        $response = $this->deleteJson(route('bookings.destroy', $booking));

        $response->assertForbidden();
        $this->assertSame('pending', $booking->fresh()->status);
    }

    public function test_guest_cannot_cancel_a_booking(): void
    {
        $booking = Booking::factory()->create();

        $this->deleteJson(route('bookings.destroy', $booking))->assertUnauthorized();
    }
}
