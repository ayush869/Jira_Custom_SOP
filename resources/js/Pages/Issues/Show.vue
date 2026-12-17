<script setup>
import { Head } from '@inertiajs/vue3';
import IssueDetail from '@/Components/IssueDetail.vue';

defineProps({ issue: Object, project: Object, role: String, statuses: Array, members: Array, sprints: Array, parents: Array, linkTypes: Object });
</script>

<template>
    <Head :title="`${issue.key} ${issue.title}`" />
    <div class="-mx-5 -my-6 md:-mx-10">
        <IssueDetail v-bind="$props" />
    </div>
</template>
