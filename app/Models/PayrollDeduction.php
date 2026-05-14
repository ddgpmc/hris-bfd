<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollDeduction extends Model
{
    use HasFactory;

    protected $fillable = [
        'team_id',
        'name',
        'category',
        'deduction_type',
        'value',
        'is_active',
        'schedule',
        'specific_cutoff_id',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'decimal:2',
            'is_active' => 'boolean',
            'specific_cutoff_id' => 'integer',
        ];
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function specificCutoff(): BelongsTo
    {
        return $this->belongsTo(PayrollCutoff::class, 'specific_cutoff_id');
    }

    public function computeAmount(float $baseAmount): float
    {
        if ($this->deduction_type === 'percentage') {
            return round($baseAmount * ($this->value / 100), 2);
        }

        return (float) $this->value;
    }

    public function scopeForTeam($query, ?int $teamId)
    {
        return $query->where('is_active', true)
            ->where(function ($query) use ($teamId) {
                $query->whereNull('team_id');

                if ($teamId !== null) {
                    $query->orWhere('team_id', $teamId);
                }
            });
    }
}
