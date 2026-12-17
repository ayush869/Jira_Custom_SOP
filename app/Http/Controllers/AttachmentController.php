<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\Issue;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AttachmentController extends Controller
{
    public function store(Request $request, Issue $issue)
    {
        $this->role($issue->project->team);
        $file = $request->validate(['file' => 'required|file|max:10240'])['file'];
        $issue->attachments()->create([
            'user_id' => $request->user()->id,
            'name' => $file->getClientOriginalName(),
            'path' => $file->store("attachments/{$issue->id}"),
            'size' => $file->getSize(),
        ]);
        $issue->activities()->create(['user_id' => $request->user()->id, 'action' => 'attached', 'new_value' => $file->getClientOriginalName()]);

        return back()->with('success', 'File attached.');
    }

    public function show(Attachment $attachment)
    {
        $this->role($attachment->issue->project->team);

        return Storage::download($attachment->path, $attachment->name);
    }

    public function destroy(Attachment $attachment)
    {
        $team = $attachment->issue->project->team;
        abort_unless($attachment->user_id === auth()->id() || $team->isAdmin(auth()->user()), 403);
        $attachment->delete();

        return back()->with('success', 'Attachment removed.');
    }
}
