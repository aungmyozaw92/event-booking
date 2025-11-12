<?php

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Event;
use App\Models\Payment;
use App\Models\Ticket;
use App\Models\User;

test('customer can create payment for booking', function () {
    $customer = User::factory()->create(['role' => UserRole::CUSTOMER->value]);
    $event = Event::factory()->create();
    $ticket = Ticket::factory()->create([
        'event_id' => $event->id,
        'price' => 100.00,
        'quantity' => 10,
    ]);
    $booking = Booking::factory()->create([
        'user_id' => $customer->id,
        'ticket_id' => $ticket->id,
        'quantity' => 2,
        'status' => BookingStatus::PENDING->value,
    ]);
    $token = $customer->createToken('api-token')->plainTextToken;

    $response = $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson("/api/v1/bookings/{$booking->id}/payment", [
            'amount' => 200.00,
            'status' => PaymentStatus::SUCCESS->value,
        ]);

    $response->assertStatus(201)
        ->assertJsonStructure([
            'message',
            'data' => [
                'id',
                'amount',
                'status',
                'booking',
            ],
        ])
        ->assertJson([
            'data' => [
                'amount' => '200.00',
                'status' => PaymentStatus::SUCCESS->value,
            ],
        ]);

    $this->assertDatabaseHas('payments', [
        'booking_id' => $booking->id,
        'amount' => 200.00,
        'status' => PaymentStatus::SUCCESS->value,
    ]);

    // Verify booking status is updated to confirmed
    $booking->refresh();
    expect($booking->status)->toBe(BookingStatus::CONFIRMED);
});

test('payment fails with invalid amount', function () {
    $customer = User::factory()->create(['role' => UserRole::CUSTOMER->value]);
    $event = Event::factory()->create();
    $ticket = Ticket::factory()->create([
        'event_id' => $event->id,
        'price' => 100.00,
    ]);
    $booking = Booking::factory()->create([
        'user_id' => $customer->id,
        'ticket_id' => $ticket->id,
        'quantity' => 2,
        'status' => BookingStatus::PENDING->value, // Ensure booking is pending
    ]);
    $token = $customer->createToken('api-token')->plainTextToken;

    $response = $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson("/api/v1/bookings/{$booking->id}/payment", [
            'amount' => 150.00, // Wrong amount (should be 200.00)
            'status' => PaymentStatus::SUCCESS->value,
        ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['booking']);
});

test('payment fails for cancelled booking', function () {
    $customer = User::factory()->create(['role' => UserRole::CUSTOMER->value]);
    $event = Event::factory()->create();
    $ticket = Ticket::factory()->create([
        'event_id' => $event->id,
        'price' => 100.00,
    ]);
    $booking = Booking::factory()->create([
        'user_id' => $customer->id,
        'ticket_id' => $ticket->id,
        'status' => BookingStatus::CANCELLED->value,
    ]);
    $token = $customer->createToken('api-token')->plainTextToken;

    $response = $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson("/api/v1/bookings/{$booking->id}/payment", [
            'amount' => 200.00,
        ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['booking']);
});

test('customer cannot pay twice for same booking', function () {
    $customer = User::factory()->create(['role' => UserRole::CUSTOMER->value]);
    $event = Event::factory()->create();
    $ticket = Ticket::factory()->create([
        'event_id' => $event->id,
        'price' => 100.00,
    ]);
    $booking = Booking::factory()->create([
        'user_id' => $customer->id,
        'ticket_id' => $ticket->id,
        'quantity' => 2,
    ]);
    Payment::factory()->create([
        'booking_id' => $booking->id,
        'amount' => 200.00,
    ]);
    $token = $customer->createToken('api-token')->plainTextToken;

    $response = $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson("/api/v1/bookings/{$booking->id}/payment", [
            'amount' => 200.00,
        ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['booking']);
});

test('customer can view their payment', function () {
    $customer = User::factory()->create(['role' => UserRole::CUSTOMER->value]);
    $event = Event::factory()->create();
    $ticket = Ticket::factory()->create(['event_id' => $event->id]);
    $booking = Booking::factory()->create([
        'user_id' => $customer->id,
        'ticket_id' => $ticket->id,
    ]);
    $payment = Payment::factory()->create([
        'booking_id' => $booking->id,
        'amount' => 200.00,
    ]);
    $token = $customer->createToken('api-token')->plainTextToken;

    $response = $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson("/api/v1/payments/{$payment->id}");

    $response->assertStatus(200)
        ->assertJsonStructure([
            'data' => [
                'id',
                'amount',
                'status',
                'booking',
            ],
        ])
        ->assertJson([
            'data' => [
                'id' => $payment->id,
                'amount' => '200.00',
            ],
        ]);
});

test('customer cannot view other customer payment', function () {
    $customer1 = User::factory()->create(['role' => UserRole::CUSTOMER->value]);
    $customer2 = User::factory()->create(['role' => UserRole::CUSTOMER->value]);
    $event = Event::factory()->create();
    $ticket = Ticket::factory()->create(['event_id' => $event->id]);
    $booking = Booking::factory()->create([
        'user_id' => $customer1->id,
        'ticket_id' => $ticket->id,
    ]);
    $payment = Payment::factory()->create([
        'booking_id' => $booking->id,
    ]);
    $token = $customer2->createToken('api-token')->plainTextToken;

    $response = $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson("/api/v1/payments/{$payment->id}");

    $response->assertStatus(403);
});

test('failed payment keeps booking as pending', function () {
    $customer = User::factory()->create(['role' => UserRole::CUSTOMER->value]);
    $event = Event::factory()->create();
    $ticket = Ticket::factory()->create([
        'event_id' => $event->id,
        'price' => 100.00,
    ]);
    $booking = Booking::factory()->create([
        'user_id' => $customer->id,
        'ticket_id' => $ticket->id,
        'quantity' => 2,
        'status' => BookingStatus::PENDING->value,
    ]);
    $token = $customer->createToken('api-token')->plainTextToken;

    $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson("/api/v1/bookings/{$booking->id}/payment", [
            'amount' => 200.00,
            'status' => PaymentStatus::FAILED->value,
        ])
        ->assertStatus(201);

    $booking->refresh();
    expect($booking->status)->toBe(BookingStatus::PENDING);
});

