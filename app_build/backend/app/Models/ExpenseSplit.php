<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExpenseSplit extends Model
{
    protected $fillable = [
        'expense_id',
        'user_id',
        'paid_by_user_id',
        'share_amount',
        'is_settled',
        'settled_at',
    ];

    protected $casts = [
        'share_amount' => 'decimal:2',
        'is_settled'   => 'boolean',
        'settled_at'   => 'datetime',
    ];

    public function expense()
    {
        return $this->belongsTo(Expense::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function paidBy()
    {
        return $this->belongsTo(User::class, 'paid_by_user_id');
    }
}
