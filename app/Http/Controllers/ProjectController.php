<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Team;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class ProjectController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        return Inertia::render('Projects/Index', [
            'projects' => Project::with('team:id,name', 'lead:id,name')->withCount('issues')
                ->whereIn('id', $user->projectIds())
                ->when($request->q, fn ($q, $v) => $q->where(fn ($w) => $w->where('name', 'like', "%$v%")->orWhere('key', 'like', "%$v%")))
                ->orderBy('name')->paginate(12)->withQueryString(),
            'teams' => $user->teams()->wherePivotIn('role', ['owner', 'admin'])->get(['teams.id', 'teams.name']),
            'filters' => (object) $request->only('q'),
        ]);
    }

    public function store(Request $request)
    {
        $request->merge(['key' => strtoupper((string) $request->key)]);
        $data = $request->validate([
            'team_id' => 'required|exists:teams,id',
            'name' => 'required|string|max:100',
            'key' => ['required', 'alpha', 'min:2', 'max:10', Rule::unique('projects')->where('team_id', $request->team_id)],
            'description' => 'nullable|string|max:2000',
        ]);
        $this->role(Team::findOrFail($data['team_id']), true);
        $project = Project::create($data + ['lead_id' => $request->user()->id]);

        return redirect()->route('projects.board', $project)->with('success', 'Project created.');
    }

    public function board(Project $project)
    {
        $base = $this->base($project);
        $sprint = $project->sprints()->where('status', 'active')->first();
        $issues = $project->issues()->with('assignee:id,name')->withCount(['children', 'inwardLinks as blockers_count' => fn ($q) => $q->where('type', 'blocks')
            ->whereHas('source', fn ($s) => $s->whereHas('status', fn ($st) => $st->where('category', '!=', 'done')))])
            ->when($sprint, fn ($q) => $q->where('sprint_id', $sprint->id))
            ->where('type', '!=', 'epic')->orderBy('position')->get();

        return Inertia::render('Projects/Board', $base + compact('sprint', 'issues'));
    }

    public function backlog(Project $project)
    {
        $with = ['assignee:id,name', 'status:id,name,category'];

        return Inertia::render('Projects/Backlog', $this->base($project) + [
            'sprints' => $project->sprints()->where('status', '!=', 'completed')->orderBy('status')->orderBy('id')
                ->with(['issues' => fn ($q) => $q->with($with)->orderBy('position')])->get(),
            'backlog' => $project->issues()->with($with)->whereNull('sprint_id')->where('type', '!=', 'epic')
                ->orderBy('position')->paginate(20, ['*'], 'backlog_page')->withQueryString(),
            'epics' => $project->issues()->with('status:id,category')->withCount('children')->where('type', 'epic')->get(),
        ]);
    }

    public function settings(Project $project)
    {
        $base = $this->base($project);
        $base['statuses'] = $project->statuses()->withCount('issues')->get();
        $base['trash'] = $project->issues()->onlyTrashed()->with('reporter:id,name')->latest('deleted_at')
            ->paginate(10, ['id', 'key', 'title', 'type', 'reporter_id', 'deleted_at'], 'trash_page')->withQueryString();

        return Inertia::render('Projects/Settings', $base);
    }

    public function meta(Project $project)
    {
        $this->role($project->team);

        return [
            'members' => $project->members(),
            'sprints' => $project->sprints()->where('status', '!=', 'completed')->get(['id', 'name']),
            'parents' => $project->issues()->where('type', '!=', 'subtask')->orderByDesc('id')->get(['id', 'key', 'title', 'type']),
        ];
    }

    public function update(Request $request, Project $project)
    {
        $this->role($project->team, true);
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'description' => 'nullable|string|max:2000',
            'lead_id' => 'nullable|integer',
        ]);
        abort_if(! empty($data['lead_id']) && ! $project->team->members()->whereKey($data['lead_id'])->exists(), 422, 'The project lead must be a team member.');
        $project->update($data);

        return back()->with('success', 'Project updated.');
    }

    public function destroy(Project $project)
    {
        $this->role($project->team, true);
        $project->delete();

        return redirect()->route('projects.index')->with('success', 'Project deleted.');
    }

    private function base(Project $project): array
    {
        return [
            'role' => $this->role($project->team),
            'project' => $project->load('team:id,name', 'lead:id,name'),
            'statuses' => $project->statuses,
            'members' => $project->members(),
        ];
    }
}
