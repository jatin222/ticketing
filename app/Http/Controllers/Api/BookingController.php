<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\BookingRequest;
use App\Services\BookingService;
use Exception;
use Illuminate\Http\JsonResponse;

class BookingController extends Controller
{
    public function store(BookingRequest $request, BookingService $bookingService): JsonResponse
    {
        try {
            $booking = $bookingService->book(
                $request->integer('event_id'),
                $request->string('email')->toString(),
                $request->integer('quantity')
            );

            return response()->json([
                'success' => true,
                'message' => 'Booking confirmed!',
                'data'    => $booking->load('event'),
            ], 201);

        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
