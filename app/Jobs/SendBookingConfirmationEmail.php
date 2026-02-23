<?php

namespace App\Jobs;

use App\Mail\BookingConfirmationMail;
use App\Models\Booking;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class SendBookingConfirmationEmail implements ShouldQueue
{
    use Queueable;

    /**
     * Retry up to 3 times with exponential back-off.
     * This keeps the booking fast (HTTP response returns immediately)
     * while the email is sent asynchronously.
     */
    public int $tries = 3;

    public function __construct(public readonly Booking $booking) {}

    public function handle(): void
    {
        Mail::to($this->booking->user_email)
            ->send(new BookingConfirmationMail($this->booking));
    }

    public function backoff(): array
    {
        return [10, 30, 60]; // seconds between retries
    }
}

