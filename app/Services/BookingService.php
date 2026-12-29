<?php

namespace App\Services;

use App\Jobs\RefundPayment;
use App\Models\Booking;
use App\Models\Event;
use App\Models\Seat;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class BookingService
{
    public function hold(Event $event, int $seatId, User $user): Booking
    {
        return DB::transaction(function () use ($event, $seatId, $user): Booking {
            $seat = $event->seats()->lockForUpdate()->findOrFail($seatId);

            if ($seat->status !== 'available') {
                abort(409, 'Seat is not available');
            }

            $seat->update([
                'status' => 'hold',
                'held_until' => now()->addMinutes(15),
            ]);

            return $seat->bookings()->create([
                'user_id' => $user->id,
                'status' => 'pending',
                'price_cents' => $event->price_cents,
            ]);
        });
    }

    public function cancel(Booking $booking): Booking
    {
        return DB::transaction(function () use ($booking): Booking {
            $seat = $booking->seat()->lockForUpdate()->firstOrFail();
            $booking->refresh();

            if (! in_array($booking->status, ['pending', 'confirmed'], true)) {
                abort(409, 'Booking is no longer active');
            }

            $booking->update(['status' => 'cancelled']);

            $seat->update([
                'status' => 'available',
                'held_until' => null,
            ]);

            $completedPayment = $booking->payments()->where('status', 'completed')->first();

            if ($completedPayment) {
                RefundPayment::dispatch($completedPayment)->afterCommit();
            }

            return $booking;
        });
    }

    public function releaseExpired(): int
    {
        $expiredSeatIds = Seat::where('status', 'hold')
            ->where('held_until', '<', now())
            ->pluck('id');

        return $expiredSeatIds
            ->filter(fn (int $seatId): bool => $this->releaseSeatIfExpired($seatId))
            ->count();
    }

    private function releaseSeatIfExpired(int $seatId): bool
    {
        return DB::transaction(function () use ($seatId): bool {
            $seat = Seat::whereKey($seatId)
                ->where('status', 'hold')
                ->where('held_until', '<', now())
                ->lockForUpdate()
                ->first();

            if (! $seat) {
                return false;
            }

            $seat->bookings()->where('status', 'pending')->update(['status' => 'expired']);

            $seat->update([
                'status' => 'available',
                'held_until' => null,
            ]);

            return true;
        });
    }
}
