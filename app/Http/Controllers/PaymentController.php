<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class PaymentController extends Controller
{
    public function store(Request $request, Booking $booking, PaymentService $payments): JsonResponse
    {
        Gate::authorize('pay', $booking);

        $data = $request->validate([
            'payment_token' => ['required', 'string', 'max:255'],
            'idempotency_key' => ['required', 'uuid'],
        ]);

        $payment = $payments->pay($booking, $data['payment_token'], $data['idempotency_key']);
        $booking->refresh();

        [$message, $statusCode] = match (true) {
            $payment->status === 'failed' => ['Payment was declined', Response::HTTP_PAYMENT_REQUIRED],
            $booking->status === 'confirmed' => ['Booking confirmed successfully', Response::HTTP_CREATED],
            default => ['Booking is no longer active, so the payment is being refunded', Response::HTTP_CONFLICT],
        };

        return response()->json([
            'message' => $message,
            'booking_id' => $booking->id,
            'booking_status' => $booking->status,
            'payment_id' => $payment->id,
            'payment_status' => $payment->status,
            'amount' => $payment->amount_cents / 100,
        ], $statusCode);
    }
}
