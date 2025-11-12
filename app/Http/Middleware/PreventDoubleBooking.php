<?php

namespace App\Http\Middleware;

use App\Enums\BookingStatus;
use App\Models\Booking;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PreventDoubleBooking
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $ticketId = $request->route('ticket');

        if ($user && $ticketId) {
            $alreadyBooked = Booking::query()
                ->where('user_id', $user->id)
                ->where('ticket_id', $ticketId)
                ->where('status', '!=', BookingStatus::CANCELLED->value)
                ->exists();

            if ($alreadyBooked) {
                return response()->json([
                    'message' => 'You already have an active booking for this ticket.',
                ], Response::HTTP_CONFLICT);
            }
        }

        return $next($request);
    }
}


