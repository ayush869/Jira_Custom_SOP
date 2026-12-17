<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import Avatar from '@/Components/Avatar.vue';
import Icon from '@/Components/Icon.vue';
import Modal from '@/Components/Modal.vue';
import PageHeader from '@/Components/PageHeader.vue';
import Pagination from '@/Components/Pagination.vue';
import ProjectAvatar from '@/Components/ProjectAvatar.vue';
import { ROLE_CLS, ago, confirmed } from '@/utils';

const props = defineProps({ team: Object, role: String, members: Object, projects: Object, pending: Object });
const me = usePage().props.auth.user;
const isAdmin = computed(() => ['owner', 'admin'].includes(props.role));
const modal = ref(null);
const copied = ref(false);
const edit = useForm({ name: props.team.name, description: props.team.description });
const invite = useForm({ email: '', role: 'member' });
const opts = { preserveScroll: true, preserveState: true };

const setRole = async (m, role, el) => {
    if (role === 'owner' && !(await confirmed(`Transfer ownership to ${m.name}? You will become an admin.`, { title: 'Transfer ownership', confirmText: 'Transfer' }))) {
        el.value = m.role;
        return;
    }
    router.put(route('teams.members.update', [props.team.id, m.id]), { role }, opts);
};
const remove = (m) => confirmed(`Remove ${m.name} from ${props.team.name}?`).then((ok) => ok && router.delete(route('teams.members.destroy', [props.team.id, m.id]), opts));
const leave = () => confirmed(`Leave ${props.team.name}?`).then((ok) => ok && router.post(route('teams.leave', props.team.id)));
const destroy = () => confirmed(`Delete ${props.team.name} with all its projects and issues? This can't be undone.`).then((ok) => ok && router.delete(route('teams.destroy', props.team.id)));
const sendInvite = () => invite.post(route('invitations.store', props.team.id), { ...opts, onSuccess: () => { invite.reset(); modal.value = null; } });
const copy = async () => { await navigator.clipboard?.writeText(props.team.join_code); copied.value = true; setTimeout(() => (copied.value = false), 1500); };
</script>

<template>
    <Head :title="team.name" />
    <PageHeader :title="team.name" :crumbs="[['Teams', route('teams.index')], [team.name]]">
        <template #after-title><span class="lozenge ml-3 align-middle" :class="ROLE_CLS[role]">{{ role }}</span></template>
        <template #actions>
            <button v-if="isAdmin" class="btn btn-primary" @click="modal = 'invite'"><Icon name="plus" size="14" />Add people</button>
            <button v-if="isAdmin" class="btn btn-default" @click="modal = 'edit'">Edit</button>
            <button v-if="role !== 'owner'" class="btn btn-default" @click="leave">Leave team</button>
            <button v-else class="btn btn-subtle text-red-700" @click="destroy">Delete team</button>
        </template>
    </PageHeader>
    <p class="-mt-3 mb-8 max-w-3xl text-subtle">{{ team.description || 'No description' }}</p>

    <div class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_320px]">
        <div class="space-y-8">
            <section>
                <h2 class="section-title mb-3">Members ({{ members.total }})</h2>
                <div class="card overflow-x-auto">
                    <table class="table">
                        <thead><tr><th>Name</th><th>Role</th><th>Joined</th><th v-if="isAdmin" /></tr></thead>
                        <tbody>
                            <tr v-for="m in members.data" :key="m.id">
                                <td>
                                    <div class="flex items-center gap-3"><Avatar :user="m" size="size-8 text-xs" />
                                        <div><div class="font-medium">{{ m.name }} <span v-if="m.id === me.id" class="text-xs font-normal text-muted">(you)</span></div><div class="text-xs text-muted">{{ m.email }}</div></div>
                                    </div>
                                </td>
                                <td>
                                    <select v-if="isAdmin && m.role !== 'owner' && m.id !== me.id" :value="m.role" class="field w-36 capitalize" @change="setRole(m, $event.target.value, $event.target)">
                                        <option value="member">Member</option>
                                        <option value="admin">Admin</option>
                                        <option v-if="role === 'owner'" value="owner">Make owner</option>
                                    </select>
                                    <span v-else class="lozenge" :class="ROLE_CLS[m.role]">{{ m.role }}</span>
                                </td>
                                <td class="whitespace-nowrap text-muted">{{ ago(m.joined) }}</td>
                                <td v-if="isAdmin" class="text-right">
                                    <button v-if="m.role !== 'owner' && m.id !== me.id" class="btn btn-subtle btn-sm" @click="remove(m)">Remove</button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <Pagination :data="members" />
            </section>

            <section>
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="section-title">Projects ({{ projects.total }})</h2>
                    <Link v-if="isAdmin" :href="route('projects.index', { team: team.id })" class="link text-sm">Create project</Link>
                </div>
                <div class="card overflow-hidden">
                    <Link v-for="p in projects.data" :key="p.id" :href="route('projects.board', p.id)" class="flex items-center gap-3 border-b border-line px-4 py-3 transition-colors last:border-0 hover:bg-hover">
                        <ProjectAvatar :project="p" size="size-8 text-xs" />
                        <div class="min-w-0 flex-1"><div class="font-medium">{{ p.name }}</div><div class="text-xs text-muted">{{ p.key }} · {{ p.issues_count }} issues</div></div>
                        <span class="flex items-center gap-2 text-xs text-muted"><Avatar :user="p.lead" />{{ p.lead?.name }}</span>
                    </Link>
                    <p v-if="!projects.data.length" class="empty">No projects in this team yet.</p>
                </div>
                <Pagination :data="projects" />
            </section>
        </div>

        <aside class="space-y-6">
            <section v-if="isAdmin" class="card p-4">
                <h3 class="font-semibold">Join code</h3>
                <p class="mb-3 text-xs text-muted">Anyone with this code can request to join. You approve each request.</p>
                <div class="flex items-center gap-2">
                    <code class="flex-1 rounded-[3px] bg-surface px-3 py-2 text-center font-mono text-base font-semibold tracking-[0.25em]">{{ team.join_code }}</code>
                    <button class="btn btn-default btn-icon" :title="copied ? 'Copied' : 'Copy'" @click="copy"><Icon :name="copied ? 'check' : 'copy'" /></button>
                </div>
                <Link :href="route('teams.code', team.id)" method="post" as="button" class="link mt-2 text-xs" preserve-scroll>Generate a new code</Link>
            </section>

            <section>
                <h2 class="section-title mb-3">Pending ({{ pending.total }})</h2>
                <div class="card overflow-hidden">
                    <div v-for="p in pending.data" :key="p.id" class="border-b border-line p-4 text-sm last:border-0">
                        <div class="flex items-start gap-3">
                            <Avatar v-if="p.type === 'request'" :user="p.user" size="size-8 text-xs" />
                            <span v-else class="flex size-8 shrink-0 items-center justify-center rounded-full bg-surface text-muted"><Icon name="mail" size="14" /></span>
                            <div class="min-w-0">
                                <div v-if="p.type === 'request'"><span class="font-medium">{{ p.user?.name }}</span> wants to join</div>
                                <div v-else class="truncate"><span class="font-medium">{{ p.email }}</span> was invited as {{ p.role }}</div>
                                <div class="text-xs text-muted">{{ p.type === 'request' ? 'Join request' : `By ${p.sender.name}` }} · {{ ago(p.created_at) }}</div>
                            </div>
                        </div>
                        <div v-if="isAdmin" class="mt-3 flex gap-2 pl-11">
                            <template v-if="p.type === 'request'">
                                <Link :href="route('invitations.accept', p.id)" method="post" as="button" class="btn btn-primary btn-sm" preserve-scroll>Approve</Link>
                                <Link :href="route('invitations.decline', p.id)" method="post" as="button" class="btn btn-default btn-sm" preserve-scroll>Decline</Link>
                            </template>
                            <Link v-else :href="route('invitations.destroy', p.id)" method="delete" as="button" class="btn btn-default btn-sm" preserve-scroll>Revoke invite</Link>
                        </div>
                    </div>
                    <p v-if="!pending.data.length" class="empty py-6">Nothing pending.</p>
                </div>
                <Pagination :data="pending" />
            </section>
        </aside>
    </div>

    <Modal v-if="modal === 'invite'" title="Add people" @close="modal = null">
        <form id="invite-form" class="space-y-4" @submit.prevent="sendInvite">
            <p class="text-sm text-muted">They'll get an invitation to join {{ team.name }}. If they don't have an account yet, it appears once they sign up with this email.</p>
            <div><label class="label">Email address <span class="text-red-700">*</span></label><input v-model="invite.email" type="email" class="input" placeholder="name@company.com" required autofocus /><p class="error">{{ invite.errors.email }}</p></div>
            <div><label class="label">Role</label><select v-model="invite.role" class="input"><option value="member">Member</option><option value="admin">Admin</option></select></div>
        </form>
        <template #footer>
            <button class="btn btn-subtle" @click="modal = null">Cancel</button>
            <button class="btn btn-primary" form="invite-form" :disabled="invite.processing">Send invite</button>
        </template>
    </Modal>

    <Modal v-if="modal === 'edit'" title="Edit team" @close="modal = null">
        <form id="edit-form" class="space-y-4" @submit.prevent="edit.put(route('teams.update', team.id), { ...opts, onSuccess: () => (modal = null) })">
            <div><label class="label">Team name</label><input v-model="edit.name" class="input" required /><p class="error">{{ edit.errors.name }}</p></div>
            <div><label class="label">Description</label><textarea v-model="edit.description" class="input" rows="3" /></div>
        </form>
        <template #footer>
            <button class="btn btn-subtle" @click="modal = null">Cancel</button>
            <button class="btn btn-primary" form="edit-form" :disabled="edit.processing">Save</button>
        </template>
    </Modal>
</template>
