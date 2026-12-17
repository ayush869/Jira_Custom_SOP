<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({ title: String, crumbs: { type: Array, default: () => [] } });
</script>

<template>
    <div class="mb-6">
        <nav v-if="crumbs.length" class="mb-2 flex items-center gap-1.5 text-sm text-muted">
            <template v-for="([label, href], i) in crumbs" :key="i">
                <span v-if="i" class="text-line">/</span>
                <Link v-if="href" :href="href" class="hover:text-ink hover:underline">{{ label }}</Link>
                <span v-else>{{ label }}</span>
            </template>
        </nav>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-medium tracking-tight">{{ title }}<slot name="after-title" /></h1>
            <div class="flex flex-wrap items-center gap-2"><slot name="actions" /></div>
        </div>
        <div v-if="$slots.default" class="mt-4 flex flex-wrap items-center gap-2"><slot /></div>
    </div>
</template>
