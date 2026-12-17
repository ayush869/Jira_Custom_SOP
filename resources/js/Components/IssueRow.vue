<script setup>
import Avatar from './Avatar.vue';
import TypeIcon from './TypeIcon.vue';
import PriorityIcon from './PriorityIcon.vue';
import StatusBadge from './StatusBadge.vue';
import { openIssue } from '@/utils';

defineProps({ issue: Object, draggable: Boolean, showProject: Boolean });
</script>

<template>
    <div class="group flex h-10 cursor-pointer items-center gap-3 border-b border-line bg-white px-3 text-sm transition-colors duration-150 last:border-b-0 hover:bg-hover"
        :draggable="draggable" @click="openIssue(issue.id)">
        <TypeIcon :type="issue.type" />
        <span class="w-20 shrink-0 text-xs font-medium text-muted group-hover:text-brand">{{ issue.key }}</span>
        <span class="min-w-0 flex-1 truncate">{{ issue.title }}</span>
        <span v-if="showProject && issue.project" class="hidden text-xs text-muted md:inline">{{ issue.project.name }}</span>
        <slot />
        <StatusBadge :status="issue.status" />
        <span v-if="issue.story_points != null" class="min-w-6 rounded-full bg-[#dfe1e6] px-1.5 text-center text-xs font-medium text-subtle">{{ issue.story_points }}</span>
        <PriorityIcon :priority="issue.priority" />
        <Avatar :user="issue.assignee" />
    </div>
</template>
