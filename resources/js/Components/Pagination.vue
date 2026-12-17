<script setup>
import { Link } from '@inertiajs/vue3';
import Icon from './Icon.vue';

defineProps({ data: Object });
</script>

<template>
    <div v-if="data?.total" class="flex flex-wrap items-center justify-between gap-3 px-1 py-3 text-xs text-muted">
        <span>Showing {{ data.from }}–{{ data.to }} of {{ data.total }}</span>
        <nav v-if="data.last_page > 1" class="flex items-center gap-0.5">
            <template v-for="(l, i) in data.links" :key="i">
                <Link v-if="l.url" :href="l.url" preserve-scroll preserve-state
                    class="flex h-8 min-w-8 items-center justify-center rounded-[3px] px-2 text-sm transition-colors duration-150"
                    :class="l.active ? 'bg-brand/10 font-semibold text-brand' : 'text-subtle hover:bg-ink/[0.06]'">
                    <Icon v-if="i === 0" name="left" />
                    <Icon v-else-if="i === data.links.length - 1" name="right" />
                    <span v-else>{{ l.label }}</span>
                </Link>
                <span v-else class="flex h-8 min-w-8 items-center justify-center px-2 text-sm text-muted/50">
                    <Icon v-if="i === 0" name="left" />
                    <Icon v-else-if="i === data.links.length - 1" name="right" />
                    <span v-else>{{ l.label }}</span>
                </span>
            </template>
        </nav>
    </div>
</template>
