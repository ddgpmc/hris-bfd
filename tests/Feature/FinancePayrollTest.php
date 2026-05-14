<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\PayrollCutoff;
use App\Models\PayrollDeduction;
use App\Models\PayrollRecord;
use App\Models\Team;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinancePayrollTest extends TestCase
{
    use RefreshDatabase;

    public function test_finance_user_can_view_payroll_dashboard(): void
    {
        $this->seed(RoleSeeder::class);

        $team = Team::create(['name' => 'Payroll']);
        $otherTeam = Team::create(['name' => 'Other Team']);

        $finance = User::factory()->create(['team_id' => $team->id]);
        $finance->assignRole('Finance');

        $employee = User::factory()->create([
            'team_id' => $team->id,
            'salary_rate' => 1400,
            'salary_type' => 'Monthly',
            'daily_rate' => 85,
            'hourly_rate' => 11,
        ]);

        $otherEmployee = User::factory()->create([
            'team_id' => $otherTeam->id,
            'salary_rate' => 1400,
        ]);

        $cutoff = PayrollCutoff::create([
            'team_id' => $team->id,
            'name' => 'May Payroll',
            'cutoff_type' => 'Semi-Monthly',
            'cutoff_day' => 25,
            'period_start' => now()->startOfMonth()->toDateString(),
            'period_end' => now()->startOfMonth()->addDays(14)->toDateString(),
            'release_date' => now()->startOfMonth()->addDays(18)->toDateString(),
            'is_active' => true,
        ]);

        AttendanceRecord::create([
            'user_id' => $employee->id,
            'work_date' => now()->toDateString(),
            'clock_in_at' => now()->setTime(9, 15),
            'clock_out_at' => now()->setTime(18, 5),
        ]);

        $this->actingAs($finance)
            ->get(route('finance.payroll.index', ['cutoff_id' => $cutoff->id]))
            ->assertOk()
            ->assertSee('Payroll Processing')
            ->assertSee('Assigned team:')
            ->assertSee('May Payroll')
            ->assertSee($employee->name)
            ->assertDontSee($otherEmployee->name)
            ->assertDontSee('name="team_id"', false)
            ->assertDontSee('name="start_date"', false)
            ->assertDontSee('name="end_date"', false);
    }

    public function test_finance_user_can_generate_and_export_payroll_for_assigned_team(): void
    {
        $this->seed(RoleSeeder::class);

        $team = Team::create(['name' => 'Payroll']);

        $finance = User::factory()->create(['team_id' => $team->id]);
        $finance->assignRole('Finance');

        User::factory()->create([
            'team_id' => $team->id,
            'salary_rate' => 40000,
            'salary_type' => 'Monthly',
        ])->assignRole('Finance');

        $employee = User::factory()->create([
            'team_id' => $team->id,
            'salary_rate' => 1200,
            'salary_type' => 'Monthly',
            'daily_rate' => 75,
            'hourly_rate' => 10,
        ]);

        PayrollDeduction::create([
            'team_id' => $team->id,
            'name' => 'Health Plan',
            'category' => 'Benefits',
            'deduction_type' => 'fixed',
            'value' => 25,
            'schedule' => 'every_cutoff',
            'is_active' => true,
        ]);

        AttendanceRecord::create([
            'user_id' => $employee->id,
            'work_date' => now()->toDateString(),
            'clock_in_at' => now()->setTime(9, 0),
            'clock_out_at' => now()->setTime(18, 0),
        ]);

        $cutoff = PayrollCutoff::create([
            'team_id' => $team->id,
            'name' => 'May Payroll',
            'cutoff_type' => 'Semi-Monthly',
            'cutoff_day' => 25,
            'period_start' => now()->startOfMonth()->toDateString(),
            'period_end' => now()->toDateString(),
            'release_date' => now()->addDays(3)->toDateString(),
            'is_active' => true,
        ]);

        $this->actingAs($finance)
            ->post(route('finance.payroll.generate'), [
                'cutoff_id' => $cutoff->id,
            ])
            ->assertRedirect(route('finance.payroll.index', [
                'cutoff_id' => $cutoff->id,
            ]));

        $this->assertDatabaseCount('payroll_records', 1);
        $this->assertDatabaseHas('payroll_cutoffs', [
            'id' => $cutoff->id,
            'status' => 'Finalized',
        ]);

        $response = $this->actingAs($finance)
            ->get(route('finance.payroll.records.export', [
                'cutoff_id' => $cutoff->id,
            ]));

        $response->assertOk();
        $response->assertHeader('content-disposition');
        $this->assertStringContainsString('payroll-records', $response->headers->get('content-disposition'));

        $csvLines = preg_split("/\r\n|\n|\r/", trim($response->streamedContent()));

        $this->assertSame([
            'Employee Name',
            'Employee ID',
            'Payroll Period',
            'Presents',
            'Absents',
            'Paid Leaves',
            'Unpaid Leaves',
            'Taxable Gross Pay',
            'Non-Taxable Allowance',
            'Gross Pay',
            'Deduction Details',
            'Total Deductions',
            'Net Pay',
            'Release Date',
            'Payroll Status',
        ], str_getcsv($csvLines[0]));

        $csvRow = str_getcsv($csvLines[1]);

        $this->assertStringContainsString('Health Plan: 25.00', $csvRow[10]);
    }

    public function test_finance_user_can_generate_payroll_for_selected_cutoff(): void
    {
        $this->seed(RoleSeeder::class);

        $team = Team::create(['name' => 'Payroll']);

        $finance = User::factory()->create(['team_id' => $team->id]);
        $finance->assignRole('Finance');

        $employee = User::factory()->create([
            'team_id' => $team->id,
            'salary_rate' => 30000,
            'salary_type' => 'Semi-Monthly',
            'daily_rate' => 1500,
            'hourly_rate' => 187.5,
        ]);

        $cutoff = PayrollCutoff::create([
            'team_id' => $team->id,
            'name' => 'First Half',
            'cutoff_type' => 'Semi-Monthly',
            'cutoff_day' => 15,
            'period_start' => now()->startOfMonth()->toDateString(),
            'period_end' => now()->startOfMonth()->addDays(14)->toDateString(),
            'release_date' => now()->startOfMonth()->addDays(18)->toDateString(),
            'is_active' => true,
        ]);

        AttendanceRecord::create([
            'user_id' => $employee->id,
            'work_date' => now()->startOfMonth()->addDay()->toDateString(),
            'clock_in_at' => now()->startOfMonth()->addDay()->setTime(9, 0),
            'clock_out_at' => now()->startOfMonth()->addDay()->setTime(18, 0),
        ]);

        $this->actingAs($finance)
            ->post(route('finance.payroll.generate'), [
                'cutoff_id' => $cutoff->id,
            ])
            ->assertRedirect(route('finance.payroll.index', [
                'cutoff_id' => $cutoff->id,
            ]));

        $this->assertDatabaseHas('payroll_records', [
            'team_id' => $team->id,
            'payroll_cutoff_id' => $cutoff->id,
        ]);
    }

    public function test_finance_user_can_create_biweekly_schedule_and_apply_cutoff_specific_deductions(): void
    {
        $this->seed(RoleSeeder::class);

        $team = Team::create(['name' => 'Payroll']);

        $finance = User::factory()->create(['team_id' => $team->id]);
        $finance->assignRole('Finance');

        $employee = User::factory()->create([
            'team_id' => $team->id,
            'salary_rate' => 30000,
            'salary_type' => 'Monthly',
            'daily_rate' => 1500,
            'hourly_rate' => 187.5,
        ]);

        $this->actingAs($finance)
            ->post(route('finance.payroll.cutoffs.store'), [
                'name' => 'Default Biweekly',
                'frequency' => 'Bi-Weekly',
                'generate_from' => '2026-05-01',
                'generate_until' => '2026-05-31',
                'is_active' => 1,
            ])
            ->assertRedirect(route('finance.payroll.cutoffs.index'));

        $this->assertDatabaseHas('payroll_schedules', [
            'team_id' => $team->id,
            'frequency' => 'Bi-Weekly',
            'coverage_days' => 14,
            'release_offset_days' => 3,
        ]);

        $this->assertDatabaseHas('payroll_cutoffs', [
            'team_id' => $team->id,
            'cutoff_type' => 'Bi-Weekly',
            'cutoff_day' => 11,
            'period_start' => '2026-04-28 00:00:00',
            'period_end' => '2026-05-11 00:00:00',
            'release_date' => '2026-05-14 00:00:00',
        ]);

        $this->assertDatabaseHas('payroll_cutoffs', [
            'team_id' => $team->id,
            'cutoff_day' => 25,
            'period_start' => '2026-05-12 00:00:00',
            'period_end' => '2026-05-25 00:00:00',
            'release_date' => '2026-05-28 00:00:00',
        ]);

        PayrollDeduction::create([
            'team_id' => $team->id,
            'name' => 'Loan',
            'category' => 'Loans',
            'deduction_type' => 'fixed',
            'value' => 500,
            'schedule' => 'every_25th_cutoff',
            'is_active' => true,
        ]);

        $cutoff = PayrollCutoff::where('team_id', $team->id)->where('cutoff_day', 25)->firstOrFail();

        AttendanceRecord::create([
            'user_id' => $employee->id,
            'work_date' => '2026-05-12',
            'clock_in_at' => '2026-05-12 09:00:00',
            'clock_out_at' => '2026-05-12 18:00:00',
        ]);

        $this->actingAs($finance)
            ->post(route('finance.payroll.generate'), [
                'cutoff_id' => $cutoff->id,
            ])
            ->assertRedirect(route('finance.payroll.index', [
                'cutoff_id' => $cutoff->id,
            ]));

        $this->assertDatabaseHas('payroll_records', [
            'user_id' => $employee->id,
            'payroll_cutoff_id' => $cutoff->id,
            'period_start' => '2026-05-12 00:00:00',
            'period_end' => '2026-05-25 00:00:00',
            'total_deductions' => 14000,
            'net_pay' => 1000,
        ]);
    }

    public function test_finance_user_can_exclude_employee_before_finalizing_payroll(): void
    {
        $this->seed(RoleSeeder::class);

        $team = Team::create(['name' => 'Payroll']);
        $finance = User::factory()->create(['team_id' => $team->id]);
        $finance->assignRole('Finance');

        $included = User::factory()->create([
            'team_id' => $team->id,
            'salary_rate' => 30000,
            'salary_type' => 'Monthly',
        ]);
        $excluded = User::factory()->create([
            'team_id' => $team->id,
            'salary_rate' => 30000,
            'salary_type' => 'Monthly',
        ]);

        $cutoff = PayrollCutoff::create([
            'team_id' => $team->id,
            'name' => 'May Payroll',
            'cutoff_type' => 'Semi-Monthly',
            'cutoff_day' => 25,
            'period_start' => '2026-05-12',
            'period_end' => '2026-05-25',
            'release_date' => '2026-05-28',
            'is_active' => true,
        ]);

        $this->actingAs($finance)
            ->post(route('finance.payroll.generate'), [
                'cutoff_id' => $cutoff->id,
                'exclude_user_ids' => [$excluded->id],
            ])
            ->assertRedirect(route('finance.payroll.index', ['cutoff_id' => $cutoff->id]));

        $this->assertDatabaseHas('payroll_records', [
            'user_id' => $included->id,
            'payroll_cutoff_id' => $cutoff->id,
        ]);
        $this->assertDatabaseMissing('payroll_records', [
            'user_id' => $excluded->id,
            'payroll_cutoff_id' => $cutoff->id,
        ]);
    }

    public function test_non_taxable_allowance_is_added_to_gross_pay_and_excluded_from_percentage_deduction_base(): void
    {
        $this->seed(RoleSeeder::class);

        $team = Team::create(['name' => 'Payroll']);

        $finance = User::factory()->create(['team_id' => $team->id]);
        $finance->assignRole('Finance');

        $employee = User::factory()->create([
            'team_id' => $team->id,
            'salary_rate' => 10000,
            'salary_type' => 'Monthly',
            'non_taxable_allowance' => 1000,
        ]);

        PayrollDeduction::create([
            'team_id' => $team->id,
            'name' => 'Healthcare Premium',
            'category' => 'Benefits',
            'deduction_type' => 'percentage',
            'value' => 10,
            'schedule' => 'every_cutoff',
            'is_active' => true,
        ]);

        $cutoff = PayrollCutoff::create([
            'team_id' => $team->id,
            'name' => 'May Payroll',
            'cutoff_type' => 'Monthly',
            'cutoff_day' => 30,
            'period_start' => now()->toDateString(),
            'period_end' => now()->toDateString(),
            'release_date' => now()->addDays(3)->toDateString(),
            'is_active' => true,
        ]);

        AttendanceRecord::create([
            'user_id' => $employee->id,
            'work_date' => now()->toDateString(),
            'clock_in_at' => now()->setTime(9, 0),
            'clock_out_at' => now()->setTime(18, 0),
        ]);

        $this->actingAs($finance)
            ->post(route('finance.payroll.generate'), [
                'cutoff_id' => $cutoff->id,
            ])
            ->assertRedirect(route('finance.payroll.index', ['cutoff_id' => $cutoff->id]));

        $record = PayrollRecord::where('user_id', $employee->id)
            ->where('payroll_cutoff_id', $cutoff->id)
            ->first();
        $attendance = AttendanceRecord::where('user_id', $employee->id)->get();

        file_put_contents(storage_path('logs/payroll_debug.log'), print_r([
            'payroll_record' => $record?->toArray(),
            'attendance_records' => $attendance->map(fn ($item) => $item->toArray())->all(),
            'expected_work_date' => $cutoff->period_start->toDateString(),
            'employee_id' => $employee->id,
        ], true));

        $this->assertDatabaseHas('payroll_records', [
            'user_id' => $employee->id,
            'payroll_cutoff_id' => $cutoff->id,
            'gross_pay' => 11000.00,
            'non_taxable_allowance' => 1000.00,
            'total_deductions' => 1000.00,
            'net_pay' => 10000.00,
        ]);
    }
}
