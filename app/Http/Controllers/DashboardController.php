<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Issue;
use App\Models\Project;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $projectIds = $user->projectIds();
        $open = fn ($q) => $q->where('category', '!=', 'done');
        $issues = fn () => Issue::whereIn('project_id', $projectIds);

        return Inertia::render('Dashboard', [
            'projects' => Project::with('team:id,name')->whereIn('id', $projectIds)
                ->withCount([
                    'issues as open_count' => fn ($q) => $q->whereHas('status', $open),
                    'issues as mine_count' => fn ($q) => $q->where('assignee_id', $user->id)->whereHas('status', $open),
                ])->latest('updated_at')->limit(4)->get(),
            'assigned' => Issue::with('status:id,name,category', 'project:id,name,key', 'assignee:id,name')
                ->where('assignee_id', $user->id)->whereHas('status', $open)
                ->latest('updated_at')->paginate(10, ['*'], 'assigned_page')->withQueryString(),
            'activity' => Activity::with('user:id,name', 'issue:id,key,title,type')
                ->whereHas('issue', fn ($q) => $q->whereIn('project_id', $projectIds))
                ->latest()->paginate(10, ['*'], 'activity_page')->withQueryString(),
            'stats' => [
                'open' => $issues()->whereHas('status', $open)->count(),
                'done' => $issues()->whereHas('status', fn ($q) => $q->where('category', 'done'))->count(),
                'overdue' => $issues()->whereHas('status', $open)->whereDate('due_date', '<', now())->count(),
                'mine' => $issues()->where('assignee_id', $user->id)->whereHas('status', $open)->count(),
            ],
        ]);
    }
}
