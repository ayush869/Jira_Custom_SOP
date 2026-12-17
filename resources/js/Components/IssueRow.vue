<script setup>
import { Link } from '@inertiajs/vue3';
import Avatar from './Avatar.vue';
import TypeIcon from './TypeIcon.vue';
import PriorityIcon from './PriorityIcon.vue';
import StatusBadge from './StatusBadge.vue';

defineProps({ issue: Object, draggable: Boolean });
</script>

<template>
    <div class="group flex items-center gap-3 border-b border-slate-100 bg-white px-3 py-2 text-sm last:border-0 hover:bg-slate-50" :draggable="draggable">
        <TypeIcon :type="issue.type" />
        <Link :href="route('issues.show', issue.id)" class="w-20 shrink-0 text-xs font-medium text-slate-500 hover:underline">{{ issue.key }}</Link>
        <Link :href="route('issues.show', issue.id)" class="min-w-0 flex-1 truncate hover:text-blue-600">{{ issue.title }}</Link>
        <slot />
        <StatusBadge :status="issue.status" />
        <span v-if="issue.story_points != null" class="rounded-full bg-slate-200 px-2 text-xs">{{ issue.story_points }}</span>
        <PriorityIcon :priority="issue.priority" />
        <Avatar :user="issue.assignee" size="h-6 w-6 text-[10px]" />
    </div>
</template>
