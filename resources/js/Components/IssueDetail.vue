<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import Avatar from './Avatar.vue';
import CloneIssueModal from './CloneIssueModal.vue';
import Icon from './Icon.vue';
import IssueRow from './IssueRow.vue';
import LinkIssueModal from './LinkIssueModal.vue';
import LogWorkModal from './LogWorkModal.vue';
import MentionInput from './MentionInput.vue';
import PriorityIcon from './PriorityIcon.vue';
import StatusBadge from './StatusBadge.vue';
import TypeIcon from './TypeIcon.vue';
import { CATEGORY, TYPES, ago, confirmed, firstError, fmtDate, fmtTime, isOverdue, md, notify, openIssue } from '@/utils';

const props = defineProps({ issue: Object, project: Object, role: String, statuses: Array, members: Array, sprints: Array, parents: Array, linkTypes: Object, modal: Boolean, canBack: Boolean });
const emit = defineEmits(['changed', 'close', 'back']);
const page = usePage();
const me = page.props.auth.user;
const isAdmin = computed(() => ['owner', 'admin'].includes(props.role));
const canDelete = computed(() => isAdmin.value || props.issue.reporter_id === me.id);

const visit = (method, url, data = {}, extra = {}) => router[method](url, data, {
    preserveScroll: true, preserveState: true, ...extra,
    onSuccess: () => { emit('changed'); extra.onSuccess?.(); },
    onError: (errors) => notify(firstError(errors) ?? 'Something went wrong.', true),
});
const save = (field, value) => visit('put', route('issues.update', props.issue.id), { [field]: value === '' ? null : value });

const dialog = ref(null);
const refresh = () => { dialog.value = null; emit('changed'); };

const title = ref('');
const desc = ref('');
const labels = ref('');
const editTitle = ref(false);
const editDesc = ref(false);
watch(() => props.issue, () => {
    title.value = props.issue.title;
    if (!editDesc.value) desc.value = props.issue.description ?? '';
    labels.value = (props.issue.labels ?? []).join(', ');
}, { immediate: true });

const saveTitle = () => {
    editTitle.value = false;
    if (title.value.trim() && title.value.trim() !== props.issue.title) save('title', title.value.trim());
    else title.value = props.issue.title;
};
const saveDesc = () => { if (desc.value !== (props.issue.description ?? '')) save('description', desc.value); editDesc.value = false; };
const cancelDesc = () => { editDesc.value = false; desc.value = props.issue.description ?? ''; };
const saveLabels = () => {
    const next = [...new Set(labels.value.split(',').map((l) => l.trim()).filter(Boolean))];
    if (next.join() !== (props.issue.labels ?? []).join()) save('labels', next);
};

const childInput = ref(null);
const child = ref('');
const addingChild = ref(false);
const startChild = async () => { addingChild.value = true; await nextTick(); childInput.value?.focus(); };
const addChild = () => child.value.trim() && visit('post', route('issues.store'), {
    project_id: props.project.id, title: child.value.trim(), type: props.issue.type === 'epic' ? 'task' : 'subtask',
    parent_id: props.issue.id, sprint_id: props.issue.type === 'epic' ? null : props.issue.sprint_id,
}, { onSuccess: () => { child.value = ''; childInput.value?.focus(); } });
const doneChildren = computed(() => props.issue.children.filter((c) => c.status.category === 'done').length);

const fileInput = ref(null);
const uploading = ref(0);
const dragging = ref(false);
async function upload(files) {
    for (const file of [...files]) {
        if (file.size > 10 * 1048576) { notify(`${file.name} is larger than 10 MB.`, true); continue; }
        uploading.value++;
        await new Promise((done) => visit('post', route('attachments.store', props.issue.id), { file }, { forceFormData: true, onFinish: done }));
        uploading.value--;
    }
}
const pickFiles = (e) => { upload(e.target.files); e.target.value = ''; };
const dropFiles = (e) => { dragging.value = false; if (e.dataTransfer?.files.length) upload(e.dataTransfer.files); };
const removeAttachment = (a) => confirmed(`Delete the attachment ${a.name}? This can't be undone.`, { title: 'Delete attachment', confirmText: 'Delete' })
    .then((ok) => ok && visit('delete', route('attachments.destroy', a.id)));
const size = (b) => (b > 1048576 ? `${(b / 1048576).toFixed(1)} MB` : `${Math.ceil(b / 1024)} KB`);

const tab = ref('comments');
const shown = ref(10);
const commenting = ref(false);
const comment = useForm({ body: '' });
const addComment = () => comment.body.trim() && comment.post(route('comments.store', props.issue.id), {
    preserveScroll: true, preserveState: true,
    onSuccess: () => { comment.reset(); commenting.value = false; emit('changed'); },
    onError: (errors) => notify(firstError(errors), true),
});
const editing = ref(null);
const editBody = ref('');
const updateComment = (c) => editBody.value.trim() && visit('put', route('comments.update', c.id), { body: editBody.value }, { onSuccess: () => (editing.value = null) });
const deleteComment = () => confirmed('Delete this comment? This can\'t be undone.', { title: 'Delete comment', confirmText: 'Delete' });
const removeComment = (c) => deleteComment().then((ok) => ok && visit('delete', route('comments.destroy', c.id)));
const list = computed(() => ({ comments: props.issue.comments, history: props.issue.activities, worklog: props.issue.worklogs }[tab.value]));

const watching = computed(() => props.issue.watchers.some((w) => w.id === me.id));
const toggleWatch = () => visit('post', route('issues.watch', props.issue.id), {}, { onSuccess: () => notify(watching.value ? 'You are no longer watching this issue.' : 'You are now watching this issue.') });

const more = ref(false);
const moreEl = ref(null);
const outside = (e) => more.value && !moreEl.value?.contains(e.target) && (more.value = false);
onMounted(() => document.addEventListener('mousedown', outside));
onUnmounted(() => document.removeEventListener('mousedown', outside));
const action = (name) => { more.value = false; dialog.value = name; };

const links = computed(() => Object.entries(props.issue.links ?? {}));
const linkCount = computed(() => links.value.reduce((n, [, rows]) => n + rows.length, 0));
const removeLink = (l) => confirmed(`Remove the link between ${props.issue.key} and ${l.issue.key}?`, { title: 'Remove link', confirmText: 'Remove' })
    .then((ok) => ok && visit('delete', route('links.destroy', l.id)));

const estimate = ref('');
watch(() => props.issue.original_estimate, (v) => (estimate.value = v ? fmtTime(v) : ''), { immediate: true });
const saveEstimate = () => estimate.value.trim() !== (props.issue.original_estimate ? fmtTime(props.issue.original_estimate) : '') && save('original_estimate', estimate.value.trim());
const remaining = computed(() => Math.max((props.issue.original_estimate ?? 0) - props.issue.time_spent, 0));
const timeScale = computed(() => Math.max(props.issue.original_estimate ?? 0, props.issue.time_spent, 1));
const removeWorklog = (w) => confirmed(`Delete ${fmtTime(w.minutes)} logged by ${w.user.name}?`, { title: 'Delete work log', confirmText: 'Delete' })
    .then((ok) => ok && visit('delete', route('worklogs.destroy', w.id)));

const destroy = () => confirmed(`${props.issue.key} will be moved to the trash. A project admin can restore it from Project settings.`, { title: `Delete ${props.issue.key}?`, confirmText: 'Delete' })
    .then((ok) => ok && router.delete(route('issues.destroy', props.issue.id), { onSuccess: () => emit('close') }));

const copied = ref(false);
async function copyLink() {
    more.value = false;
    const url = route('issues.show', props.issue.id);
    try {
        await navigator.clipboard.writeText(url);
    } catch {
        const t = Object.assign(document.createElement('textarea'), { value: url });
        document.body.append(t);
        t.select();
        document.execCommand('copy');
        t.remove();
    }
    copied.value = true;
    notify('Link copied to clipboard.');
    setTimeout(() => (copied.value = false), 1500);
}
const statusCls = computed(() => CATEGORY[props.issue.status.category]?.cls);
const historyText = { attached: 'added an attachment', commented: 'added a comment', linked: 'linked', unlinked: 'removed the link to', logged: 'logged', created: 'created the issue' };
</script>

<template>
    <div class="flex flex-col bg-white" :class="modal ? 'h-full min-h-0' : 'min-h-full'">
        <header class="flex shrink-0 items-center gap-2 px-6 text-sm text-muted" :class="modal ? 'h-14 border-b border-line' : 'pt-5 pb-2'">
            <button v-if="canBack" class="btn btn-subtle btn-icon -ml-2" title="Back to previous issue" @click="emit('back')"><Icon name="left" /></button>
            <nav class="flex min-w-0 items-center gap-2">
                <Link :href="route('projects.board', project.id)" class="truncate hover:underline">{{ project.name }}</Link>
                <template v-if="issue.parent">
                    <span>/</span>
                    <button class="flex shrink-0 items-center gap-1.5 hover:underline" @click="openIssue(issue.parent.id)"><TypeIcon :type="issue.parent.type" size="size-3.5" />{{ issue.parent.key }}</button>
                </template>
                <span>/</span>
                <span class="flex shrink-0 items-center gap-1.5 font-medium text-subtle"><TypeIcon :type="issue.type" size="size-3.5" />{{ issue.key }}</span>
            </nav>
            <div class="ml-auto flex shrink-0 items-center gap-0.5">
                <button class="btn btn-subtle" :class="{ 'text-brand': watching }" :title="watching ? 'Stop watching' : 'Start watching'" @click="toggleWatch">
                    <Icon name="eye" />{{ issue.watchers.length }}
                </button>
                <button class="btn btn-subtle btn-icon" :title="copied ? 'Copied' : 'Copy link'" @click="copyLink"><Icon :name="copied ? 'check' : 'copy'" /></button>
                <div ref="moreEl" class="relative">
                    <button class="btn btn-subtle btn-icon" :class="{ 'bg-ink/[0.06]': more }" title="More actions" @click="more = !more"><Icon name="more" /></button>
                    <Transition name="pop">
                        <div v-if="more" class="menu right-0 w-56">
                            <button class="menu-item" @click="more = false; toggleWatch()"><Icon name="eye" class="text-muted" />{{ watching ? 'Stop watching' : 'Watch issue' }}</button>
                            <button class="menu-item" @click="action('link')"><Icon name="link" class="text-muted" />Link issue</button>
                            <button class="menu-item" @click="action('log')"><Icon name="clock" class="text-muted" />Log work</button>
                            <button class="menu-item" @click="action('clone')"><Icon name="copy" class="text-muted" />Clone</button>
                            <button class="menu-item" @click="copyLink"><Icon name="external" class="text-muted" />Copy link</button>
                            <template v-if="canDelete">
                                <div class="my-1.5 border-t border-line" />
                                <button class="menu-item text-red-700" @click="more = false; destroy()"><Icon name="trash" />Delete</button>
                            </template>
                        </div>
                    </Transition>
                </div>
                <a v-if="modal" :href="route('issues.show', issue.id)" class="btn btn-subtle btn-icon" title="Open in full page"><Icon name="external" /></a>
                <button v-if="modal" class="btn btn-subtle btn-icon" title="Close (Esc)" @click="emit('close')"><Icon name="x" size="18" /></button>
            </div>
        </header>

        <div :class="modal ? 'min-h-0 flex-1 overflow-y-auto lg:grid lg:grid-cols-[minmax(0,1fr)_360px] lg:overflow-hidden' : 'grid flex-1 gap-8 pb-8 lg:grid-cols-[minmax(0,1fr)_360px]'">
            <main class="min-w-0 space-y-7 px-6" :class="modal ? 'py-5 lg:overflow-y-auto' : ''">
                <div>
                    <input v-if="editTitle" v-model="title" class="input h-11 text-2xl font-medium" maxlength="255" autofocus @blur="saveTitle" @keyup.enter="saveTitle" @keydown.esc.prevent="editTitle = false; title = issue.title" />
                    <h1 v-else class="-mx-1.5 cursor-text rounded-[3px] px-1.5 py-1 text-2xl font-medium break-words transition-colors hover:bg-hover" title="Click to edit" @click="editTitle = true">{{ issue.title }}</h1>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <button class="btn btn-default" :disabled="uploading > 0" @click="fileInput.click()"><Icon name="clip" size="14" />{{ uploading ? 'Uploading…' : 'Attach' }}</button>
                        <button v-if="issue.type !== 'subtask'" class="btn btn-default" @click="startChild"><Icon name="subtask" size="14" />{{ issue.type === 'epic' ? 'Add child issue' : 'Add subtask' }}</button>
                        <button class="btn btn-default" @click="dialog = 'link'"><Icon name="link" size="14" />Link issue</button>
                        <button class="btn btn-default" @click="dialog = 'log'"><Icon name="clock" size="14" />Log work</button>
                        <input ref="fileInput" type="file" multiple class="hidden" @change="pickFiles" />
                    </div>
                </div>

                <section>
                    <h3 class="mb-2 font-semibold">Description</h3>
                    <div v-if="editDesc">
                        <MentionInput autofocus v-model="desc" :members="members" :rows="8" @submit="saveDesc" />
                        <div class="mt-2 flex gap-2"><button class="btn btn-primary" @click="saveDesc">Save</button><button class="btn btn-subtle" @click="cancelDesc">Cancel</button></div>
                    </div>
                    <div v-else-if="issue.description" class="md -mx-1.5 min-h-10 cursor-text rounded-[3px] px-1.5 py-1 transition-colors hover:bg-hover" @click="!$event.target.closest('a') && (editDesc = true)" v-html="md(issue.description, members)" />
                    <div v-else class="-mx-1.5 min-h-10 cursor-text rounded-[3px] px-1.5 py-1 text-muted transition-colors hover:bg-hover" @click="editDesc = true">Add a description…</div>
                </section>

                <section v-if="issue.type !== 'subtask' && (issue.children.length || addingChild)">
                    <div class="mb-2 flex items-center justify-between">
                        <h3 class="font-semibold">{{ issue.type === 'epic' ? 'Child issues' : 'Subtasks' }} <span class="font-normal text-muted">{{ issue.children.length || '' }}</span></h3>
                        <button class="btn btn-subtle btn-icon btn-sm" title="Add" @click="startChild"><Icon name="plus" size="14" /></button>
                    </div>
                    <div v-if="issue.children.length" class="mb-2 flex items-center gap-3">
                        <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-[#dfe1e6]"><div class="h-full rounded-full bg-[#22a06b] transition-all duration-500" :style="{ width: `${(doneChildren / issue.children.length) * 100}%` }" /></div>
                        <span class="text-xs text-muted">{{ Math.round((doneChildren / issue.children.length) * 100) }}% done</span>
                    </div>
                    <div class="card overflow-hidden">
                        <IssueRow v-for="c in issue.children" :key="c.id" :issue="c" />
                        <form v-if="addingChild" class="flex items-center gap-2 border-t border-line p-1.5 first:border-t-0" @submit.prevent="addChild">
                            <input ref="childInput" v-model="child" class="input" maxlength="255" placeholder="What needs to be done?" @keydown.esc.prevent="addingChild = false" />
                            <button class="btn btn-primary" :disabled="!child.trim()">Create</button>
                            <button type="button" class="btn btn-subtle" @click="addingChild = false; child = ''">Cancel</button>
                        </form>
                    </div>
                </section>

                <section v-if="linkCount">
                    <div class="mb-2 flex items-center justify-between">
                        <h3 class="font-semibold">Linked issues <span class="font-normal text-muted">{{ linkCount }}</span></h3>
                        <button class="btn btn-subtle btn-icon btn-sm" title="Link issue" @click="dialog = 'link'"><Icon name="plus" size="14" /></button>
                    </div>
                    <div class="space-y-3">
                        <div v-for="[label, rows] in links" :key="label">
                            <div class="mb-1 text-xs font-semibold text-muted first-letter:uppercase">{{ label }}</div>
                            <div class="card divide-y divide-line overflow-hidden">
                                <div v-for="l in rows" :key="l.id" class="group flex h-10 cursor-pointer items-center gap-3 pr-1.5 pl-3 text-sm transition-colors hover:bg-hover" @click="openIssue(l.issue.id)">
                                    <TypeIcon :type="l.issue.type" />
                                    <span class="w-20 shrink-0 text-xs font-medium text-muted group-hover:text-brand" :class="{ 'line-through': l.issue.status?.category === 'done' }">{{ l.issue.key }}</span>
                                    <span class="min-w-0 flex-1 truncate">{{ l.issue.title }}</span>
                                    <PriorityIcon :priority="l.issue.priority" class="shrink-0" />
                                    <Avatar :user="l.issue.assignee" class="shrink-0" />
                                    <StatusBadge :status="l.issue.status" class="shrink-0" />
                                    <button class="btn btn-subtle btn-icon btn-sm shrink-0 text-muted opacity-60 group-hover:opacity-100 hover:text-red-700" :title="`Remove link to ${l.issue.key}`" @click.stop="removeLink(l)"><Icon name="x" size="14" /></button>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <section @dragover.prevent="dragging = true" @dragleave.self="dragging = false" @drop.prevent="dropFiles">
                    <div class="mb-2 flex items-center justify-between">
                        <h3 class="font-semibold">Attachments <span class="font-normal text-muted">{{ issue.attachments.length || '' }}</span></h3>
                        <button class="btn btn-subtle btn-icon btn-sm" title="Add attachment" @click="fileInput.click()"><Icon name="plus" size="14" /></button>
                    </div>
                    <div v-if="issue.attachments.length" class="grid gap-2 sm:grid-cols-2">
                        <div v-for="a in issue.attachments" :key="a.id" class="card group flex items-center gap-3 p-2.5 transition-colors hover:bg-hover">
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-[3px] bg-surface text-muted"><Icon name="clip" /></span>
                            <div class="min-w-0 flex-1">
                                <a :href="route('attachments.show', a.id)" class="block truncate text-sm font-medium hover:text-brand" :title="a.name">{{ a.name }}</a>
                                <div class="truncate text-xs text-muted">{{ size(a.size) }} · {{ a.user.name }} · {{ ago(a.created_at) }}</div>
                            </div>
                            <a :href="route('attachments.show', a.id)" class="btn btn-subtle btn-icon btn-sm shrink-0" title="Download"><Icon name="download" size="14" /></a>
                            <button v-if="a.user_id === me.id || isAdmin" class="btn btn-subtle btn-icon btn-sm shrink-0 hover:text-red-700" title="Delete attachment" @click="removeAttachment(a)"><Icon name="trash" size="14" /></button>
                        </div>
                    </div>
                    <button class="mt-2 flex w-full flex-col items-center justify-center gap-1 rounded-[3px] border-2 border-dashed px-4 py-4 text-sm text-muted transition-colors"
                        :class="dragging ? 'border-brand bg-[#e9f2ff] text-brand' : 'border-line hover:border-[#8590a2]'" @click="fileInput.click()">
                        <span v-if="uploading" class="flex items-center gap-2"><span class="size-3.5 animate-spin rounded-full border-2 border-line border-t-brand" />Uploading {{ uploading }} file(s)…</span>
                        <span v-else>Drop files here or <span class="link">browse</span> · max 10 MB each</span>
                    </button>
                </section>

                <section>
                    <h3 class="mb-3 font-semibold">Activity</h3>
                    <div class="mb-4 flex items-center gap-2 text-sm">
                        <span class="text-muted">Show:</span>
                        <button v-for="[t, label, n] in [['comments', 'Comments', issue.comments.length], ['history', 'History', issue.activities.length], ['worklog', 'Work log', issue.worklogs.length]]" :key="t"
                            class="btn btn-sm" :class="tab === t ? 'bg-[#e9f2ff] text-brand' : 'btn-default'" @click="tab = t; shown = 10">{{ label }}<span v-if="n" class="text-xs opacity-70">{{ n }}</span></button>
                    </div>

                    <template v-if="tab === 'comments'">
                        <div class="mb-5 flex gap-3">
                            <Avatar :user="me" size="size-8 text-xs" />
                            <div class="flex-1">
                                <MentionInput autofocus v-if="commenting" v-model="comment.body" :members="members" placeholder="Add a comment… use @ to mention" @submit="addComment" />
                                <input v-else class="input" placeholder="Add a comment…" @focus="commenting = true" />
                                <Transition name="fade">
                                    <div v-if="commenting" class="mt-2 flex gap-2">
                                        <button class="btn btn-primary" :disabled="!comment.body.trim() || comment.processing" @click="addComment">Save</button>
                                        <button class="btn btn-subtle" @click="commenting = false; comment.reset()">Cancel</button>
                                    </div>
                                </Transition>
                            </div>
                        </div>
                        <div v-for="c in list.slice(0, shown)" :key="c.id" class="mb-5 flex gap-3">
                            <Avatar :user="c.user" size="size-8 text-xs" />
                            <div class="min-w-0 flex-1">
                                <div class="text-sm"><span class="font-semibold">{{ c.user.name }}</span> <span class="ml-1 text-xs text-muted" :title="new Date(c.created_at).toLocaleString()">{{ ago(c.created_at) }}<template v-if="c.updated_at !== c.created_at"> · Edited</template></span></div>
                                <div v-if="editing === c.id" class="mt-1">
                                    <MentionInput autofocus v-model="editBody" :members="members" :rows="3" @submit="updateComment(c)" />
                                    <div class="mt-2 flex gap-2"><button class="btn btn-primary btn-sm" :disabled="!editBody.trim()" @click="updateComment(c)">Save</button><button class="btn btn-subtle btn-sm" @click="editing = null">Cancel</button></div>
                                </div>
                                <div v-else class="md mt-1 break-words" v-html="md(c.body, members)" />
                                <div v-if="editing !== c.id" class="mt-1 flex gap-3 text-xs font-medium text-muted">
                                    <button v-if="c.user_id === me.id" class="hover:underline" @click="editing = c.id; editBody = c.body">Edit</button>
                                    <button v-if="c.user_id === me.id || isAdmin" class="hover:underline" @click="removeComment(c)">Delete</button>
                                </div>
                            </div>
                        </div>
                        <p v-if="!issue.comments.length" class="text-sm text-muted">No comments yet.</p>
                    </template>

                    <template v-else-if="tab === 'worklog'">
                        <div v-for="w in list.slice(0, shown)" :key="w.id" class="group mb-4 flex gap-3 text-sm">
                            <Avatar :user="w.user" size="size-8 text-xs" />
                            <div class="min-w-0 flex-1">
                                <div><span class="font-semibold">{{ w.user.name }}</span> logged <b class="font-semibold">{{ fmtTime(w.minutes) }}</b> <span class="ml-1 text-xs text-muted">{{ fmtDate(w.started_on) }}</span></div>
                                <p v-if="w.note" class="mt-0.5 break-words text-subtle">{{ w.note }}</p>
                            </div>
                            <button v-if="w.user_id === me.id || isAdmin" class="btn btn-subtle btn-icon btn-sm opacity-60 group-hover:opacity-100 hover:text-red-700" title="Delete work log" @click="removeWorklog(w)"><Icon name="trash" size="14" /></button>
                        </div>
                        <div v-if="!issue.worklogs.length" class="text-sm text-muted">No work logged yet. <button class="link" @click="dialog = 'log'">Log work</button></div>
                    </template>

                    <ul v-else class="space-y-4">
                        <li v-for="a in list.slice(0, shown)" :key="a.id" class="flex gap-3 text-sm">
                            <Avatar :user="a.user" size="size-8 text-xs" />
                            <div class="min-w-0">
                                <div>
                                    <span class="font-semibold">{{ a.user?.name ?? 'System' }}</span>
                                    <template v-if="a.action === 'updated'"> changed the <b class="font-semibold">{{ a.field }}</b></template>
                                    <template v-else> {{ historyText[a.action] ?? a.action }} <b v-if="['linked', 'unlinked', 'logged'].includes(a.action) && a.new_value" class="font-semibold">{{ a.new_value }}</b></template>
                                    <span class="ml-1 text-xs text-muted" :title="new Date(a.created_at).toLocaleString()">{{ ago(a.created_at) }}</span>
                                </div>
                                <div v-if="a.action === 'updated' && (a.old_value || a.new_value)" class="mt-1 flex flex-wrap items-center gap-2 text-sm">
                                    <span class="break-all text-muted line-through">{{ a.old_value ?? 'None' }}</span><Icon name="right" size="14" class="text-muted" /><span class="break-all">{{ a.new_value ?? 'None' }}</span>
                                </div>
                            </div>
                        </li>
                    </ul>
                    <button v-if="list.length > shown" class="btn btn-default mt-2 w-full" @click="shown += 10">Show more ({{ list.length - shown }} remaining)</button>
                </section>
            </main>

            <aside class="space-y-4 px-6" :class="modal ? 'border-line py-5 lg:overflow-y-auto lg:border-l lg:bg-surface/60 lg:px-5' : 'lg:pl-0'">
                <div class="flex items-center gap-2">
                    <select :value="issue.status_id" class="btn h-9 cursor-pointer appearance-none pr-8 font-semibold uppercase outline-none" :class="statusCls"
                        style="background-image:url('data:image/svg+xml;utf8,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 24 24%22 fill=%22none%22 stroke=%22%23172b4d%22 stroke-width=%222%22><path d=%22m6 9 6 6 6-6%22/></svg>');background-repeat:no-repeat;background-position:right 8px center;background-size:14px"
                        title="Change status" @change="save('status_id', +$event.target.value)">
                        <option v-for="s in statuses" :key="s.id" :value="s.id">{{ s.name }}</option>
                    </select>
                    <button v-if="issue.assignee_id !== me.id" class="btn btn-default ml-auto" @click="save('assignee_id', me.id)">Assign to me</button>
                </div>

                <div class="card">
                    <div class="border-b border-line px-4 py-3 font-semibold">Details</div>
                    <dl class="grid grid-cols-[104px_minmax(0,1fr)] items-center gap-x-2 gap-y-1.5 p-4 text-sm">
                        <dt class="font-semibold text-muted">Assignee</dt>
                        <dd class="flex min-w-0 items-center gap-1"><Avatar :user="issue.assignee" class="shrink-0" />
                            <select :value="issue.assignee_id ?? ''" class="field truncate" @change="save('assignee_id', $event.target.value)">
                                <option value="">Unassigned</option>
                                <option v-for="m in members" :key="m.id" :value="m.id">{{ m.name }}</option>
                            </select>
                        </dd>
                        <dt class="font-semibold text-muted">Reporter</dt>
                        <dd class="flex min-w-0 items-center gap-2 px-1.5 py-1"><Avatar :user="issue.reporter" class="shrink-0" /><span class="truncate">{{ issue.reporter.name }}</span></dd>
                        <dt class="font-semibold text-muted">Type</dt>
                        <dd class="flex min-w-0 items-center gap-1"><TypeIcon :type="issue.type" class="shrink-0" />
                            <select :value="issue.type" class="field" @change="save('type', $event.target.value)">
                                <option v-for="t in page.props.enums.types" :key="t" :value="t">{{ TYPES[t] }}</option>
                            </select>
                        </dd>
                        <dt class="font-semibold text-muted">Priority</dt>
                        <dd class="flex min-w-0 items-center gap-1"><PriorityIcon :priority="issue.priority" class="shrink-0" />
                            <select :value="issue.priority" class="field capitalize" @change="save('priority', $event.target.value)">
                                <option v-for="p in page.props.enums.priorities" :key="p" :value="p">{{ p }}</option>
                            </select>
                        </dd>
                        <template v-if="issue.type !== 'epic'">
                            <dt class="font-semibold text-muted">{{ issue.type === 'subtask' ? 'Parent' : 'Epic' }}</dt>
                            <dd class="min-w-0">
                                <select :value="issue.parent_id ?? ''" class="field truncate" :title="issue.parent ? `${issue.parent.key} ${issue.parent.title}` : ''" @change="save('parent_id', $event.target.value)">
                                    <option value="">None</option>
                                    <option v-for="p in parents" :key="p.id" :value="p.id">{{ p.key }} {{ p.title }}</option>
                                </select>
                            </dd>
                            <dt class="font-semibold text-muted">Sprint</dt>
                            <dd class="min-w-0">
                                <select :value="issue.sprint_id ?? ''" class="field truncate" @change="save('sprint_id', $event.target.value)">
                                    <option value="">None (backlog)</option>
                                    <option v-if="issue.sprint?.status === 'completed'" :value="issue.sprint.id">{{ issue.sprint.name }} (completed)</option>
                                    <option v-for="s in sprints" :key="s.id" :value="s.id">{{ s.name }}</option>
                                </select>
                            </dd>
                        </template>
                        <dt class="font-semibold text-muted">Story points</dt>
                        <dd><input :value="issue.story_points" type="number" min="0" max="100" class="field" placeholder="None" @change="save('story_points', $event.target.value)" /></dd>
                        <dt class="font-semibold text-muted">Due date</dt>
                        <dd><input :value="issue.due_date?.slice(0, 10)" type="date" class="field" :class="{ 'text-red-700': isOverdue(issue) }" @change="save('due_date', $event.target.value)" /></dd>
                        <dt class="self-start pt-1.5 font-semibold text-muted">Labels</dt>
                        <dd class="min-w-0">
                            <input v-model="labels" class="field" placeholder="None" title="Separate labels with commas" @change="saveLabels" @keyup.enter="$event.target.blur()" />
                            <div v-if="issue.labels?.length" class="mt-1 flex flex-wrap gap-1 px-1.5">
                                <span v-for="l in issue.labels" :key="l" class="rounded-[3px] bg-[#dfe1e6] px-1.5 text-xs text-subtle">{{ l }}</span>
                            </div>
                        </dd>
                    </dl>
                </div>

                <div class="card">
                    <div class="flex items-center justify-between border-b border-line px-4 py-2.5">
                        <span class="font-semibold">Time tracking</span>
                        <button class="btn btn-subtle btn-sm" @click="dialog = 'log'"><Icon name="plus" size="14" />Log work</button>
                    </div>
                    <div class="space-y-3 p-4 text-sm">
                        <div class="flex h-1.5 overflow-hidden rounded-full bg-[#dfe1e6]">
                            <div class="h-full transition-all duration-500" :class="issue.original_estimate && issue.time_spent > issue.original_estimate ? 'bg-[#e2483d]' : 'bg-brand'" :style="{ width: `${(issue.time_spent / timeScale) * 100}%` }" />
                        </div>
                        <div class="flex justify-between text-xs text-muted">
                            <span>{{ fmtTime(issue.time_spent) }} logged</span>
                            <span v-if="issue.original_estimate">{{ issue.time_spent > issue.original_estimate ? `${fmtTime(issue.time_spent - issue.original_estimate)} over estimate` : `${fmtTime(remaining)} remaining` }}</span>
                        </div>
                        <label class="grid grid-cols-[104px_minmax(0,1fr)] items-center gap-2">
                            <span class="font-semibold text-muted">Estimate</span>
                            <input v-model="estimate" class="field" placeholder="e.g. 1d 4h" @change="saveEstimate" @keyup.enter="$event.target.blur()" />
                        </label>
                    </div>
                </div>

                <div v-if="issue.watchers.length" class="px-1 text-xs text-muted">
                    <span class="font-semibold">Watchers:</span> {{ issue.watchers.map((w) => w.name).join(', ') }}
                </div>
                <div class="space-y-1 px-1 text-xs text-muted">
                    <div>Created {{ fmtDate(issue.created_at) }}</div>
                    <div>Updated {{ ago(issue.updated_at) }}</div>
                </div>
            </aside>
        </div>

        <LinkIssueModal v-if="dialog === 'link'" :issue="issue" :link-types="linkTypes" @close="dialog = null" @linked="refresh" />
        <LogWorkModal v-if="dialog === 'log'" :issue="issue" @close="dialog = null" @saved="refresh" />
        <CloneIssueModal v-if="dialog === 'clone'" :issue="issue" @close="dialog = null" />
    </div>
</template>
