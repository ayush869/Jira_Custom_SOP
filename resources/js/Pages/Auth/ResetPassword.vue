<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import GuestLayout from '@/Layouts/GuestLayout.vue';

defineOptions({ layout: GuestLayout });
const props = defineProps({ token: String, email: String });
const form = useForm({ token: props.token, email: props.email ?? '', password: '', password_confirmation: '' });
const submit = () => form.post(route('password.update'), { onFinish: () => form.reset('password', 'password_confirmation') });
</script>

<template>
    <Head title="Reset password" />
    <h2 class="mb-6 text-center font-semibold text-subtle">Choose a new password</h2>
    <form class="space-y-4" @submit.prevent="submit">
        <div>
            <label class="label">Email</label>
            <input v-model="form.email" type="email" class="input h-10" required />
            <p class="error">{{ form.errors.email }}</p>
        </div>
        <div>
            <label class="label">New password</label>
            <input v-model="form.password" type="password" class="input h-10" placeholder="8+ chars, upper &amp; lower case, a number" required autofocus />
            <p class="error">{{ form.errors.password }}</p>
        </div>
        <div>
            <label class="label">Confirm password</label>
            <input v-model="form.password_confirmation" type="password" class="input h-10" required />
        </div>
        <button class="btn btn-primary h-10 w-full" :disabled="form.processing">Reset password</button>
    </form>
</template>
