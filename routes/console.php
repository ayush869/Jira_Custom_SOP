<?php

use App\Models\AppNotification;
use App\Models\Issue;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('issues:remind', function () {
    $open = fn () => Issue::whereNotNull('assignee_id')->whereHas('status', fn ($q) => $q->where('category', '!=', 'done'));
    $count = 0;
    foreach ($open()->whereDate('due_date', today()->addDay())->get() as $issue) {
        AppNotification::send([$issue->assignee_id], "{$issue->key} is due tomorrow: {$issue->title}", $issue->url());
        $count++;
    }
    foreach ($open()->whereDate('due_date', '<', today())->get() as $issue) {
        AppNotification::send([$issue->assignee_id], "{$issue->key} is overdue (due {$issue->due_date->format('M j')}): {$issue->title}", $issue->url());
        $count++;
    }
    $this->info("Sent $count reminder(s).");
})->purpose('Notify assignees about issues due tomorrow or overdue');

Schedule::command('issues:remind')->weekdays()->at('09:00');
