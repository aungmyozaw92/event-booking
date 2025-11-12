<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Event;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;

class BookingService
{
    /**
     * Create a booking for a ticket.
     *
     * @throws ValidationException|ModelNotFoundException|AuthorizationException
     */
    public function create(string $ticketId, array $data, User $user): Booking
    {
        $ticket = Ticket::with(['event' => fn ($query) => $query->withTrashed()])->findOrFail($ticketId);

        $event = $ticket->event;

        if (!$event || $event->trashed()) {
            throw (new ModelNotFoundException())->setModel(Event::class);
        }

        $this->guardCustomer($user);

        $quantity = (int) $data['quantity'];

        if ($ticket->quantity < $quantity) {
            throw ValidationException::withMessages([
                'quantity' => ['Not enough tickets available.'],
            ]);
        }

        $booking = $ticket->bookings()->create([
            'user_id' => $user->id,
            'quantity' => $quantity,
            'status' => BookingStatus::PENDING,
        ]);

        $ticket->decrement('quantity', $quantity);

        return $booking->load(['ticket.event']);
    }

    /**
     * List bookings for the authenticated user.
     */
    public function listForUser(User $user, array $filters = []): LengthAwarePaginator
    {
        $perPage = (int) ($filters['per_page'] ?? 15);
        $perPage = max(1, min($perPage, 100));

        return Booking::with(['ticket.event'])
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Cancel a booking owned by the user.
     *
     * @throws AuthorizationException
     */
    public function cancel(string $bookingId, User $user): Booking
    {
        $booking = Booking::with('ticket')->where('user_id', $user->id)->findOrFail($bookingId);

        if ($booking->status === BookingStatus::CANCELLED) {
            return $booking;
        }

        $this->guardCustomer($user);

        $booking->status = BookingStatus::CANCELLED;
        $booking->save();

        if ($booking->ticket) {
            $booking->ticket->increment('quantity', $booking->quantity);
        }

        return $booking->refresh()->load(['ticket.event']);
    }

    /**
     * Ensure the user is a customer.
     *
     * @throws AuthorizationException
     */
    protected function guardCustomer(User $user): void
    {
        if ($user->role !== 'customer') {
            throw new AuthorizationException('Only customers can perform this action.');
        }
    }
}


