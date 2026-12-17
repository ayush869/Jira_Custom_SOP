<script setup>
import { ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import Avatar from '@/Components/Avatar.vue';
import IssueRow from '@/Components/IssueRow.vue';
import PageHeader from '@/Components/PageHeader.vue';
import Pagination from '@/Components/Pagination.vue';
import ProjectAvatar from '@/Components/ProjectAvatar.vue';
import TypeIcon from '@/Components/TypeIcon.vue';
import { ago, fmtDate, isOverdue, openIssue } from '@/utils';

defineProps({ projects: Array, assigned: Object, activity: Object, stats: Object });
const tab = ref(new URLSearchParams(location.search).has('activity_page') ? 'activity' : 'assigned');
const verb = (a) => ({ created: 'created', commented: 'commented on', attached: 'added an attachment to' })[a.action] ?? `updated ${a.field} on`;
</script>

<template>
    <Head title="Your work" />
    <PageHeader title="Your work" />

    <div class="mb-3 flex items-center justify-between">
        <h2 class="section-title">Recent projects</h2>
        <Link :href="route('projects.index')" class="link text-sm">View all projects</Link>
    </div>
    <div class="mb-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div v-for="p in projects" :key="p.id" class="card flex overflow-hidden shadow-raised transition-shadow duration-200 hover:shadow-overlay">
            <div class="w-6 shrink-0 bg-[#344563]" />
            <div class="min-w-0 flex-1 p-4">
                <Link :href="route('projects.board', p.id)" class="flex items-center gap-2">
                    <ProjectAvatar :project="p" />
                    <span class="truncate font-semibold hover:underline">{{ p.name }}</span>
                </Link>
                <div class="mt-0.5 truncate pl-8 text-xs text-muted">{{ p.team.name }}</div>
                <div class="mt-4 text-xs font-semibold text-muted">QUICK LINKS</div>
                <Link :href="route('projects.issues', p.id) + '?assignee=me'" class="mt-1 flex justify-between rounded-[3px] px-1 py-1 text-sm hover:bg-hover">My open issues <span class="rounded-full bg-[#dfe1e6] px-2 text-xs">{{ p.mine_count }}</span></Link>
                <Link :href="route('projects.issues', p.id) + '?category=todo'" class="flex justify-between rounded-[3px] px-1 py-1 text-sm hover:bg-hover">Open issues <span class="rounded-full bg-[#dfe1e6] px-2 text-xs">{{ p.open_count }}</span></Link>
            </div>
        </div>
        <div v-if="!projects.length" class="card col-span-full empty">No projects yet. <Link :href="route('projects.index')" class="link">Create a project</Link> or <Link :href="route('teams.index')" class="link">join a team</Link>.</div>
    </div>

    <div class="mb-6 grid grid-cols-2 gap-3 md:grid-cols-4">
        <Link v-for="[label, key, q] in [['Assigned to me', 'mine', { assignee: 'me' }], ['Open', 'open', { category: 'todo' }], ['Done', 'done', { category: 'done' }], ['Overdue', 'overdue', { sort: 'due_date' }]]" :key="key"
            :href="route('issues.index', q)" class="card px-4 py-3 transition-colors hover:bg-hover">
            <div class="text-xs text-muted">{{ label }}</div>
            <div class="text-2xl font-medium" :class="{ 'text-red-700': key === 'overdue' && stats[key] }">{{ stats[key] }}</div>
        </Link>
    </div>

    <div class="mb-4 flex gap-6 border-b-2 border-line">
        <button class="tab -mb-0.5" :class="{ 'tab-active': tab === 'assigned' }" @click="tab = 'assigned'">Assigned to me <span class="ml-1 rounded-full bg-[#dfe1e6] px-1.5 text-xs text-subtle">{{ assigned.total }}</span></button>
        <button class="tab -mb-0.5" :class="{ 'tab-active': tab === 'activity' }" @click="tab = 'activity'">Recent activity</button>
    </div>

    <Transition name="fade" mode="out-in">
        <div v-if="tab === 'assigned'" key="a">
            <div class="card overflow-hidden">
                <IssueRow v-for="i in assigned.data" :key="i.id" :issue="i" show-project>
                    <span v-if="i.due_date" class="hidden text-xs sm:inline" :class="isOverdue(i) ? 'font-semibold text-red-700' : 'text-muted'">{{ fmtDate(i.due_date) }}</span>
                </IssueRow>
                <p v-if="!assigned.data.length" class="empty">You have no open issues assigned to you.</p>
            </div>
            <Pagination :data="assigned" />
        </div>
        <div v-else key="b">
            <div class="card overflow-hidden">
                <div v-for="a in activity.data" :key="a.id" class="flex cursor-pointer items-center gap-3 border-b border-line px-4 py-3 text-sm transition-colors last:border-0 hover:bg-hover" @click="openIssue(a.issue.id)">
                    <Avatar :user="a.user" size="size-8 text-xs" />
                    <div class="min-w-0 flex-1">
                        <div class="truncate"><span class="font-medium">{{ a.user?.name ?? 'System' }}</span> <span class="text-muted">{{ verb(a) }}</span></div>
                        <div class="flex items-center gap-2 text-sm"><TypeIcon :type="a.issue.type" size="size-3.5" /><span class="text-muted">{{ a.issue.key }}</span><span class="truncate">{{ a.issue.title }}</span></div>
                    </div>
                    <span class="shrink-0 text-xs text-muted">{{ ago(a.created_at) }}</span>
                </div>
                <p v-if="!activity.data.length" class="empty">No activity yet.</p>
            </div>
            <Pagination :data="activity" />
        </div>
    </Transition>
</template>
