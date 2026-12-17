<script setup>
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import GuestLayout from '@/Layouts/GuestLayout.vue';

defineOptions({ layout: GuestLayout });
defineProps({ status: String });
const form = useForm({});
const email = usePage().props.auth.user?.email;
</script>

<template>
    <Head title="Verify your email" />
    <h2 class="mb-2 text-center font-semibold text-subtle">Verify your email</h2>
    <p class="mb-6 text-center text-sm text-muted">
        We sent a verification link to <span class="font-medium text-ink">{{ email }}</span>. Open it to activate your account.
    </p>
    <p v-if="status" class="mb-4 rounded-[3px] bg-[#dcfff1] px-3 py-2 text-sm text-[#216e4e]">{{ status }}</p>
    <form @submit.prevent="form.post(route('verification.send'))">
        <button class="btn btn-primary h-10 w-full" :disabled="form.processing">Resend verification email</button>
    </form>
    <div class="mt-6 flex justify-between border-t border-line pt-5 text-sm">
        <Link :href="route('profile')" class="link">Change email</Link>
        <Link :href="route('logout')" method="post" as="button" class="link">Log out</Link>
    </div>
</template>
