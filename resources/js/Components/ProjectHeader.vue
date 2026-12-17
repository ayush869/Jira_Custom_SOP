<script setup>
import { Link } from '@inertiajs/vue3';
import { openCreate } from '@/utils';

const props = defineProps({ project: Object, role: String, current: String });
const tabs = [
    ['board', 'Board', () => route('projects.board', props.project.id)],
    ['backlog', 'Backlog', () => route('projects.backlog', props.project.id)],
    ['issues', 'Issues', () => route('issues.index', { project_id: props.project.id })],
    ['settings', 'Settings', () => route('projects.settings', props.project.id)],
];
</script>

<template>
    <div class="mb-5">
        <div class="text-xs text-slate-500">
            <Link :href="route('projects.index')" class="hover:underline">Projects</Link> /
            <Link :href="route('teams.show', project.team.id)" class="hover:underline">{{ project.team.name }}</Link>
        </div>
        <div class="mt-1 flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-semibold">{{ project.name }} <span class="text-base font-normal text-slate-400">({{ project.key }})</span></h1>
            <div class="flex gap-2">
                <slot />
                <button class="btn btn-primary" @click="openCreate({ project_id: project.id })">+ Create issue</button>
            </div>
        </div>
        <nav class="mt-3 flex gap-1 border-b border-slate-200">
            <Link v-for="[key, label, href] in tabs" :key="key" :href="href()" class="-mb-px border-b-2 px-3 py-2 text-sm font-medium"
                :class="current === key ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-800'">{{ label }}</Link>
        </nav>
    </div>
</template>
