<?php

namespace Tests\Feature;

use App\Models\CertificateRequest;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_dashboard_shows_clock_buttons_and_attendance_report(): void
    {
        $this->seed(RoleSeeder::class);

        $user = User::factory()->create();
        $user->assignRole('User');

        $response = $this->actingAs($user)->get('/dashboard');

        $response
            ->assertOk()
            ->assertSee('Clock In / Out')
            ->assertSee('Clock In')
            ->assertSee('Clock Out')
            ->assertSee('Attendance Summary')
            ->assertSee('View Report')
            ->assertSee('File a Leave')
            ->assertSee('Certificate of Attendance');
    }

    public function test_user_can_clock_in_and_clock_out(): void
    {
        $this->seed(RoleSeeder::class);

        $user = User::factory()->create();
        $user->assignRole('User');

        $this->actingAs($user)
            ->post(route('clock-in'))
            ->assertRedirect();

        $record = $user->attendanceRecords()->first();

        $this->assertNotNull($record);
        $this->assertTrue($record->work_date->isSameDay(now()));
        $this->assertNotNull($record->clock_in_at);

        $this->actingAs($user)
            ->post(route('clock-out'))
            ->assertRedirect();

        $this->assertNotNull($user->attendanceRecords()->first()->clock_out_at);
    }

    public function test_user_cannot_duplicate_clock_in_for_the_same_workday(): void
    {
        $this->seed(RoleSeeder::class);

        $user = User::factory()->create();
        $user->assignRole('User');

        $this->actingAs($user)
            ->post(route('clock-in'))
            ->assertSessionHas('attendance_status', 'Clocked in successfully.');

        $this->actingAs($user)
            ->post(route('clock-in'))
            ->assertSessionHas('attendance_status', 'You are already clocked in for today.');

        $this->assertCount(1, $user->fresh()->attendanceRecords);
    }

    public function test_user_attendance_report_can_be_rendered(): void
    {
        $this->seed(RoleSeeder::class);

        $user = User::factory()->create();
        $user->assignRole('User');

        $user->attendanceRecords()->create([
            'work_date' => now()->toDateString(),
            'clock_in_at' => now()->setTime(8, 0),
            'clock_out_at' => now()->setTime(17, 0),
        ]);

        $this->actingAs($user)
            ->get(route('attendance-report'))
            ->assertOk()
            ->assertSee('Attendance Summary')
            ->assertSee('09:00')
            ->assertSee('On time');
    }

    public function test_user_can_filter_attendance_summary_by_date_range(): void
    {
        $this->seed(RoleSeeder::class);

        $user = User::factory()->create([
            'shift_start_time' => '09:00',
        ]);
        $user->assignRole('User');

        $user->attendanceRecords()->create([
            'work_date' => now()->subDays(5)->toDateString(),
            'clock_in_at' => now()->subDays(5)->setTime(9, 0),
            'clock_out_at' => now()->subDays(5)->setTime(18, 0),
        ]);

        $user->attendanceRecords()->create([
            'work_date' => now()->toDateString(),
            'clock_in_at' => now()->setTime(9, 15),
            'clock_out_at' => now()->setTime(18, 0),
        ]);

        $this->actingAs($user)
            ->get(route('attendance-report', [
                'start_date' => now()->subDay()->toDateString(),
                'end_date' => now()->toDateString(),
            ]))
            ->assertOk()
            ->assertSee(now()->format('M j, Y'))
            ->assertSee('08:45')
            ->assertSee('Late')
            ->assertDontSee(now()->subDays(5)->format('M j, Y'));
    }

    public function test_user_can_submit_a_leave_request(): void
    {
        $this->seed(RoleSeeder::class);

        $user = User::factory()->create();
        $user->assignRole('User');

        $this->actingAs($user)
            ->post(route('leave-requests.store'), [
                'leave_type' => 'Vacation Leave',
                'start_date' => now()->addDays(2)->toDateString(),
                'end_date' => now()->addDays(3)->toDateString(),
                'reason' => 'Family trip',
            ])
            ->assertSessionHas('leave_status', 'Leave request submitted successfully.');

        $this->assertDatabaseHas('leave_requests', [
            'user_id' => $user->id,
            'leave_type' => 'Vacation Leave',
            'status' => 'Pending',
        ]);

        $this->actingAs($user)
            ->get(route('leave-requests.index'))
            ->assertOk()
            ->assertSee('Vacation Leave')
            ->assertSee('Pending');
    }

    public function test_user_can_submit_certificate_request_and_download_when_approved(): void
    {
        $this->seed(RoleSeeder::class);

        $user = User::factory()->create();
        $user->assignRole('User');

        $this->actingAs($user)
            ->post(route('certificate-requests.store'), [
                'start_date' => now()->subDays(7)->toDateString(),
                'end_date' => now()->toDateString(),
                'purpose' => 'Visa requirement',
            ])
            ->assertSessionHas('certificate_status', 'Certificate request submitted successfully.');

        $certificateRequest = CertificateRequest::first();

        $this->assertNotNull($certificateRequest);
        $this->assertSame('Pending', $certificateRequest->status);

        $this->actingAs($user)
            ->get(route('certificate-requests.index'))
            ->assertOk()
            ->assertSee('Visa requirement')
            ->assertSee('Pending');

        $certificateRequest->update([
            'status' => 'Approved',
            'reviewed_at' => now(),
            'review_notes' => 'Approved for release.',
        ]);

        $this->actingAs($user)
            ->get(route('certificate-requests.download', $certificateRequest))
            ->assertOk()
            ->assertDownload('certificate-of-attendance-'.$certificateRequest->id.'.html');

        $downloadResponse = $this->actingAs($user)
            ->get(route('certificate-requests.download', $certificateRequest));

        $this->assertStringContainsString('Certificate of Attendance', $downloadResponse->streamedContent());
        $this->assertStringContainsString(e($user->name), $downloadResponse->streamedContent());
    }
}
