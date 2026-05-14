<?php

use App\Models\AuditLog;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('audit-logs:prune', function () {
    $deleted = AuditLog::query()
        ->where('created_at', '<', now()->subDays(AuditLog::RETENTION_DAYS))
        ->delete();

    $this->info("Pruned {$deleted} audit log(s).");
})->purpose('Delete audit logs older than 14 days');

Schedule::command('audit-logs:prune')->daily();
