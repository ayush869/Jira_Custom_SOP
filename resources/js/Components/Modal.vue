<script setup>
import { onMounted, onUnmounted } from 'vue';

defineProps({ title: String, wide: Boolean });
const emit = defineEmits(['close']);
const onKey = (e) => e.key === 'Escape' && emit('close');
onMounted(() => document.addEventListener('keydown', onKey));
onUnmounted(() => document.removeEventListener('keydown', onKey));
</script>

<template>
    <Teleport to="body">
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 p-4 pt-16" @mousedown.self="emit('close')">
            <div class="w-full rounded-lg bg-white shadow-xl" :class="wide ? 'max-w-2xl' : 'max-w-md'">
                <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3">
                    <h3 class="font-semibold">{{ title }}</h3>
                    <button class="text-xl leading-none text-slate-400 hover:text-slate-700" @click="emit('close')">&times;</button>
                </div>
                <div class="p-5"><slot /></div>
            </div>
        </div>
    </Teleport>
</template>
