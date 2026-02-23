import React from 'react';

export default function BookingSuccess({ booking, onClose }) {
    const event = booking.event;
    const date = new Date(event.event_date);

    return (
        <div className="px-6 py-8 text-center space-y-4">
            <div className="text-5xl">🎉</div>
            <h2 className="text-xl font-bold text-gray-800">You're booked!</h2>
            <p className="text-gray-500 text-sm">
                A confirmation email has been sent to <strong>{booking.user_email}</strong>.
            </p>

            <div className="bg-indigo-50 border border-indigo-200 rounded-xl px-5 py-4 text-left space-y-2 text-sm">
                <div className="flex justify-between">
                    <span className="text-gray-500">Reference</span>
                    <span className="font-mono font-bold text-indigo-700 tracking-widest">{booking.booking_reference}</span>
                </div>
                <div className="flex justify-between">
                    <span className="text-gray-500">Event</span>
                    <span className="font-medium text-gray-800">{event.name}</span>
                </div>
                <div className="flex justify-between">
                    <span className="text-gray-500">Venue</span>
                    <span className="text-gray-700">{event.venue}</span>
                </div>
                <div className="flex justify-between">
                    <span className="text-gray-500">Date</span>
                    <span className="text-gray-700">
                        {date.toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric', year: 'numeric' })}
                    </span>
                </div>
                <div className="flex justify-between">
                    <span className="text-gray-500">Tickets</span>
                    <span className="text-gray-700">{booking.quantity}</span>
                </div>
                <div className="flex justify-between font-semibold pt-1 border-t border-indigo-200">
                    <span className="text-gray-700">Total Paid</span>
                    <span className="text-indigo-700">${(parseFloat(event.price) * booking.quantity).toFixed(2)}</span>
                </div>
            </div>

            <button
                onClick={onClose}
                className="mt-2 w-full py-2.5 bg-indigo-600 text-white font-medium rounded-lg hover:bg-indigo-700 transition-colors"
            >
                Done
            </button>
        </div>
    );
}

