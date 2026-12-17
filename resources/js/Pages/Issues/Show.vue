<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import Avatar from '@/Components/Avatar.vue';
import IssueRow from '@/Components/IssueRow.vue';
import TypeIcon from '@/Components/TypeIcon.vue';
import { CATEGORY, TYPES, ago, confirmed, fmtDate, isOverdue } from '@/utils';

const props = defineProps({ issue: Object, project: Object, role: String, statuses: Array, members: Array, sprints: Array, parents: Array });
const page = usePage();
const me = page.props.auth.user;
const opts = { preserveScroll: true };
const canDelete = computed(() => ['owner', 'admin'].includes(props.role) || props.issue.reporter_id === me.id);

const save = (field, value) => router.put(route('issues.update', props.issue.id), { [field]: value === '' ? null : value }, opts);

const editTitle = ref(false);
const title = ref(props.issue.title);
const saveTitle = () => { editTitle.value = false; title.value.trim() && title.value !== props.issue.title && save('title', title.value.trim()); };

const editDesc = ref(false);
const desc = ref(props.issue.description ?? '');
const saveDesc = () => { save('description', desc.value); editDesc.value = false; };

const labels = ref((props.issue.labels ?? []).join(', '));
const saveLabels = () => save('labels', labels.value.split(',').map((l) => l.trim()).filter(Boolean));

const subtask = ref('');
const addSubtask = () => subtask.value.trim() && router.post(route('issues.store'), {
    project_id: props.project.id, title: subtask.value, type: 'subtask', parent_id: props.issue.id, sprint_id: props.issue.sprint_id,
}, { ...opts, onSuccess: () => (subtask.value = '') });

const tab = ref('comments');
const comment = useForm({ body: '' });
const addComment = () => comment.post(route('comments.store', props.issue.id), { ...opts, onSuccess: () => comment.reset() });
const editing = ref(null);
const editBody = ref('');
const updateComment = (c) => router.put(route('comments.update', c.id), { body: editBody.value }, { ...opts, onSuccess: () => (editing.value = null) });
const deleteComment = (c) => confirmed('Delete this comment?') && router.delete(route('comments.destroy', c.id), opts);

const upload = (e) => {
    const file = e.target.files[0];
    if (file) router.post(route('attachments.store', props.issue.id), { file }, { ...opts, forceFormData: true });
    e.target.value = '';
};
const removeAttachment = (a) => confirmed(`Remove ${a.name}?`) && router.delete(route('attachments.destroy', a.id), opts);
const destroy = () => confirmed(`Delete ${props.issue.key}? Subtasks lose their parent link.`) && router.delete(route('issues.destroy', props.issue.id));
const kb = (b) => (b > 1048576 ? `${(b / 1048576).toFixed(1)} MB` : `${Math.ceil(b / 1024)} KB`);
const doneChildren = computed(() => props.issue.children.filter((c) => c.status.category === 'done').length);
</script>

<template>
    <Head :title="`${issue.key} ${issue.title}`" />
    <div class="mb-4 flex flex-wrap items-center gap-2 text-sm text-slate-500">
        <Link :href="route('projects.board', project.id)" class="hover:underline">{{ project.name }}</Link> /
        <template v-if="issue.parent">
            <Link :href="route('issues.show', issue.parent.id)" class="flex items-center gap-1 hover:underline"><TypeIcon :type="issue.parent.type" />{{ issue.parent.key }}</Link> /
        </template>
        <span class="flex items-center gap-1 font-medium text-slate-700"><TypeIcon :type="issue.type" />{{ issue.key }}</span>
        <button v-if="canDelete" class="btn btn-light btn-sm ml-auto text-red-600" @click="destroy">Delete</button>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <div>
                <input v-if="editTitle" v-model="title" class="input text-xl font-semibold" autofocus @blur="saveTitle" @keyup.enter="saveTitle" @keyup.esc="editTitle = false" />
                <h1 v-else class="cursor-text rounded px-1 text-2xl font-semibold hover:bg-slate-100" @click="editTitle = true">{{ issue.title }}</h1>
            </div>

            <section>
                <h3 class="label">Description</h3>
                <div v-if="editDesc">
                    <textarea v-model="desc" rows="8" class="input" autofocus />
                    <div class="mt-2 flex gap-2"><button class="btn btn-primary btn-sm" @click="saveDesc">Save</button><button class="btn btn-light btn-sm" @click="editDesc = false; desc = issue.description ?? ''">Cancel</button></div>
                </div>
                <div v-else class="min-h-16 cursor-text rounded border border-transparent p-2 text-sm whitespace-pre-wrap hover:border-slate-200 hover:bg-white" @click="editDesc = true">
                    {{ issue.description || 'Add a description…' }}
                </div>
            </section>

            <section v-if="issue.type !== 'subtask'">
                <div class="mb-2 flex items-center justify-between">
                    <h3 class="label mb-0">{{ issue.type === 'epic' ? 'Issues in this epic' : 'Subtasks' }}</h3>
                    <span v-if="issue.children.length" class="text-xs text-slate-500">{{ doneChildren }}/{{ issue.children.length }} done</span>
                </div>
                <div v-if="issue.children.length" class="mb-1 h-1.5 overflow-hidden rounded bg-slate-200">
                    <div class="h-full bg-green-500" :style="{ width: `${(doneChildren / issue.children.length) * 100}%` }" />
                </div>
                <div class="card overflow-hidden">
                    <IssueRow v-for="c in issue.children" :key="c.id" :issue="c" />
                    <form class="px-3 py-2" @submit.prevent="addSubtask">
                        <input v-model="subtask" class="w-full bg-transparent text-sm outline-none" placeholder="+ Add subtask (press Enter)" />
                    </form>
                </div>
            </section>

            <section>
                <div class="mb-2 flex items-center justify-between">
                    <h3 class="label mb-0">Attachments ({{ issue.attachments.length }})</h3>
                    <label class="btn btn-light btn-sm">Upload<input type="file" class="hidden" @change="upload" /></label>
                </div>
                <div class="grid gap-2 sm:grid-cols-2">
                    <div v-for="a in issue.attachments" :key="a.id" class="card flex items-center gap-2 p-2 text-sm">
                        <span>📎</span>
                        <a :href="route('attachments.show', a.id)" class="link min-w-0 flex-1 truncate">{{ a.name }}</a>
                        <span class="text-xs text-slate-400">{{ kb(a.size) }}</span>
                        <button class="text-xs text-red-500" @click="removeAttachment(a)">✕</button>
                    </div>
                </div>
            </section>

            <section>
                <div class="mb-3 flex gap-4 border-b border-slate-200 text-sm">
                    <button v-for="t in ['comments', 'history']" :key="t" class="-mb-px border-b-2 pb-2 capitalize" :class="tab === t ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-500'" @click="tab = t">{{ t }}</button>
                </div>
                <template v-if="tab === 'comments'">
                    <form class="mb-4 flex gap-3" @submit.prevent="addComment">
                        <Avatar :user="me" size="h-8 w-8 text-xs" />
                        <div class="flex-1">
                            <textarea v-model="comment.body" rows="2" class="input" placeholder="Add a comment…" />
                            <button v-if="comment.body" class="btn btn-primary btn-sm mt-2" :disabled="comment.processing">Save</button>
                        </div>
                    </form>
                    <div v-for="c in issue.comments" :key="c.id" class="mb-4 flex gap-3">
                        <Avatar :user="c.user" size="h-8 w-8 text-xs" />
                        <div class="min-w-0 flex-1">
                            <div class="text-sm"><b>{{ c.user.name }}</b> <span class="text-xs text-slate-400">{{ ago(c.created_at) }}<template v-if="c.updated_at !== c.created_at"> (edited)</template></span></div>
                            <div v-if="editing === c.id">
                                <textarea v-model="editBody" rows="2" class="input mt-1" />
                                <div class="mt-1 flex gap-2"><button class="btn btn-primary btn-sm" @click="updateComment(c)">Save</button><button class="btn btn-light btn-sm" @click="editing = null">Cancel</button></div>
                            </div>
                            <p v-else class="mt-1 text-sm whitespace-pre-wrap">{{ c.body }}</p>
                            <div class="mt-1 flex gap-3 text-xs text-slate-500">
                                <button v-if="c.user_id === me.id" class="hover:underline" @click="editing = c.id; editBody = c.body">Edit</button>
                                <button v-if="c.user_id === me.id || ['owner', 'admin'].includes(role)" class="hover:underline" @click="deleteComment(c)">Delete</button>
                            </div>
                        </div>
                    </div>
                    <p v-if="!issue.comments.length" class="text-sm text-slate-400">No comments yet.</p>
                </template>
                <ul v-else class="space-y-3 text-sm">
                    <li v-for="a in issue.activities" :key="a.id" class="flex gap-3">
                        <Avatar :user="a.user" size="h-6 w-6 text-[10px]" />
                        <div>
                            <b>{{ a.user?.name ?? 'System' }}</b>
                            <template v-if="a.action === 'updated'"> changed <b>{{ a.field }}</b>
                                <template v-if="a.old_value || a.new_value">: <span class="text-slate-500 line-through">{{ a.old_value ?? 'None' }}</span> → {{ a.new_value ?? 'None' }}</template>
                            </template>
                            <template v-else-if="a.action === 'attached'"> attached {{ a.new_value }}</template>
                            <template v-else> {{ a.action }} the issue</template>
                            <div class="text-xs text-slate-400">{{ ago(a.created_at) }}</div>
                        </div>
                    </li>
                </ul>
            </section>
        </div>

        <aside class="card h-fit space-y-4 p-4 text-sm">
            <select :value="issue.status_id" class="input w-auto font-semibold" :class="CATEGORY[issue.status.category].cls" @change="save('status_id', +$event.target.value)">
                <option v-for="s in statuses" :key="s.id" :value="s.id">{{ s.name }}</option>
            </select>
            <div>
                <label class="label">Assignee</label>
                <select :value="issue.assignee_id ?? ''" class="input" @change="save('assignee_id', $event.target.value)">
                    <option value="">Unassigned</option>
                    <option v-for="m in members" :key="m.id" :value="m.id">{{ m.name }}</option>
                </select>
                <button v-if="issue.assignee_id !== me.id" class="link mt-1 text-xs" @click="save('assignee_id', me.id)">Assign to me</button>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="label">Type</label>
                    <select :value="issue.type" class="input" @change="save('type', $event.target.value)">
                        <option v-for="t in page.props.enums.types" :key="t" :value="t">{{ TYPES[t].label }}</option>
                    </select>
                </div>
                <div>
                    <label class="label">Priority</label>
                    <select :value="issue.priority" class="input capitalize" @change="save('priority', $event.target.value)">
                        <option v-for="p in page.props.enums.priorities" :key="p" :value="p">{{ p }}</option>
                    </select>
                </div>
                <div>
                    <label class="label">Story points</label>
                    <input :value="issue.story_points" type="number" min="0" class="input" @change="save('story_points', $event.target.value)" />
                </div>
                <div>
                    <label class="label">Due date</label>
                    <input :value="issue.due_date" type="date" class="input" :class="{ 'border-red-400 text-red-600': isOverdue(issue) }" @change="save('due_date', $event.target.value)" />
                </div>
            </div>
            <div>
                <label class="label">Sprint</label>
                <select :value="issue.sprint_id ?? ''" class="input" @change="save('sprint_id', $event.target.value)">
                    <option value="">Backlog</option>
                    <option v-if="issue.sprint?.status === 'completed'" :value="issue.sprint.id">{{ issue.sprint.name }} (completed)</option>
                    <option v-for="s in sprints" :key="s.id" :value="s.id">{{ s.name }}</option>
                </select>
            </div>
            <div v-if="issue.type !== 'epic'">
                <label class="label">{{ issue.type === 'subtask' ? 'Parent issue' : 'Epic / parent' }}</label>
                <select :value="issue.parent_id ?? ''" class="input" @change="save('parent_id', $event.target.value)">
                    <option value="">None</option>
                    <option v-for="p in parents" :key="p.id" :value="p.id">{{ p.key }} {{ p.title }}</option>
                </select>
            </div>
            <div>
                <label class="label">Labels</label>
                <input v-model="labels" class="input" placeholder="comma, separated" @change="saveLabels" />
            </div>
            <div class="space-y-1 border-t border-slate-100 pt-3 text-xs text-slate-500">
                <div class="flex items-center gap-2">Reporter: <Avatar :user="issue.reporter" size="h-5 w-5 text-[9px]" /> {{ issue.reporter.name }}</div>
                <div>Created {{ fmtDate(issue.created_at) }} · Updated {{ ago(issue.updated_at) }}</div>
            </div>
        </aside>
    </div>
</template>
