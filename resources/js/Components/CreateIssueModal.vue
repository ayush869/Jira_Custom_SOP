<script setup>
import { ref, watch } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import Modal from './Modal.vue';
import { TYPES, ui } from '@/utils';

const page = usePage();
const meta = ref({ members: [], sprints: [], parents: [] });
const form = useForm({
    project_id: page.props.nav.projects[0]?.id ?? '', type: 'task', title: '', description: '', priority: 'medium',
    assignee_id: null, parent_id: null, sprint_id: null, story_points: null, due_date: null, labels: '',
    ...ui.defaults,
});

watch(() => form.project_id, async (id) => {
    meta.value = id ? (await axios.get(route('projects.meta', id))).data : { members: [], sprints: [], parents: [] };
}, { immediate: true });

const close = () => (ui.create = false);
const submit = () => form
    .transform((d) => ({ ...d, labels: d.labels ? d.labels.split(',').map((l) => l.trim()).filter(Boolean) : [] }))
    .post(route('issues.store'), { preserveScroll: true, onSuccess: close });
</script>

<template>
    <Modal title="Create issue" wide @close="close">
        <p v-if="!page.props.nav.projects.length" class="text-sm text-slate-500">Create or join a project first.</p>
        <form v-else class="grid grid-cols-2 gap-4" @submit.prevent="submit">
            <div>
                <label class="label">Project</label>
                <select v-model="form.project_id" class="input">
                    <option v-for="p in page.props.nav.projects" :key="p.id" :value="p.id">{{ p.name }} ({{ p.key }})</option>
                </select>
            </div>
            <div>
                <label class="label">Type</label>
                <select v-model="form.type" class="input">
                    <option v-for="t in page.props.enums.types" :key="t" :value="t">{{ TYPES[t].label }}</option>
                </select>
            </div>
            <div class="col-span-2">
                <label class="label">Summary *</label>
                <input v-model="form.title" class="input" autofocus required />
                <p class="error">{{ form.errors.title }}</p>
            </div>
            <div class="col-span-2">
                <label class="label">Description</label>
                <textarea v-model="form.description" rows="4" class="input" />
            </div>
            <div>
                <label class="label">Assignee</label>
                <select v-model="form.assignee_id" class="input">
                    <option :value="null">Unassigned</option>
                    <option v-for="m in meta.members" :key="m.id" :value="m.id">{{ m.name }}</option>
                </select>
            </div>
            <div>
                <label class="label">Priority</label>
                <select v-model="form.priority" class="input capitalize">
                    <option v-for="p in page.props.enums.priorities" :key="p" :value="p">{{ p }}</option>
                </select>
            </div>
            <div>
                <label class="label">{{ form.type === 'subtask' ? 'Parent issue' : 'Epic / parent' }}</label>
                <select v-model="form.parent_id" class="input">
                    <option :value="null">None</option>
                    <option v-for="p in meta.parents" :key="p.id" :value="p.id">{{ p.key }} {{ p.title }}</option>
                </select>
            </div>
            <div>
                <label class="label">Sprint</label>
                <select v-model="form.sprint_id" class="input">
                    <option :value="null">Backlog</option>
                    <option v-for="s in meta.sprints" :key="s.id" :value="s.id">{{ s.name }}</option>
                </select>
            </div>
            <div>
                <label class="label">Story points</label>
                <input v-model="form.story_points" type="number" min="0" class="input" />
            </div>
            <div>
                <label class="label">Due date</label>
                <input v-model="form.due_date" type="date" class="input" />
            </div>
            <div class="col-span-2">
                <label class="label">Labels (comma separated)</label>
                <input v-model="form.labels" class="input" placeholder="frontend, urgent" />
            </div>
            <div class="col-span-2 flex justify-end gap-2">
                <button type="button" class="btn btn-light" @click="close">Cancel</button>
                <button class="btn btn-primary" :disabled="form.processing">Create</button>
            </div>
        </form>
    </Modal>
</template>
