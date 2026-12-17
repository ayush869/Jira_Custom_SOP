<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({ links: Array });
</script>

<template>
    <div v-if="links?.length > 3" class="flex flex-wrap gap-1">
        <component :is="l.url ? Link : 'span'" v-for="(l, i) in links" :key="i" :href="l.url" preserve-scroll
            class="rounded px-3 py-1 text-sm" :class="l.active ? 'bg-blue-600 text-white' : l.url ? 'bg-white hover:bg-slate-100' : 'text-slate-400'" v-html="l.label" />
    </div>
</template>
