<?php

namespace Database\Seeders;

use App\Models\Issue;
use App\Models\Project;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::create(['name' => 'Demo Admin', 'email' => 'admin@example.com', 'password' => 'password']);
        $dev = User::create(['name' => 'Riya Sharma', 'email' => 'dev@example.com', 'password' => 'password']);
        auth()->login($admin);

        $team = Team::create(['name' => 'Product Team', 'description' => 'Core product squad', 'owner_id' => $admin->id]);
        $team->members()->attach([$admin->id => ['role' => 'owner'], $dev->id => ['role' => 'member']]);

        $project = Project::create(['team_id' => $team->id, 'name' => 'Website Revamp', 'key' => 'WEB', 'lead_id' => $admin->id]);
        $sprint = $project->sprints()->create(['name' => 'WEB Sprint 1', 'goal' => 'Ship the new landing page', 'status' => 'active', 'start_date' => now(), 'end_date' => now()->addWeeks(2)]);
        $statuses = $project->statuses->pluck('id');

        $epic = $this->issue($project, ['type' => 'epic', 'title' => 'New marketing site', 'status_id' => $statuses[1]]);
        $rows = [
            ['story', 'Design hero section', 1, $dev->id, 5, 'high'],
            ['task', 'Set up CI pipeline', 0, $admin->id, 3, 'medium'],
            ['bug', 'Navbar overlaps on mobile', 2, $dev->id, 2, 'highest'],
            ['story', 'Contact form with validation', 3, $admin->id, 3, 'low'],
            ['task', 'Write SEO meta tags', 0, null, 1, 'lowest'],
        ];
        foreach ($rows as [$type, $title, $status, $assignee, $points, $priority]) {
            $this->issue($project, [
                'type' => $type, 'title' => $title, 'status_id' => $statuses[$status], 'assignee_id' => $assignee,
                'story_points' => $points, 'priority' => $priority, 'parent_id' => $epic->id, 'sprint_id' => $sprint->id,
            ]);
        }
        $this->issue($project, ['type' => 'story', 'title' => 'Blog section', 'status_id' => $statuses[0]]);
    }

    private function issue(Project $project, array $data): Issue
    {
        $project->increment('issue_seq');

        return Issue::create($data + [
            'project_id' => $project->id,
            'number' => $project->issue_seq,
            'key' => "{$project->key}-{$project->issue_seq}",
            'reporter_id' => auth()->id(),
            'position' => $project->issue_seq,
        ]);
    }
}
