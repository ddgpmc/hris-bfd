<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceRecord extends Model
{
    protected $fillable = [
        'user_id',
        'work_date',
        'clock_in_at',
        'clock_out_at',
        'source_type',
        'source_id',
        'remarks',
    ];

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'clock_in_at' => 'datetime',
            'clock_out_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scheduledClockInAt(): ?CarbonInterface
    {
        if (! $this->user?->shift_start_time || ! $this->work_date) {
            return null;
        }

        return $this->work_date
            ->copy()
            ->setTimeFromTimeString($this->user->shift_start_time);
    }

    public function isLate(): bool
    {
        $scheduledClockInAt = $this->scheduledClockInAt();

        return $scheduledClockInAt
            && $this->clock_in_at
            && $this->clock_in_at->greaterThan($scheduledClockInAt);
    }

    public function lateMinutes(): int
    {
        $scheduledClockInAt = $this->scheduledClockInAt();

        if (! $scheduledClockInAt || ! $this->clock_in_at || ! $this->isLate()) {
            return 0;
        }

        return (int) $scheduledClockInAt->diffInMinutes($this->clock_in_at);
    }

    public function totalMinutes(): int
    {
        if (! $this->clock_in_at || ! $this->clock_out_at) {
            return 0;
        }

        return (int) $this->clock_in_at->diffInMinutes($this->clock_out_at);
    }

    public function totalHoursLabel(): string
    {
        $minutes = $this->totalMinutes();

        if ($minutes === 0) {
            return '--:--';
        }

        $hours = intdiv($minutes, 60);
        $remainingMinutes = $minutes % 60;

        return sprintf('%02d:%02d', $hours, $remainingMinutes);
    }

    public function sourceLabel(): string
    {
        return match ($this->source_type) {
            'certificate_request' => 'Certificate of Attendance',
            'paid_leave' => 'Paid leave',
            'unpaid_leave' => 'Unpaid leave',
            default => 'Manual attendance',
        };
    }

    public function attendanceStatus(): string
    {
        if ($this->source_type === 'paid_leave') {
            return 'Paid leave';
        }

        if ($this->source_type === 'unpaid_leave') {
            return 'Unpaid leave';
        }

        if ($this->source_type === 'certificate_request' && $this->clock_in_at && $this->clock_out_at) {
            return 'Certified attendance';
        }

        if (! $this->clock_in_at) {
            return 'No entry';
        }

        if (! $this->clock_out_at) {
            return 'Missing clock out';
        }

        if ($this->isLate()) {
            return 'Late';
        }

        return 'On time';
    }
}
