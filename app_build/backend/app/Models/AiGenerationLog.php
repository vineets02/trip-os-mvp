<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiGenerationLog extends Model
{
    protected $fillable = [
        'trip_id',
        'feature',
        'model',
        'prompt_hash',
        'response_payload',
        'error_message',
        'token_count',
        'status',
        'created_by_user_id',
        'expires_at',
    ];

    protected $casts = [
        'response_payload' => 'array',
        'expires_at' => 'datetime',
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
