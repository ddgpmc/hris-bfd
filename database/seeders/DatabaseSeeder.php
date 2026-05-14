<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Team;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(RoleSeeder::class);

        foreach (config('roles.sample_users', []) as $sampleUser) {
            $user = User::updateOrCreate(
                ['email' => $sampleUser['email']],
                [
                    'name' => $sampleUser['name'],
                    'password' => Hash::make($sampleUser['password']),
                    'email_verified_at' => now(),
                    'shift_start_time' => $sampleUser['shift_start_time'] ?? '09:00',
                    'shift_end_time' => $sampleUser['shift_end_time'] ?? '18:00',
                    'salary_rate' => $sampleUser['salary_rate'] ?? null,
                ],
            );

            $user->syncRoles([$sampleUser['role']]);
        }

        $manager = User::where('email', 'manager@example.com')->first();
        $user = User::where('email', 'user@example.com')->first();

        if ($manager && $user) {
            $team = Team::updateOrCreate(
                ['name' => 'Sample Team'],
                ['manager_id' => $manager->id],
            );

            $user->forceFill(['team_id' => $team->id])->save();
        }
    }
}
