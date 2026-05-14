<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollCutoff extends Model
{
    use HasFactory;

    protected $fillable = [
        'team_id',
        'payroll_schedule_id',
        'name',
        'cutoff_type',
        'cutoff_day',
        'period_start',
        'period_end',
        'release_date',
        'late_grace_minutes',
        'late_deduction_minutes',
        'absent_deduction_multiplier',
        'is_active',
        'status',
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'release_date' => 'date',
        'payroll_schedule_id' => 'integer',
        'cutoff_day' => 'integer',
        'late_grace_minutes' => 'integer',
        'late_deduction_minutes' => 'integer',
        'absent_deduction_multiplier' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(PayrollSchedule::class, 'payroll_schedule_id');
    }

    public function scopeForTeam($query, ?int $teamId)
    {
        return $query->where(function ($query) use ($teamId) {
            $query->whereNull('team_id');

            if ($teamId !== null) {
                $query->orWhere('team_id', $teamId);
            }
        })->where('is_active', true);
    }
}
