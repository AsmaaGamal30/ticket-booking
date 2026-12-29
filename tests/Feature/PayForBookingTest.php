<?php

namespace Tests\Feature;

use App\Jobs\RefundPayment;
use App\Jobs\SendBookingConfirmation;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Seat;
use App\Models\User;
use App\Services\FakePaymentGateway;
use App\Services\PaymentGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use RuntimeException;
use Tests\TestCase;

class PayForBookingTest extends TestCase
{
    use RefreshDatabase;

    public function test_successful_payment_confirms_the_booking_and_books_the_seat(): void
    {
        Queue::fake([SendBookingConfirmation::class]);
        $booking = $this->heldBooking();

        $response = $this->pay($booking);

        $payment = Payment::sole();
        $response->assertCreated()->assertJson(['payment_id' => $payment->id, 'booking_status' => 'confirmed']);
        $this->assertSame('completed', $payment->status);
        $this->assertSame($booking->price_cents, $payment->amount_cents);
        $this->assertNotNull($payment->gateway_reference);
        $this->assertSame('confirmed', $booking->fresh()->status);
        $this->assertSame('booked', $booking->seat->fresh()->status);
        $this->assertNull($booking->seat->fresh()->held_until);
        Queue::assertPushed(SendBookingConfirmation::class, fn (SendBookingConfirmation $job): bool => $job->booking->is($booking));
    }

    public function test_declined_payment_keeps_the_hold_and_can_be_retried_with_a_new_key(): void
    {
        $booking = $this->heldBooking();

        $this->pay($booking, token: FakePaymentGateway::DECLINED_TOKEN)->assertPaymentRequired();

        $this->assertSame('failed', Payment::sole()->status);
        $this->assertSame('hold', $booking->seat->fresh()->status);
        $this->pay($booking)->assertCreated();
    }

    public function test_repeating_a_request_with_the_same_key_charges_once(): void
    {
        $booking = $this->heldBooking();
        $key = Str::uuid()->toString();
        $this->mock(PaymentGateway::class)->shouldReceive('charge')->once()->andReturn('ref_1');

        $this->pay($booking, key: $key)->assertCreated();
        $this->pay($booking, key: $key)->assertCreated();

        $this->assertDatabaseCount('payments', 1);
    }

    public function test_payment_can_be_resumed_with_the_same_key_after_a_gateway_error(): void
    {
        $booking = $this->heldBooking();
        $key = Str::uuid()->toString();
        $gateway = $this->mock(PaymentGateway::class);
        $gateway->shouldReceive('charge')->once()->andThrow(new RuntimeException('Gateway timeout'));
        $gateway->shouldReceive('charge')->once()->andReturn('ref_1');

        $this->pay($booking, key: $key)->assertServerError();
        $this->pay($booking)->assertConflict();
        $this->pay($booking, key: $key)->assertCreated();

        $this->assertSame('completed', Payment::sole()->status);
    }

    public function test_charge_is_refunded_when_the_hold_is_released_during_payment(): void
    {
        Queue::fake([RefundPayment::class, SendBookingConfirmation::class]);
        $booking = $this->heldBooking();
        $this->mock(PaymentGateway::class)->shouldReceive('charge')->once()->andReturnUsing(function (): string {
            $this->travel(16)->minutes();
            $this->artisan('app:release-expired-holds');

            return 'ref_1';
        });

        $response = $this->pay($booking);

        $response->assertConflict();
        $this->assertSame('expired', $booking->fresh()->status);
        $this->assertSame('available', $booking->seat->fresh()->status);
        Queue::assertPushed(RefundPayment::class, fn (RefundPayment $job): bool => $job->payment->is(Payment::sole()));
        Queue::assertNotPushed(SendBookingConfirmation::class);
    }

    public function test_rejects_payment_after_the_hold_has_expired(): void
    {
        $booking = $this->heldBooking();
        $this->travel(16)->minutes();

        $this->pay($booking)->assertConflict();

        $this->assertDatabaseEmpty('payments');
    }

    public function test_rejects_a_key_used_for_another_booking(): void
    {
        $key = Str::uuid()->toString();
        Payment::factory()->completed()->create(['idempotency_key' => $key]);
        $booking = $this->heldBooking();

        $this->pay($booking, key: $key)->assertConflict();

        $this->assertSame('pending', $booking->fresh()->status);
    }

    public function test_requires_a_payment_token_and_a_uuid_key(): void
    {
        $booking = $this->heldBooking();

        $this->pay($booking, token: '', key: 'not-a-uuid')
            ->assertJsonValidationErrors(['payment_token', 'idempotency_key']);
    }

    public function test_user_cannot_pay_for_another_users_booking(): void
    {
        $booking = $this->heldBooking();
        Sanctum::actingAs(User::factory()->create());

        $this->pay($booking)->assertForbidden();

        $this->assertDatabaseEmpty('payments');
    }

    public function test_guest_cannot_pay(): void
    {
        $booking = Booking::factory()->create();

        $this->pay($booking)->assertUnauthorized();
    }

    /**
     * Create a booking on a held seat and sign in as its owner.
     */
    private function heldBooking(): Booking
    {
        $booking = Booking::factory()->for(Seat::factory()->onHold())->create();
        Sanctum::actingAs($booking->user);

        return $booking;
    }

    private function pay(Booking $booking, string $token = 'tok_valid', ?string $key = null): TestResponse
    {
        return $this->postJson(route('bookings.payments.store', $booking), [
            'payment_token' => $token,
            'idempotency_key' => $key ?? Str::uuid()->toString(),
        ]);
    }
}
