<script setup>
import { reactive, watch } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import Avatar from '@/Components/Avatar.vue';
import Pagination from '@/Components/Pagination.vue';
import PriorityIcon from '@/Components/PriorityIcon.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import TypeIcon from '@/Components/TypeIcon.vue';
import { CATEGORY, TYPES, fmtDate, isOverdue } from '@/utils';

const props = defineProps({ issues: Object, filters: Object, users: Array });
const page = usePage();
const f = reactive({ q: '', project_id: '', type: '', priority: '', category: '', assignee: '', sort: '', ...props.filters });
let timer;
watch(f, () => {
    clearTimeout(timer);
    timer = setTimeout(() => router.get(route('issues.index'), Object.fromEntries(Object.entries(f).filter(([, v]) => v)), { preserveState: true, replace: true }), 300);
});
const reset = () => Object.keys(f).forEach((k) => (f[k] = ''));
</script>

<template>
    <Head title="Issues" />
    <h1 class="mb-4 text-2xl font-semibold">Issues</h1>

    <div class="card mb-4 grid grid-cols-2 gap-2 p-3 md:grid-cols-4 xl:grid-cols-8">
        <input v-model="f.q" class="input col-span-2" placeholder="Search title or key" />
        <select v-model="f.project_id" class="input"><option value="">All projects</option><option v-for="p in page.props.nav.projects" :key="p.id" :value="String(p.id)">{{ p.name }}</option></select>
        <select v-model="f.type" class="input"><option value="">All types</option><option v-for="(t, k) in TYPES" :key="k" :value="k">{{ t.label }}</option></select>
        <select v-model="f.priority" class="input capitalize"><option value="">All priorities</option><option v-for="p in page.props.enums.priorities" :key="p" :value="p">{{ p }}</option></select>
        <select v-model="f.category" class="input"><option value="">Any status</option><option v-for="(c, k) in CATEGORY" :key="k" :value="k">{{ c.label }}</option></select>
        <select v-model="f.assignee" class="input">
            <option value="">Any assignee</option><option value="me">Me</option><option value="none">Unassigned</option>
            <option v-for="u in users" :key="u.id" :value="String(u.id)">{{ u.name }}</option>
        </select>
        <div class="flex gap-2">
            <select v-model="f.sort" class="input"><option value="">Updated</option><option value="created_at">Created</option><option value="due_date">Due date</option></select>
            <button class="btn btn-light" title="Clear filters" @click="reset">✕</button>
        </div>
    </div>

    <div class="card overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="border-b border-slate-200 text-left text-xs text-slate-500 uppercase">
                <tr><th class="px-3 py-3">Key</th><th class="px-3">Summary</th><th class="px-3">Status</th><th class="px-3">P</th><th class="px-3">Assignee</th><th class="px-3">Reporter</th><th class="px-3">Due</th><th class="px-3">Updated</th></tr>
            </thead>
            <tbody>
                <tr v-for="i in issues.data" :key="i.id" class="border-b border-slate-100 last:border-0 hover:bg-slate-50">
                    <td class="px-3 py-2.5 whitespace-nowrap"><span class="flex items-center gap-2"><TypeIcon :type="i.type" /><Link :href="route('issues.show', i.id)" class="link">{{ i.key }}</Link></span></td>
                    <td class="max-w-md truncate px-3"><Link :href="route('issues.show', i.id)" class="hover:text-blue-600">{{ i.title }}</Link></td>
                    <td class="px-3"><StatusBadge :status="i.status" /></td>
                    <td class="px-3"><PriorityIcon :priority="i.priority" /></td>
                    <td class="px-3 whitespace-nowrap"><span class="flex items-center gap-2"><Avatar :user="i.assignee" size="h-6 w-6 text-[10px]" />{{ i.assignee?.name ?? 'Unassigned' }}</span></td>
                    <td class="px-3 whitespace-nowrap">{{ i.reporter?.name }}</td>
                    <td class="px-3 whitespace-nowrap" :class="{ 'font-semibold text-red-600': isOverdue(i) }">{{ i.due_date ? fmtDate(i.due_date) : '' }}</td>
                    <td class="px-3 whitespace-nowrap text-slate-500">{{ fmtDate(i.updated_at) }}</td>
                </tr>
            </tbody>
        </table>
        <p v-if="!issues.data.length" class="p-10 text-center text-sm text-slate-500">No issues match these filters.</p>
    </div>
    <div class="mt-4 flex items-center justify-between text-sm text-slate-500">
        <span>{{ issues.total }} issues</span>
        <Pagination :links="issues.links" />
    </div>
</template>
