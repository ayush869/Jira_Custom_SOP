<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import Avatar from '@/Components/Avatar.vue';
import IssueRow from '@/Components/IssueRow.vue';
import { ago, fmtDate, isOverdue } from '@/utils';

const props = defineProps({ assigned: Array, stats: Object, activity: Array });
const user = usePage().props.auth.user;
const cards = [['Teams', 'teams', 'teams.index'], ['Projects', 'projects', 'projects.index'], ['Open issues', 'open', 'issues.index'], ['Done', 'done', 'issues.index'], ['Overdue', 'overdue', 'issues.index']];
const describe = (a) => ({ created: 'created', commented: 'commented on', attached: `attached ${a.new_value} to` })[a.action] ?? `changed ${a.field} on`;
</script>

<template>
    <Head title="Dashboard" />
    <h1 class="mb-1 text-2xl font-semibold">Hello, {{ user.name.split(' ')[0] }} 👋</h1>
    <p class="mb-6 text-sm text-slate-500">Here's what's happening across your teams.</p>

    <div class="mb-6 grid grid-cols-2 gap-4 md:grid-cols-5">
        <Link v-for="[label, key, to] in cards" :key="key" :href="route(to)" class="card p-4 hover:shadow">
            <div class="text-xs text-slate-500 uppercase">{{ label }}</div>
            <div class="mt-1 text-3xl font-semibold" :class="{ 'text-red-600': key === 'overdue' && stats[key] }">{{ stats[key] }}</div>
        </Link>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="card lg:col-span-2">
            <div class="flex items-center justify-between border-b border-slate-200 px-4 py-3">
                <h2 class="font-semibold">Assigned to me</h2>
                <Link :href="route('issues.index', { assignee: 'me' })" class="link text-sm">View all</Link>
            </div>
            <IssueRow v-for="i in assigned" :key="i.id" :issue="i">
                <span class="text-xs" :class="isOverdue(i) ? 'text-red-600 font-semibold' : 'text-slate-400'">{{ i.due_date ? fmtDate(i.due_date) : '' }}</span>
            </IssueRow>
            <p v-if="!assigned.length" class="p-6 text-center text-sm text-slate-500">Nothing assigned to you. 🎉</p>
        </section>

        <section class="card">
            <h2 class="border-b border-slate-200 px-4 py-3 font-semibold">Recent activity</h2>
            <ul class="divide-y divide-slate-100">
                <li v-for="a in activity" :key="a.id" class="flex gap-3 px-4 py-3 text-sm">
                    <Avatar :user="a.user" />
                    <div class="min-w-0">
                        <b>{{ a.user?.name ?? 'System' }}</b> {{ describe(a) }}
                        <Link :href="route('issues.show', a.issue.id)" class="link">{{ a.issue.key }}</Link>
                        <div class="truncate text-xs text-slate-400">{{ a.issue.title }} · {{ ago(a.created_at) }}</div>
                    </div>
                </li>
                <li v-if="!activity.length" class="p-6 text-center text-sm text-slate-500">No activity yet.</li>
            </ul>
        </section>
    </div>
</template>
