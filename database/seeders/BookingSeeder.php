<?php

namespace Database\Seeders;

use App\Enums\BookingStatus;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class BookingSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = User::where('role', UserRole::CUSTOMER->value)->get();
        $tickets = Ticket::all();

        if ($users->isEmpty()) {
            throw new \Exception('No customers found. Please run UserSeeder first.');
        }

        if ($tickets->isEmpty()) {
            throw new \Exception('No tickets found. Please run TicketSeeder first.');
        }

        // Create exactly 20 bookings
        $bookingsCreated = 0;
        $targetBookings = 20;
        
        while ($bookingsCreated < $targetBookings) {
            $user = $users->random();
            $ticket = $tickets->random();
            
            // Check if user already has a booking for this ticket
            $existingBooking = Booking::where('user_id', $user->id)
                ->where('ticket_id', $ticket->id)
                ->where('status', '!=', BookingStatus::CANCELLED->value)
                ->exists();
            
            if (!$existingBooking) {
                Booking::factory()->create([
                    'user_id' => $user->id,
                    'ticket_id' => $ticket->id,
                ]);
                $bookingsCreated++;
            }
        }
    }
}
