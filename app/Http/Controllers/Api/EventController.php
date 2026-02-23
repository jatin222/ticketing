<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\Http\JsonResponse;

class EventController extends Controller
{
    public function index(): JsonResponse
    {
        $events = Event::query()
            ->where('event_date', '>', now())
            ->orderBy('event_date')
            ->get();

        return response()->json(['data' => $events]);
    }

    public function show(Event $event): JsonResponse
    {
        return response()->json(['data' => $event]);
    }
}

