<script setup>
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import Modal from '@/Components/Modal.vue';
import { ROLE_CLS, ago } from '@/utils';

defineProps({ teams: Array, invitations: Array, requests: Array });
const creating = ref(false);
const form = useForm({ name: '', description: '' });
const join = useForm({ code: '' });
const statusCls = { pending: 'bg-amber-100 text-amber-700', accepted: 'bg-green-100 text-green-700', declined: 'bg-red-100 text-red-700' };
</script>

<template>
    <Head title="Teams" />
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold">Teams</h1>
        <div class="flex gap-2">
            <form class="flex gap-2" @submit.prevent="join.post(route('teams.join'), { preserveScroll: true, onSuccess: () => join.reset() })">
                <input v-model="join.code" class="input w-44 uppercase" placeholder="Team join code" required />
                <button class="btn btn-light" :disabled="join.processing">Request to join</button>
            </form>
            <button class="btn btn-primary" @click="creating = true">+ Create team</button>
        </div>
    </div>
    <p v-if="join.errors.code" class="error -mt-4 mb-4 text-right">{{ join.errors.code }}</p>

    <section v-if="invitations.length" class="card mb-6 border-blue-200 bg-blue-50/50">
        <h2 class="border-b border-blue-100 px-4 py-3 font-semibold">Invitations for you</h2>
        <div v-for="inv in invitations" :key="inv.id" class="flex flex-wrap items-center gap-3 px-4 py-3 text-sm">
            <span class="flex-1"><b>{{ inv.sender.name }}</b> invited you to join <b>{{ inv.team.name }}</b> as {{ inv.role }} · {{ ago(inv.created_at) }}</span>
            <Link :href="route('invitations.accept', inv.id)" method="post" as="button" class="btn btn-primary btn-sm">Accept</Link>
            <Link :href="route('invitations.decline', inv.id)" method="post" as="button" class="btn btn-light btn-sm">Decline</Link>
        </div>
    </section>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <Link v-for="t in teams" :key="t.id" :href="route('teams.show', t.id)" class="card p-5 hover:shadow">
            <div class="flex items-start justify-between">
                <h3 class="font-semibold">{{ t.name }}</h3>
                <span class="badge" :class="ROLE_CLS[t.pivot.role]">{{ t.pivot.role }}</span>
            </div>
            <p class="mt-1 line-clamp-2 text-sm text-slate-500">{{ t.description || 'No description' }}</p>
            <div class="mt-4 flex gap-4 text-xs text-slate-500">
                <span>👥 {{ t.members_count }} members</span><span>◫ {{ t.projects_count }} projects</span><span>Owner: {{ t.owner.name }}</span>
            </div>
        </Link>
        <div v-if="!teams.length" class="card col-span-full p-10 text-center text-sm text-slate-500">
            You are not in any team yet. Create one or request to join with a team code.
        </div>
    </div>

    <section v-if="requests.length" class="card mt-6">
        <h2 class="border-b border-slate-200 px-4 py-3 font-semibold">My join requests</h2>
        <div v-for="r in requests" :key="r.id" class="flex items-center gap-3 px-4 py-2 text-sm">
            <span class="flex-1">{{ r.team.name }} · {{ ago(r.created_at) }}</span>
            <span class="badge" :class="statusCls[r.status]">{{ r.status }}</span>
            <Link v-if="r.status === 'pending'" :href="route('invitations.destroy', r.id)" method="delete" as="button" class="btn btn-light btn-sm">Cancel</Link>
        </div>
    </section>

    <Modal v-if="creating" title="Create team" @close="creating = false">
        <form class="space-y-4" @submit.prevent="form.post(route('teams.store'))">
            <div>
                <label class="label">Team name</label>
                <input v-model="form.name" class="input" required autofocus />
                <p class="error">{{ form.errors.name }}</p>
            </div>
            <div>
                <label class="label">Description</label>
                <textarea v-model="form.description" class="input" rows="3" />
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" class="btn btn-light" @click="creating = false">Cancel</button>
                <button class="btn btn-primary" :disabled="form.processing">Create</button>
            </div>
        </form>
    </Modal>
</template>
