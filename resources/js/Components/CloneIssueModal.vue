<script setup>
import { useForm } from '@inertiajs/vue3';
import Modal from './Modal.vue';

const props = defineProps({ issue: Object });
const emit = defineEmits(['close']);
const form = useForm({ title: `CLONE - ${props.issue.title}`.slice(0, 255), children: false });
const submit = () => form.post(route('issues.clone', props.issue.id), { preserveScroll: true, preserveState: true, onSuccess: () => emit('close') });
</script>

<template>
    <Modal title="Clone issue" :subtitle="issue.key" size="md" @close="emit('close')">
        <form id="clone-form" class="space-y-4" @submit.prevent="submit">
            <div>
                <label class="label">Summary <span class="text-red-700">*</span></label>
                <input v-model="form.title" class="input" maxlength="255" autofocus required />
                <p class="error">{{ form.errors.title }}</p>
            </div>
            <label v-if="issue.children.length" class="flex items-center gap-2 text-sm">
                <input v-model="form.children" type="checkbox" class="size-4 accent-brand" />
                Include {{ issue.type === 'epic' ? 'child issues' : 'subtasks' }} ({{ issue.children.length }})
            </label>
            <p class="text-xs text-muted">The type, description, priority, assignee, sprint, estimate, labels and due date are copied. The clone is linked to {{ issue.key }}.</p>
        </form>
        <template #footer>
            <button type="button" class="btn btn-subtle" @click="emit('close')">Cancel</button>
            <button form="clone-form" class="btn btn-primary" :disabled="form.processing || !form.title.trim()">{{ form.processing ? 'Cloning…' : 'Clone' }}</button>
        </template>
    </Modal>
</template>
