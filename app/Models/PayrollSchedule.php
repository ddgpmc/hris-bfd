<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PayrollSchedule extends Model
{
    use HasFactory;

    protected $fillable = [
        'team_id',
        'name',
        'frequency',
        'cutoff_days',
        'coverage_days',
        'release_offset_days',
        'generate_from',
        'generate_until',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'cutoff_days' => 'array',
            'coverage_days' => 'integer',
            'release_offset_days' => 'integer',
            'generate_from' => 'date',
            'generate_until' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function cutoffs(): HasMany
    {
        return $this->hasMany(PayrollCutoff::class);
    }

    public function scopeForTeam($query, ?int $teamId)
    {
        return $query->where(function ($query) use ($teamId) {
            $query->whereNull('team_id');

            if ($teamId !== null) {
                $query->orWhere('team_id', $teamId);
            }
        });
    }
}
