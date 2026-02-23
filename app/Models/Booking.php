<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Booking extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_id',
        'user_email',
        'quantity',
        'booking_reference',
    ];

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }
}
