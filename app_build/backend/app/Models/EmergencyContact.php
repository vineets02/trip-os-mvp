<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmergencyContact extends Model
{
    protected $fillable = [
        'trip_id',
        'name',
        'relationship',
        'phone',
        'email',
        'notes',
    ];

    public function trip()
    {
        return $this->belongsTo(Trip::class);
    }
}
