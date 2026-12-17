<script setup>
import { computed } from 'vue';
import { useForm } from '@inertiajs/vue3';
import Modal from './Modal.vue';
import { fmtTime } from '@/utils';

const props = defineProps({ issue: Object });
const emit = defineEmits(['close', 'saved']);
const today = new Date().toLocaleDateString('en-CA');
const form = useForm({ time: '', started_on: today, note: '' });

const scale = computed(() => Math.max(props.issue.original_estimate ?? 0, props.issue.time_spent, 1));
const over = computed(() => props.issue.original_estimate && props.issue.time_spent > props.issue.original_estimate);
const submit = () => form.post(route('worklogs.store', props.issue.id), {
    preserveScroll: true,
    preserveState: true,
    onSuccess: () => emit('saved'),
});
</script>

<template>
    <Modal title="Log work" :subtitle="`${issue.key} ${issue.title}`" size="md" @close="emit('close')">
        <form id="log-form" class="space-y-4" @submit.prevent="submit">
            <div class="rounded-[3px] bg-surface p-3">
                <div class="flex h-1.5 overflow-hidden rounded-full bg-[#dfe1e6]">
                    <div class="h-full transition-all duration-500" :class="over ? 'bg-[#e2483d]' : 'bg-brand'" :style="{ width: `${(issue.time_spent / scale) * 100}%` }" />
                </div>
                <div class="mt-2 flex justify-between text-xs text-muted">
                    <span>{{ fmtTime(issue.time_spent) }} logged</span>
                    <span>{{ issue.original_estimate ? `${fmtTime(issue.original_estimate)} estimated` : 'No estimate' }}</span>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="label">Time spent <span class="text-red-700">*</span></label>
                    <input v-model="form.time" class="input" placeholder="2h 30m" autofocus required />
                    <p class="error">{{ form.errors.time }}</p>
                </div>
                <div>
                    <label class="label">Date started <span class="text-red-700">*</span></label>
                    <input v-model="form.started_on" type="date" class="input" :max="today" required />
                    <p class="error">{{ form.errors.started_on }}</p>
                </div>
            </div>
            <p class="-mt-2 text-xs text-muted">Use w (week), d (8h day), h and m, for example <b class="font-semibold">1d 2h 30m</b>.</p>
            <div>
                <label class="label">Work description</label>
                <textarea v-model="form.note" rows="3" class="input" placeholder="What did you work on?" maxlength="500" />
                <p class="error">{{ form.errors.note }}</p>
            </div>
        </form>
        <template #footer>
            <button type="button" class="btn btn-subtle" @click="emit('close')">Cancel</button>
            <button form="log-form" class="btn btn-primary" :disabled="form.processing || !form.time.trim()">{{ form.processing ? 'Saving…' : 'Save' }}</button>
        </template>
    </Modal>
</template>
