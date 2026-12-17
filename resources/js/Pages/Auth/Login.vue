<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import GuestLayout from '@/Layouts/GuestLayout.vue';

defineOptions({ layout: GuestLayout });
const form = useForm({ email: '', password: '', remember: true });
const submit = () => form.post(route('login'), { onFinish: () => form.reset('password') });
</script>

<template>
    <Head title="Log in" />
    <h2 class="mb-6 text-center font-semibold text-subtle">Log in to continue</h2>
    <p v-if="$page.props.flash.success" class="mb-4 rounded-[3px] bg-[#dcfff1] px-3 py-2 text-sm text-[#216e4e]">{{ $page.props.flash.success }}</p>
    <form class="space-y-4" @submit.prevent="submit">
        <div>
            <label class="label">Email</label>
            <input v-model="form.email" type="email" class="input h-10" placeholder="Enter your email" required autofocus />
            <p class="error">{{ form.errors.email }}</p>
        </div>
        <div>
            <div class="flex items-center justify-between"><label class="label">Password</label><Link :href="route('password.request')" class="link mb-1 text-xs">Forgot password?</Link></div>
            <input v-model="form.password" type="password" class="input h-10" placeholder="Enter password" required />
        </div>
        <label class="flex items-center gap-2 text-sm text-subtle"><input v-model="form.remember" type="checkbox" class="accent-brand" /> Remember me</label>
        <button class="btn btn-primary h-10 w-full" :disabled="form.processing">Log in</button>
    </form>
    <div class="mt-6 border-t border-line pt-5 text-center text-sm">
        <Link :href="route('register')" class="link">Create an account</Link>
    </div>
</template>
