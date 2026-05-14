<?php

namespace App\Http\Controllers\Concerns;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

trait WritesAuditLogs
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    protected function audit(Request $request, string $action, ?string $description = null, ?Model $auditable = null, array $metadata = []): void
    {
        $actor = $request->user();

        AuditLog::create([
            'user_id' => $actor?->id,
            'team_id' => $metadata['team_id'] ?? $actor?->team_id,
            'department_id' => $metadata['department_id'] ?? $actor?->department_id,
            'action' => $action,
            'description' => $description,
            'auditable_type' => $auditable?->getMorphClass(),
            'auditable_id' => $auditable?->getKey(),
            'metadata' => $metadata ?: null,
            'ip_address' => $request->ip(),
            'user_agent' => (string) $request->userAgent(),
        ]);
    }
}
