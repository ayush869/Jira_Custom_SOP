<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\Issue;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class IssueController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $f = $request->only('q', 'project_id', 'type', 'priority', 'category', 'assignee', 'sort');

        $issues = Issue::with('project:id,key,name', 'status:id,name,category', 'assignee:id,name', 'reporter:id,name')
            ->whereIn('project_id', $user->projectIds())
            ->when($f['q'] ?? null, fn ($q, $v) => $q->where(fn ($q) => $q->where('title', 'like', "%$v%")->orWhere('key', $v)))
            ->when($f['project_id'] ?? null, fn ($q, $v) => $q->where('project_id', $v))
            ->when($f['type'] ?? null, fn ($q, $v) => $q->where('type', $v))
            ->when($f['priority'] ?? null, fn ($q, $v) => $q->where('priority', $v))
            ->when($f['category'] ?? null, fn ($q, $v) => $q->whereHas('status', fn ($s) => $s->where('category', $v)))
            ->when($f['assignee'] ?? null, fn ($q, $v) => match ($v) {
                'me' => $q->where('assignee_id', $user->id),
                'none' => $q->whereNull('assignee_id'),
                default => $q->where('assignee_id', $v),
            })
            ->orderBy(in_array($f['sort'] ?? '', ['created_at', 'due_date']) ? $f['sort'] : 'updated_at', 'desc')
            ->paginate(25)->withQueryString();

        return Inertia::render('Issues/Index', [
            'issues' => $issues,
            'filters' => (object) $f,
            'users' => $user->teammates(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['project_id' => 'required|exists:projects,id'] + $this->rules(true));
        $project = Project::findOrFail($data['project_id']);
        $this->role($project->team);
        $this->guard($project, $data);

        $issue = DB::transaction(function () use ($project, $data, $request) {
            $project = Project::whereKey($project->id)->lockForUpdate()->first();
            $project->increment('issue_seq');

            return Issue::create([
                ...$data,
                'number' => $project->issue_seq,
                'key' => $project->key.'-'.$project->issue_seq,
                'reporter_id' => $request->user()->id,
                'status_id' => $data['status_id'] ?? $project->statuses()->value('id'),
                'position' => $project->issues()->max('position') + 1,
            ]);
        });
        $this->notifyAssignee($issue);

        return back()->with('success', "{$issue->key} created.");
    }

    public function show(Issue $issue)
    {
        $project = $issue->project;
        $role = $this->role($project->team);
        $issue->load([
            'status', 'assignee:id,name,email', 'reporter:id,name', 'parent:id,key,title,type', 'sprint:id,name,status',
            'children' => fn ($q) => $q->with('status:id,name,category', 'assignee:id,name')->orderBy('position'),
            'comments' => fn ($q) => $q->with('user:id,name')->latest(),
            'attachments.user:id,name',
            'activities' => fn ($q) => $q->with('user:id,name')->latest()->limit(50),
        ]);

        return Inertia::render('Issues/Show', [
            'issue' => $issue,
            'project' => $project->only('id', 'name', 'key'),
            'role' => $role,
            'statuses' => $project->statuses,
            'members' => $project->members(),
            'sprints' => $project->sprints()->where('status', '!=', 'completed')->get(['id', 'name']),
            'parents' => $project->issues()->where('type', '!=', 'subtask')->whereKeyNot($issue->id)->orderByDesc('id')->get(['id', 'key', 'title']),
        ]);
    }

    public function update(Request $request, Issue $issue)
    {
        $this->role($issue->project->team);
        $data = $request->validate($this->rules(false));
        $this->guard($issue->project, $data, $issue);
        $issue->update($data);

        if ($issue->wasChanged('assignee_id')) {
            $this->notifyAssignee($issue);
        }
        if ($issue->wasChanged('status_id')) {
            AppNotification::send([$issue->reporter_id, $issue->assignee_id], "{$issue->key} moved to {$issue->status->name}", route('issues.show', $issue, false));
        }

        return back();
    }

    public function destroy(Issue $issue)
    {
        $role = $this->role($issue->project->team);
        abort_unless(in_array($role, ['owner', 'admin']) || $issue->reporter_id === auth()->id(), 403, 'Only admins or the reporter can delete issues.');
        $issue->delete();

        return redirect()->route('projects.board', $issue->project_id)->with('success', "{$issue->key} deleted.");
    }

    public function move(Request $request)
    {
        $data = $request->validate(['status_id' => 'required|exists:statuses,id', 'ids' => 'required|array', 'ids.*' => 'integer']);
        $project = Project::whereHas('statuses', fn ($q) => $q->whereKey($data['status_id']))->firstOrFail();
        $this->role($project->team);

        DB::transaction(function () use ($project, $data) {
            foreach ($project->issues()->whereIn('id', $data['ids'])->get() as $issue) {
                $issue->update(['status_id' => $data['status_id'], 'position' => array_search($issue->id, $data['ids'])]);
            }
        });

        return back();
    }

    private function rules(bool $create): array
    {
        return [
            'title' => ($create ? 'required' : 'sometimes|required').'|string|max:255',
            'type' => 'sometimes|in:'.implode(',', Issue::TYPES),
            'priority' => 'sometimes|in:'.implode(',', Issue::PRIORITIES),
            'description' => 'sometimes|nullable|string|max:50000',
            'status_id' => 'sometimes|nullable|integer',
            'assignee_id' => 'sometimes|nullable|integer',
            'parent_id' => 'sometimes|nullable|integer',
            'sprint_id' => 'sometimes|nullable|integer',
            'story_points' => 'sometimes|nullable|integer|min:0|max:100',
            'due_date' => 'sometimes|nullable|date',
            'labels' => 'sometimes|nullable|array|max:10',
            'labels.*' => 'string|max:30',
        ];
    }

    private function guard(Project $project, array $data, ?Issue $issue = null): void
    {
        $checks = [
            'status_id' => fn ($id) => $project->statuses()->whereKey($id)->exists(),
            'sprint_id' => fn ($id) => $project->sprints()->whereKey($id)->exists(),
            'parent_id' => fn ($id) => (int) $id !== $issue?->id && $project->issues()->whereKey($id)->exists(),
            'assignee_id' => fn ($id) => (bool) $project->team->roleOf(User::find($id)),
        ];
        foreach ($checks as $field => $check) {
            abort_if(! empty($data[$field]) && ! $check($data[$field]), 422, "Invalid {$field}.");
        }
    }

    private function notifyAssignee(Issue $issue): void
    {
        AppNotification::send([$issue->assignee_id], auth()->user()->name." assigned you {$issue->key}: {$issue->title}", route('issues.show', $issue, false));
    }
}
