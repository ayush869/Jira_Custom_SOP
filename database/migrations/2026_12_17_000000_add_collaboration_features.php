<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('issues', function (Blueprint $t) {
            $t->unsignedInteger('original_estimate')->nullable()->after('story_points');
            $t->unsignedInteger('time_spent')->default(0)->after('original_estimate');
            $t->timestamp('resolved_at')->nullable();
            $t->softDeletes();
        });

        Schema::table('statuses', fn (Blueprint $t) => $t->unsignedSmallInteger('wip_limit')->nullable());

        Schema::table('sprints', function (Blueprint $t) {
            $t->unsignedInteger('committed_points')->nullable();
            $t->unsignedInteger('completed_points')->nullable();
        });

        Schema::create('issue_watchers', function (Blueprint $t) {
            $t->foreignId('issue_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->primary(['issue_id', 'user_id']);
        });

        Schema::create('issue_links', function (Blueprint $t) {
            $t->id();
            $t->foreignId('source_id')->constrained('issues')->cascadeOnDelete();
            $t->foreignId('target_id')->constrained('issues')->cascadeOnDelete();
            $t->string('type', 20);
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
            $t->unique(['source_id', 'target_id', 'type']);
        });

        Schema::create('worklogs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('issue_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('minutes');
            $t->date('started_on');
            $t->string('note', 500)->nullable();
            $t->timestamps();
        });

        Schema::create('saved_filters', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('project_id')->nullable()->constrained()->cascadeOnDelete();
            $t->string('name', 60);
            $t->json('query');
            $t->timestamps();
        });

        DB::table('issues')->whereIn('status_id', DB::table('statuses')->where('category', 'done')->select('id'))->update(['resolved_at' => DB::raw('updated_at')]);
        DB::table('issues')->orderBy('id')->each(fn ($i) => DB::table('issue_watchers')->insertOrIgnore(
            array_map(fn ($u) => ['issue_id' => $i->id, 'user_id' => $u], array_unique(array_filter([$i->reporter_id, $i->assignee_id])))
        ));
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_filters');
        Schema::dropIfExists('worklogs');
        Schema::dropIfExists('issue_links');
        Schema::dropIfExists('issue_watchers');
        Schema::table('sprints', fn (Blueprint $t) => $t->dropColumn(['committed_points', 'completed_points']));
        Schema::table('statuses', fn (Blueprint $t) => $t->dropColumn('wip_limit'));
        Schema::table('issues', fn (Blueprint $t) => $t->dropColumn(['original_estimate', 'time_spent', 'resolved_at', 'deleted_at']));
    }
};
