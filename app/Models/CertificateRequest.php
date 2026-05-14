<?php

namespace App\Models;

use App\Models\AttendanceRecord;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CertificateRequest extends Model
{
    protected $fillable = [
        'user_id',
        'start_date',
        'end_date',
        'purpose',
        'status',
        'review_notes',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'reviewed_at' => 'datetime',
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

    public function applyToAttendance(): int
    {
        $user = $this->user;

        if (! $user) {
            return 0;
        }

        $createdOrUpdated = 0;
        $shiftStart = $user->shift_start_time ?: '09:00';
        $shiftEnd = $user->shift_end_time ?: '18:00';

        foreach (CarbonPeriod::create($this->start_date, $this->end_date) as $date) {
            $workDate = CarbonImmutable::instance($date)->startOfDay();
            $clockInAt = $workDate->setTimeFromTimeString($shiftStart);
            $clockOutAt = $workDate->setTimeFromTimeString($shiftEnd);

            if ($clockOutAt->lessThanOrEqualTo($clockInAt)) {
                $clockOutAt = $clockOutAt->addDay();
            }

            $record = AttendanceRecord::firstOrNew([
                'user_id' => $user->id,
                'work_date' => $workDate->toDateString(),
            ]);

            $record->forceFill([
                'clock_in_at' => $record->clock_in_at ?: $clockInAt,
                'clock_out_at' => $record->clock_out_at ?: $clockOutAt,
                'source_type' => 'certificate_request',
                'source_id' => $this->id,
                'remarks' => $this->purpose ?: 'Certificate of Attendance approved',
            ])->save();

            $createdOrUpdated++;
        }

        return $createdOrUpdated;
    }
}

