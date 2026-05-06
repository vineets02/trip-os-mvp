<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    protected $fillable = [
        'trip_id',
        'category_id',
        'amount',
        'currency',
        'description',
        'date',
        'type',
        'payment_method',
        'created_by_user_id',
        'converted_amount',
        'trip_currency',
        'exchange_rate',
        'exchange_rate_date',
    ];

    protected $casts = [
        'date'               => 'date',
        'amount'             => 'decimal:2',
        'converted_amount'   => 'decimal:2',
        'exchange_rate'      => 'decimal:6',
        'exchange_rate_date' => 'datetime',
    ];

    public function trip()
    {
        return $this->belongsTo(Trip::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function splits()
    {
        return $this->hasMany(ExpenseSplit::class);
    }
}

