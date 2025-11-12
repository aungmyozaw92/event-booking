<?php

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Event;
use App\Models\Payment;
use App\Models\Ticket;
use App\Models\User;
use App\Services\PaymentService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->paymentService = app(PaymentService::class);
    $this->customer = User::factory()->create(['role' => 'customer']);
    $this->organizer = User::factory()->create(['role' => 'organizer']);
    $this->event = Event::factory()->create();
    $this->ticket = Ticket::factory()->create([
        'event_id' => $this->event->id,
        'price' => 100.00,
        'quantity' => 10,
    ]);
});

test('payment service creates payment successfully', function () {
    $booking = Booking::factory()->create([
        'user_id' => $this->customer->id,
        'ticket_id' => $this->ticket->id,
        'quantity' => 2,
        'status' => BookingStatus::PENDING->value,
    ]);

    $payment = $this->paymentService->create($booking->id, [
        'amount' => 200.00,
        'status' => PaymentStatus::SUCCESS->value,
    ], $this->customer);

    expect($payment)
        ->toBeInstanceOf(Payment::class)
        ->and($payment->amount)->toBe(200.00)
        ->and($payment->status)->toBe(PaymentStatus::SUCCESS)
        ->and($payment->booking_id)->toBe($booking->id);

    $booking->refresh();
    expect($booking->status)->toBe(BookingStatus::CONFIRMED);
});

test('payment service validates amount correctly', function () {
    $booking = Booking::factory()->create([
        'user_id' => $this->customer->id,
        'ticket_id' => $this->ticket->id,
        'quantity' => 2,
    ]);

    expect(fn () => $this->paymentService->create($booking->id, [
        'amount' => 150.00, // Wrong amount
        'status' => PaymentStatus::SUCCESS->value,
    ], $this->customer))->toThrow(ValidationException::class);
});

test('payment service throws exception for cancelled booking', function () {
    $booking = Booking::factory()->create([
        'user_id' => $this->customer->id,
        'ticket_id' => $this->ticket->id,
        'status' => BookingStatus::CANCELLED->value,
    ]);

    expect(fn () => $this->paymentService->create($booking->id, [
        'amount' => 200.00,
    ], $this->customer))->toThrow(ValidationException::class);
});

test('payment service prevents duplicate payments', function () {
    $booking = Booking::factory()->create([
        'user_id' => $this->customer->id,
        'ticket_id' => $this->ticket->id,
        'quantity' => 2,
    ]);

    Payment::factory()->create([
        'booking_id' => $booking->id,
        'amount' => 200.00,
    ]);

    expect(fn () => $this->paymentService->create($booking->id, [
        'amount' => 200.00,
    ], $this->customer))->toThrow(ValidationException::class);
});

test('payment service updates booking status on success', function () {
    $booking = Booking::factory()->create([
        'user_id' => $this->customer->id,
        'ticket_id' => $this->ticket->id,
        'quantity' => 2,
        'status' => BookingStatus::PENDING->value,
    ]);

    $this->paymentService->create($booking->id, [
        'amount' => 200.00,
        'status' => PaymentStatus::SUCCESS->value,
    ], $this->customer);

    $booking->refresh();
    expect($booking->status)->toBe(BookingStatus::CONFIRMED);
});

test('payment service keeps booking pending on failed payment', function () {
    $booking = Booking::factory()->create([
        'user_id' => $this->customer->id,
        'ticket_id' => $this->ticket->id,
        'quantity' => 2,
        'status' => BookingStatus::PENDING->value,
    ]);

    $this->paymentService->create($booking->id, [
        'amount' => 200.00,
        'status' => PaymentStatus::FAILED->value,
    ], $this->customer);

    $booking->refresh();
    expect($booking->status)->toBe(BookingStatus::PENDING);
});

test('payment service throws exception for non-customer user', function () {
    $booking = Booking::factory()->create([
        'user_id' => $this->customer->id,
        'ticket_id' => $this->ticket->id,
        'quantity' => 2,
    ]);

    // Since findOrFail checks user_id first, organizer will get ModelNotFoundException
    // But if we create a booking for organizer, guardCustomer will throw AuthorizationException
    $organizerBooking = Booking::factory()->create([
        'user_id' => $this->organizer->id,
        'ticket_id' => $this->ticket->id,
        'quantity' => 2,
    ]);

    expect(fn () => $this->paymentService->create($organizerBooking->id, [
        'amount' => 200.00,
    ], $this->organizer))->toThrow(AuthorizationException::class);
});

test('payment service throws exception for non-existent booking', function () {
    expect(fn () => $this->paymentService->create('non-existent-id', [
        'amount' => 200.00,
    ], $this->customer))->toThrow(ModelNotFoundException::class);
});

test('payment service shows payment to owner', function () {
    $booking = Booking::factory()->create([
        'user_id' => $this->customer->id,
        'ticket_id' => $this->ticket->id,
    ]);
    $payment = Payment::factory()->create([
        'booking_id' => $booking->id,
    ]);

    $result = $this->paymentService->show($payment->id, $this->customer);

    expect($result)->toBeInstanceOf(Payment::class)
        ->and($result->id)->toBe($payment->id);
});

test('payment service shows payment to admin', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $booking = Booking::factory()->create([
        'user_id' => $this->customer->id,
        'ticket_id' => $this->ticket->id,
    ]);
    $payment = Payment::factory()->create([
        'booking_id' => $booking->id,
    ]);

    $result = $this->paymentService->show($payment->id, $admin);

    expect($result)->toBeInstanceOf(Payment::class)
        ->and($result->id)->toBe($payment->id);
});

test('payment service throws exception when non-owner views payment', function () {
    $otherCustomer = User::factory()->create(['role' => 'customer']);
    $booking = Booking::factory()->create([
        'user_id' => $this->customer->id,
        'ticket_id' => $this->ticket->id,
    ]);
    $payment = Payment::factory()->create([
        'booking_id' => $booking->id,
    ]);

    expect(fn () => $this->paymentService->show($payment->id, $otherCustomer))
        ->toThrow(AuthorizationException::class);
});

test('payment service simulates random success/failure when status not provided', function () {
    $booking = Booking::factory()->create([
        'user_id' => $this->customer->id,
        'ticket_id' => $this->ticket->id,
        'quantity' => 2,
        'status' => BookingStatus::PENDING->value,
    ]);

    // Ensure no existing payment
    expect($booking->payment)->toBeNull();

    $payment = $this->paymentService->create($booking->id, [
        'amount' => 200.00,
        // status not provided - should be randomly assigned
    ], $this->customer);

    expect($payment->status)
        ->toBeIn([PaymentStatus::SUCCESS, PaymentStatus::FAILED]);
});

