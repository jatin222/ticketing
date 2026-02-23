import React, { useEffect, useState } from 'react';
import EventCard from './EventCard';

export default function EventList({ onBook }) {
    const [events, setEvents] = useState([]);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState(null);

    useEffect(() => {
        fetch('/api/events')
            .then(r => r.json())
            .then(json => setEvents(json.data))
            .catch(() => setError('Failed to load events. Please try again.'))
            .finally(() => setLoading(false));
    }, []);

    if (loading) return (
        <div className="flex justify-center py-20 text-indigo-600">
            <svg className="animate-spin h-8 w-8" viewBox="0 0 24 24" fill="none">
                <circle className="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4"/>
                <path className="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
            </svg>
        </div>
    );

    if (error) return <p className="text-center text-red-500 py-20">{error}</p>;

    if (events.length === 0) return <p className="text-center text-gray-500 py-20">No upcoming events.</p>;

    return (
        <div>
            <h2 className="text-2xl font-bold text-gray-800 mb-6">Upcoming Events</h2>
            <div className="grid gap-6 sm:grid-cols-2">
                {events.map(event => (
                    <EventCard key={event.id} event={event} onBook={onBook} />
                ))}
            </div>
        </div>
    );
}

