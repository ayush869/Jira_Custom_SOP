<?php

namespace App\Http\Controllers;

use App\Models\Issue;
use App\Models\IssueLink;
use Illuminate\Http\Request;

class IssueLinkController extends Controller
{
    public function store(Request $request, Issue $issue)
    {
        $this->role($issue->project->team);
        $data = $request->validate([
            'type' => 'required|in:'.implode(',', array_keys(Issue::LINKS)),
            'inward' => 'boolean',
            'target_id' => 'required|integer',
        ]);
        $target = Issue::whereIn('project_id', $request->user()->projectIds())->findOrFail($data['target_id']);
        abort_if($target->id === $issue->id, 422, 'An issue cannot link to itself.');
        [$source, $target] = ($data['inward'] ?? false) ? [$target, $issue] : [$issue, $target];

        IssueLink::firstOrCreate(['source_id' => $source->id, 'target_id' => $target->id, 'type' => $data['type']], ['user_id' => $request->user()->id]);
        $issue->activities()->create(['user_id' => $request->user()->id, 'action' => 'linked', 'new_value' => $target->id === $issue->id ? $source->key : $target->key]);

        return back();
    }

    public function destroy(IssueLink $link)
    {
        $this->role($link->source->project->team);
        $link->delete();

        return back();
    }
}
