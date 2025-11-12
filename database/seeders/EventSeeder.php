<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class EventSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get organizers and admins to create events
        $organizers = User::whereIn('role', [
            UserRole::ORGANIZER->value,
            UserRole::ADMIN->value,
        ])->get();

        if ($organizers->isEmpty()) {
            throw new \Exception('No organizers or admins found. Please run UserSeeder first.');
        }

        // Create exactly 5 events
        $organizersArray = $organizers->toArray();
        $organizersCount = count($organizersArray);
        
        for ($i = 0; $i < 5; $i++) {
            $creator = $organizers[$i % $organizersCount];
            Event::factory()->create([
                'created_by' => $creator->id,
            ]);
        }
    }
}
