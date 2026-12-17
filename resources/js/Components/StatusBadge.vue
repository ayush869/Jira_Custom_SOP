<script setup>
import { CATEGORY } from '@/utils';

defineProps({ status: Object });
</script>

<template>
    <span v-if="status" class="lozenge" :class="CATEGORY[status.category]?.cls">{{ status.name }}</span>
</template>
