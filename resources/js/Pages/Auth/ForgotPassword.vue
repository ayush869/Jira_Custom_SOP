<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import GuestLayout from '@/Layouts/GuestLayout.vue';

defineOptions({ layout: GuestLayout });
defineProps({ status: String });
const form = useForm({ email: '' });
</script>

<template>
    <Head title="Forgot password" />
    <h2 class="mb-2 text-center font-semibold text-subtle">Can't log in?</h2>
    <p class="mb-6 text-center text-sm text-muted">Enter your email and we'll send you a link to reset your password.</p>
    <p v-if="status" class="mb-4 rounded-[3px] bg-[#dcfff1] px-3 py-2 text-sm text-[#216e4e]">{{ status }}</p>
    <form class="space-y-4" @submit.prevent="form.post(route('password.email'))">
        <div>
            <label class="label">Email</label>
            <input v-model="form.email" type="email" class="input h-10" placeholder="Enter your email" required autofocus />
            <p class="error">{{ form.errors.email }}</p>
        </div>
        <button class="btn btn-primary h-10 w-full" :disabled="form.processing">Send reset link</button>
    </form>
    <div class="mt-6 border-t border-line pt-5 text-center text-sm">
        <Link :href="route('login')" class="link">Return to log in</Link>
    </div>
</template>
