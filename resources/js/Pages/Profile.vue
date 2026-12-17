<script setup>
import { Head, useForm, usePage } from '@inertiajs/vue3';

const user = usePage().props.auth.user;
const form = useForm({ name: user.name, email: user.email, password: '', password_confirmation: '' });
const submit = () => form.put(route('profile.update'), { preserveScroll: true, onSuccess: () => form.reset('password', 'password_confirmation') });
</script>

<template>
    <Head title="Profile" />
    <h1 class="mb-6 text-2xl font-semibold">Profile</h1>
    <form class="card max-w-lg space-y-4 p-6" @submit.prevent="submit">
        <div v-for="[field, label, type] in [['name', 'Full name', 'text'], ['email', 'Email', 'email'], ['password', 'New password (optional)', 'password'], ['password_confirmation', 'Confirm new password', 'password']]" :key="field">
            <label class="label">{{ label }}</label>
            <input v-model="form[field]" :type="type" class="input" />
            <p class="error">{{ form.errors[field] }}</p>
        </div>
        <button class="btn btn-primary" :disabled="form.processing">Save changes</button>
    </form>
</template>
