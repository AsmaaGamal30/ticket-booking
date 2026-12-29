<?php

namespace Tests\Feature;

use App\Jobs\SendBookingConfirmation;
use App\Models\Booking;
use App\Notifications\BookingConfirmed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SendBookingConfirmationTest extends TestCase
{
    use RefreshDatabase;

    public function test_emails_the_event_seat_and_price_to_the_user(): void
    {
        Notification::fake();
        $booking = Booking::factory()->confirmed()->create(['price_cents' => 5050]);

        SendBookingConfirmation::dispatchSync($booking);

        Notification::assertSentTo($booking->user, function (BookingConfirmed $notification) use ($booking): bool {
            $mail = $notification->toMail($booking->user);

            return str_contains($mail->subject, $booking->seat->event->name)
                && in_array("Seat: {$booking->seat->seat_number}", $mail->introLines, true)
                && in_array('Amount paid: 50.50', $mail->introLines, true);
        });
    }

    public function test_sends_nothing_when_the_booking_was_cancelled(): void
    {
        Notification::fake();
        $booking = Booking::factory()->cancelled()->create();

        SendBookingConfirmation::dispatchSync($booking);

        Notification::assertNothingSent();
    }
}
