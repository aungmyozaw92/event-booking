<?php

namespace App\Services;

use App\Models\Event;
use App\Models\User;
use Carbon\Carbon;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;

class EventService
{
    /**
     * Get a paginated list of events with optional filters.
     * Results are cached for 15 minutes to improve performance.
     */
    public function listEvents(array $filters = []): LengthAwarePaginator
    {
        $cacheKey = $this->getEventsCacheKey($filters);
        $cacheTTL = now()->addMinutes(15); // Cache for 15 minutes

        return Cache::remember($cacheKey, $cacheTTL, function () use ($filters) {
            $query = $this->buildEventsQuery($filters);
            $perPage = $this->getPerPage($filters);

            return $query->paginate($perPage)->withQueryString();
        });
    }

    /**
     * Build the base query for events with filters.
     */
    protected function buildEventsQuery(array $filters)
    {
        return Event::query()
            ->with('creator')
            ->search($filters['search'] ?? null)
            ->filterByDate($filters['date'] ?? null)
            ->atLocation($filters['location'] ?? null)
            ->sortByColumn($filters['sort_by'] ?? null, $filters['sort_dir'] ?? null);
    }

    /**
     * Get and validate per_page parameter.
     */
    protected function getPerPage(array $filters): int
    {
        $perPage = (int) ($filters['per_page'] ?? 15);
        return max(1, min($perPage, 100));
    }

    /**
     * Retrieve a single event optionally with tickets.
     */
    public function getEvent(string $id, bool $withTickets = false): ?Event
    {
        $query = Event::query()->with(['creator']);

        if ($withTickets) {
            $query->with(['tickets']);
        }

        return $query->find($id);
    }

    /**
     * Create a new event for the given user.
     */
    public function createEvent(array $data, User $user): Event
    {
        $event = Event::create([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'date' => $this->parseEventDate($data['date']),
            'location' => $data['location'],
            'created_by' => $user->id,
        ]);

        // Invalidate events cache when a new event is created
        $this->clearEventsCache();

        return $event->load('tickets');
    }

    /**
     * Update an event if the user has permission.
     *
     * @throws AuthorizationException|ModelNotFoundException
     */
    public function updateEvent(string $id, array $data, User $user): Event
    {
        $event = Event::findOrFail($id);

        $this->authorizeOrganizer($user, $event);

        $event->fill([
            'title' => $data['title'] ?? $event->title,
            'description' => $data['description'] ?? $event->description,
            'date' => isset($data['date']) ? $this->parseEventDate($data['date']) : $event->date,
            'location' => $data['location'] ?? $event->location,
        ]);

        $event->save();

        // Invalidate events cache when an event is updated
        $this->clearEventsCache();

        return $event->refresh()->load('tickets');
    }

    /**
     * Delete an event if the user has permission.
     *
     * @throws AuthorizationException|ModelNotFoundException
     */
    public function deleteEvent(string $id, User $user): void
    {
        $event = Event::findOrFail($id);

        $this->authorizeOrganizer($user, $event);

        $event->delete();

        // Invalidate events cache when an event is deleted
        $this->clearEventsCache();
    }

    /**
     * Ensure the user can manage the event.
     *
     * @throws AuthorizationException
     */
    protected function authorizeOrganizer(User $user, Event $event): void
    {
        if ($user->role === 'admin') {
            return;
        }

        if ($user->role !== 'organizer' || $event->created_by !== $user->id) {
            throw new AuthorizationException('You are not authorized to manage this event.');
        }
    }

    /**
     * Parse the incoming date string into a database-friendly format.
     */
    protected function parseEventDate(string $value): string
    {
        try {
            return Carbon::createFromFormat('Y-m-d\TH:i:s', $value)->toDateTimeString();
        } catch (InvalidFormatException $e) {
            // This shouldn't happen because validation checks format,
            // but fall back to Carbon parsing to avoid runtime errors.
            return Carbon::parse($value)->toDateTimeString();
        }
    }

    /**
     * Generate a cache key for the events list based on filters.
     */
    protected function getEventsCacheKey(array $filters): string
    {
        // Get cache version to include in key (for automatic invalidation)
        $version = Cache::get('events:cache:version', 1);
        
        // Normalize filters to create consistent cache keys
        $keyParts = [
            'events',
            'list',
            'v' . $version,
            md5(json_encode([
                'search' => $filters['search'] ?? null,
                'date' => $filters['date'] ?? null,
                'location' => $filters['location'] ?? null,
                'sort_by' => $filters['sort_by'] ?? null,
                'sort_dir' => $filters['sort_dir'] ?? null,
                'per_page' => $filters['per_page'] ?? 15,
            ])),
        ];

        return implode(':', $keyParts);
    }

    /**
     * Clear all events list cache entries.
     * Uses cache versioning to invalidate all event list caches.
     */
    protected function clearEventsCache(): void
    {
        // Increment cache version to invalidate all existing event list caches
        Cache::increment('events:cache:version', 1);
    }
}


