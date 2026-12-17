<script setup>
import { ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import Avatar from '@/Components/Avatar.vue';
import Icon from '@/Components/Icon.vue';
import Modal from '@/Components/Modal.vue';
import PageHeader from '@/Components/PageHeader.vue';
import Pagination from '@/Components/Pagination.vue';
import { ROLE_CLS, ago, clean, debounce } from '@/utils';

const props = defineProps({ teams: Object, invitations: Object, requests: Object, filters: Object });
const modal = ref(null);
const form = useForm({ name: '', description: '' });
const join = useForm({ code: '' });
const q = ref(props.filters.q ?? '');
watch(q, debounce((v) => router.get(route('teams.index'), clean({ q: v }), { preserveState: true, replace: true })));
const statusCls = { pending: 'bg-[#fff0b3] text-[#172b4d]', accepted: 'bg-[#e3fcef] text-[#006644]', declined: 'bg-[#ffebe6] text-[#bf2600]' };
const submitJoin = () => join.post(route('teams.join'), { preserveScroll: true, onSuccess: () => { join.reset(); modal.value = null; } });
</script>

<template>
    <Head title="Teams" />
    <PageHeader title="Teams">
        <template #actions>
            <button class="btn btn-default" @click="modal = 'join'"><Icon name="key" size="14" />Join with code</button>
            <button class="btn btn-primary" @click="modal = 'create'">Create team</button>
        </template>
        <div class="relative w-64">
            <Icon name="search" size="14" class="pointer-events-none absolute top-2.5 left-2.5 text-muted" />
            <input v-model="q" class="input pl-8" placeholder="Search teams" />
        </div>
    </PageHeader>

    <section v-if="invitations.total" class="mb-8">
        <h2 class="section-title mb-3">Invitations ({{ invitations.total }})</h2>
        <div class="card overflow-hidden">
            <div v-for="inv in invitations.data" :key="inv.id" class="flex flex-wrap items-center gap-3 border-b border-line px-4 py-3 last:border-0">
                <span class="flex size-9 items-center justify-center rounded-full bg-surface text-muted"><Icon name="mail" /></span>
                <div class="min-w-0 flex-1">
                    <div><span class="font-medium">{{ inv.sender.name }}</span> invited you to join <span class="font-medium">{{ inv.team.name }}</span></div>
                    <div class="text-xs text-muted">As {{ inv.role }} · {{ ago(inv.created_at) }}</div>
                </div>
                <Link :href="route('invitations.accept', inv.id)" method="post" as="button" class="btn btn-primary" preserve-scroll>Accept</Link>
                <Link :href="route('invitations.decline', inv.id)" method="post" as="button" class="btn btn-default" preserve-scroll>Decline</Link>
            </div>
        </div>
        <Pagination :data="invitations" />
    </section>

    <h2 class="section-title mb-3">Your teams</h2>
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <Link v-for="t in teams.data" :key="t.id" :href="route('teams.show', t.id)" class="card group overflow-hidden transition-shadow duration-200 hover:shadow-overlay">
            <div class="h-14 bg-gradient-to-r from-[#f4f5f7] to-[#ebecf0]" />
            <div class="-mt-6 px-4 pb-4">
                <span class="flex size-12 items-center justify-center rounded border-2 border-white bg-[#42526e] text-lg font-semibold text-white">{{ t.name[0].toUpperCase() }}</span>
                <div class="mt-2 flex items-start justify-between gap-2">
                    <h3 class="truncate font-semibold group-hover:underline">{{ t.name }}</h3>
                    <span class="lozenge" :class="ROLE_CLS[t.pivot.role]">{{ t.pivot.role }}</span>
                </div>
                <p class="mt-1 line-clamp-2 min-h-10 text-sm text-muted">{{ t.description || 'No description' }}</p>
                <div class="mt-3 flex items-center gap-4 text-xs text-muted">
                    <span class="flex items-center gap-1"><Icon name="users" size="14" />{{ t.members_count }} members</span>
                    <span class="flex items-center gap-1"><Icon name="folder" size="14" />{{ t.projects_count }} projects</span>
                    <span class="ml-auto flex items-center gap-1"><Avatar :user="t.owner" size="size-5 text-[9px]" />Owner</span>
                </div>
            </div>
        </Link>
    </div>
    <div v-if="!teams.data.length" class="card empty">{{ q ? 'No teams match your search.' : 'You are not part of any team yet. Create a team or join one with a code.' }}</div>
    <Pagination :data="teams" />

    <section v-if="requests.total" class="mt-8">
        <h2 class="section-title mb-3">Your join requests</h2>
        <div class="card overflow-x-auto">
            <table class="table">
                <thead><tr><th>Team</th><th>Requested</th><th>Status</th><th /></tr></thead>
                <tbody>
                    <tr v-for="r in requests.data" :key="r.id">
                        <td class="font-medium">{{ r.team.name }}</td>
                        <td class="text-muted">{{ ago(r.created_at) }}</td>
                        <td><span class="lozenge" :class="statusCls[r.status]">{{ r.status }}</span></td>
                        <td class="text-right"><Link v-if="r.status === 'pending'" :href="route('invitations.destroy', r.id)" method="delete" as="button" class="btn btn-subtle btn-sm" preserve-scroll>Withdraw</Link></td>
                    </tr>
                </tbody>
            </table>
        </div>
        <Pagination :data="requests" />
    </section>

    <Modal v-if="modal === 'create'" title="Create a team" @close="modal = null">
        <form id="team-form" class="space-y-4" @submit.prevent="form.post(route('teams.store'))">
            <p class="text-sm text-muted">Bring people together to plan and track work. You'll be the team owner.</p>
            <div><label class="label">Team name <span class="text-red-700">*</span></label><input v-model="form.name" class="input" required autofocus /><p class="error">{{ form.errors.name }}</p></div>
            <div><label class="label">Description</label><textarea v-model="form.description" class="input" rows="3" /></div>
        </form>
        <template #footer>
            <button class="btn btn-subtle" @click="modal = null">Cancel</button>
            <button class="btn btn-primary" form="team-form" :disabled="form.processing">Create</button>
        </template>
    </Modal>

    <Modal v-if="modal === 'join'" title="Join a team" size="sm" @close="modal = null">
        <form id="join-form" class="space-y-3" @submit.prevent="submitJoin">
            <p class="text-sm text-muted">Enter the join code a team admin shared with you. They'll review your request.</p>
            <input v-model="join.code" class="input h-10 text-center font-mono text-lg tracking-[0.3em] uppercase" maxlength="12" placeholder="ABCD1234" required autofocus />
            <p class="error">{{ join.errors.code }}</p>
        </form>
        <template #footer>
            <button class="btn btn-subtle" @click="modal = null">Cancel</button>
            <button class="btn btn-primary" form="join-form" :disabled="join.processing">Send request</button>
        </template>
    </Modal>
</template>
