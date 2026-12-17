<script setup>
import { computed, reactive, watch } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import Avatar from '@/Components/Avatar.vue';
import Icon from '@/Components/Icon.vue';
import PageHeader from '@/Components/PageHeader.vue';
import Pagination from '@/Components/Pagination.vue';
import PriorityIcon from '@/Components/PriorityIcon.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import TypeIcon from '@/Components/TypeIcon.vue';
import { CATEGORY, TYPES, clean, debounce, fmtDate, isOverdue, openIssue } from '@/utils';

const props = defineProps({ issues: Object, filters: Object, users: Array, project: Object, role: String });
const page = usePage();
const blank = { q: '', project_id: '', type: '', priority: '', category: '', assignee: '', sort: '' };
const f = reactive({ ...blank, ...props.filters });
const url = computed(() => (props.project ? route('projects.issues', props.project.id) : route('issues.index')));
const active = computed(() => Object.entries(f).some(([k, v]) => v && k !== 'sort' && !(props.project && k === 'project_id')));

watch(f, debounce(() => {
    const params = clean({ ...f });
    if (props.project) delete params.project_id;
    router.get(url.value, params, { preserveState: true, preserveScroll: true, replace: true });
}));
const reset = () => Object.assign(f, blank, props.project ? { project_id: String(props.project.id) } : {});
const crumbs = computed(() => (props.project ? [['Projects', route('projects.index')], [props.project.name, route('projects.board', props.project.id)]] : []));
</script>

<template>
    <Head title="Issues" />
    <PageHeader :title="project ? 'Issues' : 'All issues'" :crumbs="crumbs">
        <div class="relative w-56">
            <Icon name="search" size="14" class="pointer-events-none absolute top-2.5 left-2.5 text-muted" />
            <input v-model="f.q" class="input pl-8" placeholder="Search issues" />
        </div>
        <select v-if="!project" v-model="f.project_id" class="input w-auto"><option value="">Project: All</option><option v-for="p in page.props.nav.projects" :key="p.id" :value="String(p.id)">{{ p.name }}</option></select>
        <select v-model="f.type" class="input w-auto"><option value="">Type: All</option><option v-for="(t, k) in TYPES" :key="k" :value="k">{{ t }}</option></select>
        <select v-model="f.category" class="input w-auto"><option value="">Status: All</option><option v-for="(c, k) in CATEGORY" :key="k" :value="k">{{ c.label }}</option></select>
        <select v-model="f.assignee" class="input w-auto">
            <option value="">Assignee: All</option><option value="me">Current user</option><option value="none">Unassigned</option>
            <option v-for="u in users" :key="u.id" :value="String(u.id)">{{ u.name }}</option>
        </select>
        <select v-model="f.priority" class="input w-auto capitalize"><option value="">Priority: All</option><option v-for="p in page.props.enums.priorities" :key="p" :value="p">{{ p }}</option></select>
        <button v-if="active" class="btn btn-subtle" @click="reset">Clear filters</button>
        <select v-model="f.sort" class="input ml-auto w-auto"><option value="">Sort: Updated</option><option value="created_at">Sort: Created</option><option value="due_date">Sort: Due date</option></select>
    </PageHeader>

    <div class="overflow-x-auto">
        <table class="table">
            <thead>
                <tr><th class="w-8">Type</th><th>Key</th><th>Summary</th><th>Assignee</th><th>Reporter</th><th>P</th><th>Status</th><th>Due</th><th>Updated</th></tr>
            </thead>
            <tbody>
                <tr v-for="i in issues.data" :key="i.id" class="cursor-pointer" @click="openIssue(i.id)">
                    <td><TypeIcon :type="i.type" /></td>
                    <td class="whitespace-nowrap text-brand">{{ i.key }}</td>
                    <td class="max-w-md"><span class="line-clamp-1">{{ i.title }}</span><span v-if="!project" class="text-xs text-muted">{{ i.project.name }}</span></td>
                    <td class="whitespace-nowrap"><span class="flex items-center gap-2"><Avatar :user="i.assignee" />{{ i.assignee?.name ?? 'Unassigned' }}</span></td>
                    <td class="whitespace-nowrap"><span class="flex items-center gap-2"><Avatar :user="i.reporter" />{{ i.reporter?.name }}</span></td>
                    <td><PriorityIcon :priority="i.priority" /></td>
                    <td><StatusBadge :status="i.status" /></td>
                    <td class="whitespace-nowrap" :class="isOverdue(i) ? 'font-semibold text-red-700' : 'text-subtle'">{{ fmtDate(i.due_date) }}</td>
                    <td class="whitespace-nowrap text-subtle">{{ fmtDate(i.updated_at) }}</td>
                </tr>
            </tbody>
        </table>
        <div v-if="!issues.data.length" class="empty">
            <p class="text-base font-medium text-ink">No issues were found</p>
            <p class="mt-1">Try adjusting your search or filters.</p>
        </div>
    </div>
    <Pagination :data="issues" />
</template>
