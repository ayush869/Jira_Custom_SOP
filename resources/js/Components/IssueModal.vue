<script setup>
import { onMounted, onUnmounted, ref } from 'vue';
import axios from 'axios';
import IssueDetail from './IssueDetail.vue';
import { ui } from '@/utils';

const data = ref(null);
const close = () => (ui.issueId = null);
const load = () => axios.get(route('issues.show', ui.issueId)).then((r) => (data.value = r.data)).catch(close);
const onKey = (e) => e.key === 'Escape' && !['INPUT', 'TEXTAREA', 'SELECT'].includes(e.target.tagName) && close();
onMounted(() => { load(); document.addEventListener('keydown', onKey); });
onUnmounted(() => document.removeEventListener('keydown', onKey));
</script>

<template>
    <Teleport to="body">
        <Transition name="fade" appear><div class="fixed inset-0 z-40 bg-[#091e42]/50" @mousedown="close" /></Transition>
        <div class="pointer-events-none fixed inset-0 z-40 overflow-y-auto px-4 py-[6vh]">
            <Transition name="pop" appear>
                <div class="pointer-events-auto mx-auto min-h-64 max-w-6xl rounded bg-white shadow-overlay">
                    <IssueDetail v-if="data" v-bind="data" modal @changed="load" @close="close" />
                    <div v-else class="flex h-64 items-center justify-center text-muted">
                        <span class="size-6 animate-spin rounded-full border-2 border-line border-t-brand" />
                    </div>
                </div>
            </Transition>
        </div>
    </Teleport>
</template>
