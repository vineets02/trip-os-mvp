<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    protected $fillable = [
        'trip_id',
        'trip_day_id',
        'type',
        'reference_number',
        'details',
        'provider_name',
        'start_time',
        'end_time',
    ];

    protected $casts = [
        'details' => 'array',
        'start_time' => 'datetime',
        'end_time' => 'datetime',
    ];

    public function trip()
    {
        return $this->belongsTo(Trip::class);
    }

    public function day()
    {
        return $this->belongsTo(TripDay::class, 'trip_day_id');
    }
}
