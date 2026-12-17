<script setup>
import { onMounted, ref } from 'vue';
import Modal from './Modal.vue';
import { ui } from '@/utils';

const ok = ref(null);
const answer = (value) => {
    ui.confirm?.resolve(value);
    ui.confirm = null;
};
onMounted(() => ok.value?.focus());
</script>

<template>
    <Modal :title="ui.confirm.title" size="sm" @close="answer(false)">
        <p class="text-sm leading-relaxed text-subtle">{{ ui.confirm.message }}</p>
        <template #footer>
            <button type="button" class="btn btn-subtle" @click="answer(false)">Cancel</button>
            <button ref="ok" type="button" class="btn" :class="ui.confirm.danger ? 'btn-danger' : 'btn-primary'" @click="answer(true)">{{ ui.confirm.confirmText }}</button>
        </template>
    </Modal>
</template>
