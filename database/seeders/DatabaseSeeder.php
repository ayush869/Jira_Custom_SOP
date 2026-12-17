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
        $admin = User::forceCreate(['name' => 'Demo Admin', 'email' => 'admin@example.com', 'password' => 'password', 'email_verified_at' => now()]);
        $dev = User::forceCreate(['name' => 'Riya Sharma', 'email' => 'dev@example.com', 'password' => 'password', 'email_verified_at' => now()]);
        auth()->login($admin);

        $team = Team::create(['name' => 'Product Team', 'description' => 'Core product squad', 'owner_id' => $admin->id]);
        $team->members()->attach([$admin->id => ['role' => 'owner'], $dev->id => ['role' => 'member']]);

        $project = Project::create(['team_id' => $team->id, 'name' => 'Website Revamp', 'key' => 'WEB', 'lead_id' => $admin->id]);
        $statuses = $project->statuses->pluck('id');
        $project->statuses()->whereKey($statuses[1])->update(['wip_limit' => 3]);

        foreach ([[19, 21, 13], [5, 18, 16]] as $n => [$daysAgo, $committed, $completed]) {
            $project->sprints()->create([
                'name' => 'WEB Sprint '.($n + 1), 'status' => 'completed', 'start_date' => now()->subDays($daysAgo + 14),
                'end_date' => now()->subDays($daysAgo), 'committed_points' => $committed, 'completed_points' => $completed,
            ]);
        }
        $sprint = $project->sprints()->create(['name' => 'WEB Sprint 3', 'goal' => 'Ship the new landing page', 'status' => 'active', 'start_date' => now()->subDays(5), 'end_date' => now()->addDays(9), 'committed_points' => 14]);

        $epic = $this->issue($project, ['type' => 'epic', 'title' => 'New marketing site', 'status_id' => $statuses[1]]);
        $rows = [
            ['story', 'Design hero section', 1, $dev->id, 5, 'high'],
            ['task', 'Set up CI pipeline', 0, $admin->id, 3, 'medium'],
            ['bug', 'Navbar overlaps on mobile', 2, $dev->id, 2, 'highest'],
            ['story', 'Contact form with validation', 3, $admin->id, 3, 'low'],
            ['task', 'Write SEO meta tags', 0, null, 1, 'lowest'],
        ];
        $issues = [];
        foreach ($rows as [$type, $title, $status, $assignee, $points, $priority]) {
            $issues[] = $this->issue($project, [
                'type' => $type, 'title' => $title, 'status_id' => $statuses[$status], 'assignee_id' => $assignee,
                'story_points' => $points, 'priority' => $priority, 'parent_id' => $epic->id, 'sprint_id' => $sprint->id,
                'original_estimate' => $points * 240, 'due_date' => now()->addDays($points),
            ]);
        }
        $this->issue($project, ['type' => 'story', 'title' => 'Blog section', 'status_id' => $statuses[0]]);

        $issues[3]->forceFill(['resolved_at' => now()->subDays(2)])->saveQuietly();
        $issues[1]->outwardLinks()->create(['target_id' => $issues[2]->id, 'type' => 'blocks', 'user_id' => $admin->id]);
        $issues[0]->worklogs()->create(['user_id' => $dev->id, 'minutes' => 390, 'started_on' => now()->subDay(), 'note' => 'Wireframes and first mockup']);
        $issues[0]->comments()->create(['user_id' => $admin->id, 'body' => "Looks great so far! @Riya Sharma can you share the **Figma** link?\n\n- Desktop first\n- Then mobile"]);
    }

    private function issue(Project $project, array $data): Issue
    {
        $project->increment('issue_seq');

        $issue = Issue::create($data + [
            'project_id' => $project->id,
            'number' => $project->issue_seq,
            'key' => "{$project->key}-{$project->issue_seq}",
            'reporter_id' => auth()->id(),
            'position' => $project->issue_seq,
        ]);
        $issue->watch($issue->reporter_id, $issue->assignee_id);

        return $issue;
    }
}
