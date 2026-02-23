import React from 'react';

export default function EventCard({ event, onBook }) {
    const date = new Date(event.event_date);
    const soldOut = event.available_tickets === 0;

    return (
        <div className="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden flex flex-col">
            <div className="bg-indigo-600 px-5 py-4">
                <h3 className="text-lg font-semibold text-white leading-tight">{event.name}</h3>
            </div>

            <div className="px-5 py-4 flex-1 space-y-2 text-sm text-gray-600">
                <p className="flex items-center gap-2">
                    <span>📅</span>
                    {date.toLocaleDateString('en-US', { weekday: 'short', year: 'numeric', month: 'short', day: 'numeric' })}
                    &nbsp;·&nbsp;
                    {date.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' })}
                </p>
                <p className="flex items-center gap-2"><span>📍</span>{event.venue}</p>
                <p className="flex items-center gap-2">
                    <span>🎟</span>
                    {soldOut
                        ? <span className="text-red-500 font-medium">Sold Out</span>
                        : <span>{event.available_tickets} tickets left</span>
                    }
                </p>
                {event.description && (
                    <p className="text-gray-500 pt-1 line-clamp-2">{event.description}</p>
                )}
            </div>

            <div className="px-5 pb-5 flex items-center justify-between">
                <span className="text-xl font-bold text-indigo-700">
                    ${parseFloat(event.price).toFixed(2)}
                </span>
                <button
                    onClick={() => onBook(event)}
                    disabled={soldOut}
                    className="px-4 py-2 rounded-lg text-sm font-medium bg-indigo-600 text-white hover:bg-indigo-700 disabled:opacity-40 disabled:cursor-not-allowed transition-colors"
                >
                    {soldOut ? 'Sold Out' : 'Book Now'}
                </button>
            </div>
        </div>
    );
}

