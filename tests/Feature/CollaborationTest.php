<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\Issue;
use App\Models\Project;
use App\Models\Team;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class CollaborationTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $dev;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create(['name' => 'Olivia Owner']);
        $this->dev = User::factory()->create(['name' => 'Riya Sharma']);
        $team = Team::create(['name' => 'Core', 'owner_id' => $this->owner->id]);
        $team->members()->attach([$this->owner->id => ['role' => 'owner'], $this->dev->id => ['role' => 'member']]);
        $this->project = Project::create(['team_id' => $team->id, 'name' => 'App', 'key' => 'APP', 'lead_id' => $this->owner->id]);
        $this->actingAs($this->owner);
    }

    private function newIssue(array $data = []): Issue
    {
        $this->post('/issues', $data + ['project_id' => $this->project->id, 'title' => 'Task '.uniqid()])->assertSessionHasNoErrors();

        return Issue::latest('id')->first();
    }

    public function test_watchers_mentions_and_status_notifications(): void
    {
        $issue = $this->newIssue(['description' => 'Please review @Riya Sharma']);
        $this->assertEqualsCanonicalizing([$this->owner->id, $this->dev->id], $issue->watchers()->pluck('users.id')->all());
        $this->assertTrue(AppNotification::where('user_id', $this->dev->id)->where('title', 'like', '%mentioned you%')->exists());

        $done = $this->project->statuses()->where('category', 'done')->first();
        $this->put("/issues/{$issue->id}", ['status_id' => $done->id]);
        $this->assertNotNull($issue->fresh()->resolved_at);
        $this->assertTrue(AppNotification::where('user_id', $this->dev->id)->where('title', 'like', "%moved {$issue->key}%")->exists());

        $this->actingAs($this->dev)->post("/issues/{$issue->id}/watch");
        $this->assertFalse($issue->watchers()->whereKey($this->dev->id)->exists());

        $this->actingAs($this->owner)->post("/issues/{$issue->id}/comments", ['body' => 'Ping']);
        $this->assertFalse(AppNotification::where('user_id', $this->dev->id)->where('title', 'like', '%commented%')->exists());
    }

    public function test_links_worklogs_and_clone(): void
    {
        [$a, $b] = [$this->newIssue(), $this->newIssue()];
        $this->post("/issues/{$a->id}/links", ['type' => 'blocks', 'target_id' => $b->id])->assertSessionHasNoErrors();
        $data = $this->getJson("/issues/{$b->id}")->assertOk()->json('issue.links');
        $this->assertSame($a->key, $data['is blocked by'][0]['issue']['key']);

        $this->post("/issues/{$a->id}/worklogs", ['time' => '1d 2h 30m', 'started_on' => now()->toDateString()])->assertSessionHasNoErrors();
        $this->put("/issues/{$a->id}", ['original_estimate' => '2d']);
        $a->refresh();
        $this->assertSame(630, $a->time_spent);
        $this->assertSame(960, $a->original_estimate);

        $this->post("/issues/{$a->id}/clone")->assertSessionHas('open');
        $clone = Issue::latest('id')->first();
        $this->assertStringStartsWith('CLONE - ', $clone->title);
        $this->assertTrue($clone->outwardLinks()->where(['target_id' => $a->id, 'type' => 'clones'])->exists());
    }

    public function test_link_several_issues_unlink_and_clone_with_subtasks(): void
    {
        [$a, $b, $c] = [$this->newIssue(), $this->newIssue(), $this->newIssue()];
        $this->post("/issues/{$a->id}/links", ['type' => 'relates', 'target_ids' => [$b->id, $c->id, $a->id]])->assertSessionHas('success');
        $this->assertSame(2, $a->outwardLinks()->count());

        $this->post("/issues/{$b->id}/links", ['type' => 'relates', 'target_ids' => [$a->id]])->assertSessionHas('error');
        $this->assertSame(2, $a->outwardLinks()->count());

        $link = $a->outwardLinks()->where('target_id', $b->id)->first();
        $this->delete("/links/{$link->id}")->assertSessionHas('success');
        $this->assertTrue($a->activities()->where(['action' => 'unlinked', 'new_value' => $b->key])->exists());

        $this->newIssue(['type' => 'subtask', 'parent_id' => $a->id, 'title' => 'Child one']);
        $this->post("/issues/{$a->id}/clone", ['title' => 'Copy of A', 'children' => true])->assertSessionHas('open');
        $copy = Issue::where('title', 'Copy of A')->firstOrFail();
        $this->assertSame(['Child one'], $copy->children()->pluck('title')->all());

        $this->post("/issues/{$a->id}/worklogs", ['time' => 'abc', 'started_on' => now()->toDateString()])->assertSessionHasErrors('time');
    }

    public function test_bulk_edit_export_trash_and_saved_filters(): void
    {
        $issues = collect([$this->newIssue(), $this->newIssue(), $this->newIssue()]);
        $ids = $issues->pluck('id')->all();

        $this->post('/issues/bulk', ['ids' => $ids, 'action' => 'update', 'data' => ['assignee_id' => $this->dev->id, 'priority' => 'high']])->assertSessionHasNoErrors();
        $this->assertSame(3, Issue::where(['assignee_id' => $this->dev->id, 'priority' => 'high'])->count());

        $csv = $this->get('/issues/export?assignee='.$this->dev->id)->assertOk()->streamedContent();
        $this->assertStringContainsString($issues[0]->key, $csv);
        $this->assertSame(4, count(array_filter(explode("\n", $csv))));

        $this->post('/issues/bulk', ['ids' => [$ids[0]], 'action' => 'delete']);
        $this->assertSoftDeleted('issues', ['id' => $ids[0]]);
        $this->get("/projects/{$this->project->id}/settings")->assertOk();
        $this->post("/issues/{$ids[0]}/restore")->assertSessionHasNoErrors();
        $this->assertNotSoftDeleted('issues', ['id' => $ids[0]]);

        $this->actingAs($this->dev)->post("/issues/{$ids[1]}/restore")->assertForbidden();
        $this->actingAs($this->owner)->delete("/issues/{$ids[1]}");
        $this->delete("/issues/{$ids[1]}/force");
        $this->assertDatabaseMissing('issues', ['id' => $ids[1]]);

        $this->post('/filters', ['name' => 'High prio', 'project_id' => $this->project->id, 'query' => ['priority' => 'high']])->assertSessionHasNoErrors();
        $this->assertSame(1, $this->owner->savedFilters()->count());
        $this->get("/projects/{$this->project->id}/issues?watching=1&label=x")->assertOk();
    }

    public function test_reports_wip_limits_and_reminders(): void
    {
        $sprint = $this->project->sprints()->create(['name' => 'S1']);
        $this->newIssue(['sprint_id' => $sprint->id, 'story_points' => 5, 'assignee_id' => $this->dev->id, 'due_date' => now()->addDay()->toDateString()]);
        $this->post("/sprints/{$sprint->id}/start");
        $this->assertSame(5, $sprint->fresh()->committed_points);
        $this->get("/projects/{$this->project->id}/reports")->assertOk();
        $this->post("/sprints/{$sprint->id}/complete");
        $this->assertSame(0, $sprint->fresh()->completed_points);
        $this->get("/projects/{$this->project->id}/reports?sprint={$sprint->id}")->assertOk();

        $status = $this->project->statuses()->first();
        $this->put("/statuses/{$status->id}", ['name' => $status->name, 'category' => $status->category, 'wip_limit' => 2]);
        $this->assertSame(2, $status->fresh()->wip_limit);

        $this->artisan('issues:remind')->assertOk();
        $this->assertTrue(AppNotification::where('user_id', $this->dev->id)->where('title', 'like', '%due tomorrow%')->exists());
    }

    public function test_password_reset_and_search(): void
    {
        $this->assertCount(1, $this->getJson('/issues/search?q='.$this->newIssue(['title' => 'Unique needle'])->key)->json());

        auth()->logout();
        Notification::fake();
        $this->post('/forgot-password', ['email' => $this->dev->email])->assertSessionHas('status');
        Notification::assertSentTo($this->dev, ResetPassword::class, function ($n) {
            $this->post('/reset-password', ['token' => $n->token, 'email' => $this->dev->email, 'password' => 'NewPass123', 'password_confirmation' => 'NewPass123'])
                ->assertRedirect('/login');

            return true;
        });
        $this->post('/login', ['email' => $this->dev->email, 'password' => 'NewPass123'])->assertRedirect('/');
    }
}
