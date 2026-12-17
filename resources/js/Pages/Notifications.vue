<script setup>
import { Head, Link } from '@inertiajs/vue3';
import Pagination from '@/Components/Pagination.vue';
import { ago } from '@/utils';

defineProps({ notifications: Object });
</script>

<template>
    <Head title="Notifications" />
    <div class="mb-6 flex items-center justify-between">
        <h1 class="text-2xl font-semibold">Notifications</h1>
        <Link :href="route('notifications.readAll')" method="post" as="button" class="btn btn-light" preserve-scroll>Mark all as read</Link>
    </div>
    <div class="card divide-y divide-slate-100">
        <a v-for="n in notifications.data" :key="n.id" :href="route('notifications.open', n.id)" class="flex items-center gap-3 px-4 py-3 text-sm hover:bg-slate-50">
            <span class="h-2 w-2 shrink-0 rounded-full" :class="n.read_at ? 'bg-transparent' : 'bg-blue-600'" />
            <span class="flex-1" :class="{ 'font-medium': !n.read_at }">{{ n.title }}</span>
            <span class="text-xs text-slate-400">{{ ago(n.created_at) }}</span>
        </a>
        <p v-if="!notifications.data.length" class="p-8 text-center text-sm text-slate-500">You're all caught up.</p>
    </div>
    <div class="mt-4"><Pagination :links="notifications.links" /></div>
</template>
