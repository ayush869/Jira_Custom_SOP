<?php

namespace App\Http\Controllers;

use App\Models\Issue;
use App\Models\Worklog;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class WorklogController extends Controller
{
    public function store(Request $request, Issue $issue)
    {
        $this->role($issue->project->team);
        $data = $request->validate(['time' => 'required|string|max:30', 'started_on' => 'required|date|after:2000-01-01|before_or_equal:tomorrow', 'note' => 'nullable|string|max:500']);
        $minutes = Issue::parseTime($data['time']);
        if ($minutes <= 0 || $minutes > 10080) {
            throw ValidationException::withMessages(['time' => 'Enter time like 2h 30m (max 1 week per entry).']);
        }
        $issue->worklogs()->create(['user_id' => $request->user()->id, 'minutes' => $minutes] + $data);
        $issue->activities()->create(['user_id' => $request->user()->id, 'action' => 'logged', 'new_value' => Issue::fmtTime($minutes)]);

        return back()->with('success', 'Work logged.');
    }

    public function destroy(Worklog $worklog)
    {
        $role = $this->role($worklog->issue->project->team);
        abort_unless($worklog->user_id === auth()->id() || in_array($role, ['owner', 'admin']), 403);
        $worklog->delete();

        return back();
    }
}
