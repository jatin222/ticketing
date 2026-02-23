<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Event>
 */
class EventFactory extends Factory
{
    public function definition(): array
    {
        $total = $this->faker->numberBetween(50, 500);

        return [
            'name'               => $this->faker->sentence(3),
            'description'        => $this->faker->paragraph(),
            'venue'              => $this->faker->city() . ' Arena',
            'event_date'         => $this->faker->dateTimeBetween('+1 week', '+6 months'),
            'price'              => $this->faker->randomFloat(2, 10, 250),
            'total_tickets'      => $total,
            'available_tickets'  => $total,
        ];
    }

    public function soldOut(): static
    {
        return $this->state(fn (array $attributes) => [
            'available_tickets' => 0,
        ]);
    }
}

