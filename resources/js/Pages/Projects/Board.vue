<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import Avatar from '@/Components/Avatar.vue';
import PriorityIcon from '@/Components/PriorityIcon.vue';
import ProjectHeader from '@/Components/ProjectHeader.vue';
import TypeIcon from '@/Components/TypeIcon.vue';
import { CATEGORY, confirmed, fmtDate } from '@/utils';

const props = defineProps({ project: Object, role: String, statuses: Array, members: Array, sprint: Object, issues: Array });
const me = usePage().props.auth.user;
const local = ref([]);
watch(() => props.issues, (v) => (local.value = v.map((i) => ({ ...i }))), { immediate: true });

const q = ref('');
const people = ref([]);
const dragId = ref(null);
const overCol = ref(null);

const visible = computed(() => local.value.filter((i) =>
    (!q.value || `${i.key} ${i.title}`.toLowerCase().includes(q.value.toLowerCase())) &&
    (!people.value.length || people.value.includes(i.assignee_id))));
const columns = computed(() => props.statuses.map((s) => ({ ...s, items: visible.value.filter((i) => i.status_id === s.id) })));
const toggle = (id) => (people.value = people.value.includes(id) ? people.value.filter((p) => p !== id) : [...people.value, id]);

function drop(status, before = null) {
    const moved = local.value.find((i) => i.id === dragId.value);
    overCol.value = dragId.value = null;
    if (!moved || (before && before.id === moved.id)) return;
    const ids = local.value.filter((i) => i.status_id === status.id && i.id !== moved.id).map((i) => i.id);
    ids.splice(before ? ids.indexOf(before.id) : ids.length, 0, moved.id);
    moved.status_id = status.id;
    ids.forEach((id, idx) => (local.value.find((i) => i.id === id).position = idx));
    local.value.sort((a, b) => a.position - b.position);
    router.post(route('issues.move'), { status_id: status.id, ids }, { preserveScroll: true, preserveState: true });
}

const complete = () => confirmed('Complete this sprint? Unfinished issues move to the backlog.') &&
    router.post(route('sprints.complete', props.sprint.id), { move_to: null });
</script>

<template>
    <Head :title="`${project.key} board`" />
    <ProjectHeader :project="project" :role="role" current="board">
        <button v-if="sprint" class="btn btn-light" @click="complete">Complete sprint</button>
    </ProjectHeader>

    <div class="mb-4 flex flex-wrap items-center gap-3">
        <input v-model="q" class="input w-56" placeholder="Filter board…" />
        <div class="flex -space-x-1">
            <button v-for="m in members" :key="m.id" class="rounded-full ring-2 transition" :class="people.includes(m.id) ? 'ring-blue-500' : 'ring-white'" @click="toggle(m.id)">
                <Avatar :user="m" />
            </button>
        </div>
        <button class="btn btn-sm" :class="people.includes(me.id) ? 'btn-primary' : 'btn-light'" @click="toggle(me.id)">Only my issues</button>
        <div v-if="sprint" class="ml-auto text-sm text-slate-500">
            <b class="text-slate-700">{{ sprint.name }}</b> · {{ fmtDate(sprint.start_date) }} → {{ fmtDate(sprint.end_date) }}
            <span v-if="sprint.goal" class="block text-xs">Goal: {{ sprint.goal }}</span>
        </div>
        <div v-else class="ml-auto text-sm text-slate-500">No active sprint, showing all issues. <Link :href="route('projects.backlog', project.id)" class="link">Plan a sprint</Link></div>
    </div>

    <div class="flex gap-4 overflow-x-auto pb-4">
        <div v-for="col in columns" :key="col.id" class="flex w-72 shrink-0 flex-col rounded-lg bg-slate-100 transition"
            :class="{ 'ring-2 ring-blue-400': overCol === col.id }"
            @dragover.prevent="overCol = col.id" @dragleave.self="overCol = null" @drop.prevent="drop(col)">
            <div class="flex items-center justify-between px-3 py-2.5 text-xs font-semibold text-slate-500 uppercase">
                <span>{{ col.name }} <span class="ml-1 rounded-full bg-white px-1.5">{{ col.items.length }}</span></span>
                <span class="badge" :class="CATEGORY[col.category].cls">{{ CATEGORY[col.category].label }}</span>
            </div>
            <div class="min-h-24 flex-1 space-y-2 px-2 pb-2">
                <div v-for="issue in col.items" :key="issue.id" draggable="true"
                    class="cursor-grab rounded-md border border-slate-200 bg-white p-3 shadow-sm hover:border-blue-300 active:cursor-grabbing"
                    :class="{ 'opacity-40': dragId === issue.id }"
                    @dragstart="dragId = issue.id" @dragend="dragId = overCol = null" @drop.prevent.stop="drop(col, issue)"
                    @click="router.visit(route('issues.show', issue.id))">
                    <p class="mb-2 text-sm">{{ issue.title }}</p>
                    <div v-if="issue.labels?.length" class="mb-2 flex flex-wrap gap-1">
                        <span v-for="l in issue.labels" :key="l" class="badge bg-indigo-50 text-indigo-600 normal-case">{{ l }}</span>
                    </div>
                    <div class="flex items-center gap-2 text-xs text-slate-500">
                        <TypeIcon :type="issue.type" />
                        <span class="font-medium">{{ issue.key }}</span>
                        <span v-if="issue.children_count" title="Subtasks">↳ {{ issue.children_count }}</span>
                        <span class="ml-auto flex items-center gap-1.5">
                            <span v-if="issue.story_points != null" class="rounded-full bg-slate-200 px-1.5">{{ issue.story_points }}</span>
                            <PriorityIcon :priority="issue.priority" />
                            <Avatar :user="issue.assignee" size="h-6 w-6 text-[10px]" />
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
