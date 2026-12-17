<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import GuestLayout from '@/Layouts/GuestLayout.vue';

defineOptions({ layout: GuestLayout });
const form = useForm({ email: '', password: '', remember: true });
const submit = () => form.post(route('login'), { onFinish: () => form.reset('password') });
</script>

<template>
    <Head title="Log in" />
    <h2 class="mb-4 text-xl font-semibold">Log in to your account</h2>
    <form class="space-y-4" @submit.prevent="submit">
        <div>
            <label class="label">Email</label>
            <input v-model="form.email" type="email" class="input" required autofocus />
            <p class="error">{{ form.errors.email }}</p>
        </div>
        <div>
            <label class="label">Password</label>
            <input v-model="form.password" type="password" class="input" required />
        </div>
        <label class="flex items-center gap-2 text-sm"><input v-model="form.remember" type="checkbox" /> Remember me</label>
        <button class="btn btn-primary w-full" :disabled="form.processing">Log in</button>
    </form>
    <p class="mt-4 text-center text-sm">No account? <Link :href="route('register')" class="link">Register</Link></p>
</template>
