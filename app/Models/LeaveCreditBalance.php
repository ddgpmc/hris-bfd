<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LeaveCreditBalance extends Model
{
    protected $fillable = [
        'user_id',
        'leave_type',
        'year',
        'total_credits',
        'used_credits',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'total_credits' => 'decimal:2',
            'used_credits' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(LeaveCreditTransaction::class);
    }

    public function remainingCredits(): float
    {
        return max(0, (float) $this->total_credits - (float) $this->used_credits);
    }
}
