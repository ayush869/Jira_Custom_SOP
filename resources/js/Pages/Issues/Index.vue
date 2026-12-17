<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import Avatar from '@/Components/Avatar.vue';
import Icon from '@/Components/Icon.vue';
import PageHeader from '@/Components/PageHeader.vue';
import Pagination from '@/Components/Pagination.vue';
import PriorityIcon from '@/Components/PriorityIcon.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import TypeIcon from '@/Components/TypeIcon.vue';
import { CATEGORY, TYPES, clean, confirmed, debounce, fmtDate, isOverdue, openIssue } from '@/utils';

const props = defineProps({ issues: Object, filters: Object, users: Array, saved: Array, project: Object, role: String, statuses: Array, sprints: Array });
const page = usePage();
const opts = { preserveState: true, preserveScroll: true };
const blank = { q: '', project_id: '', type: '', priority: '', category: '', assignee: '', label: '', watching: '', sort: '' };
const f = reactive({ ...blank, ...props.filters });
const url = computed(() => (props.project ? route('projects.issues', props.project.id) : route('issues.index')));
const params = computed(() => {
    const p = clean({ ...f });
    if (props.project) delete p.project_id;
    return p;
});
const active = computed(() => Object.entries(f).some(([k, v]) => v && k !== 'sort' && !(props.project && k === 'project_id')));

watch(f, debounce(() => router.get(url.value, params.value, { ...opts, replace: true })));
const reset = () => Object.assign(f, blank, props.project ? { project_id: String(props.project.id) } : {});
const crumbs = computed(() => (props.project ? [['Projects', route('projects.index')], [props.project.name, route('projects.board', props.project.id)]] : []));
const exportUrl = computed(() => route('issues.export', { ...params.value, ...(props.project ? { project_id: props.project.id } : {}) }));

const menu = ref(false);
const filterName = ref('');
const saveFilter = () => router.post(route('filters.store'), { name: filterName.value, project_id: props.project?.id ?? null, query: params.value }, {
    ...opts, onSuccess: () => { filterName.value = ''; menu.value = false; },
});
const applyFilter = (s) => { menu.value = false; Object.assign(f, blank, props.project ? { project_id: String(props.project.id) } : {}, s.query); };
const removeFilter = (s) => confirmed(`Delete the "${s.name}" filter?`).then((ok) => ok && router.delete(route('filters.destroy', s.id), opts));

const selected = ref([]);
watch(() => props.issues, () => (selected.value = []));
const allSelected = computed(() => props.issues.data.length > 0 && selected.value.length === props.issues.data.length);
const toggleAll = () => (selected.value = allSelected.value ? [] : props.issues.data.map((i) => i.id));
const bulk = (action, data = {}) => router.post(route('issues.bulk'), { ids: selected.value, action, data }, opts);
const bulkSet = (field, e) => {
    const v = e.target.value;
    e.target.value = '';
    if (v !== '') bulk('update', { [field]: v === 'null' ? null : v });
};
const bulkDelete = () => confirmed(`Move ${selected.value.length} issue(s) to trash?`).then((ok) => ok && bulk('delete'));
</script>

<template>
    <Head title="Issues" />
    <PageHeader :title="project ? 'Issues' : 'All issues'" :crumbs="crumbs">
        <template #actions>
            <div data-menu class="relative">
                <button class="btn btn-default" @click="menu = !menu"><Icon name="star" size="14" />Saved filters <Icon name="down" size="14" /></button>
                <Transition name="pop">
                    <div v-if="menu" class="menu right-0 w-72">
                        <div class="menu-title">Your filters</div>
                        <div v-for="s in saved" :key="s.id" class="group flex items-center">
                            <button class="menu-item min-w-0 flex-1 text-left" @click="applyFilter(s)"><span class="truncate">{{ s.name }}</span></button>
                            <button class="btn btn-subtle btn-icon btn-sm mr-2 opacity-0 group-hover:opacity-100" title="Delete" @click="removeFilter(s)"><Icon name="x" size="14" /></button>
                        </div>
                        <p v-if="!saved.length" class="px-4 py-2 text-sm text-muted">No saved filters yet.</p>
                        <form class="flex gap-2 border-t border-line px-3 pt-3 pb-1.5" @submit.prevent="filterName.trim() && saveFilter()">
                            <input v-model="filterName" class="input" placeholder="Name the current filter" maxlength="60" />
                            <button class="btn btn-primary" :disabled="!filterName.trim()">Save</button>
                        </form>
                    </div>
                </Transition>
            </div>
            <a :href="exportUrl" class="btn btn-default"><Icon name="download" size="14" />Export CSV</a>
        </template>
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
        <input v-model="f.label" class="input w-32" placeholder="Label" />
        <button class="btn" :class="f.watching ? 'bg-[#e9f2ff] text-brand' : 'btn-subtle'" @click="f.watching = f.watching ? '' : '1'"><Icon name="eye" size="14" />Watching</button>
        <button v-if="active" class="btn btn-subtle" @click="reset">Clear filters</button>
        <select v-model="f.sort" class="input ml-auto w-auto"><option value="">Sort: Updated</option><option value="created_at">Sort: Created</option><option value="due_date">Sort: Due date</option></select>
    </PageHeader>

    <Transition name="fade">
        <div v-if="selected.length" class="sticky top-0 z-10 mb-3 flex flex-wrap items-center gap-2 rounded bg-ink px-4 py-2 text-sm text-white shadow-overlay">
            <span class="mr-2 font-medium">{{ selected.length }} selected</span>
            <select class="input h-8 w-auto text-ink" @change="bulkSet('assignee_id', $event)">
                <option value="">Assign to…</option><option value="null">Unassigned</option>
                <option v-for="u in users" :key="u.id" :value="u.id">{{ u.name }}</option>
            </select>
            <select class="input h-8 w-auto text-ink capitalize" @change="bulkSet('priority', $event)">
                <option value="">Priority…</option><option v-for="p in page.props.enums.priorities" :key="p" :value="p">{{ p }}</option>
            </select>
            <template v-if="project">
                <select class="input h-8 w-auto text-ink" @change="bulkSet('status_id', $event)">
                    <option value="">Status…</option><option v-for="s in statuses" :key="s.id" :value="s.id">{{ s.name }}</option>
                </select>
                <select class="input h-8 w-auto text-ink" @change="bulkSet('sprint_id', $event)">
                    <option value="">Sprint…</option><option value="null">Backlog</option><option v-for="s in sprints" :key="s.id" :value="s.id">{{ s.name }}</option>
                </select>
            </template>
            <button class="btn btn-sm ml-auto bg-white/10 text-white hover:bg-white/20" @click="bulkDelete"><Icon name="trash" size="14" />Delete</button>
            <button class="btn btn-icon btn-sm text-white hover:bg-white/20" title="Clear selection" @click="selected = []"><Icon name="x" size="14" /></button>
        </div>
    </Transition>

    <div class="overflow-x-auto">
        <table class="table">
            <thead>
                <tr>
                    <th class="w-8"><input type="checkbox" class="size-4 accent-brand" :checked="allSelected" @change="toggleAll" /></th>
                    <th class="w-8">Type</th><th>Key</th><th>Summary</th><th>Assignee</th><th>Reporter</th><th>P</th><th>Status</th><th>Due</th><th>Updated</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="i in issues.data" :key="i.id" class="cursor-pointer" :class="{ 'bg-[#e9f2ff]': selected.includes(i.id) }" @click="openIssue(i.id)">
                    <td @click.stop><input v-model="selected" type="checkbox" :value="i.id" class="size-4 accent-brand" /></td>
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
