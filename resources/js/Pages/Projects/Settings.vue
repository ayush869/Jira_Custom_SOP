<script setup>
import { computed } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import Icon from '@/Components/Icon.vue';
import Pagination from '@/Components/Pagination.vue';
import TypeIcon from '@/Components/TypeIcon.vue';
import PageHeader from '@/Components/PageHeader.vue';
import ProjectAvatar from '@/Components/ProjectAvatar.vue';
import { CATEGORY, ago, confirmed } from '@/utils';

const props = defineProps({ project: Object, role: String, statuses: Array, members: Array, trash: Object });
const isAdmin = computed(() => ['owner', 'admin'].includes(props.role));
const opts = { preserveScroll: true, preserveState: true };
const form = useForm({ name: props.project.name, description: props.project.description, lead_id: props.project.lead_id });
const status = useForm({ name: '', category: 'todo' });

const updateStatus = (s, changes) => router.put(route('statuses.update', s.id), { name: s.name, category: s.category, position: s.position, wip_limit: s.wip_limit, ...changes }, opts);
const move = (idx, dir) => {
    const a = props.statuses[idx], b = props.statuses[idx + dir];
    if (!b) return;
    updateStatus(a, { position: b.position });
    updateStatus(b, { position: a.position });
};
const removeStatus = (s) => confirmed(`Delete the "${s.name}" status? Its ${s.issues_count} issues move to another status.`).then((ok) => ok && router.delete(route('statuses.destroy', s.id), opts));
const restore = (i) => router.post(route('issues.restore', i.id), {}, opts);
const purge = (i) => confirmed(`Permanently delete ${i.key}? This can't be undone.`).then((ok) => ok && router.delete(route('issues.forceDestroy', i.id), opts));
const destroy = () => confirmed(`Delete ${props.project.name} with all its issues and sprints? This can't be undone.`).then((ok) => ok && router.delete(route('projects.destroy', props.project.id)));
</script>

<template>
    <Head :title="`${project.key} settings`" />
    <div class="max-w-3xl">
        <PageHeader title="Project settings" :crumbs="[['Projects', route('projects.index')], [project.name, route('projects.board', project.id)]]" />
        <p v-if="!isAdmin" class="mb-6 rounded-[3px] bg-[#fff7d6] px-4 py-3 text-sm">Only team owners and admins can change project settings.</p>

        <section class="mb-10">
            <h2 class="mb-4 text-lg font-medium">Details</h2>
            <div class="mb-6 flex items-center gap-4"><ProjectAvatar :project="project" size="size-16 text-xl" /><div class="text-sm text-muted">Team: <span class="text-ink">{{ project.team.name }}</span></div></div>
            <form class="space-y-4" @submit.prevent="form.put(route('projects.update', project.id), opts)">
                <div><label class="label">Name <span class="text-red-700">*</span></label><input v-model="form.name" class="input" :disabled="!isAdmin" /><p class="error">{{ form.errors.name }}</p></div>
                <div><label class="label">Key</label><input :value="project.key" class="input" disabled /><p class="mt-1 text-xs text-muted">The key is part of every issue ID and can't be changed.</p></div>
                <div><label class="label">Description</label><textarea v-model="form.description" class="input" rows="3" :disabled="!isAdmin" /></div>
                <div>
                    <label class="label">Project lead</label>
                    <select v-model="form.lead_id" class="input" :disabled="!isAdmin">
                        <option :value="null">None</option>
                        <option v-for="m in members" :key="m.id" :value="m.id">{{ m.name }}</option>
                    </select>
                </div>
                <button v-if="isAdmin" class="btn btn-primary" :disabled="form.processing || !form.isDirty">Save</button>
            </form>
        </section>

        <section class="mb-10">
            <h2 class="text-lg font-medium">Workflow</h2>
            <p class="mb-4 text-sm text-muted">Statuses become the columns of your board, in this order. The category decides whether an issue counts as done. A WIP limit highlights a column when it holds too many issues.</p>
            <div class="card overflow-hidden">
                <div v-for="(s, idx) in statuses" :key="s.id" class="flex items-center gap-2 border-b border-line px-3 py-2 last:border-0">
                    <span class="w-6 text-center text-xs text-muted">{{ idx + 1 }}</span>
                    <input :value="s.name" class="field flex-1 font-medium" :disabled="!isAdmin" @change="updateStatus(s, { name: $event.target.value })" />
                    <select :value="s.category" class="field w-36" :disabled="!isAdmin" @change="updateStatus(s, { category: $event.target.value })">
                        <option v-for="(c, k) in CATEGORY" :key="k" :value="k">{{ c.label }}</option>
                    </select>
                    <input :value="s.wip_limit" type="number" min="1" class="field w-24" placeholder="No limit" title="Work-in-progress limit" :disabled="!isAdmin" @change="updateStatus(s, { wip_limit: $event.target.value || null })" />
                    <span class="lozenge" :class="CATEGORY[s.category].cls">{{ s.issues_count }}</span>
                    <template v-if="isAdmin">
                        <button class="btn btn-subtle btn-icon btn-sm" :disabled="!idx" title="Move up" @click="move(idx, -1)"><Icon name="down" size="14" class="rotate-180" /></button>
                        <button class="btn btn-subtle btn-icon btn-sm" :disabled="idx === statuses.length - 1" title="Move down" @click="move(idx, 1)"><Icon name="down" size="14" /></button>
                        <button class="btn btn-subtle btn-icon btn-sm" title="Delete" @click="removeStatus(s)"><Icon name="trash" size="14" /></button>
                    </template>
                </div>
            </div>
            <form v-if="isAdmin" class="mt-3 flex gap-2" @submit.prevent="status.post(route('statuses.store', project.id), { ...opts, onSuccess: () => status.reset() })">
                <input v-model="status.name" class="input" placeholder="New status name" required />
                <select v-model="status.category" class="input w-40">
                    <option v-for="(c, k) in CATEGORY" :key="k" :value="k">{{ c.label }}</option>
                </select>
                <button class="btn btn-default">Add status</button>
            </form>
        </section>

        <section class="mb-10">
            <h2 class="text-lg font-medium">Trash</h2>
            <p class="mb-4 text-sm text-muted">Deleted issues stay here until an admin restores or permanently deletes them.</p>
            <div class="card overflow-hidden">
                <div v-for="i in trash.data" :key="i.id" class="flex items-center gap-3 border-b border-line px-3 py-2 text-sm last:border-0">
                    <TypeIcon :type="i.type" />
                    <span class="w-20 shrink-0 text-xs font-medium text-muted">{{ i.key }}</span>
                    <span class="min-w-0 flex-1 truncate">{{ i.title }}</span>
                    <span class="hidden text-xs text-muted sm:inline">Deleted {{ ago(i.deleted_at) }}</span>
                    <template v-if="isAdmin">
                        <button class="btn btn-default btn-sm" @click="restore(i)"><Icon name="restore" size="14" />Restore</button>
                        <button class="btn btn-subtle btn-icon btn-sm" title="Delete permanently" @click="purge(i)"><Icon name="trash" size="14" /></button>
                    </template>
                </div>
                <p v-if="!trash.data.length" class="empty">Trash is empty.</p>
            </div>
            <Pagination :data="trash" class="mt-3" />
        </section>

        <section v-if="isAdmin" class="border-t border-line pt-8">
            <h2 class="text-lg font-medium">Delete project</h2>
            <p class="my-2 text-sm text-muted">The project, along with its issues, sprints, comments and attachments, will be permanently deleted.</p>
            <button class="btn btn-danger" @click="destroy">Delete project</button>
        </section>
    </div>
</template>
