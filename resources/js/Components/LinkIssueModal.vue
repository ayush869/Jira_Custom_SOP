<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import axios from 'axios';
import Icon from './Icon.vue';
import Modal from './Modal.vue';
import StatusBadge from './StatusBadge.vue';
import TypeIcon from './TypeIcon.vue';
import { debounce, firstError, notify } from '@/utils';

const props = defineProps({ issue: Object, linkTypes: Object });
const emit = defineEmits(['close', 'linked']);

const options = computed(() => Object.entries(props.linkTypes ?? {}).flatMap(([type, [out, inn]]) =>
    out === inn ? [{ value: `${type}:0`, label: out }] : [{ value: `${type}:0`, label: out }, { value: `${type}:1`, label: inn }]));
const kind = ref('blocks:0');
const q = ref('');
const results = ref([]);
const loading = ref(false);
const selected = ref([]);
const active = ref(0);
const saving = ref(false);
const input = ref(null);

const linked = computed(() => new Map(Object.entries(props.issue.links ?? {}).flatMap(([label, rows]) => rows.map((l) => [l.issue.id, label]))));
const isSelected = (r) => selected.value.some((s) => s.id === r.id);

const find = debounce(async (term) => {
    try {
        results.value = (await axios.get(route('issues.search'), { params: { q: term, exclude: props.issue.id } })).data;
        active.value = Math.max(results.value.findIndex((r) => !linked.value.has(r.id)), 0);
    } finally {
        loading.value = false;
    }
}, 200);
watch(q, (term) => { loading.value = true; find(term); });
onMounted(() => { loading.value = true; find(''); input.value?.focus(); });

function toggle(r) {
    if (!r || linked.value.has(r.id)) return;
    selected.value = isSelected(r) ? selected.value.filter((s) => s.id !== r.id) : [...selected.value, r];
}
function step(dir) {
    const n = results.value.length;
    for (let i = 1; i <= n; i++) {
        const next = (active.value + dir * i + n * i) % n;
        if (!linked.value.has(results.value[next].id)) return (active.value = next);
    }
}
function onKey(e) {
    if (['ArrowDown', 'ArrowUp'].includes(e.key) && results.value.length) { e.preventDefault(); step(e.key === 'ArrowDown' ? 1 : -1); }
    if (e.key === 'Enter') {
        e.preventDefault();
        if ((e.ctrlKey || e.metaKey) && selected.value.length) submit();
        else toggle(results.value[active.value]);
    }
    if (e.key === 'Backspace' && !q.value && selected.value.length) selected.value = selected.value.slice(0, -1);
}

function submit() {
    if (!selected.value.length || saving.value) return;
    const [type, inward] = kind.value.split(':');
    saving.value = true;
    router.post(route('links.store', props.issue.id), { type, inward: inward === '1', target_ids: selected.value.map((s) => s.id) }, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => emit('linked'),
        onError: (errors) => notify(firstError(errors) ?? 'Could not link the issues.', true),
        onFinish: () => (saving.value = false),
    });
}
</script>

<template>
    <Modal title="Link issues" :subtitle="`${issue.key} ${issue.title}`" size="lg" @close="emit('close')">
        <form id="link-form" class="space-y-4" @submit.prevent="submit">
            <div>
                <label class="label">This issue</label>
                <select v-model="kind" class="input">
                    <option v-for="o in options" :key="o.value" :value="o.value">{{ o.label }}</option>
                </select>
            </div>
            <div>
                <label class="label">Issues <span class="text-red-700">*</span></label>
                <div class="input flex h-auto min-h-9 flex-wrap items-center gap-1.5 py-1 focus-within:border-brand" @click="input.focus()">
                    <span v-for="s in selected" :key="s.id" class="flex items-center gap-1 rounded-[3px] bg-[#e9f2ff] py-0.5 pr-1 pl-1.5 text-xs font-medium text-brand">
                        {{ s.key }}
                        <button type="button" class="rounded-sm hover:bg-brand/10" :title="`Remove ${s.key}`" @click.stop="toggle(s)"><Icon name="x" size="12" /></button>
                    </span>
                    <input ref="input" v-model="q" class="min-w-40 flex-1 bg-transparent py-0.5 text-sm outline-none" :placeholder="selected.length ? '' : 'Search by key or summary'" @keydown="onKey" />
                    <span v-if="loading" class="size-3.5 animate-spin rounded-full border-2 border-line border-t-brand" />
                </div>
            </div>
            <div class="overflow-hidden rounded-[3px] border border-line">
                <div class="max-h-72 overflow-y-auto">
                    <button v-for="(r, i) in results" :key="r.id" type="button" :disabled="linked.has(r.id)"
                        class="flex w-full items-center gap-3 border-b border-line px-3 py-2 text-left text-sm transition-colors last:border-0 disabled:cursor-not-allowed disabled:opacity-60"
                        :class="isSelected(r) ? 'bg-[#e9f2ff]' : i === active ? 'bg-hover' : 'hover:bg-hover'"
                        @mouseenter="!linked.has(r.id) && (active = i)" @click="toggle(r)">
                        <span class="flex size-4 shrink-0 items-center justify-center rounded-[3px] border" :class="isSelected(r) ? 'border-brand bg-brand text-white' : 'border-[#8590a2]'">
                            <Icon v-if="isSelected(r)" name="check" size="11" />
                        </span>
                        <TypeIcon :type="r.type" />
                        <span class="w-20 shrink-0 text-xs font-medium text-muted">{{ r.key }}</span>
                        <span class="min-w-0 flex-1 truncate">{{ r.title }}</span>
                        <span v-if="linked.has(r.id)" class="shrink-0 text-xs text-muted">Already {{ linked.get(r.id) }}</span>
                        <StatusBadge v-else :status="r.status" />
                    </button>
                    <p v-if="!results.length && !loading" class="px-3 py-6 text-center text-sm text-muted">No issues match “{{ q }}”.</p>
                </div>
            </div>
            <p class="text-[11px] text-muted">↑ ↓ to move · Enter to select · Ctrl+Enter to link</p>
        </form>
        <template #footer>
            <span class="mr-auto text-sm text-muted">{{ selected.length ? `${selected.length} selected` : 'Select one or more issues' }}</span>
            <button type="button" class="btn btn-subtle" @click="emit('close')">Cancel</button>
            <button form="link-form" class="btn btn-primary" :disabled="!selected.length || saving">{{ saving ? 'Linking…' : 'Link' }}</button>
        </template>
    </Modal>
</template>
