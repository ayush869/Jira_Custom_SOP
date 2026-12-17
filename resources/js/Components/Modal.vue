<script setup>
import { onMounted, onUnmounted } from 'vue';
import Icon from './Icon.vue';

defineProps({ title: String, size: { type: String, default: 'md' } });
const emit = defineEmits(['close']);
const widths = { sm: 'max-w-sm', md: 'max-w-lg', lg: 'max-w-2xl', xl: 'max-w-5xl' };
const onKey = (e) => e.key === 'Escape' && emit('close');
onMounted(() => document.addEventListener('keydown', onKey));
onUnmounted(() => document.removeEventListener('keydown', onKey));
</script>

<template>
    <Teleport to="body">
        <Transition name="fade" appear><div class="fixed inset-0 z-40 bg-[#091e42]/50" @mousedown="emit('close')" /></Transition>
        <div class="pointer-events-none fixed inset-0 z-50 flex items-start justify-center overflow-y-auto p-4 pt-[8vh]">
            <Transition name="pop" appear>
                <div class="pointer-events-auto flex max-h-[84vh] w-full flex-col rounded bg-white shadow-overlay" :class="widths[size]">
                    <div v-if="title" class="flex items-center justify-between px-6 pt-5 pb-3">
                        <h3 class="text-xl font-medium">{{ title }}</h3>
                        <button class="btn btn-subtle btn-icon" @click="emit('close')"><Icon name="x" /></button>
                    </div>
                    <div class="overflow-y-auto px-6 pb-5"><slot /></div>
                    <div v-if="$slots.footer" class="flex items-center justify-end gap-2 border-t border-line px-6 py-4"><slot name="footer" /></div>
                </div>
            </Transition>
        </div>
    </Teleport>
</template>
