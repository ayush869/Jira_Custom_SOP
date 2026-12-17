<script setup>
import { ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import Avatar from '@/Components/Avatar.vue';
import CreateIssueModal from '@/Components/CreateIssueModal.vue';
import { openCreate, ui } from '@/utils';

const page = usePage();
const search = ref('');
const menu = ref(false);
const sidebar = ref(false);
const toast = ref(null);

watch(() => page.props.flash, (f) => {
    const msg = f?.error || f?.success;
    if (!msg) return;
    toast.value = { msg, error: !!f.error };
    setTimeout(() => (toast.value = null), 3500);
}, { immediate: true, deep: true });

router.on('navigate', () => (sidebar.value = menu.value = false));

const links = [
    ['dashboard', 'Dashboard', '▦'],
    ['issues.index', 'Issues', '☰'],
    ['projects.index', 'Projects', '◫'],
    ['teams.index', 'Teams', '👥', 'invites'],
    ['notifications.index', 'Notifications', '🔔', 'unread'],
];
const doSearch = () => router.get(route('issues.index'), { q: search.value });
</script>

<template>
    <div class="flex min-h-screen">
        <aside class="fixed inset-y-0 left-0 z-40 w-60 -translate-x-full overflow-y-auto bg-slate-900 text-slate-300 transition md:translate-x-0" :class="{ 'translate-x-0': sidebar }">
            <Link :href="route('dashboard')" class="flex items-center gap-2 px-5 py-4 text-lg font-bold text-white">
                <span class="rounded bg-blue-600 px-1.5">TF</span> {{ page.props.appName }}
            </Link>
            <nav class="space-y-0.5 px-3">
                <Link v-for="[name, label, icon, count] in links" :key="name" :href="route(name)"
                    class="flex items-center gap-3 rounded-md px-3 py-2 text-sm hover:bg-slate-800"
                    :class="{ 'bg-slate-800 text-white': route().current(name.replace('index', '*')) }">
                    <span class="w-4 text-center">{{ icon }}</span>{{ label }}
                    <span v-if="count && page.props.nav[count]" class="ml-auto rounded-full bg-red-500 px-1.5 text-xs text-white">{{ page.props.nav[count] }}</span>
                </Link>
            </nav>
            <div class="mt-6 px-6 text-xs font-semibold tracking-wider text-slate-500 uppercase">Your projects</div>
            <nav class="mt-2 space-y-0.5 px-3 pb-6">
                <Link v-for="p in page.props.nav.projects" :key="p.id" :href="route('projects.board', p.id)"
                    class="flex items-center gap-2 truncate rounded-md px-3 py-1.5 text-sm hover:bg-slate-800"
                    :class="{ 'bg-slate-800 text-white': route().params.project == p.id }">
                    <span class="rounded bg-slate-700 px-1 text-[10px]">{{ p.key }}</span>{{ p.name }}
                </Link>
                <p v-if="!page.props.nav.projects.length" class="px-3 text-xs text-slate-500">No projects yet.</p>
            </nav>
        </aside>
        <div v-if="sidebar" class="fixed inset-0 z-30 bg-black/40 md:hidden" @click="sidebar = false" />

        <div class="flex min-w-0 flex-1 flex-col md:pl-60">
            <header class="sticky top-0 z-20 flex items-center gap-3 border-b border-slate-200 bg-white px-4 py-2.5">
                <button class="text-xl md:hidden" @click="sidebar = true">☰</button>
                <form class="max-w-md flex-1" @submit.prevent="doSearch">
                    <input v-model="search" class="input" placeholder="Search issues by title or key (e.g. WEB-12)" />
                </form>
                <button class="btn btn-primary" @click="openCreate()">+ Create</button>
                <div class="relative ml-auto">
                    <button class="flex items-center gap-2" @click="menu = !menu">
                        <Avatar :user="page.props.auth.user" size="h-8 w-8 text-xs" />
                        <span class="hidden text-sm sm:inline">{{ page.props.auth.user.name }}</span>
                    </button>
                    <div v-if="menu" class="absolute right-0 mt-2 w-48 overflow-hidden rounded-md border border-slate-200 bg-white text-sm shadow-lg">
                        <div class="border-b border-slate-100 px-4 py-2 text-xs text-slate-500">{{ page.props.auth.user.email }}</div>
                        <Link :href="route('profile')" class="block px-4 py-2 hover:bg-slate-50">Profile</Link>
                        <Link :href="route('logout')" method="post" as="button" class="block w-full px-4 py-2 text-left hover:bg-slate-50">Log out</Link>
                    </div>
                </div>
            </header>
            <main class="flex-1 p-4 md:p-6"><slot /></main>
        </div>

        <CreateIssueModal v-if="ui.create" />
        <div v-if="toast" class="fixed right-4 bottom-4 z-50 rounded-md px-4 py-3 text-sm text-white shadow-lg" :class="toast.error ? 'bg-red-600' : 'bg-slate-800'">{{ toast.msg }}</div>
    </div>
</template>
