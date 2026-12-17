<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teams', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->text('description')->nullable();
            $t->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $t->string('join_code', 12)->unique();
            $t->timestamps();
        });

        Schema::create('team_user', function (Blueprint $t) {
            $t->id();
            $t->foreignId('team_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('role', 20)->default('member');
            $t->timestamps();
            $t->unique(['team_id', 'user_id']);
        });

        Schema::create('team_invitations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('team_id')->constrained()->cascadeOnDelete();
            $t->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $t->string('email');
            $t->string('type', 10)->default('invite');
            $t->string('role', 20)->default('member');
            $t->string('status', 20)->default('pending');
            $t->timestamps();
        });

        Schema::create('projects', function (Blueprint $t) {
            $t->id();
            $t->foreignId('team_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('key', 10);
            $t->text('description')->nullable();
            $t->foreignId('lead_id')->nullable()->constrained('users')->nullOnDelete();
            $t->unsignedInteger('issue_seq')->default(0);
            $t->timestamps();
            $t->unique(['team_id', 'key']);
        });

        Schema::create('statuses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained()->cascadeOnDelete();
            $t->string('name', 50);
            $t->string('category', 20)->default('todo');
            $t->unsignedInteger('position')->default(0);
            $t->timestamps();
        });

        Schema::create('sprints', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->text('goal')->nullable();
            $t->string('status', 20)->default('planned');
            $t->date('start_date')->nullable();
            $t->date('end_date')->nullable();
            $t->timestamps();
        });

        Schema::create('issues', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('number');
            $t->string('key', 20)->index();
            $t->string('type', 20)->default('task');
            $t->string('title');
            $t->longText('description')->nullable();
            $t->foreignId('status_id')->constrained('statuses');
            $t->string('priority', 20)->default('medium');
            $t->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('reporter_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('parent_id')->nullable()->constrained('issues')->nullOnDelete();
            $t->foreignId('sprint_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedSmallInteger('story_points')->nullable();
            $t->date('due_date')->nullable();
            $t->json('labels')->nullable();
            $t->double('position')->default(0);
            $t->timestamps();
            $t->unique(['project_id', 'number']);
        });

        Schema::create('comments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('issue_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->text('body');
            $t->timestamps();
        });

        Schema::create('attachments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('issue_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('path');
            $t->unsignedBigInteger('size');
            $t->timestamps();
        });

        Schema::create('activities', function (Blueprint $t) {
            $t->id();
            $t->foreignId('issue_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('action', 30);
            $t->string('field', 50)->nullable();
            $t->string('old_value')->nullable();
            $t->string('new_value')->nullable();
            $t->timestamps();
        });

        Schema::create('app_notifications', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('title');
            $t->string('url')->nullable();
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['app_notifications', 'activities', 'attachments', 'comments', 'issues', 'sprints', 'statuses', 'projects', 'team_invitations', 'team_user', 'teams'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
