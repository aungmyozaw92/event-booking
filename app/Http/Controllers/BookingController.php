<?php

namespace App\Http\Controllers;

use App\Http\Requests\Booking\StoreBookingRequest;
use App\Http\Resources\BookingResource;
use App\Services\BookingService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class BookingController extends Controller
{
    public function __construct(private readonly BookingService $bookingService)
    {
    }

    /**
     * Create a booking for a ticket.
     */
    public function store(StoreBookingRequest $request, string $ticketId): JsonResponse
    {
        try {
            $booking = $this->bookingService->create($ticketId, $request->validated(), $request->user());
        } catch (ModelNotFoundException $e) {
            return response()->json(['message' => 'Ticket not found.'], Response::HTTP_NOT_FOUND);
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_FORBIDDEN);
        } catch (ValidationException $e) {
            throw $e;
        }

        return (new BookingResource($booking))
            ->additional(['message' => 'Booking created successfully.'])
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * List the authenticated user's bookings.
     */
    public function index(Request $request): JsonResponse
    {
        $bookings = $this->bookingService->listForUser($request->user(), $request->only('per_page'));

        return BookingResource::collection($bookings)->response()->setStatusCode(Response::HTTP_OK);
    }

    /**
     * Cancel a booking belonging to the authenticated user.
     */
    public function cancel(Request $request, string $bookingId): JsonResponse
    {
        try {
            $booking = $this->bookingService->cancel($bookingId, $request->user());
        } catch (ModelNotFoundException $e) {
            return response()->json(['message' => 'Booking not found.'], Response::HTTP_NOT_FOUND);
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_FORBIDDEN);
        }

        return (new BookingResource($booking))
            ->additional(['message' => 'Booking cancelled successfully.'])
            ->response()
            ->setStatusCode(Response::HTTP_OK);
    }
}


