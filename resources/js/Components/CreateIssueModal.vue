<script setup>
import { ref, watch } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import Modal from './Modal.vue';
import TypeIcon from './TypeIcon.vue';
import { TYPES, ui } from '@/utils';

const page = usePage();
const meta = ref({ members: [], sprints: [], parents: [] });
const another = ref(false);
const form = useForm({
    project_id: page.props.project?.id ?? page.props.nav.projects[0]?.id ?? '', type: 'task', title: '', description: '', priority: 'medium',
    assignee_id: null, parent_id: null, sprint_id: null, story_points: null, due_date: null, labels: '',
    ...ui.defaults,
});

watch(() => form.project_id, async (id) => {
    meta.value = id ? (await axios.get(route('projects.meta', id))).data : { members: [], sprints: [], parents: [] };
}, { immediate: true });

const close = () => (ui.create = false);
const submit = () => form
    .transform((d) => ({ ...d, labels: d.labels ? d.labels.split(',').map((l) => l.trim()).filter(Boolean) : [] }))
    .post(route('issues.store'), {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => (another.value ? form.reset('title', 'description', 'story_points', 'labels') : close()),
    });
</script>

<template>
    <Modal title="Create issue" size="lg" @close="close">
        <p v-if="!page.props.nav.projects.length" class="empty">You need a project before creating issues. Create one from the Projects page.</p>
        <form v-else id="create-issue" class="space-y-4" @submit.prevent="submit">
            <p class="text-xs text-muted">Required fields are marked with an asterisk <span class="text-red-700">*</span></p>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="label">Project <span class="text-red-700">*</span></label>
                    <select v-model="form.project_id" class="input">
                        <option v-for="p in page.props.nav.projects" :key="p.id" :value="p.id">{{ p.name }} ({{ p.key }})</option>
                    </select>
                </div>
                <div>
                    <label class="label">Issue type <span class="text-red-700">*</span></label>
                    <div class="relative">
                        <TypeIcon :type="form.type" class="absolute top-2 left-2" />
                        <select v-model="form.type" class="input pl-8">
                            <option v-for="t in page.props.enums.types" :key="t" :value="t">{{ TYPES[t] }}</option>
                        </select>
                    </div>
                </div>
            </div>
            <hr class="border-line" />
            <div>
                <label class="label">Summary <span class="text-red-700">*</span></label>
                <input v-model="form.title" class="input" autofocus required />
                <p class="error">{{ form.errors.title }}</p>
            </div>
            <div>
                <label class="label">Description</label>
                <textarea v-model="form.description" rows="5" class="input" />
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="label">Assignee</label>
                    <select v-model="form.assignee_id" class="input">
                        <option :value="null">Automatic (unassigned)</option>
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
                    <label class="label">{{ form.type === 'subtask' ? 'Parent issue' : 'Epic link' }}</label>
                    <select v-model="form.parent_id" class="input">
                        <option :value="null">None</option>
                        <option v-for="p in meta.parents" :key="p.id" :value="p.id">{{ p.key }} {{ p.title }}</option>
                    </select>
                </div>
                <div>
                    <label class="label">Sprint</label>
                    <select v-model="form.sprint_id" class="input">
                        <option :value="null">None (backlog)</option>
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
            </div>
            <div>
                <label class="label">Labels</label>
                <input v-model="form.labels" class="input" placeholder="Comma separated, e.g. frontend, release" />
            </div>
        </form>
        <template #footer>
            <label class="mr-auto flex items-center gap-2 text-sm text-subtle"><input v-model="another" type="checkbox" class="accent-brand" /> Create another</label>
            <button class="btn btn-subtle" @click="close">Cancel</button>
            <button class="btn btn-primary" form="create-issue" :disabled="form.processing || !page.props.nav.projects.length">Create</button>
        </template>
    </Modal>
</template>
