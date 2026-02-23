<?php

namespace App\Services;

use App\Jobs\SendBookingConfirmationEmail;
use App\Models\Booking;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BookingService
{
    public function book(int $eventId, string $email, int $quantity): Booking
    {
        $booking = DB::transaction(function () use ($eventId, $email, $quantity) {

            /**
             * Atomic single-query decrement with availability guard.
             *
             * This WHERE-guarded UPDATE is the core of our high-demand safety:
             * the database itself is the serialisation point — no application-level
             * lock is needed. Concurrent requests that arrive at the same time will
             * each execute this query; the DB engine serialises writes to the row,
             * so only one request at a time decrements the counter. Any request
             * that finds available_tickets < $quantity returns 0 affected rows and
             * receives an error, preventing any oversell.
             */
            $affected = DB::update(
                'UPDATE events
                 SET available_tickets = available_tickets - ?
                 WHERE id = ? AND available_tickets >= ?',
                [$quantity, $eventId, $quantity]
            );

            if ($affected === 0) {
                throw new Exception('Not enough tickets available for this event.');
            }

            return Booking::create([
                'event_id'          => $eventId,
                'user_email'        => $email,
                'quantity'          => $quantity,
                'booking_reference' => strtoupper(Str::random(10)),
            ]);
        });

        // Dispatch confirmation email asynchronously so the HTTP response
        // is not delayed by mail delivery. The job is retried up to 3 times
        // with exponential back-off if the mailer is unavailable.
        SendBookingConfirmationEmail::dispatch($booking->load('event'));

        return $booking;
    }
}
