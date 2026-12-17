<script setup>
import { TYPES } from '@/utils';

defineProps({ type: String });
</script>

<template>
    <span :title="TYPES[type]?.label" class="inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-sm text-[10px] text-white" :class="TYPES[type]?.cls">{{ TYPES[type]?.icon }}</span>
</template>
