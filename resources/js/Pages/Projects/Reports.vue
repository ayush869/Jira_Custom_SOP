<script setup>
import { computed } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import Avatar from '@/Components/Avatar.vue';
import Chart from '@/Components/Chart.vue';
import PageHeader from '@/Components/PageHeader.vue';
import { CATEGORY, fmtDate, fmtTime } from '@/utils';

const props = defineProps({ project: Object, role: String, sprints: Array, sprint: Object, burndown: Object, velocity: Object, flow: Object, workload: Array, breakdown: Array });
const pickSprint = (e) => router.get(route('projects.reports', props.project.id), { sprint: e.target.value }, { preserveScroll: true, preserveState: true, only: ['sprint', 'burndown'] });
const avgVelocity = computed(() => props.velocity.completed.length ? Math.round(props.velocity.completed.reduce((a, b) => a + b, 0) / props.velocity.completed.length) : 0);
const totalIssues = computed(() => props.breakdown.reduce((a, s) => a + s.issues_count, 0));
const maxLoad = computed(() => Math.max(1, ...props.workload.map((w) => w.issues)));
const unresolved = computed(() => (props.flow.created.at(-1) ?? 0) - (props.flow.resolved.at(-1) ?? 0));
const BAR = { todo: '#8590a2', in_progress: '#0c66e4', done: '#22a06b' };
</script>

<template>
    <Head :title="`${project.key} reports`" />
    <PageHeader title="Reports" :crumbs="[['Projects', route('projects.index')], [project.name, route('projects.board', project.id)]]" />

    <div class="grid gap-6 xl:grid-cols-2">
        <section class="card p-5">
            <div class="mb-1 flex items-center justify-between gap-3">
                <h2 class="text-base font-semibold">Sprint burndown</h2>
                <select v-if="sprints.length" :value="sprint?.id" class="input h-8 w-auto" @change="pickSprint">
                    <option v-for="s in sprints" :key="s.id" :value="s.id">{{ s.name }}{{ s.status === 'active' ? ' (active)' : '' }}</option>
                </select>
            </div>
            <template v-if="burndown">
                <p class="mb-4 text-xs text-muted">{{ burndown.unit }} remaining · {{ fmtDate(sprint.start_date) }} – {{ fmtDate(sprint.end_date) }}</p>
                <Chart :labels="burndown.labels" :series="[{ name: 'Guideline', data: burndown.ideal, color: '#8590a2', dashed: true }, { name: 'Remaining', data: burndown.remaining, color: '#e2483d' }]" />
            </template>
            <p v-else class="empty">Start a sprint to see its burndown.</p>
        </section>

        <section class="card p-5">
            <h2 class="text-base font-semibold">Velocity</h2>
            <p class="mb-4 text-xs text-muted">Story points committed vs completed in the last {{ velocity.labels.length }} sprints · average {{ avgVelocity }} points</p>
            <Chart v-if="velocity.labels.length" bars :labels="velocity.labels" :series="[{ name: 'Commitment', data: velocity.committed, color: '#c1c7d0' }, { name: 'Completed', data: velocity.completed, color: '#22a06b' }]" />
            <p v-else class="empty">Complete a sprint to see your team's velocity.</p>
        </section>

        <section class="card p-5">
            <h2 class="text-base font-semibold">Created vs resolved</h2>
            <p class="mb-4 text-xs text-muted">Cumulative issues over the last 30 days · <span :class="unresolved > 0 ? 'text-[#ae2e24]' : 'text-[#216e4e]'">{{ unresolved > 0 ? `${unresolved} more created than resolved` : 'resolving faster than creating' }}</span></p>
            <Chart :labels="flow.labels" :series="[{ name: 'Created', data: flow.created, color: '#e2483d' }, { name: 'Resolved', data: flow.resolved, color: '#22a06b' }]" />
        </section>

        <section class="card p-5">
            <h2 class="text-base font-semibold">Status overview</h2>
            <p class="mb-4 text-xs text-muted">{{ totalIssues }} issues in total</p>
            <div class="mb-5 flex h-3 overflow-hidden rounded-full bg-[#dfe1e6]">
                <div v-for="s in breakdown" :key="s.id" class="h-full transition-all duration-500" :style="{ width: `${(s.issues_count / (totalIssues || 1)) * 100}%`, background: BAR[s.category] }" :title="`${s.name}: ${s.issues_count}`" />
            </div>
            <div class="space-y-2">
                <div v-for="s in breakdown" :key="s.id" class="flex items-center gap-3 text-sm">
                    <span class="lozenge w-28 justify-center" :class="CATEGORY[s.category].cls">{{ s.name }}</span>
                    <span class="flex-1 text-subtle">{{ s.issues_count }} issue{{ s.issues_count === 1 ? '' : 's' }}</span>
                    <span class="text-muted">{{ totalIssues ? Math.round((s.issues_count / totalIssues) * 100) : 0 }}%</span>
                </div>
            </div>
        </section>

        <section class="card p-5 xl:col-span-2">
            <h2 class="text-base font-semibold">Team workload</h2>
            <p class="mb-4 text-xs text-muted">Open issues per person. Use this to spot who is overloaded before planning the next sprint.</p>
            <table class="table">
                <thead><tr><th>Assignee</th><th class="w-1/3">Open issues</th><th>Story points</th><th>Estimated</th><th>Overdue</th></tr></thead>
                <tbody>
                    <tr v-for="w in workload" :key="w.id ?? 0">
                        <td><span class="flex items-center gap-2"><Avatar :user="w.id ? w : null" />{{ w.name }}</span></td>
                        <td>
                            <div class="flex items-center gap-2">
                                <div class="h-2 flex-1 overflow-hidden rounded-full bg-[#f1f2f4]"><div class="h-full rounded-full bg-brand transition-all duration-500" :style="{ width: `${(w.issues / maxLoad) * 100}%` }" /></div>
                                <span class="w-6 text-right">{{ w.issues }}</span>
                            </div>
                        </td>
                        <td>{{ w.points }}</td>
                        <td class="text-subtle">{{ w.estimate ? fmtTime(w.estimate) : '—' }}</td>
                        <td><span v-if="w.overdue" class="lozenge bg-[#ffeceb] text-[#ae2e24]">{{ w.overdue }}</span><span v-else class="text-muted">0</span></td>
                    </tr>
                </tbody>
            </table>
            <p v-if="!workload.length" class="empty">No open issues. Nice work!</p>
        </section>
    </div>
</template>
