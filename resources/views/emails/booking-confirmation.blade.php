<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Confirmation</title>
    <style>
        body { font-family: 'Helvetica Neue', Arial, sans-serif; background: #f4f4f5; margin: 0; padding: 0; }
        .wrapper { max-width: 560px; margin: 40px auto; background: #fff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,.08); }
        .header { background: #4f46e5; padding: 32px 40px; text-align: center; }
        .header h1 { color: #fff; margin: 0; font-size: 22px; }
        .body { padding: 32px 40px; }
        .ref { background: #f0f0ff; border-left: 4px solid #4f46e5; padding: 12px 16px; border-radius: 4px; margin-bottom: 24px; }
        .ref span { font-size: 22px; font-weight: 700; color: #4f46e5; letter-spacing: 2px; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        td { padding: 10px 0; border-bottom: 1px solid #e5e7eb; font-size: 14px; color: #374151; }
        td:last-child { text-align: right; font-weight: 600; }
        .footer { padding: 20px 40px; background: #f9fafb; text-align: center; font-size: 12px; color: #9ca3af; }
    </style>
</head>
<body>
<div class="wrapper">
    <div class="header">
        <h1>🎟 Booking Confirmed!</h1>
    </div>
    <div class="body">
        <p>Hi there,</p>
        <p>Your booking for <strong>{{ $booking->event->name }}</strong> is confirmed. Here are your details:</p>

        <div class="ref">
            Booking Reference: <span>{{ $booking->booking_reference }}</span>
        </div>

        <table>
            <tr>
                <td>Event</td>
                <td>{{ $booking->event->name }}</td>
            </tr>
            <tr>
                <td>Venue</td>
                <td>{{ $booking->event->venue }}</td>
            </tr>
            <tr>
                <td>Date</td>
                <td>{{ $booking->event->event_date->format('D, M j Y \a\t g:i A') }}</td>
            </tr>
            <tr>
                <td>Tickets</td>
                <td>{{ $booking->quantity }}</td>
            </tr>
            <tr>
                <td>Total Paid</td>
                <td>${{ number_format($booking->event->price * $booking->quantity, 2) }}</td>
            </tr>
            <tr>
                <td>Email</td>
                <td>{{ $booking->user_email }}</td>
            </tr>
        </table>

        <p style="margin-top:24px; font-size:14px; color:#6b7280;">
            Keep this email as your ticket. See you there! 🎉
        </p>
    </div>
    <div class="footer">
        &copy; {{ date('Y') }} Ticketing App &middot; This is an automated confirmation email.
    </div>
</div>
</body>
</html>

