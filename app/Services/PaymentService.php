<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\BookingConfirmedNotification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    /**
     * Create a mock payment for the booking.
     *
     * @throws AuthorizationException|ValidationException|ModelNotFoundException
     */
    public function create(string $bookingId, array $data, User $user): Payment
    {
        $booking = Booking::with(['ticket.event', 'payment'])
            ->where('user_id', $user->id)
            ->findOrFail($bookingId);

        $this->guardCustomer($user);

        if ($booking->status === BookingStatus::CANCELLED) {
            throw ValidationException::withMessages([
                'booking' => ['Cannot pay for a cancelled booking.'],
            ]);
        }

        if ($booking->status === BookingStatus::CONFIRMED) {
            throw ValidationException::withMessages([
                'booking' => ['Booking is already paid.'],
            ]);
        }

        $expectedCents = (int) round($booking->ticket->price * $booking->quantity * 100);
        $submittedCents = (int) round($data['amount'] * 100);

        if ($expectedCents !== $submittedCents) {
            throw ValidationException::withMessages([
                'booking' => ['Invalid amount.'],
            ]);
        }

        if ($booking->payment) {
            throw ValidationException::withMessages([
                'booking' => ['Payment has already been recorded for this booking.'],
            ]);
        }

        $amount = $data['amount'];
        $expectedCents = (int) round(((float) $booking->ticket->price) * 100) * $booking->quantity;
        $providedCents = (int) round(((float) $amount) * 100);

        if ($expectedCents !== $providedCents) {
            throw ValidationException::withMessages([
                'amount' => ['Invalid amount.'],
            ]);
        }

        $status = isset($data['status'])
            ? PaymentStatus::from($data['status'])
            : (random_int(0, 1) === 1 ? PaymentStatus::SUCCESS : PaymentStatus::FAILED);

        $payment = Payment::create([
            'booking_id' => $booking->id,
            'amount' => $amount,
            'status' => $status->value,
        ]);

        if ($status === PaymentStatus::SUCCESS) {
            $booking->status = BookingStatus::CONFIRMED;
            $booking->save();

            // Notify the customer that their booking is confirmed
            $booking->user->notify(new BookingConfirmedNotification($booking->refresh()->load(['ticket.event'])));
        } elseif ($status === PaymentStatus::FAILED) {
            $booking->status = BookingStatus::PENDING;
            $booking->save();
        }

        return $payment->load(['booking.ticket.event']);
    }

    /**
     * Retrieve a payment visible to the user.
     *
     * @throws AuthorizationException|ModelNotFoundException
     */
    public function show(string $paymentId, User $user): Payment
    {
        $payment = Payment::with(['booking.ticket.event'])->findOrFail($paymentId);

        if ($user->role === 'admin') {
            return $payment;
        }

        if ($user->role !== 'customer' || $payment->booking->user_id !== $user->id) {
            throw new AuthorizationException('You are not authorized to view this payment.');
        }

        return $payment;
    }

    /**
     * Ensure the user acts as a customer.
     *
     * @throws AuthorizationException
     */
    protected function guardCustomer(User $user): void
    {
        if ($user->role !== 'customer') {
            throw new AuthorizationException('Only customers can perform this action.');
        }
    }
}


