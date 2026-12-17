<script setup>
import { PRIORITIES } from '@/utils';

defineProps({ priority: String });
</script>

<template>
    <span :title="`Priority: ${priority}`" class="inline-block w-4 text-center font-bold" :class="PRIORITIES[priority]?.cls">{{ PRIORITIES[priority]?.icon }}</span>
</template>
