<script setup>
import { computed } from 'vue';

const props = defineProps({ user: Object, size: { type: String, default: 'size-6 text-[10px]' } });
const colors = ['bg-[#0052cc]', 'bg-[#00875a]', 'bg-[#5243aa]', 'bg-[#de350b]', 'bg-[#ff8b00]', 'bg-[#00a3bf]', 'bg-[#42526e]', 'bg-[#6554c0]'];
const initials = computed(() => props.user?.name.split(' ').map((p) => p[0]).slice(0, 2).join('').toUpperCase());
const color = computed(() => colors[[...(props.user?.name ?? '')].reduce((a, c) => a + c.charCodeAt(0), 0) % colors.length]);
</script>

<template>
    <span v-if="user" :title="user.name" class="inline-flex shrink-0 items-center justify-center rounded-full font-semibold text-white select-none" :class="[size, color]">{{ initials }}</span>
    <span v-else title="Unassigned" class="inline-flex shrink-0 items-center justify-center rounded-full bg-[#dfe1e6] text-[#6b778c]" :class="size">
        <svg viewBox="0 0 24 24" class="size-3/5" fill="currentColor"><circle cx="12" cy="8" r="4" /><path d="M4 21a8 8 0 0 1 16 0z" /></svg>
    </span>
</template>
