<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class TeamController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        return Inertia::render('Teams/Index', [
            'teams' => $user->teams()->with('owner:id,name')->withCount(['members', 'projects'])
                ->when($request->q, fn ($q, $v) => $q->where('teams.name', 'like', "%$v%"))
                ->orderBy('teams.name')->paginate(9)->withQueryString(),
            'invitations' => TeamInvitation::with('team:id,name', 'sender:id,name')
                ->where(['type' => 'invite', 'status' => 'pending'])
                ->where(fn ($q) => $q->where('user_id', $user->id)->orWhere('email', $user->email))
                ->latest()->paginate(5, ['*'], 'inv_page')->withQueryString(),
            'requests' => TeamInvitation::with('team:id,name')
                ->where(['type' => 'request', 'user_id' => $user->id])
                ->latest()->paginate(5, ['*'], 'req_page')->withQueryString(),
            'filters' => (object) $request->only('q'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:100', 'description' => 'nullable|string|max:1000']);
        $team = DB::transaction(function () use ($data, $request) {
            $team = Team::create($data + ['owner_id' => $request->user()->id]);
            $team->members()->attach($request->user()->id, ['role' => 'owner']);

            return $team;
        });

        return redirect()->route('teams.show', $team)->with('success', 'Team created.');
    }

    public function show(Team $team)
    {
        $role = $this->role($team);

        return Inertia::render('Teams/Show', [
            'team' => $team->only('id', 'name', 'description', 'owner_id', 'created_at') + [
                'join_code' => in_array($role, ['owner', 'admin']) ? $team->join_code : null,
            ],
            'role' => $role,
            'members' => $team->members()->orderBy('name')
                ->paginate(10, ['users.id', 'users.name', 'users.email'], 'members_page')->withQueryString()
                ->through(fn ($u) => $u->only('id', 'name', 'email') + ['role' => $u->pivot->role, 'joined' => $u->pivot->created_at]),
            'projects' => $team->projects()->with('lead:id,name')->withCount('issues')->orderBy('name')
                ->paginate(6, ['*'], 'projects_page')->withQueryString(),
            'pending' => $team->invitations()->with('user:id,name', 'sender:id,name')->where('status', 'pending')
                ->latest()->paginate(5, ['*'], 'pending_page')->withQueryString(),
        ]);
    }

    public function update(Request $request, Team $team)
    {
        $this->role($team, true);
        $team->update($request->validate(['name' => 'required|string|max:100', 'description' => 'nullable|string|max:1000']));

        return back()->with('success', 'Team updated.');
    }

    public function destroy(Team $team)
    {
        abort_unless($this->role($team) === 'owner', 403, 'Only the owner can delete the team.');
        $team->delete();

        return redirect()->route('teams.index')->with('success', 'Team deleted.');
    }

    public function join(Request $request)
    {
        $request->merge(['code' => strtoupper(trim((string) $request->code))]);
        $data = $request->validate(['code' => 'required|string|exists:teams,join_code'], ['code.exists' => 'Invalid team code.']);
        $team = Team::where('join_code', $data['code'])->firstOrFail();
        $user = $request->user();

        if ($team->roleOf($user)) {
            return back()->withErrors(['code' => 'You are already a member of this team.']);
        }
        if ($team->invitations()->where(['user_id' => $user->id, 'status' => 'pending'])->exists()) {
            return back()->withErrors(['code' => 'A request or invitation is already pending.']);
        }
        $team->invitations()->create(['sender_id' => $user->id, 'user_id' => $user->id, 'email' => $user->email, 'type' => 'request']);
        AppNotification::send($team->adminIds(), "{$user->name} requested to join {$team->name}", route('teams.show', $team, false));

        return back()->with('success', 'Join request sent to team admins.');
    }

    public function leave(Team $team)
    {
        abort_if($this->role($team) === 'owner', 422, 'The owner cannot leave. Transfer ownership or delete the team.');
        $team->members()->detach(auth()->id());

        return redirect()->route('teams.index')->with('success', 'You left the team.');
    }

    public function updateMember(Request $request, Team $team, User $user)
    {
        $myRole = $this->role($team, true);
        $data = $request->validate(['role' => 'required|in:owner,admin,member']);
        $current = $team->roleOf($user);
        abort_unless($current && $current !== 'owner', 422, 'The owner role cannot be changed here.');

        if ($data['role'] === 'owner') {
            abort_unless($myRole === 'owner', 403, 'Only the owner can transfer ownership.');
            DB::transaction(function () use ($team, $user) {
                $team->members()->updateExistingPivot($team->owner_id, ['role' => 'admin']);
                $team->update(['owner_id' => $user->id]);
                $team->members()->updateExistingPivot($user->id, ['role' => 'owner']);
            });
        } else {
            $team->members()->updateExistingPivot($user->id, ['role' => $data['role']]);
        }
        AppNotification::send([$user->id], "Your role in {$team->name} is now {$data['role']}", route('teams.show', $team, false));

        return back()->with('success', 'Member role updated.');
    }

    public function removeMember(Team $team, User $user)
    {
        $this->role($team, true);
        abort_if($team->roleOf($user) === 'owner', 422, 'The owner cannot be removed.');
        $team->members()->detach($user->id);
        AppNotification::send([$user->id], "You were removed from {$team->name}");

        return back()->with('success', 'Member removed.');
    }

    public function regenerateCode(Team $team)
    {
        $this->role($team, true);
        $team->update(['join_code' => Team::newCode()]);

        return back()->with('success', 'Join code regenerated.');
    }
}
