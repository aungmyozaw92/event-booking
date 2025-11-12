<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create 2 admins
        User::factory(2)->create([
            'role' => UserRole::ADMIN->value,
        ]);

        // Create 3 organizers
        User::factory(3)->create([
            'role' => UserRole::ORGANIZER->value,
        ]);

        // Create 10 customers
        User::factory(10)->create([
            'role' => UserRole::CUSTOMER->value,
        ]);

        // Create test users with known credentials for easy testing
        User::create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
            'phone' => '+1234567890',
            'role' => UserRole::ADMIN->value,
        ]);

        User::create([
            'name' => 'Organizer User',
            'email' => 'organizer@example.com',
            'password' => Hash::make('password'),
            'phone' => '+1234567891',
            'role' => UserRole::ORGANIZER->value,
        ]);

        User::create([
            'name' => 'Customer User',
            'email' => 'customer@example.com',
            'password' => Hash::make('password'),
            'phone' => '+1234567892',
            'role' => UserRole::CUSTOMER->value,
        ]);
    }
}
