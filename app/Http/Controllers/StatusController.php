<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Status;
use Illuminate\Http\Request;

class StatusController extends Controller
{
    private function rules(): array
    {
        return [
            'name' => 'required|string|max:50',
            'category' => 'required|in:'.implode(',', Status::CATEGORIES),
            'position' => 'sometimes|integer|min:0',
            'wip_limit' => 'sometimes|nullable|integer|min:1|max:999',
        ];
    }

    public function store(Request $request, Project $project)
    {
        $this->role($project->team, true);
        $project->statuses()->create($request->validate($this->rules()) + ['position' => $project->statuses()->max('position') + 1]);

        return back()->with('success', 'Status added.');
    }

    public function update(Request $request, Status $status)
    {
        $this->role($status->project->team, true);
        $status->update($request->validate($this->rules()));

        return back()->with('success', 'Status updated.');
    }

    public function destroy(Status $status)
    {
        $project = $status->project;
        $this->role($project->team, true);
        $fallback = $project->statuses()->whereKeyNot($status->id)->first();
        abort_unless($fallback, 422, 'A project needs at least one status.');
        $status->issues()->withTrashed()->update(['status_id' => $fallback->id]);
        $status->delete();

        return back()->with('success', "Status deleted. Its issues moved to {$fallback->name}.");
    }
}
