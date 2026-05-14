<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveCreditTransaction extends Model
{
    protected $fillable = [
        'leave_credit_balance_id',
        'user_id',
        'leave_request_id',
        'type',
        'amount',
        'balance_before',
        'balance_after',
        'remarks',
        'transacted_by',
        'transaction_date',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'balance_before' => 'decimal:2',
            'balance_after' => 'decimal:2',
            'transaction_date' => 'date',
        ];
    }

    public function balance(): BelongsTo
    {
        return $this->belongsTo(LeaveCreditBalance::class, 'leave_credit_balance_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function leaveRequest(): BelongsTo
    {
        return $this->belongsTo(LeaveRequest::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'transacted_by');
    }
}
