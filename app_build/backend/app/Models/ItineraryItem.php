<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ItineraryItem extends Model
{
    protected $fillable = [
        'trip_day_id',
        'title',
        'description',
        'time',
        'location_name',
        'map_link',
        'sort_order',
        'created_by_user_id',
    ];

    public function day()
    {
        return $this->belongsTo(TripDay::class, 'trip_day_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }
}
