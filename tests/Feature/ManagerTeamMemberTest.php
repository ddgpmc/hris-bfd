<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\CertificateRequest;
use App\Models\LeaveRequest;
use App\Models\Team;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManagerTeamMemberTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_add_team_members_to_their_team(): void
    {
        $this->seed(RoleSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        $team = Team::create([
            'name' => 'Payroll',
            'manager_id' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->get(route('manager.team-members.create'))
            ->assertOk()
            ->assertSee('New team members will automatically be added to your team:')
            ->assertSee('Payroll')
            ->assertDontSee('name="team_id"', false);

        $this->actingAs($admin)
            ->post(route('manager.team-members.store'), [
                'name' => 'Payroll Member',
                'email' => 'payroll.member@example.com',
                'shift_start_time' => '08:00',
                'shift_end_time' => '17:00',
                'salary_rate' => '600.00',
                'password' => 'password',
                'password_confirmation' => 'password',
            ])
            ->assertRedirect(route('manager.team-members.index'));

        $member = User::where('email', 'payroll.member@example.com')->first();

        $this->assertNotNull($member);
        $this->assertTrue($member->hasRole('User'));
        $this->assertTrue($member->team->is($team));
        $this->assertSame('600.00', $member->salary_rate);
    }

    public function test_admin_assigned_to_team_by_team_id_can_manage_team_members(): void
    {
        $this->seed(RoleSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        $team = Team::create([
            'name' => 'Payroll',
        ]);

        $admin->team_id = $team->id;
        $admin->save();

        $member = User::factory()->create([
            'name' => 'Assigned Team Member',
            'team_id' => $team->id,
        ]);
        $member->assignRole('User');

        $this->actingAs($admin)
            ->get(route('manager.team-members.index'))
            ->assertOk()
            ->assertSee('Assigned Team Member')
            ->assertDontSee('No team has been assigned to you yet.');

        $this->actingAs($admin)
            ->patch(route('manager.team-members.update', $member), [
                'name' => 'Updated Member',
                'email' => 'updated.member@example.com',
                'shift_start_time' => '09:00',
                'shift_end_time' => '18:00',
            ])
            ->assertRedirect(route('manager.team-members.index'));

        $this->assertSame('Updated Member', $member->fresh()->name);
    }

    public function test_admin_assigned_to_team_by_team_id_can_review_team_requests(): void
    {
        $this->seed(RoleSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        $team = Team::create([
            'name' => 'Payroll',
        ]);

        $admin->team_id = $team->id;
        $admin->save();

        $member = User::factory()->create([
            'team_id' => $team->id,
        ]);
        $member->assignRole('User');

        $leaveRequest = LeaveRequest::create([
            'user_id' => $member->id,
            'leave_type' => 'Sick Leave',
            'start_date' => now()->addDay()->toDateString(),
            'end_date' => now()->addDay()->toDateString(),
            'reason' => 'Medical appointment',
            'status' => 'Pending',
        ]);

        $certificateRequest = CertificateRequest::create([
            'user_id' => $member->id,
            'start_date' => now()->subDay()->toDateString(),
            'end_date' => now()->toDateString(),
            'purpose' => 'Visa requirement',
            'status' => 'Pending',
        ]);

        $this->actingAs($admin)
            ->patch(route('manager.leave-requests.update', $leaveRequest), [
                'status' => 'Approved',
                'review_notes' => 'Approved by admin',
            ])
            ->assertSessionHas('manager_status', 'Leave request updated successfully.');

        $this->actingAs($admin)
            ->patch(route('manager.certificate-requests.update', $certificateRequest), [
                'status' => 'Approved',
                'review_notes' => 'Approved by admin',
            ])
            ->assertSessionHas('manager_status', 'Certificate request updated successfully.');

        $this->assertSame('Approved', $leaveRequest->fresh()->status);
        $this->assertSame('Approved by admin', $leaveRequest->fresh()->review_notes);
        $this->assertSame($admin->id, $leaveRequest->fresh()->reviewed_by);

        $this->assertSame('Approved', $certificateRequest->fresh()->status);
        $this->assertSame('Approved by admin', $certificateRequest->fresh()->review_notes);
        $this->assertSame($admin->id, $certificateRequest->fresh()->reviewed_by);
    }

    public function test_admin_only_sees_and_edits_their_team_members(): void
    {
        $this->seed(RoleSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        $otherAdmin = User::factory()->create();
        $otherAdmin->assignRole('Admin');

        $team = Team::create([
            'name' => 'Payroll',
            'manager_id' => $admin->id,
        ]);
        $otherTeam = Team::create([
            'name' => 'Recruitment',
            'manager_id' => $otherAdmin->id,
        ]);

        $member = User::factory()->create([
            'name' => 'Visible Member',
            'team_id' => $team->id,
        ]);
        $member->assignRole('User');

        $otherMember = User::factory()->create([
            'name' => 'Hidden Member',
            'team_id' => $otherTeam->id,
        ]);
        $otherMember->assignRole('User');

        $this->actingAs($admin)
            ->get(route('manager.team-members.index'))
            ->assertOk()
            ->assertSee('Visible Member')
            ->assertDontSee('Hidden Member');

        $this->actingAs($admin)
            ->get(route('manager.team-members.edit', $otherMember))
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('manager.team-members.store'), [
                'name' => 'Wrong Team Member',
                'email' => 'wrong.team@example.com',
                'team_id' => $otherTeam->id,
                'shift_start_time' => '08:00',
                'shift_end_time' => '17:00',
                'password' => 'password',
                'password_confirmation' => 'password',
            ])
            ->assertSessionHasErrors('team_id');
    }

    public function test_admin_cannot_change_a_team_members_team(): void
    {
        $this->seed(RoleSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        $team = Team::create([
            'name' => 'Payroll',
            'manager_id' => $admin->id,
        ]);
        $anotherManagedTeam = Team::create([
            'name' => 'Accounting',
        ]);

        $member = User::factory()->create([
            'name' => 'Payroll Member',
            'email' => 'payroll.member@example.com',
            'team_id' => $team->id,
            'shift_start_time' => '08:00',
            'shift_end_time' => '17:00',
        ]);
        $member->assignRole('User');

        $this->actingAs($admin)
            ->patch(route('manager.team-members.update', $member), [
                'name' => 'Updated Member',
                'email' => 'updated.member@example.com',
                'team_id' => $anotherManagedTeam->id,
                'shift_start_time' => '09:00',
                'shift_end_time' => '18:00',
            ])
            ->assertSessionHasErrors('team_id');

        $this->assertTrue($member->fresh()->team->is($team));
    }

    public function test_manager_can_clock_in(): void
    {
        $this->seed(RoleSeeder::class);

        $manager = User::factory()->create();
        $manager->assignRole('Manager');

        $this->actingAs($manager)
            ->post(route('clock-in'))
            ->assertSessionHas('attendance_status', 'Clocked in successfully.');

        $this->assertDatabaseHas('attendance_records', [
            'user_id' => $manager->id,
            'work_date' => now()->toDateString().' 00:00:00',
        ]);
    }

    public function test_manager_dashboard_shows_clock_in_out_tools(): void
    {
        $this->seed(RoleSeeder::class);

        $manager = User::factory()->create();
        $manager->assignRole('Manager');

        $this->actingAs($manager)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Clock In / Out')
            ->assertSee('Clock In')
            ->assertSee('Clock Out')
            ->assertSee('Managed Teams')
            ->assertSee('Team Attendance')
            ->assertSee('Review Leave Requests')
            ->assertSee('Review Certificate Requests')
            ->assertDontSee('Manage Team Members');
    }

    public function test_manager_cannot_manage_team_members(): void
    {
        $this->seed(RoleSeeder::class);

        $manager = User::factory()->create();
        $manager->assignRole('Manager');

        Team::create([
            'name' => 'Payroll',
            'manager_id' => $manager->id,
        ]);

        $this->actingAs($manager)
            ->get(route('manager.team-members.index'))
            ->assertForbidden();
    }

    public function test_manager_can_review_leave_requests_for_team_members(): void
    {
        $this->seed(RoleSeeder::class);

        $manager = User::factory()->create();
        $manager->assignRole('Manager');

        $team = Team::create([
            'name' => 'Payroll',
            'manager_id' => $manager->id,
        ]);

        $member = User::factory()->create([
            'team_id' => $team->id,
        ]);
        $member->assignRole('User');

        $leaveRequest = LeaveRequest::create([
            'user_id' => $member->id,
            'leave_type' => 'Sick Leave',
            'start_date' => now()->addDay()->toDateString(),
            'end_date' => now()->addDay()->toDateString(),
            'reason' => 'Medical appointment',
            'status' => 'Pending',
        ]);

        $this->actingAs($manager)
            ->patch(route('manager.leave-requests.update', $leaveRequest), [
                'status' => 'Approved',
                'review_notes' => 'Approved by manager',
            ])
            ->assertSessionHas('manager_status', 'Leave request updated successfully.');

        $leaveRequest->refresh();

        $this->assertSame('Approved', $leaveRequest->status);
        $this->assertSame('Approved by manager', $leaveRequest->review_notes);
        $this->assertSame($manager->id, $leaveRequest->reviewed_by);
    }

    public function test_manager_can_review_certificate_requests_for_team_members(): void
    {
        $this->seed(RoleSeeder::class);

        $manager = User::factory()->create();
        $manager->assignRole('Manager');

        $team = Team::create([
            'name' => 'Payroll',
            'manager_id' => $manager->id,
        ]);

        $member = User::factory()->create([
            'team_id' => $team->id,
        ]);
        $member->assignRole('User');

        $certificateRequest = CertificateRequest::create([
            'user_id' => $member->id,
            'start_date' => now()->subDay()->toDateString(),
            'end_date' => now()->toDateString(),
            'purpose' => 'Visa requirement',
            'status' => 'Pending',
        ]);

        $this->actingAs($manager)
            ->patch(route('manager.certificate-requests.update', $certificateRequest), [
                'status' => 'Approved',
                'review_notes' => 'Approved by manager',
            ])
            ->assertSessionHas('manager_status', 'Certificate request updated successfully.');

        $certificateRequest->refresh();

        $this->assertSame('Approved', $certificateRequest->status);
        $this->assertSame('Approved by manager', $certificateRequest->review_notes);
        $this->assertSame($manager->id, $certificateRequest->reviewed_by);
        $this->assertSame(2, AttendanceRecord::where('user_id', $member->id)->count());
        $this->assertDatabaseHas('attendance_records', [
            'user_id' => $member->id,
            'source_type' => 'certificate_request',
            'source_id' => $certificateRequest->id,
        ]);
    }

    public function test_manager_cannot_access_super_admin_routes(): void
    {
        $this->seed(RoleSeeder::class);

        $manager = User::factory()->create();
        $manager->assignRole('Manager');

        $this->actingAs($manager)
            ->get(route('admin.teams.index'))
            ->assertForbidden();
    }
}
