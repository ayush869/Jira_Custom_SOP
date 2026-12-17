<script setup>
import { computed, onMounted, ref } from 'vue';
import Avatar from './Avatar.vue';

const model = defineModel({ type: String, default: '' });
const props = defineProps({ members: { type: Array, default: () => [] }, rows: { type: Number, default: 4 }, placeholder: String, autofocus: Boolean });
const emit = defineEmits(['submit', 'focus']);
const el = ref(null);
const query = ref(null);
const active = ref(0);

const matches = computed(() => query.value === null ? [] :
    props.members.filter((m) => m.name.toLowerCase().includes(query.value.toLowerCase())).slice(0, 6));

function detect() {
    const before = model.value.slice(0, el.value.selectionStart);
    const m = before.match(/(?:^|\s)@([\w.]{0,20})$/);
    query.value = m ? m[1] : null;
    active.value = 0;
}

function pick(member) {
    const pos = el.value.selectionStart;
    const before = model.value.slice(0, pos).replace(/@([\w.]{0,20})$/, `@${member.name} `);
    model.value = before + model.value.slice(pos);
    query.value = null;
    requestAnimationFrame(() => { el.value.focus(); el.value.setSelectionRange(before.length, before.length); });
}

function onKey(e) {
    if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') return emit('submit');
    if (!matches.value.length) return;
    const keys = {
        ArrowDown: () => (active.value = (active.value + 1) % matches.value.length),
        ArrowUp: () => (active.value = (active.value - 1 + matches.value.length) % matches.value.length),
        Enter: () => pick(matches.value[active.value]),
        Tab: () => pick(matches.value[active.value]),
        Escape: () => (query.value = null),
    };
    if (keys[e.key]) { e.preventDefault(); e.stopPropagation(); keys[e.key](); }
}

onMounted(() => props.autofocus && el.value.focus());

const blur = () => setTimeout(() => (query.value = null), 150);

defineExpose({ focus: () => el.value?.focus() });
</script>

<template>
    <div class="relative">
        <textarea ref="el" v-model="model" :rows="rows" class="input" :placeholder="placeholder" @input="detect" @click="detect" @keydown="onKey" @focus="emit('focus')" @blur="blur" />
        <Transition name="pop">
            <div v-if="matches.length" class="menu left-0 w-64">
                <button v-for="(m, i) in matches" :key="m.id" type="button" class="menu-item w-full text-left" :class="{ 'bg-hover': i === active }" @mousedown.prevent="pick(m)">
                    <Avatar :user="m" />{{ m.name }}
                </button>
            </div>
        </Transition>
        <p class="mt-1 text-[11px] text-muted">Markdown supported · type @ to mention · Ctrl+Enter to save</p>
    </div>
</template>
