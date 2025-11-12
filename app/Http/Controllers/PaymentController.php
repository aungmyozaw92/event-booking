<?php

namespace App\Http\Controllers;

use App\Http\Requests\Payment\StorePaymentRequest;
use App\Http\Resources\PaymentResource;
use App\Services\PaymentService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class PaymentController extends Controller
{
    public function __construct(private readonly PaymentService $paymentService)
    {
    }

    /**
     * Store a mock payment for a booking.
     */
    public function store(StorePaymentRequest $request, string $bookingId): JsonResponse
    {
        try {
            $payment = $this->paymentService->create($bookingId, $request->validated(), $request->user());
        } catch (ModelNotFoundException $e) {
            return response()->json(['message' => 'Booking not found.'], Response::HTTP_NOT_FOUND);
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_FORBIDDEN);
        } catch (ValidationException $e) {
            throw $e;
        }

        return (new PaymentResource($payment))
            ->additional(['message' => 'Payment processed successfully.'])
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Display the specified payment.
     */
    public function show(Request $request, string $paymentId): JsonResponse
    {
        try {
            $payment = $this->paymentService->show($paymentId, $request->user());
        } catch (ModelNotFoundException $e) {
            return response()->json(['message' => 'Payment not found.'], Response::HTTP_NOT_FOUND);
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_FORBIDDEN);
        }

        return (new PaymentResource($payment))
            ->response()
            ->setStatusCode(Response::HTTP_OK);
    }
}


