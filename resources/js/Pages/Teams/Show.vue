<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import Avatar from '@/Components/Avatar.vue';
import Modal from '@/Components/Modal.vue';
import { ROLE_CLS, ago, confirmed } from '@/utils';

const props = defineProps({ team: Object, role: String, members: Array, projects: Array, pending: Array });
const me = usePage().props.auth.user;
const isAdmin = computed(() => ['owner', 'admin'].includes(props.role));
const editing = ref(false);
const edit = useForm({ name: props.team.name, description: props.team.description });
const invite = useForm({ email: '', role: 'member' });
const opts = { preserveScroll: true };

const setRole = (m, role) => {
    if (role === 'owner' && !confirmed(`Transfer ownership to ${m.name}? You will become an admin.`)) return;
    router.put(route('teams.members.update', [props.team.id, m.id]), { role }, opts);
};
const remove = (m) => confirmed(`Remove ${m.name} from the team?`) && router.delete(route('teams.members.destroy', [props.team.id, m.id]), opts);
const leave = () => confirmed('Leave this team?') && router.post(route('teams.leave', props.team.id));
const destroy = () => confirmed('Delete this team and ALL its projects and issues?') && router.delete(route('teams.destroy', props.team.id));
const sendInvite = () => invite.post(route('invitations.store', props.team.id), { ...opts, onSuccess: () => invite.reset('email') });
</script>

<template>
    <Head :title="team.name" />
    <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
        <div>
            <Link :href="route('teams.index')" class="text-xs text-slate-500 hover:underline">Teams</Link>
            <h1 class="text-2xl font-semibold">{{ team.name }} <span class="badge align-middle" :class="ROLE_CLS[role]">{{ role }}</span></h1>
            <p class="mt-1 max-w-2xl text-sm text-slate-500">{{ team.description || 'No description' }}</p>
        </div>
        <div class="flex gap-2">
            <button v-if="isAdmin" class="btn btn-light" @click="editing = true">Edit</button>
            <button v-if="role !== 'owner'" class="btn btn-light" @click="leave">Leave team</button>
            <button v-else class="btn btn-danger" @click="destroy">Delete team</button>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <section class="card">
                <h2 class="border-b border-slate-200 px-4 py-3 font-semibold">Members ({{ members.length }})</h2>
                <div v-for="m in members" :key="m.id" class="flex flex-wrap items-center gap-3 border-b border-slate-100 px-4 py-2.5 text-sm last:border-0">
                    <Avatar :user="m" />
                    <div class="min-w-0 flex-1">
                        <div class="font-medium">{{ m.name }} <span v-if="m.id === me.id" class="text-xs text-slate-400">(you)</span></div>
                        <div class="text-xs text-slate-500">{{ m.email }} · joined {{ ago(m.joined) }}</div>
                    </div>
                    <select v-if="isAdmin && m.role !== 'owner' && m.id !== me.id" :value="m.role" class="input w-auto py-1" @change="setRole(m, $event.target.value)">
                        <option value="member">Member</option>
                        <option value="admin">Admin</option>
                        <option v-if="role === 'owner'" value="owner">Owner (transfer)</option>
                    </select>
                    <span v-else class="badge" :class="ROLE_CLS[m.role]">{{ m.role }}</span>
                    <button v-if="isAdmin && m.role !== 'owner' && m.id !== me.id" class="text-xs text-red-600 hover:underline" @click="remove(m)">Remove</button>
                </div>
            </section>

            <section class="card">
                <div class="flex items-center justify-between border-b border-slate-200 px-4 py-3">
                    <h2 class="font-semibold">Projects</h2>
                    <Link v-if="isAdmin" :href="route('projects.index', { team: team.id })" class="link text-sm">+ New project</Link>
                </div>
                <Link v-for="p in projects" :key="p.id" :href="route('projects.board', p.id)" class="flex items-center gap-3 border-b border-slate-100 px-4 py-2.5 text-sm last:border-0 hover:bg-slate-50">
                    <span class="badge bg-slate-100">{{ p.key }}</span>
                    <span class="flex-1 font-medium">{{ p.name }}</span>
                    <span class="text-xs text-slate-500">{{ p.issues_count }} issues · lead {{ p.lead?.name ?? '—' }}</span>
                </Link>
                <p v-if="!projects.length" class="p-6 text-center text-sm text-slate-500">No projects in this team yet.</p>
            </section>
        </div>

        <div class="space-y-6">
            <section v-if="isAdmin" class="card p-4">
                <h2 class="mb-3 font-semibold">Invite member</h2>
                <form class="space-y-3" @submit.prevent="sendInvite">
                    <input v-model="invite.email" type="email" class="input" placeholder="email@company.com" required />
                    <p class="error">{{ invite.errors.email }}</p>
                    <div class="flex gap-2">
                        <select v-model="invite.role" class="input"><option value="member">Member</option><option value="admin">Admin</option></select>
                        <button class="btn btn-primary" :disabled="invite.processing">Invite</button>
                    </div>
                </form>
                <div class="mt-4 rounded-md bg-slate-50 p-3 text-sm">
                    <div class="label">Join code</div>
                    <div class="flex items-center justify-between">
                        <code class="text-lg font-bold tracking-widest">{{ team.join_code }}</code>
                        <Link :href="route('teams.code', team.id)" method="post" as="button" class="link text-xs" preserve-scroll>Regenerate</Link>
                    </div>
                    <p class="mt-1 text-xs text-slate-500">Share it so people can request to join.</p>
                </div>
            </section>

            <section class="card">
                <h2 class="border-b border-slate-200 px-4 py-3 font-semibold">Pending ({{ pending.length }})</h2>
                <div v-for="p in pending" :key="p.id" class="border-b border-slate-100 px-4 py-3 text-sm last:border-0">
                    <div v-if="p.type === 'request'"><b>{{ p.user?.name }}</b> requested to join</div>
                    <div v-else>Invited <b>{{ p.email }}</b> as {{ p.role }} by {{ p.sender.name }}</div>
                    <div class="text-xs text-slate-400">{{ ago(p.created_at) }}</div>
                    <div v-if="isAdmin" class="mt-2 flex gap-2">
                        <template v-if="p.type === 'request'">
                            <Link :href="route('invitations.accept', p.id)" method="post" as="button" class="btn btn-primary btn-sm" preserve-scroll>Accept</Link>
                            <Link :href="route('invitations.decline', p.id)" method="post" as="button" class="btn btn-light btn-sm" preserve-scroll>Decline</Link>
                        </template>
                        <Link v-else :href="route('invitations.destroy', p.id)" method="delete" as="button" class="btn btn-light btn-sm" preserve-scroll>Cancel invite</Link>
                    </div>
                </div>
                <p v-if="!pending.length" class="p-4 text-center text-sm text-slate-500">No pending invites or requests.</p>
            </section>
        </div>
    </div>

    <Modal v-if="editing" title="Edit team" @close="editing = false">
        <form class="space-y-4" @submit.prevent="edit.put(route('teams.update', team.id), { ...opts, onSuccess: () => (editing = false) })">
            <div><label class="label">Name</label><input v-model="edit.name" class="input" required /></div>
            <div><label class="label">Description</label><textarea v-model="edit.description" class="input" rows="3" /></div>
            <div class="flex justify-end"><button class="btn btn-primary" :disabled="edit.processing">Save</button></div>
        </form>
    </Modal>
</template>
