<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\Comment;
use App\Models\Issue;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function store(Request $request, Issue $issue)
    {
        $this->role($issue->project->team);
        $user = $request->user();
        $comment = $issue->comments()->create($request->validate(['body' => 'required|string|max:10000']) + ['user_id' => $user->id]);
        $issue->activities()->create(['user_id' => $user->id, 'action' => 'commented']);

        $mentioned = $issue->project->mentioned($comment->body);
        $issue->watch($user->id, ...$mentioned);
        AppNotification::send($mentioned, "{$user->name} mentioned you in {$issue->key}", $issue->url());
        AppNotification::send($issue->watchers()->pluck('users.id')->diff($mentioned), "{$user->name} commented on {$issue->key}", $issue->url());

        return back();
    }

    public function update(Request $request, Comment $comment)
    {
        $this->role($comment->issue->project->team);
        abort_unless($comment->user_id === auth()->id(), 403);
        $old = $comment->issue->project->mentioned($comment->body);
        $comment->update($request->validate(['body' => 'required|string|max:10000']));
        $new = array_diff($comment->issue->project->mentioned($comment->body), $old);
        AppNotification::send($new, auth()->user()->name." mentioned you in {$comment->issue->key}", $comment->issue->url());

        return back();
    }

    public function destroy(Comment $comment)
    {
        $role = $this->role($comment->issue->project->team);
        abort_unless($comment->user_id === auth()->id() || in_array($role, ['owner', 'admin']), 403);
        $comment->delete();

        return back();
    }
}
