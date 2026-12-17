<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\User;
use Illuminate\Http\Request;

class InvitationController extends Controller
{
    public function store(Request $request, Team $team)
    {
        $this->role($team, true);
        $request->merge(['email' => strtolower(trim((string) $request->email))]);
        $data = $request->validate(['email' => 'required|email:rfc|max:150', 'role' => 'required|in:admin,member']);
        abort_if($team->invitations()->where('status', 'pending')->count() >= 200, 422, 'Too many pending invitations. Cancel some first.');
        $user = User::where('email', $data['email'])->first();

        if ($user && $team->roleOf($user)) {
            return back()->withErrors(['email' => 'This user is already a member.']);
        }
        if ($team->invitations()->where(['email' => $data['email'], 'status' => 'pending'])->exists()) {
            return back()->withErrors(['email' => 'An invitation is already pending for this email.']);
        }
        $team->invitations()->create($data + ['sender_id' => $request->user()->id, 'user_id' => $user?->id, 'type' => 'invite']);
        AppNotification::send([$user?->id], "{$request->user()->name} invited you to join {$team->name}", route('teams.index', [], false));

        return back()->with('success', $user ? 'Invitation sent.' : 'Invitation saved. It will appear once this email registers.');
    }

    public function accept(TeamInvitation $invitation)
    {
        $this->authorizeResponse($invitation);
        $team = $invitation->team;
        $memberId = $invitation->type === 'invite' ? auth()->id() : $invitation->user_id;
        $team->members()->syncWithoutDetaching([$memberId => ['role' => $invitation->role]]);
        $invitation->update(['status' => 'accepted', 'user_id' => $memberId]);

        $invitation->type === 'invite'
            ? AppNotification::send([$invitation->sender_id], auth()->user()->name." accepted your invitation to {$team->name}", route('teams.show', $team, false))
            : AppNotification::send([$memberId], "Your request to join {$team->name} was accepted", route('teams.show', $team, false));

        return back()->with('success', 'Accepted.');
    }

    public function decline(TeamInvitation $invitation)
    {
        $this->authorizeResponse($invitation);
        $invitation->update(['status' => 'declined']);

        $invitation->type === 'invite'
            ? AppNotification::send([$invitation->sender_id], "{$invitation->email} declined the invitation to {$invitation->team->name}")
            : AppNotification::send([$invitation->user_id], "Your request to join {$invitation->team->name} was declined");

        return back()->with('success', 'Declined.');
    }

    public function destroy(TeamInvitation $invitation)
    {
        abort_unless($invitation->sender_id === auth()->id() || $invitation->team->isAdmin(auth()->user()), 403);
        $invitation->delete();

        return back()->with('success', 'Cancelled.');
    }

    private function authorizeResponse(TeamInvitation $invitation): void
    {
        $user = auth()->user();
        abort_unless($invitation->status === 'pending', 422, 'This is no longer pending.');
        $allowed = $invitation->type === 'invite'
            ? $user->hasVerifiedEmail() && ($invitation->user_id === $user->id || strcasecmp($invitation->email, $user->email) === 0)
            : $invitation->team->isAdmin($user);
        abort_unless($allowed, 403);
    }
}
