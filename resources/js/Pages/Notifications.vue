<script setup>
import { Head, Link } from '@inertiajs/vue3';
import Icon from '@/Components/Icon.vue';
import PageHeader from '@/Components/PageHeader.vue';
import Pagination from '@/Components/Pagination.vue';
import { ago } from '@/utils';

defineProps({ notifications: Object });
</script>

<template>
    <Head title="Notifications" />
    <div class="mx-auto max-w-3xl">
        <PageHeader title="Notifications">
            <template #actions>
                <Link :href="route('notifications.readAll')" method="post" as="button" class="btn btn-default" preserve-scroll><Icon name="check" size="14" />Mark all as read</Link>
            </template>
        </PageHeader>
        <div class="card overflow-hidden">
            <a v-for="n in notifications.data" :key="n.id" :href="route('notifications.open', n.id)" class="flex items-start gap-3 border-b border-line px-5 py-4 transition-colors last:border-0 hover:bg-hover">
                <span class="mt-1.5 size-2 shrink-0 rounded-full" :class="n.read_at ? 'bg-transparent' : 'bg-brand'" />
                <span class="flex-1" :class="n.read_at ? 'text-subtle' : 'font-medium'">{{ n.title }}</span>
                <span class="shrink-0 text-xs text-muted">{{ ago(n.created_at) }}</span>
            </a>
            <p v-if="!notifications.data.length" class="empty">You're all caught up.</p>
        </div>
        <Pagination :data="notifications" />
    </div>
</template>
