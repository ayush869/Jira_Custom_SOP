<script setup>
import { computed } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import ProjectHeader from '@/Components/ProjectHeader.vue';
import { CATEGORY, confirmed } from '@/utils';

const props = defineProps({ project: Object, role: String, statuses: Array, members: Array });
const isAdmin = computed(() => ['owner', 'admin'].includes(props.role));
const opts = { preserveScroll: true };
const form = useForm({ name: props.project.name, description: props.project.description, lead_id: props.project.lead_id });
const status = useForm({ name: '', category: 'todo' });

const updateStatus = (s, changes) => router.put(route('statuses.update', s.id), { name: s.name, category: s.category, position: s.position, ...changes }, opts);
const move = (idx, dir) => {
    const a = props.statuses[idx], b = props.statuses[idx + dir];
    if (!b) return;
    updateStatus(a, { position: b.position });
    updateStatus(b, { position: a.position });
};
const removeStatus = (s) => confirmed(`Delete status "${s.name}"? ${s.issues_count} issues will move to another status.`) && router.delete(route('statuses.destroy', s.id), opts);
const destroy = () => confirmed(`Delete project ${props.project.name} and all its issues? This cannot be undone.`) && router.delete(route('projects.destroy', props.project.id));
</script>

<template>
    <Head :title="`${project.key} settings`" />
    <ProjectHeader :project="project" :role="role" current="settings" />
    <p v-if="!isAdmin" class="mb-4 rounded-md bg-amber-50 p-3 text-sm text-amber-700">Only team owners and admins can change project settings.</p>

    <div class="grid gap-6 lg:grid-cols-2">
        <form class="card space-y-4 p-5" @submit.prevent="form.put(route('projects.update', project.id), opts)">
            <h2 class="font-semibold">Details</h2>
            <div><label class="label">Name</label><input v-model="form.name" class="input" :disabled="!isAdmin" /><p class="error">{{ form.errors.name }}</p></div>
            <div><label class="label">Key</label><input :value="project.key" class="input bg-slate-50" disabled /></div>
            <div><label class="label">Description</label><textarea v-model="form.description" class="input" rows="3" :disabled="!isAdmin" /></div>
            <div>
                <label class="label">Project lead</label>
                <select v-model="form.lead_id" class="input" :disabled="!isAdmin">
                    <option :value="null">None</option>
                    <option v-for="m in members" :key="m.id" :value="m.id">{{ m.name }}</option>
                </select>
            </div>
            <button v-if="isAdmin" class="btn btn-primary" :disabled="form.processing">Save</button>
        </form>

        <div class="space-y-6">
            <section class="card">
                <h2 class="border-b border-slate-200 px-4 py-3 font-semibold">Workflow (board columns)</h2>
                <div v-for="(s, idx) in statuses" :key="s.id" class="flex items-center gap-2 border-b border-slate-100 px-4 py-2 text-sm">
                    <input :value="s.name" class="input py-1" :disabled="!isAdmin" @change="updateStatus(s, { name: $event.target.value })" />
                    <select :value="s.category" class="input w-36 py-1" :disabled="!isAdmin" @change="updateStatus(s, { category: $event.target.value })">
                        <option v-for="(c, k) in CATEGORY" :key="k" :value="k">{{ c.label }}</option>
                    </select>
                    <span class="w-14 text-xs text-slate-400">{{ s.issues_count }} issues</span>
                    <template v-if="isAdmin">
                        <button class="px-1 text-slate-400 hover:text-slate-700" :disabled="!idx" @click="move(idx, -1)">↑</button>
                        <button class="px-1 text-slate-400 hover:text-slate-700" :disabled="idx === statuses.length - 1" @click="move(idx, 1)">↓</button>
                        <button class="px-1 text-red-500" @click="removeStatus(s)">✕</button>
                    </template>
                </div>
                <form v-if="isAdmin" class="flex gap-2 p-4" @submit.prevent="status.post(route('statuses.store', project.id), { ...opts, onSuccess: () => status.reset() })">
                    <input v-model="status.name" class="input" placeholder="New status name" required />
                    <select v-model="status.category" class="input w-36">
                        <option v-for="(c, k) in CATEGORY" :key="k" :value="k">{{ c.label }}</option>
                    </select>
                    <button class="btn btn-primary">Add</button>
                </form>
            </section>

            <section v-if="isAdmin" class="card border-red-200 p-5">
                <h2 class="font-semibold text-red-700">Danger zone</h2>
                <p class="my-2 text-sm text-slate-500">Deleting a project removes all of its issues, sprints and comments.</p>
                <button class="btn btn-danger" @click="destroy">Delete project</button>
            </section>
        </div>
    </div>
</template>
