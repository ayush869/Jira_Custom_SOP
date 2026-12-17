<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Sprint;
use Illuminate\Http\Request;

class SprintController extends Controller
{
    private array $rules = [
        'name' => 'required|string|max:100',
        'goal' => 'nullable|string|max:1000',
        'start_date' => 'nullable|date',
        'end_date' => 'nullable|date|after_or_equal:start_date',
    ];

    public function store(Request $request, Project $project)
    {
        $this->role($project->team);
        if (! $request->filled('name')) {
            $request->merge(['name' => $project->key.' Sprint '.($project->sprints()->count() + 1)]);
        }
        $project->sprints()->create($request->validate($this->rules));

        return back()->with('success', 'Sprint created.');
    }

    public function update(Request $request, Sprint $sprint)
    {
        $this->role($sprint->project->team);
        $sprint->update($request->validate($this->rules));

        return back()->with('success', 'Sprint updated.');
    }

    public function start(Sprint $sprint)
    {
        $this->role($sprint->project->team);
        abort_if($sprint->project->sprints()->where('status', 'active')->exists(), 422, 'Another sprint is already active.');
        $sprint->update([
            'status' => 'active',
            'committed_points' => $sprint->issues()->sum('story_points'),
            'start_date' => $sprint->start_date ?? now(),
            'end_date' => $sprint->end_date ?? now()->addWeeks(2),
        ]);

        return redirect()->route('projects.board', $sprint->project_id)->with('success', 'Sprint started.');
    }

    public function complete(Request $request, Sprint $sprint)
    {
        $this->role($sprint->project->team);
        $target = $request->validate(['move_to' => 'nullable|integer'])['move_to'] ?? null;
        abort_if($target && ! $sprint->project->sprints()->whereKey($target)->where('status', 'planned')->exists(), 422, 'Invalid target sprint.');

        $sprint->update(['completed_points' => $sprint->issues()->whereHas('status', fn ($q) => $q->where('category', 'done'))->sum('story_points')]);
        $sprint->issues()->whereHas('status', fn ($q) => $q->where('category', '!=', 'done'))
            ->get()->each(fn ($issue) => $issue->update(['sprint_id' => $target]));
        $sprint->update(['status' => 'completed', 'end_date' => now()]);

        return redirect()->route('projects.backlog', $sprint->project_id)->with('success', 'Sprint completed.');
    }

    public function destroy(Sprint $sprint)
    {
        $this->role($sprint->project->team);
        abort_if($sprint->status === 'active', 422, 'Complete the sprint before deleting it.');
        $sprint->delete();

        return back()->with('success', 'Sprint deleted. Its issues moved to the backlog.');
    }
}
