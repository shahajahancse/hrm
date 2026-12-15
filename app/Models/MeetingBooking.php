<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MeetingBooking extends Model
{
    protected $fillable = ['company_id', 'meeting_room_id', 'booked_by', 'title', 'booking_date', 'start_time', 'end_time'];

    protected function casts(): array
    {
        return ['booking_date' => 'date'];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(MeetingRoom::class, 'meeting_room_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'booked_by');
    }
}
