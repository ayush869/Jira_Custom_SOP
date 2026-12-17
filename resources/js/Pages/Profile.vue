<script setup>
import { ref, watch } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import QRCode from 'qrcode';
import Avatar from '@/Components/Avatar.vue';
import Pagination from '@/Components/Pagination.vue';
import { ago } from '@/utils';

const props = defineProps({ twoFactor: Object, recoveryCodes: Array, sessions: Array, events: Object });
const user = usePage().props.auth.user;
const form = useForm({ name: user.name, email: user.email, password: '', password_confirmation: '', current_password: '' });
const submit = () => form.put(route('profile.update'), { preserveScroll: true, onSuccess: () => form.reset('password', 'password_confirmation', 'current_password') });

const confirm = useForm({ password: '' });
const pending = ref(null);
const ask = (action) => {
    confirm.reset();
    confirm.clearErrors();
    pending.value = action;
};
const ACTIONS = {
    enable: ['post', 'profile.2fa.enable', 'Turn on two-step verification'],
    recovery: ['post', 'profile.2fa.recovery', 'Generate new recovery codes'],
    disable: ['delete', 'profile.2fa.disable', 'Turn off two-step verification'],
    sessions: ['delete', 'profile.sessions.destroy', 'Log out other sessions'],
};
const runConfirmed = () => {
    const [method, name] = ACTIONS[pending.value];
    confirm[method](route(name), { preserveScroll: true, onSuccess: () => (pending.value = null), onFinish: () => confirm.reset() });
};

const code = useForm({ code: '' });
const confirmCode = () => code.post(route('profile.2fa.confirm'), { preserveScroll: true, onFinish: () => code.reset() });

const qr = ref('');
watch(() => props.twoFactor.uri, async (uri) => (qr.value = uri ? await QRCode.toDataURL(uri, { margin: 1, width: 180 }) : ''), { immediate: true });

const EVENTS = {
    login: ['Signed in', 'text-[#216e4e]'], logout: ['Signed out', 'text-muted'], failed: ['Failed sign-in attempt', 'text-red-700'],
    lockout: ['Sign-in blocked (too many attempts)', 'text-red-700'], '2fa_failed': ['Wrong two-step code', 'text-red-700'],
    '2fa_locked': ['Two-step verification locked', 'text-red-700'], '2fa_enabled': ['Two-step verification turned on', 'text-[#216e4e]'],
    '2fa_disabled': ['Two-step verification turned off', 'text-[#a54800]'], recovery_code_used: ['Recovery code used', 'text-[#a54800]'],
    password_changed: ['Password changed', 'text-ink'], password_reset: ['Password reset by email', 'text-ink'], email_changed: ['Email changed', 'text-ink'],
    email_verified: ['Email verified', 'text-ink'], registered: ['Account created', 'text-ink'], sessions_revoked: ['Other sessions logged out', 'text-ink'],
};
const device = (ua = '') => {
    const browser = ua.match(/(Edg|OPR|Chrome|Firefox|Safari)\/[\d.]+/)?.[1]?.replace('Edg', 'Edge').replace('OPR', 'Opera') ?? 'Unknown browser';
    const os = ua.match(/Windows|Mac OS X|Android|iPhone|iPad|Linux/)?.[0]?.replace('Mac OS X', 'macOS') ?? 'Unknown OS';
    return `${browser} on ${os}`;
};
const copyCodes = () => navigator.clipboard?.writeText(props.recoveryCodes.join('\n'));
const needsCurrent = () => form.password || form.email !== user.email;
</script>

<template>
    <Head title="Profile" />
    <div class="mx-auto max-w-3xl space-y-6">
        <div class="flex items-center gap-5 rounded bg-surface p-6">
            <Avatar :user="user" size="size-20 text-2xl" />
            <div>
                <h1 class="text-2xl font-medium">{{ user.name }}</h1>
                <p class="text-muted">{{ user.email }} <span v-if="!user.verified" class="ml-2 rounded-[3px] bg-[#fff7d6] px-1.5 py-0.5 text-xs font-semibold text-[#a54800]">UNVERIFIED</span></p>
            </div>
        </div>

        <form class="card divide-y divide-line" @submit.prevent="submit">
            <div class="grid gap-6 p-6 md:grid-cols-[200px_1fr]">
                <div><h2 class="font-semibold">About you</h2><p class="mt-1 text-xs text-muted">Your name and email are visible to your teammates. Changing your email requires verifying the new address.</p></div>
                <div class="space-y-4">
                    <div><label class="label">Full name</label><input v-model="form.name" class="input" autocomplete="name" /><p class="error">{{ form.errors.name }}</p></div>
                    <div><label class="label">Email address</label><input v-model="form.email" type="email" class="input" autocomplete="email" /><p class="error">{{ form.errors.email }}</p></div>
                </div>
            </div>
            <div class="grid gap-6 p-6 md:grid-cols-[200px_1fr]">
                <div><h2 class="font-semibold">Password</h2><p class="mt-1 text-xs text-muted">Leave blank to keep your current password. Changing it signs you out everywhere else.</p></div>
                <div class="space-y-4">
                    <div><label class="label">New password</label><input v-model="form.password" type="password" class="input" autocomplete="new-password" /><p class="mt-1 text-xs text-muted">At least 8 characters with upper and lower case letters and a number.</p><p class="error">{{ form.errors.password }}</p></div>
                    <div><label class="label">Confirm new password</label><input v-model="form.password_confirmation" type="password" class="input" autocomplete="new-password" /></div>
                    <div v-if="needsCurrent()"><label class="label">Current password</label><input v-model="form.current_password" type="password" class="input" autocomplete="current-password" required /><p class="error">{{ form.errors.current_password }}</p></div>
                </div>
            </div>
            <div class="flex justify-end p-4"><button class="btn btn-primary" :disabled="form.processing || !form.isDirty">Save changes</button></div>
        </form>

        <section class="card divide-y divide-line">
            <div class="grid gap-6 p-6 md:grid-cols-[200px_1fr]">
                <div>
                    <h2 class="font-semibold">Two-step verification</h2>
                    <p class="mt-1 text-xs text-muted">Protects your account even if your password is stolen. Uses an authenticator app such as Google Authenticator, Microsoft Authenticator or 1Password.</p>
                </div>
                <div class="space-y-4">
                    <template v-if="twoFactor.enabled">
                        <p class="flex items-center gap-2 text-sm"><span class="size-2 rounded-full bg-[#22a06b]" /> <b>On.</b> You have {{ twoFactor.remaining }} unused recovery code(s).</p>
                        <div class="flex gap-2">
                            <button class="btn btn-subtle border border-line" @click="ask('recovery')">New recovery codes</button>
                            <button class="btn btn-subtle border border-line text-red-700" @click="ask('disable')">Turn off</button>
                        </div>
                    </template>
                    <template v-else-if="twoFactor.pending">
                        <p class="text-sm">Scan this QR code with your authenticator app, then enter the 6-digit code it shows.</p>
                        <div class="flex flex-wrap items-start gap-5">
                            <img v-if="qr" :src="qr" alt="Two-step verification QR code" class="size-[180px] rounded border border-line" />
                            <div class="min-w-0 flex-1 space-y-3">
                                <div><p class="label">Or enter this key manually</p><code class="block break-all rounded-[3px] bg-surface px-2 py-1.5 font-mono text-xs">{{ twoFactor.secret }}</code></div>
                                <form class="flex gap-2" @submit.prevent="confirmCode">
                                    <input v-model="code.code" class="input w-32 text-center font-mono tracking-widest" inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="000000" required />
                                    <button class="btn btn-primary" :disabled="code.processing">Confirm</button>
                                </form>
                                <p class="error">{{ code.errors.code }}</p>
                            </div>
                        </div>
                    </template>
                    <template v-else>
                        <p class="flex items-center gap-2 text-sm"><span class="size-2 rounded-full bg-[#c9372c]" /> <b>Off.</b> Anyone with your password can sign in.</p>
                        <button class="btn btn-primary" @click="ask('enable')">Turn on</button>
                    </template>

                    <div v-if="recoveryCodes?.length" class="rounded-[3px] border border-[#f5cd47] bg-[#fff7d6] p-4">
                        <p class="text-sm font-semibold">Save these recovery codes now</p>
                        <p class="mb-3 text-xs text-subtle">Each code works once if you lose your phone. They will not be shown again.</p>
                        <div class="grid grid-cols-2 gap-1 font-mono text-sm"><span v-for="c in recoveryCodes" :key="c">{{ c }}</span></div>
                        <button class="btn btn-subtle mt-3 border border-line bg-white" @click="copyCodes">Copy codes</button>
                    </div>
                </div>
            </div>
        </section>

        <section class="card">
            <div class="flex items-center justify-between border-b border-line px-6 py-4">
                <div><h2 class="font-semibold">Where you're signed in</h2><p class="mt-0.5 text-xs text-muted">If you don't recognise a session, log it out and change your password.</p></div>
                <button v-if="sessions.length > 1" class="btn btn-subtle border border-line" @click="ask('sessions')">Log out other sessions</button>
            </div>
            <ul class="divide-y divide-line">
                <li v-for="s in sessions" :key="s.last_active + s.ip" class="flex items-center justify-between px-6 py-3 text-sm">
                    <div><p class="font-medium">{{ device(s.agent) }}</p><p class="text-xs text-muted">{{ s.ip }}</p></div>
                    <span v-if="s.current" class="rounded-[3px] bg-[#dcfff1] px-1.5 py-0.5 text-xs font-semibold text-[#216e4e]">THIS DEVICE</span>
                    <span v-else class="text-xs text-muted">Active {{ ago(s.last_active) }}</span>
                </li>
            </ul>
        </section>

        <section class="card">
            <div class="border-b border-line px-6 py-4"><h2 class="font-semibold">Recent security activity</h2></div>
            <ul class="divide-y divide-line">
                <li v-for="e in events.data" :key="e.id" class="flex items-center justify-between gap-4 px-6 py-2.5 text-sm">
                    <div class="min-w-0"><p :class="EVENTS[e.event]?.[1]">{{ EVENTS[e.event]?.[0] ?? e.event }}</p><p class="truncate text-xs text-muted">{{ device(e.user_agent) }} · {{ e.ip }}</p></div>
                    <span class="shrink-0 text-xs text-muted">{{ ago(e.created_at) }}</span>
                </li>
                <li v-if="!events.data.length" class="px-6 py-4 text-sm text-muted">No activity yet.</li>
            </ul>
            <div class="px-6"><Pagination :data="events" /></div>
        </section>
    </div>

    <Transition enter-from-class="opacity-0" leave-to-class="opacity-0" enter-active-class="transition-opacity duration-150" leave-active-class="transition-opacity duration-150">
        <div v-if="pending" class="fixed inset-0 z-50 flex items-center justify-center bg-ink/50 p-4" @click.self="pending = null">
            <form class="w-full max-w-sm rounded bg-white p-6 shadow-xl" @submit.prevent="runConfirmed">
                <h3 class="text-lg font-medium">{{ ACTIONS[pending][2] }}</h3>
                <p class="mt-1 mb-4 text-sm text-muted">For your security, confirm your password to continue.</p>
                <input v-model="confirm.password" type="password" class="input" autocomplete="current-password" placeholder="Current password" required autofocus />
                <p class="error">{{ confirm.errors.password }}</p>
                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" class="btn btn-subtle" @click="pending = null">Cancel</button>
                    <button class="btn btn-primary" :disabled="confirm.processing">Confirm</button>
                </div>
            </form>
        </div>
    </Transition>
</template>
