<script setup>
import { computed, reactive, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import Icon from '@/Components/Icon.vue';
import IssueRow from '@/Components/IssueRow.vue';
import Modal from '@/Components/Modal.vue';
import PageHeader from '@/Components/PageHeader.vue';
import Pagination from '@/Components/Pagination.vue';
import { confirmed, fmtDate, openIssue } from '@/utils';

const props = defineProps({ project: Object, role: String, statuses: Array, members: Array, sprints: Array, backlog: Object, epics: Array });
const opts = { preserveScroll: true, preserveState: true };
const dragId = ref(null);
const over = ref(undefined);
const quick = reactive({});
const creatingIn = ref(null);
const collapsed = reactive({});
const showEpics = ref(false);
const q = ref('');
const editing = ref(null);
const completing = ref(null);
const moveTo = ref(null);
const sprintForm = useForm({ name: '', goal: '', start_date: '', end_date: '' });

const match = (i) => !q.value || `${i.key} ${i.title}`.toLowerCase().includes(q.value.toLowerCase());
const sections = computed(() => [
    ...props.sprints.map((s) => ({ ...s, key: s.id, items: s.issues.filter(match) })),
    { id: null, key: 'backlog', name: 'Backlog', issues: props.backlog.data, items: props.backlog.data.filter(match) },
]);
const hasActive = computed(() => props.sprints.some((s) => s.status === 'active'));
const sum = (issues, cat) => issues.filter((i) => !cat || i.status?.category === cat).reduce((a, i) => a + (i.story_points ?? 0), 0);

function drop(section) {
    const id = dragId.value;
    dragId.value = null;
    over.value = undefined;
    if (id) router.put(route('issues.update', id), { sprint_id: section.id }, opts);
}
function quickCreate(section) {
    const title = quick[section.key]?.trim();
    if (!title) return (creatingIn.value = null);
    router.post(route('issues.store'), { project_id: props.project.id, title, type: 'task', sprint_id: section.id }, { ...opts, onSuccess: () => (quick[section.key] = '') });
}
function openEdit(sprint) {
    editing.value = sprint ?? {};
    sprintForm.defaults({ name: sprint?.name ?? '', goal: sprint?.goal ?? '', start_date: sprint?.start_date ?? '', end_date: sprint?.end_date ?? '' }).reset();
    sprintForm.clearErrors();
}
function saveSprint() {
    const done = { ...opts, onSuccess: () => (editing.value = null) };
    editing.value.id ? sprintForm.put(route('sprints.update', editing.value.id), done) : sprintForm.post(route('sprints.store', props.project.id), done);
}
const removeSprint = (s) => confirmed(`Delete ${s.name}? Its issues move to the backlog.`).then((ok) => ok && router.delete(route('sprints.destroy', s.id), opts));
const complete = () => router.post(route('sprints.complete', completing.value.id), { move_to: moveTo.value }, { onSuccess: () => (completing.value = null) });
</script>

<template>
    <Head :title="`${project.key} backlog`" />
    <PageHeader title="Backlog" :crumbs="[['Projects', route('projects.index')], [project.name, route('projects.board', project.id)]]">
        <div class="relative w-48">
            <Icon name="search" size="14" class="pointer-events-none absolute top-2.5 left-2.5 text-muted" />
            <input v-model="q" class="input pl-8" placeholder="Search backlog" />
        </div>
        <button class="btn" :class="showEpics ? 'bg-[#e9f2ff] text-brand' : 'btn-subtle'" @click="showEpics = !showEpics">Epics</button>
    </PageHeader>

    <div class="flex items-start gap-4">
        <Transition name="fade">
            <aside v-if="showEpics" class="card w-64 shrink-0 overflow-hidden">
                <div class="flex items-center justify-between border-b border-line px-3 py-2.5">
                    <span class="font-semibold">Epics</span>
                    <button class="btn btn-subtle btn-icon btn-sm" @click="showEpics = false"><Icon name="x" size="14" /></button>
                </div>
                <button v-for="e in epics" :key="e.id" class="block w-full border-b border-line px-3 py-2.5 text-left transition-colors last:border-0 hover:bg-hover" @click="openIssue(e.id)">
                    <div class="flex items-center gap-2 text-sm font-medium"><span class="size-2.5 rounded-sm bg-[#904ee2]" />{{ e.title }}</div>
                    <div class="mt-0.5 text-xs text-muted">{{ e.key }} · {{ e.children_count }} issues · {{ e.status.category === 'done' ? 'Done' : 'Open' }}</div>
                </button>
                <p v-if="!epics.length" class="p-4 text-xs text-muted">No epics yet. Create an issue with type Epic to group related work.</p>
            </aside>
        </Transition>

        <div class="min-w-0 flex-1 space-y-4">
            <section v-for="s in sections" :key="s.key" class="rounded-md p-2 transition-shadow duration-150" :class="[s.id ? 'bg-surface' : 'bg-white', over === s.key && dragId ? 'shadow-[inset_0_0_0_2px_#579dff]' : '']"
                @dragover.prevent="over = s.key" @drop.prevent="drop(s)">
                <div class="flex flex-wrap items-center gap-2 px-1 py-1.5">
                    <button class="btn btn-subtle btn-icon btn-sm" @click="collapsed[s.key] = !collapsed[s.key]"><Icon :name="collapsed[s.key] ? 'right' : 'down'" /></button>
                    <h2 class="font-semibold">{{ s.name }}</h2>
                    <span v-if="s.start_date" class="text-xs text-muted">{{ fmtDate(s.start_date) }} – {{ fmtDate(s.end_date) }}</span>
                    <span class="text-xs text-muted">({{ s.issues.length }} issues)</span>
                    <span v-if="s.status === 'active'" class="lozenge bg-[#e3fcef] text-[#006644]">Active</span>
                    <div class="ml-auto flex items-center gap-1.5">
                        <span class="flex gap-1 text-xs" title="Story points: to do / in progress / done">
                            <span class="min-w-6 rounded-full bg-[#dfe1e6] px-1.5 text-center">{{ sum(s.issues, 'todo') }}</span>
                            <span class="min-w-6 rounded-full bg-[#deebff] px-1.5 text-center text-[#0747a6]">{{ sum(s.issues, 'in_progress') }}</span>
                            <span class="min-w-6 rounded-full bg-[#e3fcef] px-1.5 text-center text-[#006644]">{{ sum(s.issues, 'done') }}</span>
                        </span>
                        <template v-if="s.id">
                            <button v-if="s.status === 'planned' && !hasActive" class="btn btn-default btn-sm" :disabled="!s.issues.length" @click="router.post(route('sprints.start', s.id))">Start sprint</button>
                            <button v-if="s.status === 'active'" class="btn btn-default btn-sm" @click="completing = s; moveTo = null">Complete sprint</button>
                            <button class="btn btn-subtle btn-sm" @click="openEdit(s)">Edit</button>
                            <button v-if="s.status === 'planned'" class="btn btn-subtle btn-icon btn-sm" title="Delete sprint" @click="removeSprint(s)"><Icon name="trash" size="14" /></button>
                        </template>
                        <button v-else class="btn btn-default btn-sm" @click="openEdit(null)">Create sprint</button>
                    </div>
                </div>
                <p v-if="s.goal && !collapsed[s.key]" class="px-10 pb-2 text-xs text-muted">{{ s.goal }}</p>

                <div v-show="!collapsed[s.key]">
                    <div class="overflow-hidden rounded-[3px] border border-line bg-white" :class="{ 'border-dashed': !s.items.length }">
                        <IssueRow v-for="i in s.items" :key="i.id" :issue="i" draggable class="active:cursor-grabbing" :class="{ 'opacity-40': dragId === i.id }" @dragstart="dragId = i.id" @dragend="dragId = null; over = undefined" />
                        <p v-if="!s.items.length" class="px-4 py-5 text-center text-sm text-muted">{{ q ? 'No matching issues' : s.id ? 'Plan a sprint by dragging issues here.' : 'Your backlog is empty.' }}</p>
                    </div>
                    <form v-if="creatingIn === s.key" class="mt-1 flex gap-2" @submit.prevent="quickCreate(s)">
                        <input v-model="quick[s.key]" class="input bg-white" placeholder="What needs to be done?" autofocus @blur="!quick[s.key] && (creatingIn = null)" @keyup.esc="creatingIn = null" />
                        <button class="btn btn-primary">Create</button>
                    </form>
                    <button v-else class="mt-1 flex w-full items-center gap-1.5 rounded-[3px] px-2 py-1.5 text-sm text-subtle transition-colors hover:bg-ink/[0.06]" @click="creatingIn = s.key">
                        <Icon name="plus" size="14" />Create issue
                    </button>
                    <Pagination v-if="!s.id" :data="backlog" />
                </div>
            </section>
        </div>
    </div>

    <Modal v-if="editing" :title="editing.id ? `Edit sprint: ${editing.name}` : 'Create sprint'" @close="editing = null">
        <form id="sprint-form" class="space-y-4" @submit.prevent="saveSprint">
            <div><label class="label">Sprint name</label><input v-model="sprintForm.name" class="input" :placeholder="`${project.key} Sprint ${sprints.length + 1}`" /><p class="error">{{ sprintForm.errors.name }}</p></div>
            <div class="grid grid-cols-2 gap-4">
                <div><label class="label">Start date</label><input v-model="sprintForm.start_date" type="date" class="input" /></div>
                <div><label class="label">End date</label><input v-model="sprintForm.end_date" type="date" class="input" /><p class="error">{{ sprintForm.errors.end_date }}</p></div>
            </div>
            <div><label class="label">Sprint goal</label><textarea v-model="sprintForm.goal" class="input" rows="3" /></div>
        </form>
        <template #footer>
            <button class="btn btn-subtle" @click="editing = null">Cancel</button>
            <button class="btn btn-primary" form="sprint-form" :disabled="sprintForm.processing">{{ editing.id ? 'Update' : 'Create' }}</button>
        </template>
    </Modal>

    <Modal v-if="completing" :title="`Complete ${completing.name}`" @close="completing = null">
        <p class="mb-4 text-sm">This sprint contains <b>{{ completing.issues.filter((i) => i.status?.category === 'done').length }} completed</b> and
            <b>{{ completing.issues.filter((i) => i.status?.category !== 'done').length }} open</b> issues.</p>
        <label class="label">Move open issues to</label>
        <select v-model="moveTo" class="input">
            <option :value="null">Backlog</option>
            <option v-for="s in sprints.filter((x) => x.status === 'planned')" :key="s.id" :value="s.id">{{ s.name }}</option>
        </select>
        <template #footer>
            <button class="btn btn-subtle" @click="completing = null">Cancel</button>
            <button class="btn btn-primary" @click="complete">Complete sprint</button>
        </template>
    </Modal>
</template>
