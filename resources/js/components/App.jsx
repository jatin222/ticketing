import React, { useState } from 'react';
import EventList from './EventList';
import BookingModal from './BookingModal';

export default function App() {
    const [selectedEvent, setSelectedEvent] = useState(null);

    return (
        <div className="min-h-screen bg-gray-50">
            <header className="bg-indigo-700 shadow">
                <div className="max-w-5xl mx-auto px-4 py-5 flex items-center gap-3">
                    <span className="text-2xl">🎟</span>
                    <h1 className="text-xl font-semibold text-white tracking-tight">Ticketing</h1>
                </div>
            </header>

            <main className="max-w-5xl mx-auto px-4 py-10">
                <EventList onBook={setSelectedEvent} />
            </main>

            {selectedEvent && (
                <BookingModal
                    event={selectedEvent}
                    onClose={() => setSelectedEvent(null)}
                />
            )}
        </div>
    );
}

