<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Event;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class BookingController extends Controller
{
    public function store(Request $request, Event $event, BookingService $bookings): JsonResponse
    {
        $data = $request->validate([
            'seat_id' => ['required', 'integer'],
        ]);

        $booking = $bookings->hold($event, (int) $data['seat_id'], $request->user());

        return response()->json([
            'message' => 'Seat held successfully',
            'booking_id' => $booking->id,
            'event_id' => $event->id,
            'seat_id' => $booking->seat_id,
            'user_id' => $booking->user_id,
            'price' => $booking->price_cents / 100,
        ], Response::HTTP_CREATED);
    }

    public function destroy(Booking $booking, BookingService $bookings): JsonResponse
    {
        Gate::authorize('cancel', $booking);

        $bookings->cancel($booking);

        return response()->json([
            'message' => 'Booking cancelled successfully',
            'booking_id' => $booking->id,
            'seat_id' => $booking->seat_id,
        ]);
    }
}
