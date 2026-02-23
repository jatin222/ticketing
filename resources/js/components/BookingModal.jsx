import React, { useState } from 'react';
import BookingSuccess from './BookingSuccess';

export default function BookingModal({ event, onClose }) {
    const [email, setEmail] = useState('');
    const [quantity, setQuantity] = useState(1);
    const [loading, setLoading] = useState(false);
    const [errors, setErrors] = useState({});
    const [booking, setBooking] = useState(null);

    const total = (parseFloat(event.price) * quantity).toFixed(2);

    async function handleSubmit(e) {
        e.preventDefault();
        setErrors({});
        setLoading(true);

        try {
            const res = await fetch('/api/bookings', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ event_id: event.id, email, quantity }),
            });
            const json = await res.json();

            if (!res.ok) {
                // Laravel validation errors come back as { errors: { field: [...] } }
                if (json.errors) {
                    setErrors(json.errors);
                } else {
                    setErrors({ general: json.message || 'Booking failed.' });
                }
                return;
            }

            setBooking(json.data);
        } catch {
            setErrors({ general: 'Network error. Please try again.' });
        } finally {
            setLoading(false);
        }
    }

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 px-4">
            <div className="bg-white rounded-2xl shadow-xl w-full max-w-md overflow-hidden">
                {booking ? (
                    <BookingSuccess booking={booking} onClose={onClose} />
                ) : (
                    <>
                        <div className="bg-indigo-600 px-6 py-4 flex items-center justify-between">
                            <h2 className="text-white font-semibold text-lg">Book Tickets</h2>
                            <button onClick={onClose} className="text-indigo-200 hover:text-white text-xl leading-none">&times;</button>
                        </div>

                        <form onSubmit={handleSubmit} className="px-6 py-5 space-y-4">
                            <div className="bg-indigo-50 rounded-lg px-4 py-3 text-sm text-indigo-800">
                                <p className="font-semibold">{event.name}</p>
                                <p className="text-indigo-600">{event.venue}</p>
                            </div>

                            {errors.general && (
                                <p className="text-sm text-red-600 bg-red-50 px-3 py-2 rounded-lg">{errors.general}</p>
                            )}

                            <div>
                                <label className="block text-sm font-medium text-gray-700 mb-1">Email address</label>
                                <input
                                    type="email" required value={email}
                                    onChange={e => setEmail(e.target.value)}
                                    placeholder="you@example.com"
                                    className="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-400"
                                />
                                {errors.email && <p className="text-xs text-red-500 mt-1">{errors.email[0]}</p>}
                            </div>

                            <div>
                                <label className="block text-sm font-medium text-gray-700 mb-1">Number of tickets</label>
                                <select
                                    value={quantity} onChange={e => setQuantity(Number(e.target.value))}
                                    className="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-400"
                                >
                                    {[1,2,3,4,5,6,7,8,9,10].map(n => (
                                        <option key={n} value={n} disabled={n > event.available_tickets}>{n}</option>
                                    ))}
                                </select>
                                {errors.quantity && <p className="text-xs text-red-500 mt-1">{errors.quantity[0]}</p>}
                            </div>

                            <div className="flex items-center justify-between pt-1">
                                <span className="text-sm text-gray-500">Total</span>
                                <span className="text-xl font-bold text-indigo-700">${total}</span>
                            </div>

                            <button
                                type="submit" disabled={loading}
                                className="w-full py-2.5 bg-indigo-600 text-white font-medium rounded-lg hover:bg-indigo-700 disabled:opacity-50 transition-colors"
                            >
                                {loading ? 'Processing…' : 'Confirm Booking'}
                            </button>
                        </form>
                    </>
                )}
            </div>
        </div>
    );
}

