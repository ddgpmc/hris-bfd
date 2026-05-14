<?php

require __DIR__ . '/vendor/autoload.php';

$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Team;
use App\Models\User;
use App\Models\PayrollDeduction;
use App\Models\PayrollCutoff;
use App\Models\AttendanceRecord;
use App\Http\Controllers\Finance\PayrollController;
use Carbon\CarbonImmutable;

$team = Team::firstOrCreate(['name' => 'Debug Payroll Team']);

$user = User::create([
    'name' => 'Debug Employee',
    'email' => 'debug.employee@example.com',
    'password' => bcrypt('password'),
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
    'name' => 'Debug Payroll',
    'cutoff_type' => 'Monthly',
    'cutoff_day' => 30,
    'period_start' => now()->toDateString(),
    'period_end' => now()->toDateString(),
    'release_date' => now()->addDays(3)->toDateString(),
    'is_active' => true,
]);

AttendanceRecord::create([
    'user_id' => $user->id,
    'work_date' => now()->toDateString(),
    'clock_in_at' => now()->setTime(9, 0)->toDateTimeString(),
    'clock_out_at' => now()->setTime(18, 0)->toDateTimeString(),
]);

$controller = new PayrollController();
$result = $controller->computePayrollForUser($user, CarbonImmutable::parse($cutoff->period_start), CarbonImmutable::parse($cutoff->period_end), $cutoff);

print_r($result);

$record = App\Models\PayrollRecord::where('user_id', $user->id)->where('payroll_cutoff_id', $cutoff->id)->first();
if ($record) {
    print_r($record->toArray());
}
