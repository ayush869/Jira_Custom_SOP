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
            'target_id' => 'required_without:target_ids|integer',
            'target_ids' => 'required_without:target_id|array|max:20',
            'target_ids.*' => 'integer',
        ]);
        $ids = collect($data['target_ids'] ?? [$data['target_id']])->map(fn ($id) => (int) $id)->reject(fn ($id) => $id === $issue->id)->unique();
        $targets = Issue::whereIn('project_id', $request->user()->projectIds())->findMany($ids);
        abort_if($targets->isEmpty() || $targets->count() !== $ids->count(), $ids->isEmpty() ? 422 : 404, $ids->isEmpty() ? 'An issue cannot link to itself.' : 'Issue not found.');

        $added = $targets->filter(function (Issue $target) use ($issue, $data, $request) {
            [$source, $dest] = ($data['inward'] ?? false) ? [$target, $issue] : [$issue, $target];
            $exists = IssueLink::where('type', $data['type'])->where(fn ($q) => $q->where(['source_id' => $source->id, 'target_id' => $dest->id])
                ->orWhere(fn ($q) => $q->where(['source_id' => $dest->id, 'target_id' => $source->id])))->exists();
            if ($exists) {
                return false;
            }
            IssueLink::create(['source_id' => $source->id, 'target_id' => $dest->id, 'type' => $data['type'], 'user_id' => $request->user()->id]);
            $issue->activities()->create(['user_id' => $request->user()->id, 'action' => 'linked', 'new_value' => $target->key]);

            return true;
        });

        $label = Issue::LINKS[$data['type']][($data['inward'] ?? false) ? 1 : 0];

        return $added->isEmpty()
            ? back()->with('error', 'Those issues are already linked.')
            : back()->with('success', "{$issue->key} $label ".$added->pluck('key')->join(', ').'.');
    }

    public function destroy(Request $request, IssueLink $link)
    {
        $this->role($link->source->project->team);
        $link->delete();
        $link->source->activities()->create(['user_id' => $request->user()->id, 'action' => 'unlinked', 'new_value' => $link->target?->key]);

        return back()->with('success', 'Link removed.');
    }
}
