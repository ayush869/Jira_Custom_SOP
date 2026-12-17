<script setup>
import Icon from '@/Components/Icon.vue';
</script>

<template>
    <div class="flex min-h-screen flex-col items-center bg-surface px-4 pt-[10vh]">
        <div class="mb-8 flex items-center gap-2.5 text-2xl font-semibold text-subtle">
            <span class="flex size-8 items-center justify-center rounded bg-brand text-white"><Icon name="check" size="18" /></span>TaskFlow
        </div>
        <Transition name="pop" appear>
            <div class="w-full max-w-[400px] rounded bg-white px-10 py-8 shadow-[0_0_10px_#091e421a]"><slot /></div>
        </Transition>
        <p class="mt-6 text-xs text-muted">Plan, track and ship work with your team.</p>
    </div>
</template>
