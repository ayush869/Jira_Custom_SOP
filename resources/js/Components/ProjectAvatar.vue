<script setup>
defineProps({ project: Object, size: { type: String, default: 'size-6 text-[10px]' } });
</script>

<template>
    <span class="inline-flex shrink-0 items-center justify-center rounded-[3px] bg-[#344563] font-bold text-white select-none" :class="size">{{ project.key?.slice(0, 2) }}</span>
</template>
