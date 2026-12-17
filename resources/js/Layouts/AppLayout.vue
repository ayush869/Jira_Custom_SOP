<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import Avatar from '@/Components/Avatar.vue';
import CreateIssueModal from '@/Components/CreateIssueModal.vue';
import Icon from '@/Components/Icon.vue';
import IssueModal from '@/Components/IssueModal.vue';
import Modal from '@/Components/Modal.vue';
import TypeIcon from '@/Components/TypeIcon.vue';
import ProjectAvatar from '@/Components/ProjectAvatar.vue';
import { ago, debounce, openCreate, openIssue, ui } from '@/utils';

const page = usePage();
const nav = computed(() => page.props.nav);
const project = computed(() => (page.props.project?.key ? page.props.project : null));
const menu = ref(null);
const sidebar = ref(false);
const search = ref('');
const feed = ref([]);
const toast = ref(null);

const toggle = (name) => (menu.value = menu.value === name ? null : name);
const is = (...names) => names.some((n) => route().current(n));
const searchInput = ref(null);
const results = ref([]);
const shortcuts = ref(false);
const typing = (e) => e.target.closest('input, textarea, select, [contenteditable]');
function onKey(e) {
    if (e.ctrlKey || e.metaKey || e.altKey || typing(e) || ui.create || ui.issueId) return;
    const actions = {
        c: () => openCreate(project.value ? { project_id: project.value.id } : {}),
        '/': () => searchInput.value?.focus(),
        '?': () => (shortcuts.value = true),
    };
    if (actions[e.key]) { e.preventDefault(); actions[e.key](); }
}
let poll;
onMounted(() => {
    document.addEventListener('mousedown', (e) => !e.target.closest('[data-menu]') && (menu.value = null));
    document.addEventListener('keydown', onKey);
    poll = setInterval(() => document.visibilityState === 'visible' && router.reload({ only: ['nav'], showProgress: false }), 60000);
});
onUnmounted(() => { document.removeEventListener('keydown', onKey); clearInterval(poll); });

const suggest = debounce(async (q) => {
    results.value = q.trim() ? (await axios.get(route('issues.search'), { params: { q } })).data : [];
    menu.value = results.value.length ? 'search' : (menu.value === 'search' ? null : menu.value);
}, 250);
watch(search, suggest);
const pick = (issue) => { menu.value = null; search.value = ''; openIssue(issue.id); };
router.on('navigate', () => { menu.value = null; sidebar.value = false; });

watch(menu, async (m) => {
    if (m === 'notifications') feed.value = (await axios.get(route('notifications.feed'))).data;
});
watch(() => page.props.flash, (f) => {
    if (f?.open) openIssue(f.open);
    const msg = f?.error || f?.success;
    if (!msg) return;
    toast.value = { msg, error: !!f.error, id: Date.now() };
    const id = toast.value.id;
    setTimeout(() => toast.value?.id === id && (toast.value = null), 4000);
}, { immediate: true, deep: true });

const doSearch = () => search.value.trim() && router.get(route('issues.index'), { q: search.value.trim() });
const readAll = () => router.post(route('notifications.readAll'), {}, { preserveScroll: true, preserveState: true, onSuccess: () => feed.value.forEach((n) => (n.read_at ??= true)) });
const projectLinks = computed(() => project.value ? [
    ['Board', 'board', route('projects.board', project.value.id), ['projects.board']],
    ['Backlog', 'backlog', route('projects.backlog', project.value.id), ['projects.backlog']],
    ['Issues', 'issues', route('projects.issues', project.value.id), ['projects.issues', 'issues.show']],
    ['Reports', 'chart', route('projects.reports', project.value.id), ['projects.reports']],
] : []);
</script>

<template>
    <div class="flex h-screen flex-col overflow-hidden">
        <header class="relative z-30 flex h-14 shrink-0 items-center gap-1 border-b border-line bg-white px-3 shadow-[0_1px_0_#091e4214]">
            <button v-if="project" class="btn btn-subtle btn-icon md:hidden" @click="sidebar = !sidebar"><Icon name="menu" /></button>
            <Link :href="route('dashboard')" class="mr-2 flex items-center gap-2 rounded-[3px] px-2 py-1 transition-colors hover:bg-ink/[0.06]">
                <span class="flex size-6 items-center justify-center rounded-[3px] bg-brand text-white"><Icon name="check" size="14" /></span>
                <span class="hidden text-[15px] font-semibold text-subtle sm:inline">{{ page.props.appName }}</span>
            </Link>

            <nav class="hidden items-center gap-0.5 md:flex">
                <Link :href="route('dashboard')" class="topnav relative" :class="{ 'topnav-active': is('dashboard') }">Your work</Link>
                <div data-menu class="relative">
                    <button class="topnav relative" :class="{ 'topnav-active': is('projects.*') }" @click="toggle('projects')">Projects <Icon name="down" size="14" /></button>
                    <Transition name="pop">
                        <div v-if="menu === 'projects'" class="menu left-0 w-72">
                            <div class="menu-title">Recent</div>
                            <Link v-for="p in nav.projects.slice(0, 6)" :key="p.id" :href="route('projects.board', p.id)" class="menu-item">
                                <ProjectAvatar :project="p" />
                                <span class="min-w-0 flex-1 truncate">{{ p.name }}</span>
                                <span class="text-xs text-muted">{{ p.key }}</span>
                            </Link>
                            <p v-if="!nav.projects.length" class="px-4 py-2 text-sm text-muted">No projects yet</p>
                            <div class="my-1.5 border-t border-line" />
                            <Link :href="route('projects.index')" class="menu-item">View all projects</Link>
                        </div>
                    </Transition>
                </div>
                <Link :href="route('teams.index')" class="topnav relative" :class="{ 'topnav-active': is('teams.*') }">
                    Teams <span v-if="nav.invites" class="rounded-full bg-brand px-1.5 text-[11px] text-white">{{ nav.invites }}</span>
                </Link>
                <Link :href="route('issues.index')" class="topnav relative" :class="{ 'topnav-active': is('issues.index') }">Issues</Link>
            </nav>
            <button class="btn btn-primary ml-2" @click="openCreate(project ? { project_id: project.id } : {})"><Icon name="plus" size="14" /><span class="hidden sm:inline">Create</span></button>

            <div class="ml-auto flex items-center gap-1">
                <form data-menu class="relative hidden sm:block" @submit.prevent="menu = null; doSearch()">
                    <Icon name="search" size="14" class="pointer-events-none absolute top-2.5 left-2.5 text-muted" />
                    <input ref="searchInput" v-model="search" class="input w-52 pl-8 transition-all duration-200 focus:w-72" placeholder="Search issues ( / )"
                        @focus="results.length && (menu = 'search')" @keyup.esc="menu = null; $event.target.blur()" />
                    <Transition name="pop">
                        <div v-if="menu === 'search'" class="menu right-0 w-96">
                            <div class="menu-title">Issues</div>
                            <button v-for="r in results" :key="r.id" type="button" class="menu-item w-full text-left" @click="pick(r)">
                                <TypeIcon :type="r.type" />
                                <span class="min-w-0 flex-1 truncate">{{ r.title }}</span>
                                <span class="text-xs text-muted">{{ r.key }}</span>
                            </button>
                            <div class="my-1.5 border-t border-line" />
                            <button class="menu-item w-full text-left text-subtle"><Icon name="search" class="text-muted" />View all results for “{{ search }}”</button>
                        </div>
                    </Transition>
                </form>
                <div data-menu class="relative">
                    <button class="btn btn-subtle btn-icon relative rounded-full" title="Notifications" @click="toggle('notifications')">
                        <Icon name="bell" size="18" />
                        <span v-if="nav.unread" class="absolute -top-0.5 -right-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-[#e2483d] px-1 text-[10px] font-bold text-white">{{ nav.unread > 9 ? '9+' : nav.unread }}</span>
                    </button>
                    <Transition name="pop">
                        <div v-if="menu === 'notifications'" class="menu right-0 w-96 py-0">
                            <div class="flex items-center justify-between border-b border-line px-4 py-3">
                                <span class="text-base font-medium">Notifications</span>
                                <button v-if="nav.unread" class="link text-xs" @click="readAll">Mark all as read</button>
                            </div>
                            <div class="max-h-96 overflow-y-auto">
                                <a v-for="n in feed" :key="n.id" :href="route('notifications.open', n.id)" class="flex gap-3 border-b border-line px-4 py-3 text-sm transition-colors last:border-0 hover:bg-hover">
                                    <span class="mt-1.5 size-2 shrink-0 rounded-full" :class="n.read_at ? 'bg-transparent' : 'bg-brand'" />
                                    <span class="flex-1"><span :class="{ 'font-medium': !n.read_at }">{{ n.title }}</span><span class="block text-xs text-muted">{{ ago(n.created_at) }}</span></span>
                                </a>
                                <p v-if="!feed.length" class="empty">You have no notifications.</p>
                            </div>
                            <Link :href="route('notifications.index')" class="block border-t border-line py-2.5 text-center text-sm text-subtle hover:bg-hover">View all notifications</Link>
                        </div>
                    </Transition>
                </div>
                <div data-menu class="relative">
                    <button class="rounded-full p-1 transition-colors hover:bg-ink/[0.06]" @click="toggle('user')"><Avatar :user="page.props.auth.user" size="size-7 text-[11px]" /></button>
                    <Transition name="pop">
                        <div v-if="menu === 'user'" class="menu right-0 w-64">
                            <div class="flex items-center gap-3 px-4 py-2">
                                <Avatar :user="page.props.auth.user" size="size-9 text-xs" />
                                <div class="min-w-0"><div class="truncate font-medium">{{ page.props.auth.user.name }}</div><div class="truncate text-xs text-muted">{{ page.props.auth.user.email }}</div></div>
                            </div>
                            <div class="my-1.5 border-t border-line" />
                            <Link :href="route('profile')" class="menu-item"><Icon name="user" class="text-muted" />Profile</Link>
                            <Link :href="route('notifications.index')" class="menu-item"><Icon name="bell" class="text-muted" />Notifications</Link>
                            <Link :href="route('issues.index', { watching: 1 })" class="menu-item"><Icon name="eye" class="text-muted" />Watched issues</Link>
                            <button class="menu-item w-full text-left" @click="menu = null; shortcuts = true"><Icon name="keyboard" class="text-muted" />Keyboard shortcuts</button>
                            <div class="my-1.5 border-t border-line" />
                            <Link :href="route('logout')" method="post" as="button" class="menu-item"><Icon name="logout" class="text-muted" />Log out</Link>
                        </div>
                    </Transition>
                </div>
            </div>
        </header>

        <div class="relative flex min-h-0 flex-1">
            <aside v-if="project" class="absolute inset-y-0 left-0 z-20 flex w-64 shrink-0 -translate-x-full flex-col border-r border-line bg-surface transition-transform duration-200 md:static md:translate-x-0"
                :class="{ 'translate-x-0 shadow-overlay': sidebar }">
                <div class="flex items-center gap-3 px-4 pt-5 pb-4">
                    <ProjectAvatar :project="project" size="size-9 text-xs" />
                    <div class="min-w-0">
                        <div class="truncate font-semibold">{{ project.name }}</div>
                        <div class="text-xs text-muted">Software project</div>
                    </div>
                </div>
                <div class="px-4 pt-2 pb-1 text-[11px] font-semibold tracking-wide text-muted uppercase">Planning</div>
                <nav class="space-y-0.5 px-2">
                    <Link v-for="[label, icon, href, names] in projectLinks" :key="icon" :href="href" class="nav-item" :class="{ 'nav-item-active': is(...names) }">
                        <Icon :name="icon" />{{ label }}
                    </Link>
                </nav>
                <div class="mt-auto border-t border-line p-2">
                    <Link :href="route('projects.settings', project.id)" class="nav-item" :class="{ 'nav-item-active': is('projects.settings') }"><Icon name="settings" />Project settings</Link>
                </div>
            </aside>
            <div v-if="sidebar" class="absolute inset-0 z-10 bg-black/20 md:hidden" @click="sidebar = false" />

            <main scroll-region class="min-w-0 flex-1 overflow-y-auto">
                <Transition name="page" mode="out-in" appear>
                    <div :key="page.component" class="px-5 py-6 md:px-10" :class="project ? '' : 'mx-auto max-w-6xl'"><slot /></div>
                </Transition>
            </main>
        </div>

        <Modal v-if="shortcuts" title="Keyboard shortcuts" size="sm" @close="shortcuts = false">
            <dl class="grid grid-cols-[1fr_auto] gap-y-3 text-sm">
                <template v-for="[k, label] in [['c', 'Create issue'], ['/', 'Search issues'], ['?', 'Show shortcuts'], ['Esc', 'Close dialog or issue']]" :key="k">
                    <dt>{{ label }}</dt><dd><kbd class="rounded-[3px] border border-line bg-surface px-2 py-0.5 font-mono text-xs shadow-[0_1px_0_#dfe1e6]">{{ k }}</kbd></dd>
                </template>
            </dl>
        </Modal>
        <CreateIssueModal v-if="ui.create" />
        <IssueModal v-if="ui.issueId" :key="ui.issueId" />
        <Transition name="slide">
            <div v-if="toast" :key="toast.id" class="fixed bottom-6 left-6 z-[60] flex max-w-sm items-center gap-3 rounded bg-white px-4 py-3 text-sm shadow-overlay">
                <span class="flex size-5 items-center justify-center rounded-full text-white" :class="toast.error ? 'bg-[#e2483d]' : 'bg-[#22a06b]'"><Icon :name="toast.error ? 'x' : 'check'" size="12" /></span>
                <span class="flex-1">{{ toast.msg }}</span>
                <button class="text-muted hover:text-ink" @click="toast = null"><Icon name="x" size="14" /></button>
            </div>
        </Transition>
    </div>
</template>
