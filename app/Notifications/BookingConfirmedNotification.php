<?php

namespace App\Notifications;

use App\Models\Booking;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BookingConfirmedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(
        public Booking $booking
    ) {
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        // Reload booking with relationships to ensure proper casting
        $booking = $this->getBooking();
        $event = $booking->ticket->event;
        $ticket = $booking->ticket;
        $eventDate = $this->getEventDate($event);

        return (new MailMessage)
            ->subject('Booking Confirmed - ' . $event->title)
            ->greeting('Hello ' . $notifiable->name . '!')
            ->line('Your booking has been confirmed successfully.')
            ->line('**Event:** ' . $event->title)
            ->line('**Date:** ' . $eventDate->format('F j, Y \a\t g:i A'))
            ->line('**Location:** ' . $event->location)
            ->line('**Ticket Type:** ' . $ticket->type)
            ->line('**Quantity:** ' . $booking->quantity)
            ->line('**Total Amount:** $' . number_format($ticket->price * $booking->quantity, 2))
            ->action('View Booking Details', url('/bookings/' . $booking->id))
            ->line('Thank you for your booking!');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        // Reload booking with relationships to ensure proper casting
        $booking = $this->getBooking();
        $event = $booking->ticket->event;
        $ticket = $booking->ticket;
        $eventDate = $this->getEventDate($event);

        return [
            'booking_id' => $booking->id,
            'event_title' => $event->title,
            'event_date' => $eventDate->toIso8601String(),
            'event_location' => $event->location,
            'ticket_type' => $ticket->type,
            'quantity' => $booking->quantity,
            'total_amount' => $ticket->price * $booking->quantity,
            'message' => 'Your booking for ' . $event->title . ' has been confirmed.',
        ];
    }

    /**
     * Get the booking fresh from the database to ensure proper casting.
     */
    protected function getBooking(): Booking
    {
        return Booking::with(['ticket.event'])->findOrFail($this->booking->id);
    }

    /**
     * Safely get the event date as a Carbon instance.
     */
    protected function getEventDate($event): Carbon
    {
        $date = $event->date;

        if ($date instanceof Carbon) {
            return $date;
        }

        // Handle string dates - parse them safely
        if (is_string($date)) {
            return Carbon::parse($date);
        }

        // Fallback: try to create from any other format
        return Carbon::parse($date);
    }
}

