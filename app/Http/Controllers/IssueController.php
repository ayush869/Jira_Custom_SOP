<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\Issue;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class IssueController extends Controller
{
    private const FILTERS = ['q', 'project_id', 'type', 'priority', 'category', 'assignee', 'label', 'watching', 'sort'];

    public function index(Request $request)
    {
        return Inertia::render('Issues/Index', $this->listing($request));
    }

    public function projectIndex(Request $request, Project $project)
    {
        $role = $this->role($project->team);
        $request->merge(['project_id' => $project->id]);

        return Inertia::render('Issues/Index', $this->listing($request) + [
            'project' => $project->load('team:id,name'),
            'role' => $role,
            'statuses' => $project->statuses,
            'sprints' => $project->sprints()->where('status', '!=', 'completed')->get(['id', 'name']),
        ]);
    }

    public function export(Request $request)
    {
        $issues = $this->query($request)->with('sprint:id,name')->limit(5000)->get();
        $head = ['Key', 'Type', 'Title', 'Status', 'Priority', 'Assignee', 'Reporter', 'Sprint', 'Story points', 'Original estimate', 'Time spent', 'Due date', 'Labels', 'Created', 'Updated', 'Resolved'];

        return response()->streamDownload(function () use ($issues, $head) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $head);
            foreach ($issues as $i) {
                fputcsv($out, array_map(fn ($v) => is_string($v) && preg_match('/^[=+\-@\t\r|%]/', $v) ? "'".$v : $v, [
                    $i->key, $i->type, $i->title, $i->status->name, $i->priority, $i->assignee?->name, $i->reporter?->name, $i->sprint?->name,
                    $i->story_points, $i->original_estimate ? Issue::fmtTime($i->original_estimate) : '', $i->time_spent ? Issue::fmtTime($i->time_spent) : '',
                    $i->due_date?->format('Y-m-d'), implode(', ', $i->labels ?? []), $i->created_at, $i->updated_at, $i->resolved_at,
                ]));
            }
            fclose($out);
        }, 'issues-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }

    public function search(Request $request)
    {
        $q = mb_substr(trim((string) $request->q), 0, 100);

        return Issue::with('project:id,key', 'status:id,name,category')
            ->whereIn('project_id', $request->user()->projectIds())
            ->when($request->integer('exclude'), fn ($w, $v) => $w->whereKeyNot($v))
            ->when($q, fn ($w) => $w->where(fn ($w) => $w->where('title', 'like', "%$q%")->orWhere('key', 'like', "$q%")))
            ->latest('updated_at')->limit(10)->get(['id', 'key', 'title', 'type', 'project_id', 'status_id']);
    }

    private function query(Request $request): Builder
    {
        $user = $request->user();
        $f = array_map(fn ($v) => is_scalar($v) ? mb_substr((string) $v, 0, 100) : null, $request->only(self::FILTERS));

        return Issue::with('project:id,key,name', 'status:id,name,category', 'assignee:id,name', 'reporter:id,name')
            ->whereIn('project_id', $user->projectIds())
            ->when($f['q'] ?? null, fn ($q, $v) => $q->where(fn ($q) => $q->where('title', 'like', "%$v%")->orWhere('key', $v)))
            ->when($f['project_id'] ?? null, fn ($q, $v) => $q->where('project_id', $v))
            ->when($f['type'] ?? null, fn ($q, $v) => $q->where('type', $v))
            ->when($f['priority'] ?? null, fn ($q, $v) => $q->where('priority', $v))
            ->when($f['label'] ?? null, fn ($q, $v) => $q->where('labels', 'like', '%"'.addcslashes($v, '%_"').'"%'))
            ->when($f['watching'] ?? null, fn ($q) => $q->whereHas('watchers', fn ($w) => $w->whereKey($user->id)))
            ->when($f['category'] ?? null, fn ($q, $v) => $q->whereHas('status', fn ($s) => $s->where('category', $v)))
            ->when($f['assignee'] ?? null, fn ($q, $v) => match ($v) {
                'me' => $q->where('assignee_id', $user->id),
                'none' => $q->whereNull('assignee_id'),
                default => $q->where('assignee_id', $v),
            })
            ->orderBy(in_array($f['sort'] ?? '', ['created_at', 'due_date']) ? $f['sort'] : 'updated_at', 'desc');
    }

    private function listing(Request $request): array
    {
        $user = $request->user();

        return [
            'issues' => $this->query($request)->paginate(20)->withQueryString(),
            'filters' => (object) $request->only(self::FILTERS),
            'users' => $user->teammates(),
            'saved' => $user->savedFilters()->where('project_id', $request->project_id)->orderBy('name')->get(),
        ];
    }

    public function store(Request $request)
    {
        $data = $this->normalize($request->validate(['project_id' => 'required|exists:projects,id'] + $this->rules(true)));
        $project = Project::findOrFail($data['project_id']);
        $this->role($project->team);
        $this->guard($project, $data);
        $issue = $this->create($project, $data);

        return back()->with('success', "{$issue->key} created.");
    }

    private function create(Project $project, array $data): Issue
    {
        $issue = DB::transaction(function () use ($project, $data) {
            $project = Project::whereKey($project->id)->lockForUpdate()->first();
            $project->increment('issue_seq');

            return Issue::create([
                ...$data,
                'project_id' => $project->id,
                'number' => $project->issue_seq,
                'key' => $project->key.'-'.$project->issue_seq,
                'reporter_id' => auth()->id(),
                'status_id' => $data['status_id'] ?? $project->statuses()->value('id'),
                'position' => $project->issues()->max('position') + 1,
            ]);
        });
        $issue->watch($issue->reporter_id, $issue->assignee_id);
        $this->notifyAssignee($issue);
        $this->notifyMentions($issue, $issue->description);

        return $issue;
    }

    public function show(Issue $issue)
    {
        $project = $issue->project;
        $role = $this->role($project->team);
        $issue->load([
            'status', 'assignee:id,name,email', 'reporter:id,name', 'parent:id,key,title,type', 'sprint:id,name,status', 'watchers:id,name',
            'children' => fn ($q) => $q->with('status:id,name,category', 'assignee:id,name')->orderBy('position'),
            'comments' => fn ($q) => $q->with('user:id,name')->latest(),
            'attachments.user:id,name',
            'worklogs' => fn ($q) => $q->with('user:id,name')->latest('started_on')->latest('id'),
            'activities' => fn ($q) => $q->with('user:id,name')->latest()->limit(50),
        ]);
        $issue->setAttribute('links', $issue->links(request()->user()->projectIds()));

        $data = [
            'issue' => $issue,
            'project' => $project->only('id', 'name', 'key'),
            'role' => $role,
            'statuses' => $project->statuses,
            'members' => $project->members(),
            'sprints' => $project->sprints()->where('status', '!=', 'completed')->get(['id', 'name']),
            'parents' => $project->issues()->where('type', '!=', 'subtask')->whereKeyNot($issue->id)->orderByDesc('id')->get(['id', 'key', 'title']),
            'linkTypes' => Issue::LINKS,
        ];

        return request()->wantsJson() ? $data : Inertia::render('Issues/Show', $data);
    }

    public function update(Request $request, Issue $issue)
    {
        $this->role($issue->project->team);
        $data = $this->normalize($request->validate($this->rules(false)));
        $this->guard($issue->project, $data, $issue);
        $oldDescription = $issue->description;
        $issue->update($data);
        $this->afterUpdate($issue, $oldDescription);

        return back();
    }

    private function afterUpdate(Issue $issue, ?string $oldDescription = null): void
    {
        $name = auth()->user()->name;
        if ($issue->wasChanged('assignee_id')) {
            $issue->watch($issue->assignee_id);
            $this->notifyAssignee($issue);
        }
        if ($issue->wasChanged('status_id')) {
            $issue->notifyWatchers("$name moved {$issue->key} to {$issue->status->name}");
        }
        if ($issue->wasChanged('description')) {
            $old = $issue->project->mentioned($oldDescription);
            $this->notifyMentions($issue, $issue->description, $old);
        }
    }

    public function bulk(Request $request)
    {
        $data = $request->validate([
            'ids' => 'required|array|max:100', 'ids.*' => 'integer',
            'action' => 'required|in:update,delete',
            'data' => 'array',
        ]);
        $issues = Issue::with('project.team')->whereIn('id', $data['ids'])->whereIn('project_id', $request->user()->projectIds())->get();
        $changes = $this->normalize(validator($data['data'] ?? [], array_intersect_key($this->rules(false), array_flip(['status_id', 'assignee_id', 'priority', 'sprint_id'])))->validate());
        abort_if((isset($changes['status_id']) || isset($changes['sprint_id'])) && $issues->pluck('project_id')->unique()->count() > 1, 422, 'Status and sprint can only be changed for issues of one project.');

        DB::transaction(function () use ($issues, $data, $changes) {
            foreach ($issues as $issue) {
                $role = $this->role($issue->project->team);
                if ($data['action'] === 'delete') {
                    abort_unless(in_array($role, ['owner', 'admin']) || $issue->reporter_id === auth()->id(), 403, "You can't delete {$issue->key}.");
                    $issue->delete();

                    continue;
                }
                $this->guard($issue->project, $changes, $issue);
                $issue->update($changes);
                $this->afterUpdate($issue);
            }
        });

        $n = $issues->count();

        return back()->with('success', $data['action'] === 'delete' ? "$n issue(s) moved to trash." : "$n issue(s) updated.");
    }

    public function clone(Request $request, Issue $issue)
    {
        $this->role($issue->project->team);
        $data = $request->validate(['title' => 'nullable|string|max:255', 'children' => 'boolean']);
        $fields = ['type', 'description', 'priority', 'assignee_id', 'parent_id', 'sprint_id', 'story_points', 'due_date', 'labels', 'original_estimate'];
        $copy = $this->create($issue->project, $issue->only($fields) + ['title' => trim($data['title'] ?? '') ?: mb_strimwidth('CLONE - '.$issue->title, 0, 255)]);
        $copy->outwardLinks()->create(['target_id' => $issue->id, 'type' => 'clones', 'user_id' => auth()->id()]);
        if ($data['children'] ?? false) {
            $issue->children()->orderBy('position')->get()->each(fn (Issue $child) => $this->create($issue->project, ['parent_id' => $copy->id] + $child->only($fields) + ['title' => $child->title]));
        }

        return back()->with('success', "{$copy->key} created as a clone of {$issue->key}.")->with('open', $copy->id);
    }

    public function watch(Issue $issue)
    {
        $this->role($issue->project->team);
        $issue->watchers()->toggle([auth()->id()]);

        return back();
    }

    public function destroy(Issue $issue)
    {
        $role = $this->role($issue->project->team);
        abort_unless(in_array($role, ['owner', 'admin']) || $issue->reporter_id === auth()->id(), 403, 'Only admins or the reporter can delete issues.');
        $issue->delete();

        return redirect()->route('projects.board', $issue->project_id)->with('success', "{$issue->key} moved to trash. Admins can restore it from Project settings.");
    }

    public function restore(Issue $issue)
    {
        $this->role($issue->project->team, true);
        $issue->restore();

        return back()->with('success', "{$issue->key} restored.");
    }

    public function forceDestroy(Issue $issue)
    {
        $this->role($issue->project->team, true);
        $issue->attachments->each->delete();
        $issue->forceDelete();

        return back()->with('success', "{$issue->key} permanently deleted.");
    }

    public function move(Request $request)
    {
        $data = $request->validate(['status_id' => 'required|exists:statuses,id', 'ids' => 'required|array', 'ids.*' => 'integer']);
        $project = Project::whereHas('statuses', fn ($q) => $q->whereKey($data['status_id']))->firstOrFail();
        $this->role($project->team);

        DB::transaction(function () use ($project, $data) {
            foreach ($project->issues()->whereIn('id', $data['ids'])->get() as $issue) {
                $issue->update(['status_id' => $data['status_id'], 'position' => array_search($issue->id, $data['ids'])]);
                $this->afterUpdate($issue);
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
            'original_estimate' => 'sometimes|nullable|string|max:30',
            'due_date' => 'sometimes|nullable|date',
            'labels' => 'sometimes|nullable|array|max:10',
            'labels.*' => 'string|max:30',
        ];
    }

    private function normalize(array $data): array
    {
        if (array_key_exists('original_estimate', $data)) {
            $data['original_estimate'] = Issue::parseTime($data['original_estimate']);
        }
        if (array_key_exists('status_id', $data) && ! $data['status_id']) {
            unset($data['status_id']);
        }

        return $data;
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
        AppNotification::send([$issue->assignee_id], auth()->user()->name." assigned you {$issue->key}: {$issue->title}", $issue->url());
    }

    private function notifyMentions(Issue $issue, ?string $text, array $already = []): void
    {
        $ids = array_diff($issue->project->mentioned($text), $already);
        if ($ids) {
            $issue->watch(...$ids);
            AppNotification::send($ids, auth()->user()->name." mentioned you in {$issue->key}", $issue->url());
        }
    }
}
