<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import GuestLayout from '@/Layouts/GuestLayout.vue';

defineOptions({ layout: GuestLayout });
const form = useForm({ name: '', email: '', password: '', password_confirmation: '' });
const fields = [['name', 'Full name', 'text'], ['email', 'Email', 'email'], ['password', 'Password', 'password'], ['password_confirmation', 'Confirm password', 'password']];
const submit = () => form.post(route('register'), { onFinish: () => form.reset('password', 'password_confirmation') });
</script>

<template>
    <Head title="Sign up" />
    <h2 class="mb-6 text-center font-semibold text-subtle">Sign up to continue</h2>
    <form class="space-y-4" @submit.prevent="submit">
        <div v-for="[field, label, type] in fields" :key="field">
            <label class="label">{{ label }}</label>
            <input v-model="form[field]" :type="type" class="input h-10" required />
            <p class="error">{{ form.errors[field] }}</p>
        </div>
        <button class="btn btn-primary h-10 w-full" :disabled="form.processing">Sign up</button>
    </form>
    <div class="mt-6 border-t border-line pt-5 text-center text-sm">
        <Link :href="route('login')" class="link">Already have an account? Log in</Link>
    </div>
</template>
