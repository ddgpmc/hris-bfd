<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LeaveRequest extends Model
{
    protected $fillable = [
        'user_id',
        'leave_type',
        'start_date',
        'end_date',
        'leave_days',
        'paid_days',
        'unpaid_days',
        'reason',
        'status',
        'review_notes',
        'reviewed_by',
        'reviewed_at',
        'credit_deducted_at',
        'attendance_synced_at',
        'payroll_processed_at',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'leave_days' => 'decimal:2',
            'paid_days' => 'decimal:2',
            'unpaid_days' => 'decimal:2',
            'reviewed_at' => 'datetime',
            'credit_deducted_at' => 'datetime',
            'attendance_synced_at' => 'datetime',
            'payroll_processed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function creditTransactions(): HasMany
    {
        return $this->hasMany(LeaveCreditTransaction::class);
    }
}
