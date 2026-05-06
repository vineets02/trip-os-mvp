<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChecklistItem extends Model
{
    protected $fillable = [
        'trip_id',
        'category_id',
        'name',
        'is_checked',
        'is_shared',
        'share_settings',
        'assigned_user_id',
        'created_by_user_id',
    ];

    protected $casts = [
        'is_checked' => 'boolean',
        'is_shared' => 'boolean',
    ];

    public function trip()
    {
        return $this->belongsTo(Trip::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function assignedUser()
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }
}
