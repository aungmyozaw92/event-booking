<?php

namespace App\Http\Controllers;

use App\Http\Requests\Event\StoreEventRequest;
use App\Http\Requests\Event\UpdateEventRequest;
use App\Http\Resources\EventResource;
use App\Services\EventService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EventController extends Controller
{
    public function __construct(private readonly EventService $eventService)
    {
    }

    /**
     * Display a paginated list of events with optional filters.
     */
    public function index(Request $request): JsonResponse
    {
        $events = $this->eventService->listEvents($request->only([
            'search',
            'date',
            'location',
            'per_page',
            'sort_by',
            'sort_dir',
        ]));

        return EventResource::collection($events)
            ->response()
            ->setStatusCode(Response::HTTP_OK);
    }

    /**
     * Display a specific event with its tickets.
     */
    public function show(string $id): JsonResponse
    {
        $event = $this->eventService->getEvent($id, true);

        if (!$event) {
            return response()->json([
                'message' => 'Event not found.',
            ], Response::HTTP_NOT_FOUND);
        }

        return (new EventResource($event))->response()->setStatusCode(Response::HTTP_OK);
    }

    /**
     * Store a newly created event.
     */
    public function store(StoreEventRequest $request): JsonResponse
    {
        $event = $this->eventService->createEvent($request->validated(), $request->user());

        return (new EventResource($event))
            ->additional(['message' => 'Event created successfully.'])
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Update the specified event.
     */
    public function update(UpdateEventRequest $request, string $id): JsonResponse
    {
        try {
            $event = $this->eventService->updateEvent($id, $request->validated(), $request->user());
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Event not found.',
            ], Response::HTTP_NOT_FOUND);
        } catch (AuthorizationException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], Response::HTTP_FORBIDDEN);
        }

        return (new EventResource($event))
            ->additional(['message' => 'Event updated successfully.'])
            ->response()
            ->setStatusCode(Response::HTTP_OK);
    }

    /**
     * Remove the specified event.
     */
    public function destroy(Request $request, string $id): JsonResponse
    {
        try {
            $this->eventService->deleteEvent($id, $request->user());
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Event not found.',
            ], Response::HTTP_NOT_FOUND);
        } catch (AuthorizationException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], Response::HTTP_FORBIDDEN);
        }

        return response()->json([
            'message' => 'Event deleted successfully.',
        ], Response::HTTP_OK);
    }
}


