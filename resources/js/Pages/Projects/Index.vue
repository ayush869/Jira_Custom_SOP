<script setup>
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import Avatar from '@/Components/Avatar.vue';
import Modal from '@/Components/Modal.vue';

const props = defineProps({ projects: Array, teams: Array });
const teamParam = Number(new URLSearchParams(location.search).get('team')) || null;
const creating = ref(!!teamParam);
const form = useForm({ team_id: teamParam ?? props.teams[0]?.id ?? '', name: '', key: '', description: '' });
const autoKey = () => !form.isDirty || (form.key = form.name.replace(/[^a-zA-Z ]/g, '').split(' ').filter(Boolean).map((w) => w[0]).join('').slice(0, 4).toUpperCase() || form.key);
</script>

<template>
    <Head title="Projects" />
    <div class="mb-6 flex items-center justify-between">
        <h1 class="text-2xl font-semibold">Projects</h1>
        <button v-if="teams.length" class="btn btn-primary" @click="creating = true">+ Create project</button>
    </div>

    <div class="card overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="border-b border-slate-200 text-left text-xs text-slate-500 uppercase">
                <tr><th class="px-4 py-3">Name</th><th class="px-4">Key</th><th class="px-4">Team</th><th class="px-4">Lead</th><th class="px-4">Issues</th></tr>
            </thead>
            <tbody>
                <tr v-for="p in projects" :key="p.id" class="border-b border-slate-100 last:border-0 hover:bg-slate-50">
                    <td class="px-4 py-3"><Link :href="route('projects.board', p.id)" class="font-medium text-blue-600 hover:underline">{{ p.name }}</Link></td>
                    <td class="px-4">{{ p.key }}</td>
                    <td class="px-4"><Link :href="route('teams.show', p.team.id)" class="hover:underline">{{ p.team.name }}</Link></td>
                    <td class="px-4"><span class="flex items-center gap-2"><Avatar :user="p.lead" size="h-6 w-6 text-[10px]" />{{ p.lead?.name }}</span></td>
                    <td class="px-4">{{ p.issues_count }}</td>
                </tr>
            </tbody>
        </table>
        <p v-if="!projects.length" class="p-10 text-center text-sm text-slate-500">
            No projects yet. <template v-if="!teams.length">You need to be an owner or admin of a <Link :href="route('teams.index')" class="link">team</Link> to create one.</template>
        </p>
    </div>

    <Modal v-if="creating" title="Create project" @close="creating = false">
        <form class="space-y-4" @submit.prevent="form.post(route('projects.store'))">
            <div>
                <label class="label">Team</label>
                <select v-model="form.team_id" class="input" required>
                    <option v-for="t in teams" :key="t.id" :value="t.id">{{ t.name }}</option>
                </select>
            </div>
            <div>
                <label class="label">Project name</label>
                <input v-model="form.name" class="input" required autofocus @input="autoKey" />
                <p class="error">{{ form.errors.name }}</p>
            </div>
            <div>
                <label class="label">Key (used in issue IDs, e.g. KEY-1)</label>
                <input v-model="form.key" class="input uppercase" maxlength="10" required />
                <p class="error">{{ form.errors.key }}</p>
            </div>
            <div>
                <label class="label">Description</label>
                <textarea v-model="form.description" class="input" rows="3" />
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" class="btn btn-light" @click="creating = false">Cancel</button>
                <button class="btn btn-primary" :disabled="form.processing">Create</button>
            </div>
        </form>
    </Modal>
</template>
