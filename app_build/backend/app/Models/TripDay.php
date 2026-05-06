<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TripDay extends Model
{
    protected $fillable = [
        'trip_id',
        'date',
        'day_number',
        'theme_title',
    ];

    protected $casts = [
        'date' => 'date',
    ];

    public function trip()
    {
        return $this->belongsTo(Trip::class);
    }

    public function itineraryItems()
    {
        return $this->hasMany(ItineraryItem::class)->orderBy('sort_order');
    }

    /**
     * Alias used by controllers and eager-loading throughout the app.
     */
    public function activities()
    {
        return $this->itineraryItems();
    }
}
