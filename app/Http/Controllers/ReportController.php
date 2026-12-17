<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Sprint;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class ReportController extends Controller
{
    public function show(Request $request, Project $project)
    {
        $role = $this->role($project->team);
        $sprints = $project->sprints()->where('status', '!=', 'planned')->orderByDesc('id')->get(['id', 'name', 'status', 'start_date', 'end_date']);
        $sprint = $sprints->firstWhere('id', (int) $request->sprint) ?? $sprints->firstWhere('status', 'active') ?? $sprints->first();

        return Inertia::render('Projects/Reports', [
            'project' => $project->load('team:id,name'),
            'role' => $role,
            'sprints' => $sprints,
            'sprint' => $sprint,
            'burndown' => $sprint ? $this->burndown($sprint) : null,
            'velocity' => $this->velocity($project),
            'flow' => $this->flow($project),
            'workload' => $this->workload($project),
            'breakdown' => $project->statuses()->withCount('issues')->get(['id', 'name', 'category']),
        ]);
    }

    private function burndown(Sprint $sprint): array
    {
        $issues = $sprint->issues()->get(['id', 'story_points', 'resolved_at']);
        $usePoints = $issues->sum('story_points') > 0;
        $weight = fn ($i) => $usePoints ? (int) $i->story_points : 1;
        $total = $issues->sum($weight);
        $start = $sprint->start_date ?? $sprint->created_at;
        $end = $sprint->end_date ?? now();
        $days = collect(CarbonPeriod::create($start->copy()->startOfDay(), min($end, $start->copy()->addDays(60))))->values();
        $last = max($days->count() - 1, 1);

        return [
            'unit' => $usePoints ? 'Story points' : 'Issues',
            'labels' => $days->map->format('M j'),
            'ideal' => $days->keys()->map(fn ($i) => round($total - $total * $i / $last, 1)),
            'remaining' => $days->filter(fn ($d) => $d->isPast() || $d->isToday())
                ->map(fn ($d) => $total - $issues->filter(fn ($i) => $i->resolved_at && $i->resolved_at->lte($d->copy()->endOfDay()))->sum($weight))->values(),
        ];
    }

    private function velocity(Project $project): array
    {
        $sprints = $project->sprints()->where('status', 'completed')->latest('id')->limit(7)->get()->reverse()->values();

        return [
            'labels' => $sprints->pluck('name'),
            'committed' => $sprints->map(fn ($s) => (int) ($s->committed_points ?? $s->issues()->sum('story_points'))),
            'completed' => $sprints->map(fn ($s) => (int) ($s->completed_points ?? $s->issues()->whereNotNull('resolved_at')->sum('story_points'))),
        ];
    }

    private function flow(Project $project): array
    {
        $from = now()->subDays(29)->startOfDay();
        $count = fn ($col) => $project->issues()->withTrashed()->where($col, '>=', $from)
            ->selectRaw("DATE($col) as d, COUNT(*) as n")->groupBy('d')->pluck('n', 'd');
        [$created, $resolved] = [$count('created_at'), $count('resolved_at')];
        $days = collect(CarbonPeriod::create($from, now()->startOfDay()));
        $acc = fn ($map) => $days->reduce(fn ($c, $d) => $c->push(($c->last() ?? 0) + ($map[$d->toDateString()] ?? 0)), collect());

        return ['labels' => $days->map->format('M j'), 'created' => $acc($created), 'resolved' => $acc($resolved)];
    }

    private function workload(Project $project)
    {
        $rows = $project->issues()->whereHas('status', fn ($q) => $q->where('category', '!=', 'done'))
            ->select('assignee_id', DB::raw('COUNT(*) as issues'), DB::raw('COALESCE(SUM(story_points), 0) as points'),
                DB::raw('COALESCE(SUM(original_estimate), 0) as estimate'), DB::raw('SUM(CASE WHEN due_date < CURRENT_DATE THEN 1 ELSE 0 END) as overdue'))
            ->groupBy('assignee_id')->get();
        $names = $project->members()->pluck('name', 'id');

        return $rows->map(fn ($r) => [
            'id' => $r->assignee_id, 'name' => $names[$r->assignee_id] ?? 'Unassigned',
            'issues' => (int) $r->issues, 'points' => (int) $r->points, 'estimate' => (int) $r->estimate, 'overdue' => (int) $r->overdue,
        ])->sortByDesc('issues')->values();
    }
}
