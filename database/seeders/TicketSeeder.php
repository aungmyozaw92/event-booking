<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\Ticket;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class TicketSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $events = Event::all();

        if ($events->isEmpty()) {
            throw new \Exception('No events found. Please run EventSeeder first.');
        }

        // Create exactly 15 tickets distributed across events
        $ticketsPerEvent = 3; // 15 tickets / 5 events = 3 tickets per event
        
        foreach ($events as $event) {
            Ticket::factory($ticketsPerEvent)->create([
                'event_id' => $event->id,
            ]);
        }
    }
}
