<script setup>
import { ref, watch } from 'vue';
import axios from 'axios';
import IssueDetail from './IssueDetail.vue';
import { notify, ui, useLayer } from '@/utils';

const data = ref(null);
const trail = ref([]);
let goingBack = false;

const close = () => { ui.issueId = null; trail.value = []; };
async function load() {
    const id = ui.issueId;
    try {
        const { data: res } = await axios.get(route('issues.show', id));
        if (ui.issueId === id) data.value = res;
    } catch (e) {
        notify(e.response?.status === 404 ? 'This issue no longer exists.' : 'You don\'t have access to this issue.', true);
        trail.value.length ? back() : close();
    }
}
function back() {
    goingBack = true;
    ui.issueId = trail.value.pop();
}
watch(() => ui.issueId, (id, old) => {
    if (!id) return;
    if (old && !goingBack && data.value) trail.value.push(old);
    goingBack = false;
    data.value = null;
    load();
}, { immediate: true });
useLayer(close, { skipInputs: true });
</script>

<template>
    <Teleport to="body">
        <Transition name="fade" appear><div class="fixed inset-0 z-40 bg-[#091e42]/50" @mousedown="close" /></Transition>
        <div class="pointer-events-none fixed inset-0 z-40 flex justify-center sm:p-6 lg:px-10 lg:py-[4vh]" role="dialog" aria-modal="true">
            <Transition name="pop" appear>
                <div class="pointer-events-auto flex h-full w-full max-w-[1180px] flex-col overflow-hidden bg-white shadow-overlay sm:rounded">
                    <IssueDetail v-if="data" :key="data.issue.id" v-bind="data" modal :can-back="trail.length > 0" class="min-h-0 flex-1" @changed="load" @close="close" @back="back" />
                    <div v-else class="flex flex-1 items-center justify-center text-muted">
                        <span class="size-6 animate-spin rounded-full border-2 border-line border-t-brand" />
                    </div>
                </div>
            </Transition>
        </div>
    </Teleport>
</template>
