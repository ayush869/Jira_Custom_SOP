<script setup>
defineProps({ priority: String, label: Boolean });
const icons = {
    highest: ['#ff5630', 'M6 12l6-5 6 5M6 18l6-5 6 5'],
    high: ['#ff7452', 'M6 15l6-6 6 6'],
    medium: ['#ffab00', 'M5 9h14M5 15h14'],
    low: ['#0065ff', 'M6 9l6 6 6-6'],
    lowest: ['#2684ff', 'M6 6l6 5 6-5M6 12l6 5 6-5'],
};
</script>

<template>
    <span class="inline-flex items-center gap-1.5 capitalize" :title="`Priority: ${priority}`">
        <svg viewBox="0 0 24 24" class="size-4 shrink-0" fill="none" :stroke="icons[priority]?.[0]" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path :d="icons[priority]?.[1]" /></svg>
        <span v-if="label">{{ priority }}</span>
    </span>
</template>
