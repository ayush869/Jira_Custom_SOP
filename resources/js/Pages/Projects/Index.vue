<script setup>
import { ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import Avatar from '@/Components/Avatar.vue';
import Icon from '@/Components/Icon.vue';
import Modal from '@/Components/Modal.vue';
import PageHeader from '@/Components/PageHeader.vue';
import Pagination from '@/Components/Pagination.vue';
import ProjectAvatar from '@/Components/ProjectAvatar.vue';
import { clean, debounce } from '@/utils';

const props = defineProps({ projects: Object, teams: Array, filters: Object });
const teamParam = Number(new URLSearchParams(location.search).get('team')) || null;
const creating = ref(!!teamParam && props.teams.length > 0);
const form = useForm({ team_id: teamParam ?? props.teams[0]?.id ?? '', name: '', key: '', description: '' });
const keyTouched = ref(false);
const q = ref(props.filters.q ?? '');

watch(q, debounce((v) => router.get(route('projects.index'), clean({ q: v }), { preserveState: true, replace: true })));
watch(() => form.name, (name) => {
    if (keyTouched.value) return;
    const words = name.replace(/[^a-zA-Z ]/g, '').trim().split(/\s+/).filter(Boolean);
    form.key = (words.length > 1 ? words.map((w) => w[0]).join('') : (words[0] ?? '').slice(0, 4)).slice(0, 5).toUpperCase();
});
</script>

<template>
    <Head title="Projects" />
    <PageHeader title="Projects">
        <template #actions>
            <button v-if="teams.length" class="btn btn-primary" @click="creating = true">Create project</button>
        </template>
        <div class="relative w-64">
            <Icon name="search" size="14" class="pointer-events-none absolute top-2.5 left-2.5 text-muted" />
            <input v-model="q" class="input pl-8" placeholder="Search projects" />
        </div>
    </PageHeader>

    <div class="overflow-x-auto">
        <table class="table">
            <thead><tr><th>Name</th><th>Key</th><th>Team</th><th>Lead</th><th class="text-right">Issues</th><th /></tr></thead>
            <tbody>
                <tr v-for="p in projects.data" :key="p.id">
                    <td><Link :href="route('projects.board', p.id)" class="flex items-center gap-3 font-medium text-brand hover:underline"><ProjectAvatar :project="p" />{{ p.name }}</Link></td>
                    <td class="text-subtle">{{ p.key }}</td>
                    <td><Link :href="route('teams.show', p.team.id)" class="text-subtle hover:underline">{{ p.team.name }}</Link></td>
                    <td><span class="flex items-center gap-2"><Avatar :user="p.lead" />{{ p.lead?.name ?? 'None' }}</span></td>
                    <td class="text-right text-subtle">{{ p.issues_count }}</td>
                    <td class="w-10 text-right"><Link :href="route('projects.settings', p.id)" class="btn btn-subtle btn-icon btn-sm" title="Settings"><Icon name="more" /></Link></td>
                </tr>
            </tbody>
        </table>
        <div v-if="!projects.data.length" class="empty">
            <template v-if="q">No projects match “{{ q }}”.</template>
            <template v-else-if="teams.length">No projects yet. Create your first project to start tracking work.</template>
            <template v-else>You need to be an owner or admin of a <Link :href="route('teams.index')" class="link">team</Link> to create projects.</template>
        </div>
    </div>
    <Pagination :data="projects" />

    <Modal v-if="creating" title="Create project" @close="creating = false">
        <form id="project-form" class="space-y-4" @submit.prevent="form.post(route('projects.store'))">
            <p class="text-sm text-muted">Explore what's possible when you collaborate with your team. Edit project details anytime in project settings.</p>
            <div>
                <label class="label">Name <span class="text-red-700">*</span></label>
                <input v-model="form.name" class="input" placeholder="Try a team name, project goal, milestone…" required autofocus />
                <p class="error">{{ form.errors.name }}</p>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="label">Key <span class="text-red-700">*</span></label>
                    <input v-model="form.key" class="input uppercase" maxlength="10" required @input="keyTouched = true" />
                    <p class="error">{{ form.errors.key }}</p>
                </div>
                <div>
                    <label class="label">Team <span class="text-red-700">*</span></label>
                    <select v-model="form.team_id" class="input" required>
                        <option v-for="t in teams" :key="t.id" :value="t.id">{{ t.name }}</option>
                    </select>
                </div>
            </div>
            <div><label class="label">Description</label><textarea v-model="form.description" class="input" rows="3" /></div>
        </form>
        <template #footer>
            <button class="btn btn-subtle" @click="creating = false">Cancel</button>
            <button class="btn btn-primary" form="project-form" :disabled="form.processing">Create project</button>
        </template>
    </Modal>
</template>
