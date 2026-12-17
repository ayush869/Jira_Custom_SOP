<script setup>
import { TYPES } from '@/utils';

defineProps({ type: String, size: { type: String, default: 'size-4' } });
const icons = {
    epic: ['bg-[#904ee2]', '<path fill="currentColor" d="M13 3 6 13h5l-1 8 7-10h-5z"/>'],
    story: ['bg-[#63ba3c]', '<path fill="currentColor" d="M7 4h10v16l-5-3.5L7 20z"/>'],
    task: ['bg-[#4bade8]', '<path fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" d="m6 12.5 4 4 8-9"/>'],
    bug: ['bg-[#e5493a]', '<circle fill="currentColor" cx="12" cy="12" r="5"/>'],
    subtask: ['bg-[#4bade8]', '<rect fill="none" stroke="currentColor" stroke-width="2.5" x="5" y="5" width="8" height="8" rx="1"/><rect fill="currentColor" x="11" y="11" width="8" height="8" rx="1"/>'],
};
</script>

<template>
    <span :title="TYPES[type]" class="inline-flex shrink-0 items-center justify-center rounded-[3px] text-white" :class="[size, icons[type]?.[0]]">
        <svg viewBox="0 0 24 24" class="size-[75%]" v-html="icons[type]?.[1]" />
    </span>
</template>
