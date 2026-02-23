<?php

namespace Database\Factories;

use App\Models\Event;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Booking>
 */
class BookingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'event_id'          => Event::factory(),
            'user_email'        => $this->faker->safeEmail(),
            'quantity'          => $this->faker->numberBetween(1, 4),
            'booking_reference' => strtoupper(Str::random(10)),
        ];
    }
}

