<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\WritesAuditLogs;
use App\Http\Controllers\Controller;
use App\Models\Team;
use App\Models\User;
use App\Services\AseanHolidayService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TeamController extends Controller
{
    use WritesAuditLogs;

    public function __construct(private readonly AseanHolidayService $aseanHolidays) {}

    public function index(): View
    {
        return view('admin.teams.index', [
            'teams' => Team::with(['manager', 'departments.manager', 'members'])
                ->orderBy('name')
                ->paginate(15),
            'countryOptions' => $this->aseanHolidays->countries(),
        ]);
    }

    public function create(): View
    {
        return view('admin.teams.create', [
            'team' => new Team,
            'managers' => $this->admins(),
            'countryOptions' => $this->aseanHolidays->countries(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $team = Team::create($this->validatedTeam($request));
        User::whereKey($team->manager_id)->update(['team_id' => $team->id]);
        $this->audit($request, 'team.created', 'Created team '.$team->name, $team, ['team_id' => $team->id]);

        return redirect()
            ->route('admin.teams.index')
            ->with('admin_status', 'Team created successfully.');
    }

    public function edit(Team $team): View
    {
        return view('admin.teams.edit', [
            'team' => $team,
            'managers' => $this->admins(),
            'countryOptions' => $this->aseanHolidays->countries(),
        ]);
    }

    public function update(Request $request, Team $team): RedirectResponse
    {
        $team->update($this->validatedTeam($request, $team));
        User::whereKey($team->manager_id)->update(['team_id' => $team->id]);
        $this->audit($request, 'team.updated', 'Updated team '.$team->name, $team, ['team_id' => $team->id]);

        return redirect()
            ->route('admin.teams.index')
            ->with('admin_status', 'Team updated successfully.');
    }

    public function destroy(Request $request, Team $team): RedirectResponse
    {
        $this->audit($request, 'team.deleted', 'Deleted team '.$team->name, $team);
        $team->delete();

        return redirect()
            ->route('admin.teams.index')
            ->with('admin_status', 'Team deleted successfully.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedTeam(Request $request, ?Team $team = null): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique(Team::class)->ignore($team)],
            'holiday_country_code' => ['nullable', Rule::in($this->aseanHolidays->countryCodes())],
            'manager_id' => ['required', Rule::exists(User::class, 'id')],
        ]);

        $validated['holiday_country_code'] = $this->aseanHolidays->normalizeCountryCode($validated['holiday_country_code'] ?? null);

        $admin = User::find($validated['manager_id']);

        if (! $admin?->hasRole('Admin')) {
            throw ValidationException::withMessages([
                'manager_id' => __('Selected user must be an Admin assigned to this team.'),
            ]);
        }

        $alreadyManagesTeam = Team::where('manager_id', $admin->id)
            ->when($team, fn ($query) => $query->whereKeyNot($team->id))
            ->exists();

        if ($alreadyManagesTeam) {
            throw ValidationException::withMessages([
                'manager_id' => __('Selected Admin is already assigned to another team.'),
            ]);
        }

        if ($admin->team_id && (int) $admin->team_id !== (int) ($team?->id ?? 0)) {
            throw ValidationException::withMessages([
                'manager_id' => __('Selected Admin is already assigned to another team.'),
            ]);
        }

        return $validated;
    }

    private function admins()
    {
        return User::role('Admin')
            ->orderBy('name')
            ->get();
    }

    /**
     * @return array<int, string>
     */
    private function teamScopedPermissions(): array
    {
        return [
            'Team Management',
            'Team Attendance Reports',
            'Request Approvals',
        ];
    }
}
