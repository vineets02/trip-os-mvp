<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TripActivityLog extends Model
{
    protected $fillable = [
        'trip_id',
        'user_id',
        'actor_name',
        'event_type',
        'description',
        'meta',
    ];

    protected $casts = [
        'meta' => 'array',
    ];

    public function trip()
    {
        return $this->belongsTo(Trip::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
