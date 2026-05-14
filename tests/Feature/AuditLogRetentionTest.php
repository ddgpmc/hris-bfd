<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class AuditLogRetentionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-05-14 09:00:00');
        $this->seed(RoleSeeder::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_audit_logs_are_pruned_after_fourteen_days(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        $expired = AuditLog::create([
            'action' => 'expired.log',
            'description' => 'Expired audit log',
        ]);
        $expired->forceFill([
            'created_at' => now()->subDays(15),
            'updated_at' => now()->subDays(15),
        ])->save();

        $retained = AuditLog::create([
            'action' => 'retained.log',
            'description' => 'Retained audit log',
        ]);
        $retained->forceFill([
            'created_at' => now()->subDays(13),
            'updated_at' => now()->subDays(13),
        ])->save();

        Artisan::call('audit-logs:prune');

        $this->assertDatabaseMissing('audit_logs', [
            'id' => $expired->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'id' => $retained->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.logs.index'))
            ->assertOk()
            ->assertSee('retained.log')
            ->assertDontSee('expired.log');
    }
}
