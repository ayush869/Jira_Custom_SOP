<script setup>
import { computed, reactive, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import IssueRow from '@/Components/IssueRow.vue';
import Modal from '@/Components/Modal.vue';
import ProjectHeader from '@/Components/ProjectHeader.vue';
import { confirmed, fmtDate } from '@/utils';

const props = defineProps({ project: Object, role: String, statuses: Array, members: Array, sprints: Array, backlog: Array, epics: Array });
const opts = { preserveScroll: true };
const dragId = ref(null);
const over = ref(undefined);
const quick = reactive({});
const editing = ref(null);
const completing = ref(null);
const moveTo = ref(null);
const sprintForm = useForm({ name: '', goal: '', start_date: '', end_date: '' });

const sections = computed(() => [...props.sprints.map((s) => ({ ...s, key: s.id })), { id: null, key: 'backlog', name: 'Backlog', issues: props.backlog }]);
const hasActive = computed(() => props.sprints.some((s) => s.status === 'active'));
const points = (issues) => issues.reduce((a, i) => a + (i.story_points ?? 0), 0);
const doneCount = (issues) => issues.filter((i) => i.status?.category === 'done').length;

function drop(section) {
    const id = dragId.value;
    dragId.value = null;
    over.value = undefined;
    if (id) router.put(route('issues.update', id), { sprint_id: section.id }, opts);
}
function quickCreate(section) {
    const title = quick[section.key]?.trim();
    if (!title) return;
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
const removeSprint = (s) => confirmed(`Delete ${s.name}? Its issues return to the backlog.`) && router.delete(route('sprints.destroy', s.id), opts);
const complete = () => router.post(route('sprints.complete', completing.value.id), { move_to: moveTo.value }, { onSuccess: () => (completing.value = null) });
</script>

<template>
    <Head :title="`${project.key} backlog`" />
    <ProjectHeader :project="project" :role="role" current="backlog">
        <button class="btn btn-light" @click="openEdit(null)">+ Create sprint</button>
    </ProjectHeader>

    <div class="grid gap-6 xl:grid-cols-4">
        <aside class="card h-fit xl:order-last">
            <h2 class="border-b border-slate-200 px-4 py-3 text-sm font-semibold">Epics</h2>
            <Link v-for="e in epics" :key="e.id" :href="route('issues.show', e.id)" class="block border-b border-slate-100 px-4 py-2 text-sm last:border-0 hover:bg-slate-50">
                <span class="mr-2 inline-block h-2 w-2 rounded-full" :class="e.status.category === 'done' ? 'bg-green-500' : 'bg-purple-500'" />{{ e.title }}
                <div class="text-xs text-slate-400">{{ e.key }} · {{ e.children_count }} child issues</div>
            </Link>
            <p v-if="!epics.length" class="p-4 text-xs text-slate-500">No epics. Create an issue of type Epic to group work.</p>
        </aside>

        <div class="space-y-5 xl:col-span-3">
            <section v-for="s in sections" :key="s.key" class="card transition" :class="{ 'ring-2 ring-blue-400': over === s.key }"
                @dragover.prevent="over = s.key" @dragleave.self="over = undefined" @drop.prevent="drop(s)">
                <div class="flex flex-wrap items-center gap-3 border-b border-slate-200 px-4 py-3">
                    <h2 class="font-semibold">{{ s.name }}</h2>
                    <span v-if="s.status" class="badge" :class="s.status === 'active' ? 'bg-green-100 text-green-700' : 'bg-slate-100 text-slate-600'">{{ s.status }}</span>
                    <span v-if="s.start_date" class="text-xs text-slate-500">{{ fmtDate(s.start_date) }} → {{ fmtDate(s.end_date) }}</span>
                    <span class="text-xs text-slate-500">{{ s.issues.length }} issues · {{ points(s.issues) }} pts · {{ doneCount(s.issues) }} done</span>
                    <div v-if="s.id" class="ml-auto flex gap-2">
                        <button v-if="s.status === 'planned' && !hasActive" class="btn btn-primary btn-sm" :disabled="!s.issues.length" @click="router.post(route('sprints.start', s.id))">Start sprint</button>
                        <button v-if="s.status === 'active'" class="btn btn-primary btn-sm" @click="completing = s; moveTo = null">Complete sprint</button>
                        <button class="btn btn-light btn-sm" @click="openEdit(s)">Edit</button>
                        <button v-if="s.status === 'planned'" class="btn btn-light btn-sm" @click="removeSprint(s)">Delete</button>
                    </div>
                </div>
                <p v-if="s.goal" class="border-b border-slate-100 px-4 py-2 text-xs text-slate-500">🎯 {{ s.goal }}</p>
                <IssueRow v-for="i in s.issues" :key="i.id" :issue="i" draggable class="cursor-grab" @dragstart="dragId = i.id" />
                <p v-if="!s.issues.length" class="px-4 py-4 text-center text-xs text-slate-400">Drag issues here or create one below.</p>
                <form class="border-t border-slate-100 px-3 py-2" @submit.prevent="quickCreate(s)">
                    <input v-model="quick[s.key]" class="w-full bg-transparent px-1 py-1 text-sm outline-none placeholder:text-slate-400" placeholder="+ Create issue (press Enter)" />
                </form>
            </section>
        </div>
    </div>

    <Modal v-if="editing" :title="editing.id ? 'Edit sprint' : 'Create sprint'" @close="editing = null">
        <form class="space-y-4" @submit.prevent="saveSprint">
            <div>
                <label class="label">Name</label>
                <input v-model="sprintForm.name" class="input" :placeholder="`${project.key} Sprint ${sprints.length + 1}`" />
                <p class="error">{{ sprintForm.errors.name }}</p>
            </div>
            <div><label class="label">Goal</label><textarea v-model="sprintForm.goal" class="input" rows="2" /></div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="label">Start date</label><input v-model="sprintForm.start_date" type="date" class="input" /></div>
                <div><label class="label">End date</label><input v-model="sprintForm.end_date" type="date" class="input" /><p class="error">{{ sprintForm.errors.end_date }}</p></div>
            </div>
            <div class="flex justify-end"><button class="btn btn-primary" :disabled="sprintForm.processing">Save</button></div>
        </form>
    </Modal>

    <Modal v-if="completing" :title="`Complete ${completing.name}`" @close="completing = null">
        <p class="mb-3 text-sm">{{ doneCount(completing.issues) }} done, {{ completing.issues.length - doneCount(completing.issues) }} open issues.</p>
        <label class="label">Move open issues to</label>
        <select v-model="moveTo" class="input mb-4">
            <option :value="null">Backlog</option>
            <option v-for="s in sprints.filter((x) => x.status === 'planned')" :key="s.id" :value="s.id">{{ s.name }}</option>
        </select>
        <div class="flex justify-end"><button class="btn btn-primary" @click="complete">Complete sprint</button></div>
    </Modal>
</template>
