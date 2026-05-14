<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Department;
use App\Models\Team;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

trait ResolvesTeamAccess
{
    protected function accessibleTeamIds(Request $request): Collection
    {
        $user = $request->user();

        if ($user->hasRole('Super Admin')) {
            return Team::pluck('id');
        }

        if ($user->hasRole('Admin')) {
            return collect($user->team_id ? [$user->team_id] : [])
                ->merge(Team::where('manager_id', $user->id)->pluck('id'))
                ->filter()
                ->unique()
                ->values();
        }

        if ($user->hasRole('Manager')) {
            return Department::where('manager_id', $user->id)
                ->pluck('team_id')
                ->merge(collect($user->team_id ? [$user->team_id] : []))
                ->filter()
                ->unique()
                ->values();
        }

        return collect($user->team_id ? [$user->team_id] : [])
            ->filter()
            ->values();
    }

    protected function accessibleDepartmentIds(Request $request): Collection
    {
        $user = $request->user();

        if ($user->hasRole('Super Admin')) {
            return Department::pluck('id');
        }

        if ($user->hasRole('Admin')) {
            return Department::whereIn('team_id', $this->accessibleTeamIds($request))->pluck('id');
        }

        if ($user->hasRole('Manager')) {
            return Department::where('manager_id', $user->id)
                ->pluck('id')
                ->merge(collect($user->department_id ? [$user->department_id] : []))
                ->filter()
                ->unique()
                ->values();
        }

        return collect($user->department_id ? [$user->department_id] : [])
            ->filter()
            ->values();
    }

    protected function accessibleTeams(Request $request)
    {
        return Team::whereIn('id', $this->accessibleTeamIds($request))
            ->orderBy('name')
            ->get();
    }

    protected function managerTeamOrAbort(Request $request): Team
    {
        $team = $this->accessibleTeams($request)->first();

        abort_unless($team, 403, 'You must be assigned to a team before accessing this module.');

        return $team;
    }
}
