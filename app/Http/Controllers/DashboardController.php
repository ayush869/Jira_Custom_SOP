<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Issue;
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
            'assigned' => Issue::with('status:id,name,category', 'project:id,name,key')
                ->where('assignee_id', $user->id)->whereHas('status', $open)
                ->latest('updated_at')->limit(15)->get(),
            'stats' => [
                'teams' => $user->teams()->count(),
                'projects' => $projectIds->count(),
                'open' => $issues()->whereHas('status', $open)->count(),
                'done' => $issues()->whereHas('status', fn ($q) => $q->where('category', 'done'))->count(),
                'overdue' => $issues()->whereHas('status', $open)->whereDate('due_date', '<', now())->count(),
            ],
            'activity' => Activity::with('user:id,name', 'issue:id,key,title')
                ->whereHas('issue', fn ($q) => $q->whereIn('project_id', $projectIds))
                ->latest()->limit(15)->get(),
        ]);
    }
}
