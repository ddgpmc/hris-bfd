<?php

namespace Tests\Feature;

use App\Models\LeaveRequest;
use App\Models\Role;
use App\Models\Team;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_create_role_assign_permissions_and_assign_it_to_user(): void
    {
        $this->seed(RoleSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        $this->actingAs($admin)
            ->post(route('admin.roles.store'), [
                'name' => 'HR Assistant',
                'description' => 'Handles employee requests.',
                'permissions' => [
                    'Leave Filing',
                    'Certificate Requests',
                ],
            ])
            ->assertRedirect(route('admin.roles.index'));

        $role = Role::where('name', 'HR Assistant')->first();

        $this->assertNotNull($role);
        $this->assertTrue($role->hasPermissionTo('Leave Filing'));
        $this->assertTrue($role->hasPermissionTo('Certificate Requests'));

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'HR Assistant User',
                'email' => 'hr.assistant@example.com',
                'role' => 'HR Assistant',
                'shift_start_time' => '09:00',
                'shift_end_time' => '18:00',
                'salary_rate' => '900.00',
                'password' => 'password',
                'password_confirmation' => 'password',
            ])
            ->assertRedirect(route('admin.users.index'));

        $user = User::where('email', 'hr.assistant@example.com')->first();

        $this->assertNotNull($user);
        $this->assertTrue($user->hasRole('HR Assistant'));

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('File a Leave')
            ->assertSee('Certificate of Attendance')
            ->assertDontSee('Clock In / Out');

        $this->actingAs($user)
            ->get(route('leave-requests.index'))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('attendance-report'))
            ->assertForbidden()
            ->assertSee('Access Denied');
    }

    public function test_duplicate_role_names_are_rejected(): void
    {
        $this->seed(RoleSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        $this->actingAs($admin)
            ->post(route('admin.roles.store'), [
                'name' => 'User',
                'permissions' => [],
            ])
            ->assertSessionHasErrors('name');

        $this->actingAs($admin)
            ->post(route('admin.roles.store'), [
                'name' => 'user',
                'permissions' => [],
            ])
            ->assertSessionHasErrors('name');
    }

    public function test_role_management_permission_is_reserved_for_super_admin_role(): void
    {
        $this->seed(RoleSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        $this->actingAs($admin)
            ->post(route('admin.roles.store'), [
                'name' => 'Delegated Admin',
                'permissions' => [
                    'Role Management',
                ],
            ])
            ->assertSessionHasErrors('permissions');
    }

    public function test_user_management_role_cannot_manage_super_admins_or_role_management(): void
    {
        $this->seed(RoleSeeder::class);

        $admin = User::factory()->create([
            'email' => 'protected.admin@example.com',
        ]);
        $admin->assignRole('Super Admin');

        $role = Role::create([
            'name' => 'User Coordinator',
            'guard_name' => 'web',
            'description' => 'Can maintain non-admin users.',
        ]);
        $role->givePermissionTo('User Management');

        $coordinator = User::factory()->create();
        $coordinator->assignRole($role);

        $this->actingAs($coordinator)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertDontSee('protected.admin@example.com');

        $this->actingAs($coordinator)
            ->get(route('admin.roles.index'))
            ->assertForbidden();

        $this->actingAs($coordinator)
            ->get(route('admin.users.edit', $admin))
            ->assertForbidden();

        $this->actingAs($coordinator)
            ->post(route('admin.users.store'), [
                'name' => 'Escalation Attempt',
                'email' => 'escalation@example.com',
                'role' => 'Super Admin',
                'password' => 'password',
                'password_confirmation' => 'password',
            ])
            ->assertSessionHasErrors('role');
    }

    public function test_admin_user_management_is_scoped_to_accessible_teams(): void
    {
        $this->seed(RoleSeeder::class);

        $team = Team::create(['name' => 'Operations']);
        $otherTeam = Team::create(['name' => 'Support']);

        $admin = User::factory()->create(['team_id' => $team->id]);
        $admin->assignRole('Admin');

        $otherUser = User::factory()->create(['team_id' => $otherTeam->id]);
        $otherUser->assignRole('User');

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Scoped User',
                'email' => 'scoped.user@example.com',
                'role' => 'User',
                'team_id' => $otherTeam->id,
                'password' => 'password',
                'password_confirmation' => 'password',
            ])
            ->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('users', [
            'email' => 'scoped.user@example.com',
            'team_id' => $team->id,
        ]);

        $this->assertDatabaseMissing('users', [
            'email' => 'scoped.user@example.com',
            'team_id' => $otherTeam->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertDontSee($otherUser->email);
    }

    public function test_attendance_summary_controls_dashboard_summary_independently_from_reports(): void
    {
        $this->seed(RoleSeeder::class);

        $summaryRole = Role::create([
            'name' => 'Summary Viewer',
            'guard_name' => 'web',
        ]);
        $summaryRole->givePermissionTo('Attendance Summary');

        $summaryUser = User::factory()->create();
        $summaryUser->assignRole($summaryRole);

        $this->actingAs($summaryUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Attendance Summary')
            ->assertDontSee('View Report');

        $this->actingAs($summaryUser)
            ->get(route('attendance-report'))
            ->assertForbidden();

        $reportsRole = Role::create([
            'name' => 'Reports Viewer',
            'guard_name' => 'web',
        ]);
        $reportsRole->givePermissionTo('Attendance Reports');

        $reportsUser = User::factory()->create();
        $reportsUser->assignRole($reportsRole);

        $this->actingAs($reportsUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Attendance Summary')
            ->assertSee('My Attendance');

        $this->actingAs($reportsUser)
            ->get(route('attendance-report'))
            ->assertOk()
            ->assertSee('Attendance Summary');
    }

    public function test_admin_cannot_file_leave_requests(): void
    {
        $this->seed(RoleSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        $this->actingAs($admin)
            ->get(route('leave-requests.index'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('leave-requests.store'), [
                'leave_type' => 'Vacation',
                'start_date' => now()->addDay()->toDateString(),
                'end_date' => now()->addDays(2)->toDateString(),
                'reason' => 'Personal time',
            ])
            ->assertStatus(403);
    }

    public function test_admin_can_review_manager_leave_requests_for_assigned_team(): void
    {
        $this->seed(RoleSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        $team = Team::create([
            'name' => 'Operations',
            'manager_id' => $admin->id,
        ]);

        $manager = User::factory()->create([
            'team_id' => $team->id,
        ]);
        $manager->assignRole('Manager');

        $leaveRequest = LeaveRequest::create([
            'user_id' => $manager->id,
            'leave_type' => 'Sick Leave',
            'start_date' => now()->addDay()->toDateString(),
            'end_date' => now()->addDay()->toDateString(),
            'reason' => 'Medical appointment',
            'status' => 'Pending',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.leave-requests.index'))
            ->assertOk()
            ->assertSee($manager->name);

        $this->actingAs($admin)
            ->patch(route('admin.leave-requests.update', $leaveRequest), [
                'status' => 'Approved',
                'review_notes' => 'Approved by admin',
            ])
            ->assertSessionHas('admin_status', 'Leave request updated successfully.');

        $this->assertSame('Approved', $leaveRequest->fresh()->status);
        $this->assertSame($admin->id, $leaveRequest->fresh()->reviewed_by);
    }
}
