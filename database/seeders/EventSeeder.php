<?php

namespace Database\Seeders;

use App\Models\Event;
use Illuminate\Database\Seeder;

class EventSeeder extends Seeder
{
    public function run(): void
    {
        $events = [
            [
                'name'              => 'Laravel Live 2026',
                'description'       => 'The premier PHP & Laravel conference featuring world-class speakers, workshops, and networking with the global community.',
                'venue'             => 'Convention Center, San Francisco',
                'event_date'        => now()->addDays(30),
                'price'             => 99.00,
                'total_tickets'     => 300,
                'available_tickets' => 300,
            ],
            [
                'name'              => 'React Summit',
                'description'       => 'Dive deep into the React ecosystem. Talks on performance, state management, server components, and the future of frontend.',
                'venue'             => 'Tech Hub, New York',
                'event_date'        => now()->addDays(45),
                'price'             => 149.00,
                'total_tickets'     => 500,
                'available_tickets' => 500,
            ],
            [
                'name'              => 'Open Source Gala',
                'description'       => 'Celebrating open-source contributors worldwide. An evening of demos, awards, and community-driven innovation.',
                'venue'             => 'The Grand Hall, Austin',
                'event_date'        => now()->addDays(60),
                'price'             => 49.00,
                'total_tickets'     => 200,
                'available_tickets' => 200,
            ],
            [
                'name'              => 'DevOps Days',
                'description'       => 'Hands-on workshops covering CI/CD, Kubernetes, infrastructure as code, and cloud-native deployments.',
                'venue'             => 'Innovation Park, Seattle',
                'event_date'        => now()->addDays(75),
                'price'             => 79.00,
                'total_tickets'     => 150,
                'available_tickets' => 150,
            ],
        ];

        foreach ($events as $event) {
            Event::create($event);
        }
    }
}

