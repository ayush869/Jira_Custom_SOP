<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\Issue;
use App\Models\Project;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function inertia(): array
    {
        return ['X-Inertia' => 'true', 'X-Inertia-Version' => (string) app(\App\Http\Middleware\HandleInertiaRequests::class)->version(request()), 'X-Requested-With' => 'XMLHttpRequest'];
    }

    public function test_register_and_guest_redirect(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/login')->assertOk();
        $this->post('/register', ['name' => 'A', 'email' => 'a@x.com', 'password' => 'Secret123', 'password_confirmation' => 'Secret123'])
            ->assertRedirect('/email/verify');
        $this->assertAuthenticated();
    }

    public function test_full_team_project_issue_flow(): void
    {
        Storage::fake();
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($owner);

        $this->post('/teams', ['name' => 'Alpha'])->assertRedirect();
        $team = Team::first();
        $this->assertSame('owner', $team->roleOf($owner));

        $this->post("/teams/{$team->id}/invitations", ['email' => $other->email, 'role' => 'member'])->assertSessionHasNoErrors();
        $invite = TeamInvitation::first();
        $this->assertTrue(AppNotification::where('user_id', $other->id)->exists());

        $this->actingAs($other)->post("/invitations/{$invite->id}/accept")->assertRedirect();
        $this->assertSame('member', $team->roleOf($other));

        $this->post('/projects', ['team_id' => $team->id, 'name' => 'Web', 'key' => 'web'], $this->inertia())->assertSessionHas('error');
        $this->actingAs($owner)->post('/projects', ['team_id' => $team->id, 'name' => 'Web', 'key' => 'web'])->assertRedirect();
        $project = Project::first();
        $this->assertSame('WEB', $project->key);
        $this->assertCount(4, $project->statuses);

        $this->post('/issues', ['project_id' => $project->id, 'title' => 'First', 'assignee_id' => $other->id, 'labels' => ['ui']])->assertSessionHasNoErrors();
        $issue = Issue::first();
        $this->assertSame('WEB-1', $issue->key);

        $done = $project->statuses->last();
        $this->put("/issues/{$issue->id}", ['status_id' => $done->id, 'priority' => 'high'])->assertRedirect();
        $this->assertDatabaseHas('activities', ['issue_id' => $issue->id, 'field' => 'Status', 'new_value' => 'Done']);

        $this->post('/issues/move', ['status_id' => $project->statuses->first()->id, 'ids' => [$issue->id]])->assertRedirect();
        $this->post("/issues/{$issue->id}/comments", ['body' => 'Hello'])->assertRedirect();
        $this->post("/issues/{$issue->id}/attachments", ['file' => UploadedFile::fake()->create('a.pdf', 10)])->assertRedirect();
        $this->get('/attachments/'.$issue->attachments()->first()->id)->assertOk();

        $this->post("/projects/{$project->id}/sprints", [])->assertRedirect();
        $sprint = $project->sprints()->first();
        $this->put("/issues/{$issue->id}", ['sprint_id' => $sprint->id]);
        $this->post("/sprints/{$sprint->id}/start")->assertRedirect("/projects/{$project->id}");
        $this->post("/sprints/{$sprint->id}/complete", ['move_to' => null])->assertRedirect();
        $this->assertNull($issue->fresh()->sprint_id);

        foreach (['/', '/teams', "/teams/{$team->id}", '/projects', "/projects/{$project->id}", "/projects/{$project->id}/backlog",
            "/projects/{$project->id}/settings", '/issues?assignee=me&q=First', "/issues/{$issue->id}", '/notifications', '/profile'] as $url) {
            $this->get($url, $this->inertia())->assertOk();
        }
        $this->get("/projects/{$project->id}/issues?q=First", $this->inertia())->assertOk()->assertJsonPath('props.issues.total', 1);
        $this->getJson("/issues/{$issue->id}")->assertOk()->assertJsonPath('issue.key', 'WEB-1');
        $this->getJson('/notifications/feed')->assertOk();
        $this->getJson("/projects/{$project->id}/meta")->assertOk()->assertJsonCount(2, 'members');
    }

    public function test_join_request_and_outsider_blocked(): void
    {
        $owner = User::factory()->create();
        $joiner = User::factory()->create();
        $team = Team::create(['name' => 'T', 'owner_id' => $owner->id]);
        $team->members()->attach($owner->id, ['role' => 'owner']);

        $this->actingAs($joiner)->get("/teams/{$team->id}")->assertForbidden();
        $this->post('/teams/join', ['code' => strtolower($team->join_code)])->assertSessionHasNoErrors();
        $request = TeamInvitation::where('type', 'request')->first();
        $this->post("/invitations/{$request->id}/accept")->assertForbidden();

        $this->actingAs($owner)->post("/invitations/{$request->id}/accept")->assertRedirect();
        $this->assertSame('member', $team->roleOf($joiner));
    }
}
