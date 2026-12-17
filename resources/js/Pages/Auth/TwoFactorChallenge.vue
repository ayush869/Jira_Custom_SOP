<script setup>
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import GuestLayout from '@/Layouts/GuestLayout.vue';

defineOptions({ layout: GuestLayout });
const recovery = ref(false);
const form = useForm({ code: '', recovery_code: '' });
const toggle = () => {
    recovery.value = !recovery.value;
    form.reset();
    form.clearErrors();
};
const submit = () => form.post(route('two-factor.login'), { onFinish: () => form.reset() });
</script>

<template>
    <Head title="Two-step verification" />
    <h2 class="mb-2 text-center font-semibold text-subtle">Two-step verification</h2>
    <p class="mb-6 text-center text-sm text-muted">
        {{ recovery ? 'Enter one of your emergency recovery codes.' : 'Enter the 6-digit code from your authenticator app.' }}
    </p>
    <form class="space-y-4" @submit.prevent="submit">
        <div v-if="!recovery">
            <label class="label">Authentication code</label>
            <input v-model="form.code" class="input h-10 text-center font-mono text-lg tracking-[0.4em]" inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="000000" required autofocus />
            <p class="error">{{ form.errors.code }}</p>
        </div>
        <div v-else>
            <label class="label">Recovery code</label>
            <input v-model="form.recovery_code" class="input h-10 font-mono" autocomplete="off" placeholder="xxxxx-xxxxx" required autofocus />
            <p class="error">{{ form.errors.recovery_code }}</p>
        </div>
        <button class="btn btn-primary h-10 w-full" :disabled="form.processing">Verify</button>
    </form>
    <div class="mt-6 flex justify-between border-t border-line pt-5 text-sm">
        <button type="button" class="link" @click="toggle">{{ recovery ? 'Use authenticator code' : 'Use a recovery code' }}</button>
        <Link :href="route('login')" class="link">Back to log in</Link>
    </div>
</template>
