<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use App\Models\PayrollCutoff;
use App\Models\PayrollRecord;
use App\Models\Team;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeaveCreditHolidayTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-05-13 09:00:00');
        $this->seed(RoleSeeder::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_leave_credits_are_split_deducted_and_sent_to_payroll(): void
    {
        [$team, $department, $admin, $manager, $finance, $employee] = $this->teamUsers();

        $this->actingAs($admin)
            ->post(route('admin.leave-credits.store'), [
                'user_id' => $employee->id,
                'leave_type' => 'Vacation Leave',
                'year' => 2026,
                'action' => 'add',
                'amount' => 1,
            ])
            ->assertRedirect();

        $this->actingAs($employee)
            ->post(route('leave-requests.store'), [
                'leave_type' => 'Vacation Leave',
                'start_date' => '2026-05-18',
                'end_date' => '2026-05-19',
                'reason' => 'Family appointment',
            ])
            ->assertRedirect();

        $leaveRequest = LeaveRequest::where('user_id', $employee->id)->firstOrFail();

        $this->actingAs($manager)
            ->patch(route('manager.leave-requests.update', $leaveRequest), [
                'status' => 'Approved',
                'review_notes' => 'Approved',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('leave_credit_balances', [
            'user_id' => $employee->id,
            'leave_type' => 'Vacation Leave',
            'year' => 2026,
            'total_credits' => 1,
            'used_credits' => 1,
        ]);
        $this->assertDatabaseHas('leave_requests', [
            'id' => $leaveRequest->id,
            'status' => 'Approved',
            'leave_days' => 2,
            'paid_days' => 1,
            'unpaid_days' => 1,
        ]);
        $this->assertDatabaseHas('attendance_records', [
            'user_id' => $employee->id,
            'work_date' => '2026-05-18 00:00:00',
            'source_type' => 'paid_leave',
            'source_id' => $leaveRequest->id,
        ]);
        $this->assertDatabaseHas('attendance_records', [
            'user_id' => $employee->id,
            'work_date' => '2026-05-19 00:00:00',
            'source_type' => 'unpaid_leave',
            'source_id' => $leaveRequest->id,
        ]);

        $cutoff = PayrollCutoff::create([
            'team_id' => $team->id,
            'name' => 'Leave Payroll',
            'cutoff_type' => 'Semi-Monthly',
            'cutoff_day' => 25,
            'period_start' => '2026-05-18',
            'period_end' => '2026-05-19',
            'release_date' => '2026-05-22',
            'is_active' => true,
        ]);

        $this->actingAs($finance)
            ->post(route('finance.payroll.generate'), ['cutoff_id' => $cutoff->id])
            ->assertRedirect(route('finance.payroll.index', ['cutoff_id' => $cutoff->id]));

        $record = PayrollRecord::where('user_id', $employee->id)->firstOrFail();

        $this->assertSame(1, $record->attendance_summary['paid_leave_days']);
        $this->assertSame(1, $record->attendance_summary['unpaid_leave_days']);
        $this->assertSame(100.0, (float) $record->attendance_summary['unpaid_leave_deduction']);
        $this->assertSame(100.0, (float) $record->total_deductions);
    }

    public function test_holidays_are_recognized_in_payroll(): void
    {
        [$team, $department, $admin, $manager, $finance, $employee] = $this->teamUsers();

        Holiday::create([
            'name' => 'Company Foundation Day',
            'holiday_date' => '2026-05-18',
            'holiday_type' => Holiday::TYPE_PAID,
        ]);
        Holiday::create([
            'name' => 'Maintenance Shutdown',
            'holiday_date' => '2026-05-19',
            'holiday_type' => Holiday::TYPE_UNPAID,
        ]);

        $cutoff = PayrollCutoff::create([
            'team_id' => $team->id,
            'name' => 'Holiday Payroll',
            'cutoff_type' => 'Semi-Monthly',
            'cutoff_day' => 25,
            'period_start' => '2026-05-18',
            'period_end' => '2026-05-19',
            'release_date' => '2026-05-22',
            'is_active' => true,
        ]);

        $this->actingAs($finance)
            ->post(route('finance.payroll.generate'), ['cutoff_id' => $cutoff->id])
            ->assertRedirect(route('finance.payroll.index', ['cutoff_id' => $cutoff->id]));

        $record = PayrollRecord::where('user_id', $employee->id)->firstOrFail();

        $this->assertSame(1, $record->attendance_summary['paid_holiday_days']);
        $this->assertSame(1, $record->attendance_summary['unpaid_holiday_days']);
        $this->assertSame(100.0, (float) $record->attendance_summary['unpaid_holiday_deduction']);
        $this->assertSame(100.0, (float) $record->attendance_summary['paid_holiday_adjustment']);
    }

    public function test_admin_can_select_country_to_auto_populate_and_add_holidays(): void
    {
        [$team, $department, $admin] = $this->teamUsers();

        $this->actingAs($admin)
            ->get(route('admin.holidays.index', [
                'country_code' => 'SG',
                'month' => '2026-08',
            ]))
            ->assertOk()
            ->assertSee('Singapore')
            ->assertSee('National Day');

        $this->assertDatabaseHas('holidays', [
            'country_code' => 'SG',
            'holiday_date' => '2026-08-09 00:00:00',
            'name' => 'National Day',
            'source' => Holiday::SOURCE_PRESET,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.holidays.store'), [
                'name' => 'Company Wellness Day',
                'holiday_date' => '2026-08-14',
                'holiday_type' => Holiday::TYPE_SPECIAL,
                'country_code' => 'SG',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('holidays', [
            'country_code' => 'SG',
            'holiday_date' => '2026-08-14 00:00:00',
            'name' => 'Company Wellness Day',
            'source' => Holiday::SOURCE_MANUAL,
        ]);
    }

    private function teamUsers(): array
    {
        $team = Team::create(['name' => 'Operations']);
        $admin = User::factory()->create(['team_id' => $team->id]);
        $admin->assignRole('Admin');

        $manager = User::factory()->create(['team_id' => $team->id]);
        $manager->assignRole('Manager');

        $department = Department::create([
            'team_id' => $team->id,
            'name' => 'Support',
            'manager_id' => $manager->id,
        ]);

        $finance = User::factory()->create(['team_id' => $team->id]);
        $finance->assignRole('Finance');

        $employee = User::factory()->create([
            'team_id' => $team->id,
            'department_id' => $department->id,
            'salary_rate' => 1000,
            'salary_type' => 'Monthly',
            'daily_rate' => 100,
            'hourly_rate' => 12.5,
        ]);
        $employee->assignRole('User');

        return [$team, $department, $admin, $manager, $finance, $employee];
    }
}
