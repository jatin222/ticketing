<?php

namespace Tests\Unit;

use App\Jobs\SendBookingConfirmationEmail;
use App\Models\Event;
use App\Services\BookingService;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class BookingServiceTest extends TestCase
{
    use RefreshDatabase;

    private BookingService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new BookingService();
    }

    // -------------------------------------------------------------------------
    // Happy path
    // -------------------------------------------------------------------------

    public function test_book_creates_booking_and_decrements_available_tickets(): void
    {
        Queue::fake();
        $event = Event::factory()->create(['available_tickets' => 5]);

        $booking = $this->service->book($event->id, 'buyer@example.com', 3);

        $this->assertEquals($event->id, $booking->event_id);
        $this->assertEquals('buyer@example.com', $booking->user_email);
        $this->assertEquals(3, $booking->quantity);
        $this->assertNotEmpty($booking->booking_reference);

        $this->assertDatabaseHas('events', ['id' => $event->id, 'available_tickets' => 2]);
        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'quantity' => 3]);
    }

    // -------------------------------------------------------------------------
    // Oversell / atomic guard
    // -------------------------------------------------------------------------

    public function test_throws_exception_when_tickets_insufficient(): void
    {
        Queue::fake();
        $event = Event::factory()->create(['available_tickets' => 1]);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Not enough tickets available for this event.');

        $this->service->book($event->id, 'buyer@example.com', 2);
    }

    public function test_atomic_guard_prevents_oversell_on_last_ticket(): void
    {
        Queue::fake();
        $event = Event::factory()->create(['available_tickets' => 1]);

        // First call claims the last ticket
        $booking = $this->service->book($event->id, 'first@example.com', 1);
        $this->assertNotNull($booking);

        // Second call must be rejected because available_tickets is now 0
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Not enough tickets available for this event.');

        $this->service->book($event->id, 'second@example.com', 1);
    }

    public function test_available_tickets_never_go_negative(): void
    {
        Queue::fake();
        $event = Event::factory()->create(['available_tickets' => 2]);

        $this->service->book($event->id, 'first@example.com', 2);

        try {
            $this->service->book($event->id, 'second@example.com', 1);
        } catch (Exception) {
            // expected
        }

        $this->assertDatabaseHas('events', ['id' => $event->id, 'available_tickets' => 0]);
    }

    // -------------------------------------------------------------------------
    // Email dispatch
    // -------------------------------------------------------------------------

    public function test_dispatches_confirmation_email_job_after_successful_booking(): void
    {
        Queue::fake();
        $event = Event::factory()->create(['available_tickets' => 10]);

        $booking = $this->service->book($event->id, 'confirm@example.com', 1);

        Queue::assertPushed(
            SendBookingConfirmationEmail::class,
            fn ($job) => $job->booking->id === $booking->id
        );
    }

    public function test_does_not_dispatch_email_when_booking_fails(): void
    {
        Queue::fake();
        $event = Event::factory()->soldOut()->create();

        try {
            $this->service->book($event->id, 'confirm@example.com', 1);
        } catch (Exception) {
            // expected
        }

        Queue::assertNotPushed(SendBookingConfirmationEmail::class);
    }

    // -------------------------------------------------------------------------
    // Booking reference uniqueness
    // -------------------------------------------------------------------------

    public function test_each_booking_gets_a_unique_reference(): void
    {
        Queue::fake();
        $event = Event::factory()->create(['available_tickets' => 100]);

        $ref1 = $this->service->book($event->id, 'a@example.com', 1)->booking_reference;
        $ref2 = $this->service->book($event->id, 'b@example.com', 1)->booking_reference;

        $this->assertNotEquals($ref1, $ref2);
    }
}

