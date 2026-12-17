<script setup>
import { computed, ref } from 'vue';

const props = defineProps({
    labels: { type: Array, default: () => [] },
    series: { type: Array, default: () => [] },
    bars: Boolean,
    height: { type: Number, default: 240 },
});
const W = 640;
const pad = { t: 12, r: 12, b: 28, l: 36 };
const hover = ref(null);

const scale = computed(() => {
    const m = Math.max(1, ...props.series.flatMap((s) => s.data));
    const mag = 10 ** Math.floor(Math.log10(m));
    const step = [0.1, 0.2, 0.5, 1, 2, 5, 10].map((f) => Math.max(1, f * mag)).find((st) => m / st <= 5);
    return { step, max: Math.ceil(m / step) * step };
});
const max = computed(() => scale.value.max);
const ticks = computed(() => Array.from({ length: max.value / scale.value.step + 1 }, (_, i) => i * scale.value.step));
const innerW = W - pad.l - pad.r;
const innerH = computed(() => props.height - pad.t - pad.b);
const n = computed(() => Math.max(props.labels.length, 1));
const x = (i) => pad.l + (props.bars ? (innerW / n.value) * (i + 0.5) : (innerW * i) / Math.max(n.value - 1, 1));
const y = (v) => pad.t + innerH.value - (v / max.value) * innerH.value;
const path = (data) => data.map((v, i) => `${i ? 'L' : 'M'}${x(i).toFixed(1)},${y(v).toFixed(1)}`).join(' ');
const every = computed(() => Math.ceil(n.value / 8));
const barW = computed(() => Math.min(28, (innerW / n.value - 8) / props.series.length));
</script>

<template>
    <div class="relative">
        <svg :viewBox="`0 0 ${W} ${height}`" class="w-full overflow-visible" @mouseleave="hover = null">
            <g v-for="t in ticks" :key="t">
                <line :x1="pad.l" :x2="W - pad.r" :y1="y(t)" :y2="y(t)" stroke="#dfe1e6" :stroke-dasharray="t ? '3 3' : ''" />
                <text :x="pad.l - 6" :y="y(t) + 4" text-anchor="end" class="fill-[#626f86] text-[11px]">{{ t }}</text>
            </g>
            <template v-for="(l, i) in labels" :key="i">
                <text v-if="i % every === 0" :x="x(i)" :y="height - 8" text-anchor="middle" class="fill-[#626f86] text-[11px]">{{ l }}</text>
                <rect :x="x(i) - innerW / n / 2" :y="pad.t" :width="innerW / n" :height="innerH" fill="transparent" @mouseenter="hover = i" />
            </template>
            <line v-if="hover !== null && !bars" :x1="x(hover)" :x2="x(hover)" :y1="pad.t" :y2="pad.t + innerH" stroke="#c1c7d0" />
            <template v-for="(s, si) in series" :key="s.name">
                <template v-if="bars">
                    <rect v-for="(v, i) in s.data" :key="i" :x="x(i) - (barW * series.length) / 2 + si * barW + 1" :y="y(v)" :width="barW - 2" :height="Math.max(y(0) - y(v), 0)"
                        :fill="s.color" rx="2" class="transition-all duration-500" :opacity="hover === null || hover === i ? 1 : 0.6" />
                </template>
                <template v-else>
                    <path :d="path(s.data)" fill="none" :stroke="s.color" stroke-width="2" :stroke-dasharray="s.dashed ? '6 4' : ''" stroke-linejoin="round" />
                    <circle v-if="hover !== null && s.data[hover] != null" :cx="x(hover)" :cy="y(s.data[hover])" r="4" :fill="s.color" stroke="#fff" stroke-width="2" />
                </template>
            </template>
        </svg>
        <div class="mt-2 flex flex-wrap items-center gap-4 text-xs text-subtle">
            <span v-for="s in series" :key="s.name" class="flex items-center gap-1.5">
                <span class="h-2 w-4 rounded-full" :style="{ background: s.color, opacity: s.dashed ? 0.6 : 1 }" />{{ s.name }}
                <b v-if="hover !== null && s.data[hover] != null" class="font-semibold text-ink">{{ s.data[hover] }}</b>
            </span>
            <span v-if="hover !== null" class="ml-auto text-muted">{{ labels[hover] }}</span>
        </div>
    </div>
</template>
