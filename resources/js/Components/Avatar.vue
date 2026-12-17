<script setup>
import { computed } from 'vue';

const props = defineProps({ user: Object, size: { type: String, default: 'h-7 w-7 text-xs' } });
const colors = ['bg-blue-500', 'bg-emerald-500', 'bg-violet-500', 'bg-rose-500', 'bg-amber-500', 'bg-teal-500', 'bg-indigo-500', 'bg-pink-500'];
const initials = computed(() => props.user?.name.split(' ').map((p) => p[0]).slice(0, 2).join('').toUpperCase());
const color = computed(() => colors[[...(props.user?.name ?? '')].reduce((a, c) => a + c.charCodeAt(0), 0) % colors.length]);
</script>

<template>
    <span v-if="user" :title="user.name" class="inline-flex shrink-0 items-center justify-center rounded-full font-semibold text-white" :class="[size, color]">{{ initials }}</span>
    <span v-else title="Unassigned" class="inline-flex shrink-0 items-center justify-center rounded-full border border-dashed border-slate-300 text-slate-400" :class="size">?</span>
</template>
