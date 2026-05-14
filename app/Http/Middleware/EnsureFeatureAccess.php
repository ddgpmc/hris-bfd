<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class EnsureFeatureAccess
{
    /**
     * @param  array<int, string>  $features
     */
    public function handle(Request $request, Closure $next, string ...$features): Response
    {
        $user = $request->user();

        abort_unless($user, 403, 'Access Denied');

        $requiredPermissions = collect($features)
            ->map(fn (string $feature): string => config("roles.permission_keys.{$feature}", $feature))
            ->filter()
            ->values();

        $hasAccess = $requiredPermissions->isEmpty()
            || $requiredPermissions->every(fn (string $permission): bool => $user->canAccessFeature($permission));

        if (! $hasAccess) {
            Log::warning('Access denied', [
                'user_id' => $user->id,
                'path' => $request->path(),
                'required_permissions' => $requiredPermissions->all(),
            ]);

            abort(403, 'Access Denied');
        }

        return $next($request);
    }
}
