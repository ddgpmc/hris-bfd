<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'team_id',
        'department_id',
        'shift_start_time',
        'shift_end_time',
        'salary_rate',
        'salary_type',
        'employment_type',
        'base_salary',
        'daily_rate',
        'hourly_rate',
        'non_taxable_allowance',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'salary_rate' => 'decimal:2',
            'base_salary' => 'decimal:2',
            'daily_rate' => 'decimal:2',
            'hourly_rate' => 'decimal:2',
            'non_taxable_allowance' => 'decimal:2',
        ];
    }

    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function managedTeams(): HasMany
    {
        return $this->hasMany(Team::class, 'manager_id');
    }

    public function managedDepartments(): HasMany
    {
        return $this->hasMany(Department::class, 'manager_id');
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    public function leaveCreditBalances(): HasMany
    {
        return $this->hasMany(LeaveCreditBalance::class);
    }

    public function leaveCreditTransactions(): HasMany
    {
        return $this->hasMany(LeaveCreditTransaction::class);
    }

    public function certificateRequests(): HasMany
    {
        return $this->hasMany(CertificateRequest::class);
    }

    public function canAccessFeature(string $feature): bool
    {
        return $this->hasRole('Super Admin') || $this->can($feature);
    }

    /**
     * @param  array<int, string>  $features
     */
    public function canAccessAnyFeature(array $features): bool
    {
        return collect($features)->contains(
            fn (string $feature): bool => $this->canAccessFeature($feature),
        );
    }

    public function scheduleLabel(): string
    {
        return $this->timeLabel($this->shift_start_time).' - '.$this->timeLabel($this->shift_end_time);
    }

    private function timeLabel(?string $time): string
    {
        if (! $time) {
            return '--:--';
        }

        return CarbonImmutable::createFromFormat(
            str($time)->substrCount(':') === 2 ? 'H:i:s' : 'H:i',
            $time,
        )->format('h:i A');
    }
}
