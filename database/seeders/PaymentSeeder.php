<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class PaymentSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $bookings = Booking::all();

        if ($bookings->isEmpty()) {
            // If no bookings exist, create some
            $bookings = Booking::factory(30)->create();
        }

        // Create payments for bookings (not all bookings may have payments)
        foreach ($bookings as $booking) {
            // 80% of bookings have payments
            if (rand(1, 100) <= 80) {
                $ticket = $booking->ticket;
                $amount = $ticket->price * $booking->quantity;

                Payment::create([
                    'booking_id' => $booking->id,
                    'amount' => $amount,
                    'status' => fake()->randomElement(['success', 'failed', 'refunded']),
                ]);
            }
        }
    }
}
