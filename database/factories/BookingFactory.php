<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\User;
use App\Models\Ticket;
use App\Enums\BookingStatus;
use App\Enums\UserRole; 

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Booking>
 */
class BookingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */

    public function definition() {
        return [
            'user_id' => User::factory()->state([
                'role' => UserRole::CUSTOMER->value,
            ]),
            'ticket_id' => Ticket::factory(),
            'quantity' => fake()->numberBetween(1, 10),
            'status' => fake()->randomElement([
                BookingStatus::PENDING->value,
                BookingStatus::CONFIRMED->value,
                BookingStatus::CANCELLED->value,
            ]),
        ];
    }
    
}
