<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import Avatar from '@/Components/Avatar.vue';
import Icon from '@/Components/Icon.vue';
import PageHeader from '@/Components/PageHeader.vue';
import PriorityIcon from '@/Components/PriorityIcon.vue';
import TypeIcon from '@/Components/TypeIcon.vue';
import { confirmed, fmtDate, openCreate, openIssue } from '@/utils';

const props = defineProps({ project: Object, role: String, statuses: Array, members: Array, sprint: Object, issues: Array });
const me = usePage().props.auth.user;
const local = ref([]);
watch(() => props.issues, (v) => (local.value = v.map((i) => ({ ...i }))), { immediate: true });

const q = ref('');
const people = ref([]);
const dragId = ref(null);
const overCol = ref(null);
const overCard = ref(null);

const visible = computed(() => local.value.filter((i) =>
    (!q.value || `${i.key} ${i.title}`.toLowerCase().includes(q.value.toLowerCase())) &&
    (!people.value.length || people.value.includes(i.assignee_id))));
const columns = computed(() => props.statuses.map((s) => {
    const total = local.value.filter((i) => i.status_id === s.id).length;
    return { ...s, total, over: s.wip_limit && total > s.wip_limit, items: visible.value.filter((i) => i.status_id === s.id) };
}));
const toggle = (id) => (people.value = people.value.includes(id) ? people.value.filter((p) => p !== id) : [...people.value, id]);
const daysLeft = computed(() => props.sprint?.end_date ? Math.ceil((new Date(props.sprint.end_date) - new Date()) / 86400000) : null);

function drop(status, before = null) {
    const moved = local.value.find((i) => i.id === dragId.value);
    dragId.value = overCol.value = overCard.value = null;
    if (!moved || before?.id === moved.id) return;
    const ids = local.value.filter((i) => i.status_id === status.id && i.id !== moved.id).map((i) => i.id);
    ids.splice(before ? ids.indexOf(before.id) : ids.length, 0, moved.id);
    moved.status_id = status.id;
    ids.forEach((id, idx) => (local.value.find((i) => i.id === id).position = idx));
    local.value.sort((a, b) => a.position - b.position);
    router.post(route('issues.move'), { status_id: status.id, ids }, { preserveScroll: true, preserveState: true });
}

const complete = () => confirmed(`Complete ${props.sprint.name}? Unfinished issues move to the backlog.`) &&
    router.post(route('sprints.complete', props.sprint.id), { move_to: null });
</script>

<template>
    <Head :title="`${project.key} board`" />
    <PageHeader :title="sprint ? sprint.name : `${project.key} board`" :crumbs="[['Projects', route('projects.index')], [project.name, route('projects.board', project.id)]]">
        <template #actions>
            <span v-if="sprint" class="flex items-center gap-1.5 text-sm text-muted"><Icon name="clock" size="14" />{{ daysLeft > 0 ? `${daysLeft} days remaining` : 'Sprint ended' }}</span>
            <button v-if="sprint" class="btn btn-default" @click="complete">Complete sprint</button>
        </template>
        <div class="relative w-48">
            <Icon name="search" size="14" class="pointer-events-none absolute top-2.5 left-2.5 text-muted" />
            <input v-model="q" class="input pl-8" placeholder="Search this board" />
        </div>
        <div class="flex -space-x-1.5 px-2">
            <button v-for="m in members" :key="m.id" class="rounded-full ring-2 transition-all duration-150 hover:z-10 hover:-translate-y-0.5" :class="people.includes(m.id) ? 'z-10 ring-brand' : 'ring-white'" :title="m.name" @click="toggle(m.id)">
                <Avatar :user="m" size="size-8 text-xs" />
            </button>
        </div>
        <button class="btn" :class="people.length === 1 && people[0] === me.id ? 'bg-[#e9f2ff] text-brand' : 'btn-subtle'" @click="people = people.length === 1 && people[0] === me.id ? [] : [me.id]">Only my issues</button>
        <button v-if="q || people.length" class="btn btn-subtle" @click="q = ''; people = []">Clear filters</button>
    </PageHeader>

    <p v-if="sprint?.goal" class="-mt-2 mb-4 text-sm text-muted"><span class="font-semibold">Sprint goal:</span> {{ sprint.goal }} · {{ fmtDate(sprint.start_date) }} – {{ fmtDate(sprint.end_date) }}</p>
    <p v-else-if="!sprint" class="-mt-2 mb-4 text-sm text-muted">No active sprint, so all issues are shown. <Link :href="route('projects.backlog', project.id)" class="link">Plan a sprint in the backlog</Link>.</p>

    <div class="flex items-start gap-3 overflow-x-auto pb-6">
        <div v-for="col in columns" :key="col.id" class="flex max-h-[calc(100vh-260px)] w-[272px] shrink-0 flex-col rounded-md bg-surface transition-shadow duration-150"
            :class="{ 'shadow-[inset_0_0_0_2px_#579dff]': overCol === col.id && dragId }"
            @dragover.prevent="overCol = col.id" @drop.prevent="drop(col)">
            <div class="flex items-center gap-2 rounded-t-md px-3 pt-3 pb-2 text-xs font-semibold tracking-wide text-muted uppercase transition-colors" :class="{ 'bg-[#ffeceb] text-[#ae2e24]': col.over }">
                {{ col.name }} <span class="font-normal">{{ col.items.length }}<template v-if="col.wip_limit"> / max {{ col.wip_limit }}</template></span>
                <span v-if="col.over" class="ml-auto font-normal normal-case tracking-normal">Over limit</span>
                <Icon v-if="col.category === 'done'" name="check" size="14" class="text-[#22a06b]" />
            </div>
            <TransitionGroup name="list" tag="div" class="relative min-h-16 flex-1 space-y-1 overflow-y-auto px-1.5 pb-1.5">
                <div v-for="issue in col.items" :key="issue.id" draggable="true"
                    class="cursor-pointer rounded-[3px] bg-white p-3 shadow-raised transition-[background,transform,opacity] duration-150 hover:bg-hover"
                    :class="[{ 'opacity-40': dragId === issue.id }, overCard === issue.id && dragId && dragId !== issue.id ? 'shadow-[0_-3px_0_#0c66e4]' : '']"
                    @dragstart="dragId = issue.id" @dragend="dragId = overCol = overCard = null" @dragover.prevent="overCard = issue.id" @drop.prevent.stop="drop(col, issue)"
                    @click="openIssue(issue.id)">
                    <p class="mb-3 leading-snug">{{ issue.title }}</p>
                    <div v-if="issue.labels?.length" class="mb-2 flex flex-wrap gap-1">
                        <span v-for="l in issue.labels" :key="l" class="rounded-[3px] bg-[#dfe1e6] px-1.5 text-[11px] text-subtle">{{ l }}</span>
                    </div>
                    <div class="flex items-center gap-2 text-xs text-muted">
                        <TypeIcon :type="issue.type" />
                        <span class="font-medium" :class="{ 'line-through': col.category === 'done' }">{{ issue.key }}</span>
                        <span v-if="issue.blockers_count" class="flex items-center text-[#c9372c]" :title="`Blocked by ${issue.blockers_count} open issue(s)`"><Icon name="block" size="13" /></span>
                        <span v-if="issue.children_count" class="flex items-center gap-0.5" title="Subtasks"><Icon name="subtask" size="12" />{{ issue.children_count }}</span>
                        <span class="ml-auto flex items-center gap-1.5">
                            <span v-if="issue.story_points != null" class="min-w-5 rounded-full bg-[#dfe1e6] px-1.5 text-center text-subtle">{{ issue.story_points }}</span>
                            <PriorityIcon :priority="issue.priority" />
                            <Avatar :user="issue.assignee" />
                        </span>
                    </div>
                </div>
            </TransitionGroup>
            <button class="m-1.5 mt-0 flex items-center gap-1.5 rounded-[3px] px-2 py-1.5 text-sm text-subtle transition-colors hover:bg-ink/[0.06]" @click="openCreate({ project_id: project.id, sprint_id: sprint?.id ?? null })">
                <Icon name="plus" size="14" />Create issue
            </button>
        </div>
    </div>
</template>
