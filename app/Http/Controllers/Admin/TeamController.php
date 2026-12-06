<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Location;
use App\Models\Team;
use App\Models\User;
use App\Support\WorkspaceContext;
use App\Support\WorkspaceRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TeamController extends Controller
{
    public function index(Request $request)
    {
        $query = Team::with(['leader', 'department', 'location'])
            ->withCount('activeMembers');

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                    ->orWhere('code', 'like', "%{$s}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $teams = $query->latest()->paginate(20)->withQueryString();

        return view('admin.teams.index', compact('teams'));
    }

    public function create(): View
    {
        $users = User::forWorkspace(WorkspaceContext::id())->where('status', 'active')->orderBy('name')->get();
        $departments = Department::where('status', 'active')->orderBy('name')->get();
        $locations = Location::where('is_active', true)->orderBy('name')->get();

        return view('admin.teams.create', compact('users', 'departments', 'locations'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => ['required', 'string', 'max:30', WorkspaceRules::unique(Team::class, 'code')],
            'description' => 'nullable|string|max:500',
            'leader_id' => ['nullable', Rule::exists('users', 'id')->whereIn('id', User::forWorkspace(WorkspaceContext::id())->select('users.id'))],
            'department_id' => ['nullable', WorkspaceRules::exists(Department::class)],
            'location_id' => ['nullable', WorkspaceRules::exists(Location::class)],
            'status' => 'required|in:active,inactive',
            'members' => 'nullable|array',
            'members.*' => [Rule::exists('users', 'id')->whereIn('id', User::forWorkspace(WorkspaceContext::id())->select('users.id'))],
        ]);

        DB::transaction(function () use ($validated) {
            $team = Team::create([
                'name' => $validated['name'],
                'code' => strtoupper($validated['code']),
                'description' => $validated['description'] ?? null,
                'leader_id' => $validated['leader_id'] ?? null,
                'department_id' => $validated['department_id'] ?? null,
                'location_id' => $validated['location_id'] ?? null,
                'status' => $validated['status'],
            ]);

            if (! empty($validated['members'])) {
                foreach ($validated['members'] as $userId) {
                    $team->members()->attach($userId, [
                        'joined_at' => now(),
                        'is_active' => true,
                    ]);
                }
            }

            AuditLog::log('team_created', $team, "Team {$team->name} created");
        });

        return redirect()->route('admin.teams.index')->with('success', 'Team created successfully.');
    }

    public function show(Team $team): View
    {
        $team->load(['leader', 'department', 'location', 'activeMembers.department']);

        $users = User::forWorkspace(WorkspaceContext::id())->where('status', 'active')->orderBy('name')->get();

        return view('admin.teams.show', compact('team', 'users'));
    }

    public function edit(Team $team): View
    {
        $team->load('activeMembers');
        $users = User::forWorkspace(WorkspaceContext::id())->where('status', 'active')->orderBy('name')->get();
        $departments = Department::where('status', 'active')->orderBy('name')->get();
        $locations = Location::where('is_active', true)->orderBy('name')->get();

        return view('admin.teams.edit', compact('team', 'users', 'departments', 'locations'));
    }

    public function update(Request $request, Team $team): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => ['required', 'string', 'max:30', WorkspaceRules::unique(Team::class, 'code', $team->id)],
            'description' => 'nullable|string|max:500',
            'leader_id' => ['nullable', Rule::exists('users', 'id')->whereIn('id', User::forWorkspace(WorkspaceContext::id())->select('users.id'))],
            'department_id' => ['nullable', WorkspaceRules::exists(Department::class)],
            'location_id' => ['nullable', WorkspaceRules::exists(Location::class)],
            'status' => 'required|in:active,inactive,archived',
            'members' => 'nullable|array',
            'members.*' => [Rule::exists('users', 'id')->whereIn('id', User::forWorkspace(WorkspaceContext::id())->select('users.id'))],
        ]);

        DB::transaction(function () use ($validated, $team) {
            $team->update([
                'name' => $validated['name'],
                'code' => strtoupper($validated['code']),
                'description' => $validated['description'] ?? null,
                'leader_id' => $validated['leader_id'] ?? null,
                'department_id' => $validated['department_id'] ?? null,
                'location_id' => $validated['location_id'] ?? null,
                'status' => $validated['status'],
            ]);

            // Sync members
            $newMembers = $validated['members'] ?? [];
            $currentMemberIds = $team->activeMembers()->pluck('users.id')->toArray();

            // Remove members not in new list
            $toRemove = array_diff($currentMemberIds, $newMembers);
            if (! empty($toRemove)) {
                DB::table('team_members')
                    ->where('team_id', $team->id)
                    ->whereIn('user_id', $toRemove)
                    ->update(['is_active' => false, 'left_at' => now()]);
            }

            // Add new members
            $toAdd = array_diff($newMembers, $currentMemberIds);
            foreach ($toAdd as $userId) {
                DB::table('team_members')->updateOrInsert(
                    ['team_id' => $team->id, 'user_id' => $userId],
                    ['is_active' => true, 'joined_at' => now(), 'left_at' => null, 'created_at' => now(), 'updated_at' => now()]
                );
            }

            AuditLog::log('team_updated', $team, "Team {$team->name} updated");
        });

        return redirect()->route('admin.teams.show', $team)->with('success', 'Team updated successfully.');
    }

    public function updateLeader(Request $request, Team $team): RedirectResponse
    {
        $validated = $request->validate([
            'leader_id' => ['nullable', Rule::exists('users', 'id')->whereIn('id', User::forWorkspace(WorkspaceContext::id())->select('users.id'))],
        ]);

        $team->update([
            'leader_id' => $validated['leader_id'] ?? null,
        ]);

        AuditLog::log('team_leader_updated', $team, "Leader updated for team {$team->name}");

        return redirect()->route('admin.teams.show', $team)->with('success', 'Team leader updated successfully.');
    }

    public function addMembers(Request $request, Team $team): RedirectResponse
    {
        $validated = $request->validate([
            'members' => 'required|array|min:1',
            'members.*' => [Rule::exists('users', 'id')->whereIn('id', User::forWorkspace(WorkspaceContext::id())->select('users.id'))],
        ]);

        foreach ($validated['members'] as $userId) {
            DB::table('team_members')->updateOrInsert(
                ['team_id' => $team->id, 'user_id' => $userId],
                ['is_active' => true, 'joined_at' => now(), 'left_at' => null, 'created_at' => now(), 'updated_at' => now()]
            );
        }

        AuditLog::log('team_members_added', $team, "Members added to team {$team->name}");

        return redirect()->route('admin.teams.show', $team)->with('success', 'Team members added successfully.');
    }

    public function destroy(Team $team)
    {
        $teamName = $team->name;
        $team->members()->detach();
        $team->delete();

        AuditLog::log('team_deleted', null, "Team {$teamName} archived/deleted");

        return redirect()->route('admin.teams.index')->with('success', 'Team deleted successfully.');
    }
}
