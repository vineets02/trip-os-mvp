<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Note extends Model
{
    protected $fillable = [
        'trip_id',
        'title',
        'content',
        'is_locked',
        'share_settings',
        'created_by_user_id',
    ];

    protected $casts = [
        'is_locked' => 'boolean',
    ];

    public function trip()
    {
        return $this->belongsTo(Trip::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }
}
