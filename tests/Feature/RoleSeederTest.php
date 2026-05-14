<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RoleSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_roles_and_sample_accounts_are_seeded(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach (config('roles.roles', []) as $role) {
            $this->assertDatabaseHas('roles', [
                'name' => $role,
                'guard_name' => 'web',
            ]);
        }

        foreach (config('roles.sample_users', []) as $sampleUser) {
            $user = User::where('email', $sampleUser['email'])->first();

            $this->assertNotNull($user);
            $this->assertTrue(Hash::check($sampleUser['password'], $user->password));
            $this->assertTrue($user->hasRole($sampleUser['role']));
        }
    }

    public function test_legacy_role_names_are_normalized(): void
    {
        foreach (array_keys(config('roles.aliases', [])) as $legacyRole) {
            Role::create(['name' => $legacyRole]);
        }

        $manager = User::factory()->create();
        $manager->assignRole('manager');

        $this->seed(RoleSeeder::class);

        $this->assertEqualsCanonicalizing(
            config('roles.roles', []),
            Role::query()->pluck('name')->all(),
        );
        $this->assertTrue($manager->fresh()->hasRole('Manager'));
    }
}
