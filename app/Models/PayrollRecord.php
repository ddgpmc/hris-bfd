<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollRecord extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'team_id',
        'payroll_cutoff_id',
        'period_start',
        'period_end',
        'salary_type',
        'base_salary',
        'daily_rate',
        'hourly_rate',
        'days_present',
        'days_absent',
        'late_count',
        'total_hours',
        'gross_pay',
        'non_taxable_allowance',
        'total_deductions',
        'net_pay',
        'deductions',
        'attendance_summary',
        'status',
        'finalized_at',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'base_salary' => 'decimal:2',
            'daily_rate' => 'decimal:2',
            'hourly_rate' => 'decimal:2',
            'gross_pay' => 'decimal:2',
            'non_taxable_allowance' => 'decimal:2',
            'total_deductions' => 'decimal:2',
            'net_pay' => 'decimal:2',
            'payroll_cutoff_id' => 'integer',
            'deductions' => 'array',
            'attendance_summary' => 'array',
            'finalized_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function cutoff(): BelongsTo
    {
        return $this->belongsTo(PayrollCutoff::class, 'payroll_cutoff_id');
    }
}
