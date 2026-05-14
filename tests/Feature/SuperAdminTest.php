<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\CertificateRequest;
use App\Models\Team;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SuperAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_dashboard_shows_admin_tools(): void
    {
        $this->seed(RoleSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Manage Users')
            ->assertSee('Attendance Monitor')
            ->assertSee('Late Records')
            ->assertSee('Did Not Clock Out');
    }

    public function test_super_admin_can_create_update_and_delete_users_with_schedule(): void
    {
        $this->seed(RoleSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');
        $team = Team::create(['name' => 'Finance Team']);

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Taylor User',
                'email' => 'taylor@example.com',
                'role' => 'User',
                'team_id' => $team->id,
                'shift_start_time' => '08:00',
                'shift_end_time' => '17:00',
                'salary_rate' => '850.50',
                'password' => 'password',
                'password_confirmation' => 'password',
            ])
            ->assertRedirect(route('admin.users.index'));

        $user = User::where('email', 'taylor@example.com')->first();

        $this->assertNotNull($user);
        $this->assertTrue($user->hasRole('User'));
        $this->assertSame($team->id, $user->team_id);
        $this->assertSame('08:00', $user->shift_start_time);
        $this->assertSame('850.50', $user->salary_rate);
        $this->assertTrue(Hash::check('password', $user->password));

        $this->actingAs($admin)
            ->patch(route('admin.users.update', $user), [
                'name' => 'Taylor Manager',
                'email' => 'taylor.manager@example.com',
                'role' => 'Manager',
                'team_id' => $team->id,
                'shift_start_time' => '09:30',
                'shift_end_time' => '18:30',
                'salary_rate' => '1500.00',
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertRedirect(route('admin.users.index'));

        $user->refresh();

        $this->assertSame('Taylor Manager', $user->name);
        $this->assertSame($team->id, $user->team_id);
        $this->assertSame('09:30', $user->shift_start_time);
        $this->assertSame('1500.00', $user->salary_rate);
        $this->assertTrue($user->hasRole('Manager'));

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $user))
            ->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseMissing('users', [
            'email' => 'taylor.manager@example.com',
        ]);
    }

    public function test_super_admin_can_create_teams_and_assign_admin_team_leads(): void
    {
        $this->seed(RoleSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        $teamLead = User::factory()->create([
            'name' => 'Team Admin',
        ]);
        $teamLead->assignRole('Admin');

        $this->actingAs($admin)
            ->post(route('admin.teams.store'), [
                'name' => 'People Ops',
                'manager_id' => $teamLead->id,
            ])
            ->assertRedirect(route('admin.teams.index'));

        $team = Team::where('name', 'People Ops')->first();

        $this->assertNotNull($team);
        $this->assertTrue($team->manager->is($teamLead));

        $this->actingAs($admin)
            ->patch(route('admin.teams.update', $team), [
                'name' => 'HR Operations',
                'manager_id' => $teamLead->id,
            ])
            ->assertRedirect(route('admin.teams.index'));

        $this->assertDatabaseHas('teams', [
            'id' => $team->id,
            'name' => 'HR Operations',
            'manager_id' => $teamLead->id,
        ]);
    }

    public function test_super_admin_cannot_assign_same_admin_to_multiple_teams(): void
    {
        $this->seed(RoleSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        $teamLead = User::factory()->create();
        $teamLead->assignRole('Admin');

        Team::create(['name' => 'Payroll', 'manager_id' => $teamLead->id]);

        $this->actingAs($admin)
            ->post(route('admin.teams.store'), [
                'name' => 'Recruitment',
                'manager_id' => $teamLead->id,
            ])
            ->assertSessionHasErrors('manager_id');
    }

    public function test_super_admin_cannot_assign_manager_as_team_lead(): void
    {
        $this->seed(RoleSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        $manager = User::factory()->create([
            'name' => 'Team Manager',
        ]);
        $manager->assignRole('Manager');

        $this->actingAs($admin)
            ->post(route('admin.teams.store'), [
                'name' => 'People Ops',
                'manager_id' => $manager->id,
            ])
            ->assertSessionHasErrors('manager_id');
    }

    public function test_super_admin_can_see_late_users_missing_clock_outs_and_user_reports(): void
    {
        $this->seed(RoleSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        $user = User::factory()->create([
            'name' => 'Late Employee',
            'shift_start_time' => '09:00',
            'shift_end_time' => '18:00',
        ]);
        $user->assignRole('User');

        $user->attendanceRecords()->create([
            'work_date' => now()->toDateString(),
            'clock_in_at' => now()->setTime(9, 45),
            'clock_out_at' => null,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.attendance.index'))
            ->assertOk()
            ->assertSee('Late Users')
            ->assertSee('Did Not Clock Out')
            ->assertSee('Late Employee')
            ->assertSee('45 mins');

        $this->actingAs($admin)
            ->get(route('admin.users.attendance', $user))
            ->assertOk()
            ->assertSee('Late Employee')
            ->assertSee('09:45 AM')
            ->assertSee('Edit Schedule');
    }

    public function test_super_admin_can_review_certificate_requests(): void
    {
        $this->seed(RoleSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        $user = User::factory()->create();
        $user->assignRole('User');

        $certificateRequest = CertificateRequest::create([
            'user_id' => $user->id,
            'start_date' => now()->subWeek()->toDateString(),
            'end_date' => now()->toDateString(),
            'purpose' => 'Travel requirement',
            'status' => 'Pending',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.certificate-requests.index'))
            ->assertOk()
            ->assertSee($user->name)
            ->assertSee('Travel requirement');

        $this->actingAs($admin)
            ->patch(route('admin.certificate-requests.update', $certificateRequest), [
                'status' => 'Approved',
                'review_notes' => 'Ready for release',
            ])
            ->assertSessionHas('admin_status', 'Certificate request updated successfully.');

        $certificateRequest->refresh();

        $this->assertSame('Approved', $certificateRequest->status);
        $this->assertSame($admin->id, $certificateRequest->reviewed_by);
        $this->assertSame(8, AttendanceRecord::where('user_id', $user->id)->count());
        $this->assertDatabaseHas('attendance_records', [
            'user_id' => $user->id,
            'source_type' => 'certificate_request',
            'source_id' => $certificateRequest->id,
        ]);
    }

    public function test_regular_user_cannot_access_super_admin_routes(): void
    {
        $this->seed(RoleSeeder::class);

        $user = User::factory()->create();
        $user->assignRole('User');

        $this->actingAs($user)
            ->get(route('admin.users.index'))
            ->assertForbidden();
    }
}
