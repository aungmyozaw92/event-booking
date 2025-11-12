<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class TicketService
{
    /**
     * Create a ticket for the given event.
     *
     * @throws AuthorizationException
     */
    public function create(string $eventId, array $data, User $user): Ticket
    {
        $event = Event::with('tickets')->findOrFail($eventId);

        $this->authorize($user, $event);

        return $event->tickets()->create([
            'type' => $data['type'],
            'price' => $data['price'],
            'quantity' => $data['quantity'],
        ]);
    }

    /**
     * Update an existing ticket.
     *
     * @throws AuthorizationException
     */
    public function update(string $ticketId, array $data, User $user): Ticket
    {
        $ticket = Ticket::with(['event' => fn ($query) => $query->withTrashed()])->findOrFail($ticketId);

        $event = $ticket->event;

        if (!$event) {
            throw (new ModelNotFoundException())->setModel(Event::class);
        }

        $this->authorize($user, $event);

        $ticket->fill([
            'type' => $data['type'] ?? $ticket->type,
            'price' => $data['price'] ?? $ticket->price,
            'quantity' => $data['quantity'] ?? $ticket->quantity,
        ]);

        $ticket->save();

        return $ticket;
    }

    /**
     * Soft delete a ticket.
     *
     * @throws AuthorizationException
     */
    public function delete(string $ticketId, User $user): void
    {
        $ticket = Ticket::with(['event' => fn ($query) => $query->withTrashed()])->findOrFail($ticketId);

        $event = $ticket->event;

        if (!$event) {
            throw (new ModelNotFoundException())->setModel(Event::class);
        }

        $this->authorize($user, $event);

        $ticket->delete();
    }

    /**
     * Ensure the user can manage the ticket.
     *
     * @throws AuthorizationException
     */
    protected function authorize(User $user, Event $event): void
    {
        if ($user->role === 'admin') {
            return;
        }

        if ($user->role !== 'organizer' || $event->created_by !== $user->id) {
            throw new AuthorizationException('You are not authorized to manage tickets for this event.');
        }
    }
}


