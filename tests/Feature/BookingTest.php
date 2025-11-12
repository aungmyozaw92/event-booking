<?php

use App\Enums\BookingStatus;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Event;
use App\Models\Ticket;
use App\Models\User;

test('customer can book a ticket', function () {
    $customer = User::factory()->create(['role' => UserRole::CUSTOMER->value]);
    $event = Event::factory()->create();
    $ticket = Ticket::factory()->create([
        'event_id' => $event->id,
        'quantity' => 10,
        'price' => 50.00,
    ]);
    $token = $customer->createToken('api-token')->plainTextToken;

    $response = $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson("/api/v1/tickets/{$ticket->id}/bookings", [
            'quantity' => 2,
        ]);

    $response->assertStatus(201)
        ->assertJsonStructure([
            'message',
            'data' => [
                'id',
                'quantity',
                'status',
                'ticket',
            ],
        ])
        ->assertJson([
            'data' => [
                'quantity' => 2,
                'status' => BookingStatus::PENDING->value,
            ],
        ]);

    $this->assertDatabaseHas('bookings', [
        'user_id' => $customer->id,
        'ticket_id' => $ticket->id,
        'quantity' => 2,
        'status' => BookingStatus::PENDING->value,
    ]);

    // Verify ticket quantity decreased
    $ticket->refresh();
    expect($ticket->quantity)->toBe(8);
});

test('booking fails when ticket quantity is insufficient', function () {
    $customer = User::factory()->create(['role' => UserRole::CUSTOMER->value]);
    $event = Event::factory()->create();
    $ticket = Ticket::factory()->create([
        'event_id' => $event->id,
        'quantity' => 2,
    ]);
    $token = $customer->createToken('api-token')->plainTextToken;

    $response = $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson("/api/v1/tickets/{$ticket->id}/bookings", [
            'quantity' => 5,
        ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['quantity']);
});

test('customer cannot book ticket for deleted event', function () {
    $customer = User::factory()->create(['role' => UserRole::CUSTOMER->value]);
    $event = Event::factory()->create();
    $ticket = Ticket::factory()->create([
        'event_id' => $event->id,
        'quantity' => 10,
    ]);
    $event->delete();
    $token = $customer->createToken('api-token')->plainTextToken;

    $response = $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson("/api/v1/tickets/{$ticket->id}/bookings", [
            'quantity' => 2,
        ]);

    $response->assertStatus(404);
});

test('customer can view their bookings', function () {
    $customer = User::factory()->create(['role' => UserRole::CUSTOMER->value]);
    $event = Event::factory()->create();
    $ticket = Ticket::factory()->create(['event_id' => $event->id]);
    Booking::factory()->count(3)->create([
        'user_id' => $customer->id,
        'ticket_id' => $ticket->id,
    ]);
    $token = $customer->createToken('api-token')->plainTextToken;

    $response = $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson('/api/v1/bookings');

    $response->assertStatus(200)
        ->assertJsonStructure([
            'data' => [
                '*' => [
                    'id',
                    'quantity',
                    'status',
                    'ticket',
                ],
            ],
            'links',
            'meta',
        ])
        ->assertJsonCount(3, 'data');
});

test('customer can cancel their booking', function () {
    $customer = User::factory()->create(['role' => UserRole::CUSTOMER->value]);
    $event = Event::factory()->create();
    $ticket = Ticket::factory()->create([
        'event_id' => $event->id,
        'quantity' => 5,
    ]);
    $booking = Booking::factory()->create([
        'user_id' => $customer->id,
        'ticket_id' => $ticket->id,
        'quantity' => 2,
        'status' => BookingStatus::PENDING->value,
    ]);
    $token = $customer->createToken('api-token')->plainTextToken;

    $response = $this->withHeader('Authorization', "Bearer {$token}")
        ->putJson("/api/v1/bookings/{$booking->id}/cancel");

    $response->assertStatus(200)
        ->assertJson([
            'data' => [
                'status' => BookingStatus::CANCELLED->value,
            ],
        ]);

    $booking->refresh();
    expect($booking->status)->toBe(BookingStatus::CANCELLED);
    
    // Verify ticket quantity is restored
    $ticket->refresh();
    expect($ticket->quantity)->toBe(7);
});

test('prevent double booking middleware works', function () {
    $customer = User::factory()->create(['role' => UserRole::CUSTOMER->value]);
    $event = Event::factory()->create();
    $ticket = Ticket::factory()->create([
        'event_id' => $event->id,
        'quantity' => 10,
    ]);
    $token = $customer->createToken('api-token')->plainTextToken;

    // First booking
    $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson("/api/v1/tickets/{$ticket->id}/bookings", [
            'quantity' => 1,
        ])
        ->assertStatus(201);

    // Second booking for same ticket should be prevented
    $response = $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson("/api/v1/tickets/{$ticket->id}/bookings", [
            'quantity' => 1,
        ]);

    $response->assertStatus(409)
        ->assertJson([
            'message' => 'You already have an active booking for this ticket.',
        ]);
});

