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
        $issue->comments()->create($request->validate(['body' => 'required|string|max:10000']) + ['user_id' => $request->user()->id]);
        $issue->activities()->create(['user_id' => $request->user()->id, 'action' => 'commented']);
        AppNotification::send(
            $issue->comments()->pluck('user_id')->push($issue->assignee_id, $issue->reporter_id),
            $request->user()->name." commented on {$issue->key}",
            route('issues.show', $issue, false)
        );

        return back();
    }

    public function update(Request $request, Comment $comment)
    {
        abort_unless($comment->user_id === auth()->id(), 403);
        $comment->update($request->validate(['body' => 'required|string|max:10000']));

        return back();
    }

    public function destroy(Comment $comment)
    {
        abort_unless($comment->user_id === auth()->id() || $comment->issue->project->team->isAdmin(auth()->user()), 403);
        $comment->delete();

        return back();
    }
}
