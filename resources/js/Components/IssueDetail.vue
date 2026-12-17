<script setup>
import { computed, nextTick, ref, watch } from 'vue';
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import Avatar from './Avatar.vue';
import Icon from './Icon.vue';
import IssueRow from './IssueRow.vue';
import MentionInput from './MentionInput.vue';
import PriorityIcon from './PriorityIcon.vue';
import TypeIcon from './TypeIcon.vue';
import axios from 'axios';
import { CATEGORY, TYPES, ago, confirmed, debounce, fmtDate, fmtTime, isOverdue, md, openIssue } from '@/utils';

const props = defineProps({ issue: Object, project: Object, role: String, statuses: Array, members: Array, sprints: Array, parents: Array, linkTypes: Object, modal: Boolean });
const emit = defineEmits(['changed', 'close']);
const page = usePage();
const me = page.props.auth.user;
const canDelete = computed(() => ['owner', 'admin'].includes(props.role) || props.issue.reporter_id === me.id);

const visit = (method, url, data = {}, extra = {}) => router[method](url, data, {
    preserveScroll: true, preserveState: true, ...extra,
    onSuccess: () => { emit('changed'); extra.onSuccess?.(); },
});
const save = (field, value) => visit('put', route('issues.update', props.issue.id), { [field]: value === '' ? null : value });

const title = ref('');
const desc = ref('');
const labels = ref('');
const editTitle = ref(false);
const editDesc = ref(false);
const sync = () => {
    title.value = props.issue.title;
    desc.value = props.issue.description ?? '';
    labels.value = (props.issue.labels ?? []).join(', ');
};
watch(() => props.issue, sync, { immediate: true });

const saveTitle = () => {
    editTitle.value = false;
    if (title.value.trim() && title.value !== props.issue.title) save('title', title.value.trim());
    else title.value = props.issue.title;
};
const saveDesc = () => { save('description', desc.value); editDesc.value = false; };
const saveLabels = () => save('labels', labels.value.split(',').map((l) => l.trim()).filter(Boolean));

const childInput = ref(null);
const child = ref('');
const addingChild = ref(false);
const startChild = async () => { addingChild.value = true; await nextTick(); childInput.value?.focus(); };
const addChild = () => child.value.trim() && visit('post', route('issues.store'), {
    project_id: props.project.id, title: child.value, type: props.issue.type === 'epic' ? 'task' : 'subtask',
    parent_id: props.issue.id, sprint_id: props.issue.type === 'epic' ? null : props.issue.sprint_id,
}, { onSuccess: () => (child.value = '') });
const doneChildren = computed(() => props.issue.children.filter((c) => c.status.category === 'done').length);

const fileInput = ref(null);
const upload = (e) => {
    const file = e.target.files[0];
    if (file) visit('post', route('attachments.store', props.issue.id), { file }, { forceFormData: true });
    e.target.value = '';
};
const removeAttachment = (a) => confirmed(`Delete ${a.name}?`) && visit('delete', route('attachments.destroy', a.id));
const size = (b) => (b > 1048576 ? `${(b / 1048576).toFixed(1)} MB` : `${Math.ceil(b / 1024)} KB`);

const tab = ref('comments');
const shown = ref(10);
const commenting = ref(false);
const comment = useForm({ body: '' });
const addComment = () => comment.post(route('comments.store', props.issue.id), {
    preserveScroll: true, preserveState: true,
    onSuccess: () => { comment.reset(); commenting.value = false; emit('changed'); },
});
const editing = ref(null);
const editBody = ref('');
const updateComment = (c) => visit('put', route('comments.update', c.id), { body: editBody.value }, { onSuccess: () => (editing.value = null) });
const deleteComment = (c) => confirmed('Delete this comment?') && visit('delete', route('comments.destroy', c.id));
const list = computed(() => ({ comments: props.issue.comments, history: props.issue.activities, worklog: props.issue.worklogs }[tab.value]));

const watching = computed(() => props.issue.watchers.some((w) => w.id === me.id));
const more = ref(false);
const cloneIssue = () => { more.value = false; visit('post', route('issues.clone', props.issue.id)); };

const linkTypeOptions = computed(() => Object.entries(props.linkTypes ?? {}).flatMap(([type, [out, inn]]) =>
    out === inn ? [{ value: `${type}:0`, label: out }] : [{ value: `${type}:0`, label: out }, { value: `${type}:1`, label: inn }]));
const linking = ref(false);
const link = ref({ kind: 'blocks:0', q: '', target: null });
const linkResults = ref([]);
const findLinks = debounce(async (q) => {
    linkResults.value = (await axios.get(route('issues.search'), { params: { q, exclude: props.issue.id } })).data;
}, 250);
watch(() => link.value.q, (q) => { link.value.target = null; findLinks(q); });
const startLink = () => { linking.value = true; findLinks(''); };
const addLink = () => {
    const [type, inward] = link.value.kind.split(':');
    visit('post', route('links.store', props.issue.id), { type, inward: inward === '1', target_id: link.value.target.id }, {
        onSuccess: () => { linking.value = false; link.value = { kind: link.value.kind, q: '', target: null }; },
    });
};
const removeLink = (l) => visit('delete', route('links.destroy', l.id));
const linkCount = computed(() => Object.values(props.issue.links ?? {}).flat().length);

const estimate = ref('');
watch(() => props.issue.original_estimate, (v) => (estimate.value = v ? fmtTime(v) : ''), { immediate: true });
const remaining = computed(() => Math.max((props.issue.original_estimate ?? 0) - props.issue.time_spent, 0));
const timeScale = computed(() => Math.max(props.issue.original_estimate ?? 0, props.issue.time_spent, 1));
const today = new Date().toISOString().slice(0, 10);
const logging = ref(false);
const log = useForm({ time: '', started_on: today, note: '' });
const logWork = () => log.post(route('worklogs.store', props.issue.id), {
    preserveScroll: true, preserveState: true,
    onSuccess: () => { log.reset('time', 'note'); logging.value = false; emit('changed'); },
});
const removeWorklog = (w) => confirmed('Delete this work log?') && visit('delete', route('worklogs.destroy', w.id));

const destroy = () => confirmed(`Delete ${props.issue.key}? This can't be undone.`) &&
    router.delete(route('issues.destroy', props.issue.id), { onSuccess: () => emit('close') });
const copied = ref(false);
const copyLink = async () => {
    await navigator.clipboard?.writeText(route('issues.show', props.issue.id));
    copied.value = true;
    setTimeout(() => (copied.value = false), 1500);
};
const statusCls = computed(() => CATEGORY[props.issue.status.category]?.cls);
</script>

<template>
    <div>
        <div class="flex items-center gap-2 px-6 pt-4 pb-2 text-sm text-muted">
            <Link :href="route('projects.board', project.id)" class="hover:underline">{{ project.name }}</Link>
            <template v-if="issue.parent">
                <span>/</span>
                <button class="flex items-center gap-1.5 hover:underline" @click="openIssue(issue.parent.id)"><TypeIcon :type="issue.parent.type" size="size-3.5" />{{ issue.parent.key }}</button>
            </template>
            <span>/</span>
            <span class="flex items-center gap-1.5"><TypeIcon :type="issue.type" size="size-3.5" />{{ issue.key }}</span>
            <div class="ml-auto flex items-center gap-1">
                <button class="btn btn-subtle" :class="{ 'text-brand': watching }" :title="watching ? 'Stop watching' : 'Start watching'" @click="visit('post', route('issues.watch', issue.id))">
                    <Icon name="eye" />{{ issue.watchers.length }}
                </button>
                <button class="btn btn-subtle btn-icon" :title="copied ? 'Copied' : 'Copy link'" @click="copyLink"><Icon :name="copied ? 'check' : 'copy'" /></button>
                <div class="relative">
                    <button class="btn btn-subtle btn-icon" title="More actions" @click="more = !more"><Icon name="more" /></button>
                    <Transition name="pop">
                        <div v-if="more" class="menu right-0 w-48" @mouseleave="more = false">
                            <button class="menu-item w-full text-left" @click="cloneIssue"><Icon name="copy" class="text-muted" />Clone</button>
                            <button class="menu-item w-full text-left" @click="more = false; startLink()"><Icon name="link" class="text-muted" />Link issue</button>
                            <button class="menu-item w-full text-left" @click="more = false; logging = true"><Icon name="clock" class="text-muted" />Log work</button>
                        </div>
                    </Transition>
                </div>
                <a v-if="modal" :href="route('issues.show', issue.id)" class="btn btn-subtle btn-icon" title="Open in full page"><Icon name="external" /></a>
                <button v-if="canDelete" class="btn btn-subtle btn-icon" title="Delete" @click="destroy"><Icon name="trash" /></button>
                <button v-if="modal" class="btn btn-subtle btn-icon" title="Close" @click="emit('close')"><Icon name="x" size="18" /></button>
            </div>
        </div>

        <div class="grid gap-8 px-6 pb-8 lg:grid-cols-[minmax(0,1fr)_340px]">
            <div class="min-w-0 space-y-6">
                <div>
                    <input v-if="editTitle" v-model="title" class="input h-11 text-2xl font-medium" autofocus @blur="saveTitle" @keyup.enter="saveTitle" @keyup.esc="editTitle = false; title = issue.title" />
                    <h1 v-else class="-mx-1.5 cursor-text rounded-[3px] px-1.5 py-1 text-2xl font-medium transition-colors hover:bg-hover" @click="editTitle = true">{{ issue.title }}</h1>
                    <div class="mt-3 flex gap-2">
                        <button class="btn btn-default" @click="fileInput.click()"><Icon name="clip" size="14" />Attach</button>
                        <button v-if="issue.type !== 'subtask'" class="btn btn-default" @click="startChild"><Icon name="subtask" size="14" />{{ issue.type === 'epic' ? 'Add child issue' : 'Add subtask' }}</button>
                        <button class="btn btn-default" @click="startLink"><Icon name="link" size="14" />Link issue</button>
                        <input ref="fileInput" type="file" class="hidden" @change="upload" />
                    </div>
                </div>

                <section>
                    <h3 class="mb-2 font-semibold">Description</h3>
                    <div v-if="editDesc">
                        <MentionInput autofocus v-model="desc" :members="members" :rows="8" @submit="saveDesc" />
                        <div class="mt-2 flex gap-2"><button class="btn btn-primary" @click="saveDesc">Save</button><button class="btn btn-subtle" @click="editDesc = false; desc = issue.description ?? ''">Cancel</button></div>
                    </div>
                    <div v-else-if="issue.description" class="md -mx-1.5 min-h-10 cursor-text rounded-[3px] px-1.5 py-1 transition-colors hover:bg-hover" @click="!$event.target.closest('a') && (editDesc = true)" v-html="md(issue.description, members)" />
                    <div v-else class="-mx-1.5 min-h-10 cursor-text rounded-[3px] px-1.5 py-1 text-muted transition-colors hover:bg-hover" @click="editDesc = true">Add a description…</div>
                </section>

                <section v-if="issue.type !== 'subtask' && (issue.children.length || addingChild)">
                    <div class="mb-2 flex items-center justify-between">
                        <h3 class="font-semibold">{{ issue.type === 'epic' ? 'Child issues' : 'Subtasks' }}</h3>
                        <button class="btn btn-subtle btn-icon btn-sm" title="Add" @click="startChild"><Icon name="plus" size="14" /></button>
                    </div>
                    <div v-if="issue.children.length" class="mb-2 flex items-center gap-3">
                        <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-[#dfe1e6]"><div class="h-full rounded-full bg-[#22a06b] transition-all duration-500" :style="{ width: `${(doneChildren / issue.children.length) * 100}%` }" /></div>
                        <span class="text-xs text-muted">{{ Math.round((doneChildren / issue.children.length) * 100) }}% done</span>
                    </div>
                    <div class="card overflow-hidden">
                        <IssueRow v-for="c in issue.children" :key="c.id" :issue="c" />
                        <form v-if="addingChild" class="flex items-center gap-2 border-t border-line p-1.5 first:border-t-0" @submit.prevent="addChild">
                            <input ref="childInput" v-model="child" class="input" placeholder="What needs to be done?" @keyup.esc="addingChild = false" />
                            <button class="btn btn-primary">Create</button>
                            <button type="button" class="btn btn-subtle" @click="addingChild = false">Cancel</button>
                        </form>
                    </div>
                </section>

                <section v-if="linkCount || linking">
                    <div class="mb-2 flex items-center justify-between">
                        <h3 class="font-semibold">Linked issues <span class="text-muted">{{ linkCount || '' }}</span></h3>
                        <button class="btn btn-subtle btn-icon btn-sm" title="Link issue" @click="startLink"><Icon name="plus" size="14" /></button>
                    </div>
                    <div v-for="(rows, label) in issue.links" :key="label" class="mb-3">
                        <div class="mb-1 text-xs font-semibold text-muted">{{ label }}</div>
                        <div class="card overflow-hidden">
                            <div v-for="l in rows" :key="l.id" class="group flex items-center border-b border-line last:border-0">
                                <IssueRow :issue="l.issue" class="min-w-0 flex-1 border-0" />
                                <button class="btn btn-subtle btn-icon btn-sm mr-1 opacity-0 group-hover:opacity-100" title="Remove link" @click="removeLink(l)"><Icon name="x" size="14" /></button>
                            </div>
                        </div>
                    </div>
                    <Transition name="fade">
                        <form v-if="linking" class="card space-y-2 p-3" @submit.prevent="link.target && addLink()">
                            <div class="flex gap-2">
                                <select v-model="link.kind" class="input w-44 shrink-0"><option v-for="o in linkTypeOptions" :key="o.value" :value="o.value">{{ o.label }}</option></select>
                                <input v-model="link.q" class="input" placeholder="Search by key or summary" autofocus />
                            </div>
                            <div class="max-h-48 overflow-y-auto rounded-[3px] border border-line">
                                <button v-for="r in linkResults" :key="r.id" type="button" class="flex w-full items-center gap-2 px-3 py-1.5 text-left text-sm transition-colors hover:bg-hover"
                                    :class="{ 'bg-[#e9f2ff]': link.target?.id === r.id }" @click="link.target = r">
                                    <TypeIcon :type="r.type" /><span class="w-20 shrink-0 text-muted">{{ r.key }}</span><span class="truncate">{{ r.title }}</span>
                                </button>
                                <p v-if="!linkResults.length" class="px-3 py-2 text-sm text-muted">No matching issues</p>
                            </div>
                            <div class="flex justify-end gap-2">
                                <button type="button" class="btn btn-subtle" @click="linking = false">Cancel</button>
                                <button class="btn btn-primary" :disabled="!link.target">Link</button>
                            </div>
                        </form>
                    </Transition>
                </section>

                <section v-if="issue.attachments.length">
                    <h3 class="mb-2 font-semibold">Attachments <span class="text-muted">{{ issue.attachments.length }}</span></h3>
                    <div class="grid gap-2 sm:grid-cols-2">
                        <div v-for="a in issue.attachments" :key="a.id" class="card group flex items-center gap-3 p-2.5 transition-colors hover:bg-hover">
                            <span class="flex size-9 items-center justify-center rounded-[3px] bg-surface text-muted"><Icon name="clip" /></span>
                            <div class="min-w-0 flex-1">
                                <a :href="route('attachments.show', a.id)" class="block truncate text-sm font-medium hover:text-brand">{{ a.name }}</a>
                                <div class="text-xs text-muted">{{ size(a.size) }} · {{ a.user.name }}</div>
                            </div>
                            <button class="btn btn-subtle btn-icon btn-sm opacity-0 group-hover:opacity-100" @click="removeAttachment(a)"><Icon name="x" size="14" /></button>
                        </div>
                    </div>
                </section>

                <section>
                    <h3 class="mb-3 font-semibold">Activity</h3>
                    <div class="mb-4 flex items-center gap-2 text-sm">
                        <span class="text-muted">Show:</span>
                        <button v-for="[t, label] in [['comments', 'Comments'], ['history', 'History'], ['worklog', 'Work log']]" :key="t" class="btn btn-sm" :class="tab === t ? 'bg-[#e9f2ff] text-brand' : 'btn-default'" @click="tab = t; shown = 10">{{ label }}</button>
                    </div>

                    <template v-if="tab === 'comments'">
                        <div class="mb-5 flex gap-3">
                            <Avatar :user="me" size="size-8 text-xs" />
                            <div class="flex-1">
                                <MentionInput autofocus v-if="commenting" v-model="comment.body" :members="members" placeholder="Add a comment… use @ to mention" @submit="comment.body.trim() && addComment()" />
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
                                <div class="text-sm"><span class="font-semibold">{{ c.user.name }}</span> <span class="ml-1 text-xs text-muted">{{ ago(c.created_at) }}<template v-if="c.updated_at !== c.created_at"> · Edited</template></span></div>
                                <div v-if="editing === c.id" class="mt-1">
                                    <MentionInput autofocus v-model="editBody" :members="members" :rows="3" @submit="updateComment(c)" />
                                    <div class="mt-2 flex gap-2"><button class="btn btn-primary btn-sm" @click="updateComment(c)">Save</button><button class="btn btn-subtle btn-sm" @click="editing = null">Cancel</button></div>
                                </div>
                                <div v-else class="md mt-1" v-html="md(c.body, members)" />
                                <div v-if="editing !== c.id" class="mt-1 flex gap-3 text-xs font-medium text-muted">
                                    <button v-if="c.user_id === me.id" class="hover:underline" @click="editing = c.id; editBody = c.body">Edit</button>
                                    <button v-if="c.user_id === me.id || ['owner', 'admin'].includes(role)" class="hover:underline" @click="deleteComment(c)">Delete</button>
                                </div>
                            </div>
                        </div>
                        <p v-if="!issue.comments.length" class="text-sm text-muted">No comments yet.</p>
                    </template>

                    <template v-else-if="tab === 'worklog'">
                        <button class="btn btn-default mb-4" @click="logging = true"><Icon name="clock" size="14" />Log work</button>
                        <div v-for="w in list.slice(0, shown)" :key="w.id" class="group mb-4 flex gap-3 text-sm">
                            <Avatar :user="w.user" size="size-8 text-xs" />
                            <div class="min-w-0 flex-1">
                                <div><span class="font-semibold">{{ w.user.name }}</span> logged <b class="font-semibold">{{ fmtTime(w.minutes) }}</b> <span class="ml-1 text-xs text-muted">{{ fmtDate(w.started_on) }}</span></div>
                                <p v-if="w.note" class="mt-0.5 text-subtle">{{ w.note }}</p>
                            </div>
                            <button v-if="w.user_id === me.id || ['owner', 'admin'].includes(role)" class="btn btn-subtle btn-icon btn-sm opacity-0 group-hover:opacity-100" @click="removeWorklog(w)"><Icon name="trash" size="14" /></button>
                        </div>
                        <p v-if="!issue.worklogs.length" class="text-sm text-muted">No work logged yet.</p>
                    </template>

                    <ul v-else class="space-y-4">
                        <li v-for="a in list.slice(0, shown)" :key="a.id" class="flex gap-3 text-sm">
                            <Avatar :user="a.user" size="size-8 text-xs" />
                            <div class="min-w-0">
                                <div>
                                    <span class="font-semibold">{{ a.user?.name ?? 'System' }}</span>
                                    <template v-if="a.action === 'updated'"> changed the <b class="font-semibold">{{ a.field }}</b></template>
                                    <template v-else-if="a.action === 'attached'"> added an attachment</template>
                                    <template v-else-if="a.action === 'commented'"> added a comment</template>
                                    <template v-else-if="a.action === 'linked'"> linked <b class="font-semibold">{{ a.new_value }}</b></template>
                                    <template v-else-if="a.action === 'logged'"> logged <b class="font-semibold">{{ a.new_value }}</b></template>
                                    <template v-else> created the issue</template>
                                    <span class="ml-1 text-xs text-muted">{{ ago(a.created_at) }}</span>
                                </div>
                                <div v-if="a.action === 'updated' && (a.old_value || a.new_value)" class="mt-1 flex flex-wrap items-center gap-2 text-sm">
                                    <span class="text-muted line-through">{{ a.old_value ?? 'None' }}</span><Icon name="right" size="14" class="text-muted" /><span>{{ a.new_value ?? 'None' }}</span>
                                </div>
                            </div>
                        </li>
                    </ul>
                    <button v-if="list.length > shown" class="btn btn-default mt-2 w-full" @click="shown += 10">Show more ({{ list.length - shown }} remaining)</button>
                </section>
            </div>

            <aside class="space-y-4">
                <select :value="issue.status_id" class="btn h-9 cursor-pointer appearance-none pr-8 font-semibold uppercase outline-none" :class="statusCls"
                    style="background-image:url('data:image/svg+xml;utf8,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 24 24%22 fill=%22none%22 stroke=%22%23172b4d%22 stroke-width=%222%22><path d=%22m6 9 6 6 6-6%22/></svg>');background-repeat:no-repeat;background-position:right 8px center;background-size:14px"
                    @change="save('status_id', +$event.target.value)">
                    <option v-for="s in statuses" :key="s.id" :value="s.id">{{ s.name }}</option>
                </select>

                <div class="card">
                    <div class="border-b border-line px-4 py-3 font-semibold">Details</div>
                    <dl class="grid grid-cols-[110px_minmax(0,1fr)] items-center gap-x-3 gap-y-2 p-4 text-sm">
                        <dt class="font-semibold text-muted">Assignee</dt>
                        <dd>
                            <div class="flex items-center gap-1"><Avatar :user="issue.assignee" />
                                <select :value="issue.assignee_id ?? ''" class="field" @change="save('assignee_id', $event.target.value)">
                                    <option value="">Unassigned</option>
                                    <option v-for="m in members" :key="m.id" :value="m.id">{{ m.name }}</option>
                                </select>
                            </div>
                            <button v-if="issue.assignee_id !== me.id" class="link ml-8 text-xs" @click="save('assignee_id', me.id)">Assign to me</button>
                        </dd>
                        <dt class="font-semibold text-muted">Reporter</dt>
                        <dd class="flex items-center gap-2 px-1.5"><Avatar :user="issue.reporter" />{{ issue.reporter.name }}</dd>
                        <dt class="font-semibold text-muted">Type</dt>
                        <dd class="flex items-center gap-1"><TypeIcon :type="issue.type" />
                            <select :value="issue.type" class="field" @change="save('type', $event.target.value)">
                                <option v-for="t in page.props.enums.types" :key="t" :value="t">{{ TYPES[t] }}</option>
                            </select>
                        </dd>
                        <dt class="font-semibold text-muted">Priority</dt>
                        <dd class="flex items-center gap-1"><PriorityIcon :priority="issue.priority" />
                            <select :value="issue.priority" class="field capitalize" @change="save('priority', $event.target.value)">
                                <option v-for="p in page.props.enums.priorities" :key="p" :value="p">{{ p }}</option>
                            </select>
                        </dd>
                        <template v-if="issue.type !== 'epic'">
                            <dt class="font-semibold text-muted">{{ issue.type === 'subtask' ? 'Parent' : 'Epic' }}</dt>
                            <dd>
                                <select :value="issue.parent_id ?? ''" class="field" @change="save('parent_id', $event.target.value)">
                                    <option value="">None</option>
                                    <option v-for="p in parents" :key="p.id" :value="p.id">{{ p.key }} {{ p.title }}</option>
                                </select>
                            </dd>
                            <dt class="font-semibold text-muted">Sprint</dt>
                            <dd>
                                <select :value="issue.sprint_id ?? ''" class="field" @change="save('sprint_id', $event.target.value)">
                                    <option value="">None (backlog)</option>
                                    <option v-if="issue.sprint?.status === 'completed'" :value="issue.sprint.id">{{ issue.sprint.name }} (completed)</option>
                                    <option v-for="s in sprints" :key="s.id" :value="s.id">{{ s.name }}</option>
                                </select>
                            </dd>
                        </template>
                        <dt class="font-semibold text-muted">Story points</dt>
                        <dd><input :value="issue.story_points" type="number" min="0" class="field" placeholder="None" @change="save('story_points', $event.target.value)" /></dd>
                        <dt class="font-semibold text-muted">Due date</dt>
                        <dd><input :value="issue.due_date" type="date" class="field" :class="{ 'text-red-700': isOverdue(issue) }" @change="save('due_date', $event.target.value)" /></dd>
                        <dt class="font-semibold text-muted">Labels</dt>
                        <dd>
                            <input v-model="labels" class="field" placeholder="None" @change="saveLabels" />
                            <div v-if="issue.labels?.length" class="mt-1 flex flex-wrap gap-1 px-1.5">
                                <span v-for="l in issue.labels" :key="l" class="rounded-[3px] bg-[#dfe1e6] px-1.5 text-xs text-subtle">{{ l }}</span>
                            </div>
                        </dd>
                    </dl>
                </div>
                <div class="card">
                    <div class="flex items-center justify-between border-b border-line px-4 py-2.5">
                        <span class="font-semibold">Time tracking</span>
                        <button class="btn btn-subtle btn-sm" @click="logging = !logging"><Icon name="plus" size="14" />Log work</button>
                    </div>
                    <div class="space-y-3 p-4 text-sm">
                        <div class="flex h-1.5 overflow-hidden rounded-full bg-[#dfe1e6]">
                            <div class="h-full transition-all duration-500" :class="issue.original_estimate && issue.time_spent > issue.original_estimate ? 'bg-[#e2483d]' : 'bg-brand'" :style="{ width: `${(issue.time_spent / timeScale) * 100}%` }" />
                        </div>
                        <div class="flex justify-between text-xs text-muted">
                            <span>{{ fmtTime(issue.time_spent) }} logged</span>
                            <span v-if="issue.original_estimate">{{ issue.time_spent > issue.original_estimate ? `${fmtTime(issue.time_spent - issue.original_estimate)} over estimate` : `${fmtTime(remaining)} remaining` }}</span>
                        </div>
                        <label class="grid grid-cols-[110px_minmax(0,1fr)] items-center gap-3">
                            <span class="font-semibold text-muted">Estimate</span>
                            <input v-model="estimate" class="field" placeholder="e.g. 1d 4h" @change="save('original_estimate', estimate)" />
                        </label>
                        <Transition name="fade">
                            <form v-if="logging" class="space-y-2 border-t border-line pt-3" @submit.prevent="logWork">
                                <div class="grid grid-cols-2 gap-2">
                                    <input v-model="log.time" class="input" placeholder="2h 30m" autofocus required />
                                    <input v-model="log.started_on" type="date" class="input" :max="today" required />
                                </div>
                                <input v-model="log.note" class="input" placeholder="What did you work on? (optional)" />
                                <p class="text-[11px] text-muted">Use w, d (8h), h, m — e.g. 1d 2h</p>
                                <div class="flex justify-end gap-2">
                                    <button type="button" class="btn btn-subtle btn-sm" @click="logging = false">Cancel</button>
                                    <button class="btn btn-primary btn-sm" :disabled="log.processing">Save</button>
                                </div>
                            </form>
                        </Transition>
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
    </div>
</template>
