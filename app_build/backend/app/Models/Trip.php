<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Trip extends Model
{
    protected $fillable = [
        'name',
        'destination',
        'start_date',
        'end_date',
        'total_budget',
        'currency',
        'cover_image_path',
        'invite_code',
        'invite_expiry',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'invite_expiry' => 'datetime',
        'total_budget' => 'decimal:2',
    ];

    protected $appends = ['days_count', 'days_until'];

    public function getDaysCountAttribute()
    {
        if (!$this->start_date || !$this->end_date) return 0;
        $start = \Carbon\Carbon::parse($this->start_date);
        $end = \Carbon\Carbon::parse($this->end_date);
        return $start->diffInDays($end) + 1;
    }

    public function getDaysUntilAttribute()
    {
        if (!$this->start_date) return null;
        $now = \Carbon\Carbon::now()->startOfDay();
        $start = \Carbon\Carbon::parse($this->start_date)->startOfDay();
        
        if ($now->gt($start)) return 0;
        return $now->diffInDays($start);
    }

    public function users()
    {
        return $this->belongsToMany(User::class)->withPivot('role')->withTimestamps();
    }

    public function days()
    {
        return $this->hasMany(TripDay::class)->orderBy('day_number');
    }

    public function expenses()
    {
        return $this->hasMany(Expense::class);
    }

    public function checklistItems()
    {
        return $this->hasMany(ChecklistItem::class);
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function documents()
    {
        return $this->hasMany(Document::class);
    }

    public function notes()
    {
        return $this->hasMany(Note::class);
    }

    public function emergencyContacts()
    {
        return $this->hasMany(EmergencyContact::class);
    }

    public function reminders()
    {
        return $this->hasMany(Reminder::class);
    }
}
