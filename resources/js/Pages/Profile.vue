<script setup>
import { Head, useForm, usePage } from '@inertiajs/vue3';
import Avatar from '@/Components/Avatar.vue';

const user = usePage().props.auth.user;
const form = useForm({ name: user.name, email: user.email, password: '', password_confirmation: '' });
const submit = () => form.put(route('profile.update'), { preserveScroll: true, onSuccess: () => form.reset('password', 'password_confirmation') });
</script>

<template>
    <Head title="Profile" />
    <div class="mx-auto max-w-3xl">
        <div class="mb-8 flex items-center gap-5 rounded bg-surface p-6">
            <Avatar :user="user" size="size-20 text-2xl" />
            <div>
                <h1 class="text-2xl font-medium">{{ user.name }}</h1>
                <p class="text-muted">{{ user.email }}</p>
            </div>
        </div>
        <form class="card divide-y divide-line" @submit.prevent="submit">
            <div class="grid gap-6 p-6 md:grid-cols-[200px_1fr]">
                <div><h2 class="font-semibold">About you</h2><p class="mt-1 text-xs text-muted">Your name and email are visible to your teammates.</p></div>
                <div class="space-y-4">
                    <div><label class="label">Full name</label><input v-model="form.name" class="input" /><p class="error">{{ form.errors.name }}</p></div>
                    <div><label class="label">Email address</label><input v-model="form.email" type="email" class="input" /><p class="error">{{ form.errors.email }}</p></div>
                </div>
            </div>
            <div class="grid gap-6 p-6 md:grid-cols-[200px_1fr]">
                <div><h2 class="font-semibold">Security</h2><p class="mt-1 text-xs text-muted">Leave blank to keep your current password.</p></div>
                <div class="space-y-4">
                    <div><label class="label">New password</label><input v-model="form.password" type="password" class="input" /><p class="error">{{ form.errors.password }}</p></div>
                    <div><label class="label">Confirm new password</label><input v-model="form.password_confirmation" type="password" class="input" /></div>
                </div>
            </div>
            <div class="flex justify-end p-4"><button class="btn btn-primary" :disabled="form.processing || !form.isDirty">Save changes</button></div>
        </form>
    </div>
</template>
