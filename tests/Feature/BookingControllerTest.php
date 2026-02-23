<?php

namespace Tests\Feature;

use App\Jobs\SendBookingConfirmationEmail;
use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class BookingControllerTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    private function validPayload(int $eventId, int $quantity = 2): array
    {
        return [
            'event_id' => $eventId,
            'email'    => 'buyer@example.com',
            'quantity' => $quantity,
        ];
    }

    // -------------------------------------------------------------------------
    // Happy path
    // -------------------------------------------------------------------------

    public function test_successful_booking_returns_201_with_booking_data(): void
    {
        Queue::fake();
        $event = Event::factory()->create(['available_tickets' => 10]);

        $response = $this->postJson('/api/bookings', $this->validPayload($event->id));

        $response->assertStatus(201)
                 ->assertJsonPath('success', true)
                 ->assertJsonPath('data.event_id', $event->id)
                 ->assertJsonStructure(['data' => ['booking_reference', 'user_email', 'quantity']]);

        $this->assertDatabaseHas('bookings', ['event_id' => $event->id, 'quantity' => 2]);
        $this->assertDatabaseHas('events',   ['id' => $event->id, 'available_tickets' => 8]);

        Queue::assertPushed(SendBookingConfirmationEmail::class);
    }

    // -------------------------------------------------------------------------
    // Oversell prevention
    // -------------------------------------------------------------------------

    public function test_booking_fails_when_not_enough_tickets(): void
    {
        Queue::fake();
        $event = Event::factory()->create(['available_tickets' => 1]);

        $response = $this->postJson('/api/bookings', $this->validPayload($event->id, 2));

        $response->assertStatus(422)
                 ->assertJsonPath('success', false)
                 ->assertJsonPath('message', 'Not enough tickets available for this event.');

        $this->assertDatabaseMissing('bookings', ['event_id' => $event->id]);
        $this->assertDatabaseHas('events', ['id' => $event->id, 'available_tickets' => 1]);
        Queue::assertNotPushed(SendBookingConfirmationEmail::class);
    }

    public function test_booking_fails_for_sold_out_event(): void
    {
        Queue::fake();
        $event = Event::factory()->soldOut()->create();

        $response = $this->postJson('/api/bookings', $this->validPayload($event->id, 1));

        $response->assertStatus(422)
                 ->assertJsonPath('success', false);
        Queue::assertNotPushed(SendBookingConfirmationEmail::class);
    }

    // -------------------------------------------------------------------------
    // Input validation
    // -------------------------------------------------------------------------

    public function test_validation_rejects_missing_fields(): void
    {
        $response = $this->postJson('/api/bookings', []);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['event_id', 'email', 'quantity']);
    }

    public function test_validation_rejects_nonexistent_event(): void
    {
        $response = $this->postJson('/api/bookings', [
            'event_id' => 9999,
            'email'    => 'buyer@example.com',
            'quantity' => 1,
        ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['event_id']);
    }

    public function test_validation_rejects_quantity_above_ten(): void
    {
        $event = Event::factory()->create(['available_tickets' => 100]);

        $response = $this->postJson('/api/bookings', [
            'event_id' => $event->id,
            'email'    => 'buyer@example.com',
            'quantity' => 11,
        ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['quantity']);
    }

    public function test_validation_rejects_quantity_below_one(): void
    {
        $event = Event::factory()->create();

        $response = $this->postJson('/api/bookings', [
            'event_id' => $event->id,
            'email'    => 'buyer@example.com',
            'quantity' => 0,
        ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['quantity']);
    }

    // -------------------------------------------------------------------------
    // Rate limiting
    // -------------------------------------------------------------------------

    public function test_rate_limiter_returns_429_after_exceeding_limit(): void
    {
        Queue::fake();
        $event = Event::factory()->create(['available_tickets' => 1000]);

        // Exhaust the 20-requests-per-minute limit
        for ($i = 0; $i < 20; $i++) {
            $this->postJson('/api/bookings', [
                'event_id' => $event->id,
                'email'    => "user{$i}@example.com",
                'quantity' => 1,
            ]);
        }

        // The 21st request must be throttled
        $response = $this->postJson('/api/bookings', [
            'event_id' => $event->id,
            'email'    => 'over@example.com',
            'quantity' => 1,
        ]);

        $response->assertStatus(429);
    }
}

