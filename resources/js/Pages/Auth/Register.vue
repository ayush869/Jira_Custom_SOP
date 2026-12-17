<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import GuestLayout from '@/Layouts/GuestLayout.vue';

defineOptions({ layout: GuestLayout });
const form = useForm({ name: '', email: '', password: '', password_confirmation: '' });
const submit = () => form.post(route('register'), { onFinish: () => form.reset('password', 'password_confirmation') });
</script>

<template>
    <Head title="Register" />
    <h2 class="mb-4 text-xl font-semibold">Create your account</h2>
    <form class="space-y-4" @submit.prevent="submit">
        <div v-for="[field, label, type] in [['name', 'Full name', 'text'], ['email', 'Email', 'email'], ['password', 'Password', 'password'], ['password_confirmation', 'Confirm password', 'password']]" :key="field">
            <label class="label">{{ label }}</label>
            <input v-model="form[field]" :type="type" class="input" required />
            <p class="error">{{ form.errors[field] }}</p>
        </div>
        <button class="btn btn-primary w-full" :disabled="form.processing">Register</button>
    </form>
    <p class="mt-4 text-center text-sm">Already registered? <Link :href="route('login')" class="link">Log in</Link></p>
</template>
