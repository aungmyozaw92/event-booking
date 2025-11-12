<?php

namespace App\Http\Controllers;

use App\Http\Requests\Ticket\StoreTicketRequest;
use App\Http\Requests\Ticket\UpdateTicketRequest;
use App\Http\Resources\TicketResource;
use App\Services\TicketService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TicketController extends Controller
{
    public function __construct(private readonly TicketService $ticketService)
    {
    }

    /**
     * Store a newly created ticket for an event.
     */
    public function store(StoreTicketRequest $request, string $eventId): JsonResponse
    {
        try {
            $ticket = $this->ticketService->create($eventId, $request->validated(), $request->user());
        } catch (ModelNotFoundException $e) {
            return response()->json(['message' => 'Event not found.'], Response::HTTP_NOT_FOUND);
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_FORBIDDEN);
        }

        return (new TicketResource($ticket))
            ->additional(['message' => 'Ticket created successfully.'])
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Update the specified ticket.
     */
    public function update(UpdateTicketRequest $request, string $ticketId): JsonResponse
    {
        try {
            $ticket = $this->ticketService->update($ticketId, $request->validated(), $request->user());
        } catch (ModelNotFoundException $e) {
            return response()->json(['message' => 'Ticket not found.'], Response::HTTP_NOT_FOUND);
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_FORBIDDEN);
        }

        return (new TicketResource($ticket))
            ->additional(['message' => 'Ticket updated successfully.'])
            ->response()
            ->setStatusCode(Response::HTTP_OK);
    }

    /**
     * Remove the specified ticket.
     */
    public function destroy(Request $request, string $ticketId): JsonResponse
    {
        try {
            $this->ticketService->delete($ticketId, $request->user());
        } catch (ModelNotFoundException $e) {
            return response()->json(['message' => 'Ticket not found.'], Response::HTTP_NOT_FOUND);
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_FORBIDDEN);
        }

        return response()->json(['message' => 'Ticket deleted successfully.'], Response::HTTP_OK);
    }
}


