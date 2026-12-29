<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BookingConfirmed extends Notification
{
    /**
     * Create a new notification instance.
     */
    public function __construct(public Booking $booking) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $seat = $this->booking->seat;

        return (new MailMessage)
            ->subject("Booking confirmed: {$seat->event->name}")
            ->line("Your booking for {$seat->event->name} is confirmed.")
            ->line("Seat: {$seat->seat_number}")
            ->line('Amount paid: '.number_format($this->booking->price_cents / 100, 2));
    }
}
