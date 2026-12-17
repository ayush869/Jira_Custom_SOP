import { onMounted, onUnmounted, reactive } from 'vue';
import { marked } from 'marked';
import DOMPurify from 'dompurify';

export const ui = reactive({ create: false, defaults: {}, issueId: null, confirm: null, toast: null });

const layers = [];
document.addEventListener('keydown', (e) => {
    const top = layers.at(-1);
    if (e.key !== 'Escape' || !top || e.defaultPrevented) return;
    if (top.skipInputs && e.target.closest?.('input, textarea, select, [contenteditable]')) return;
    e.preventDefault();
    top.close();
});
export function useLayer(close, options = {}) {
    const layer = { close, ...options };
    onMounted(() => layers.push(layer));
    onUnmounted(() => layers.splice(layers.indexOf(layer), 1));
}

export function notify(msg, error = false) {
    const id = Date.now() + Math.random();
    ui.toast = { msg, error, id };
    setTimeout(() => ui.toast?.id === id && (ui.toast = null), error ? 6000 : 4000);
}
export const firstError = (errors) => Object.values(errors ?? {}).flat()[0];

export const openCreate = (defaults = {}) => Object.assign(ui, { create: true, defaults });

export const openIssue = (id) => (ui.issueId = id);

export const TYPES = { epic: 'Epic', story: 'Story', task: 'Task', bug: 'Bug', subtask: 'Subtask' };

export const CATEGORY = {
    todo: { label: 'To do', cls: 'bg-[#dfe1e6] text-[#42526e]' },
    in_progress: { label: 'In progress', cls: 'bg-[#deebff] text-[#0747a6]' },
    done: { label: 'Done', cls: 'bg-[#e3fcef] text-[#006644]' },
};

export const ROLE_CLS = { owner: 'bg-[#fff0b3] text-[#172b4d]', admin: 'bg-[#eae6ff] text-[#403294]', member: 'bg-[#dfe1e6] text-[#42526e]' };

export const fmtDate = (d) => (d ? new Date(d).toLocaleDateString(undefined, { day: 'numeric', month: 'short', year: 'numeric' }) : '');

export function ago(d) {
    const s = Math.floor((Date.now() - new Date(d)) / 1000);
    for (const [unit, sec] of [['year', 31536000], ['month', 2592000], ['day', 86400], ['hour', 3600], ['minute', 60]]) {
        const n = Math.floor(s / sec);
        if (n >= 1) return `${n} ${unit}${n > 1 ? 's' : ''} ago`;
    }
    return 'just now';
}

export const isOverdue = (issue) => issue.due_date && issue.status?.category !== 'done' && new Date(issue.due_date) < new Date(new Date().toDateString());

export const confirmed = (message, options = {}) => new Promise((resolve) => {
    ui.confirm?.resolve(false);
    ui.confirm = { message, title: 'Are you sure?', confirmText: 'Confirm', danger: true, ...options, resolve };
});

export const clean = (obj) => Object.fromEntries(Object.entries(obj).filter(([, v]) => v !== '' && v != null));

export function debounce(fn, ms = 300) {
    let t;
    return (...args) => {
        clearTimeout(t);
        t = setTimeout(() => fn(...args), ms);
    };
}

marked.setOptions({ breaks: true, gfm: true });
DOMPurify.addHook('afterSanitizeAttributes', (n) => {
    if (n.tagName === 'A') {
        n.setAttribute('target', '_blank');
        n.setAttribute('rel', 'noopener noreferrer nofollow');
    }
});
const PURIFY = { FORBID_TAGS: ['style', 'form', 'input', 'button', 'textarea', 'select', 'iframe', 'object', 'embed'], FORBID_ATTR: ['style'] };

const escapeRe = (s) => s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');

export function md(text, members = []) {
    const doc = DOMPurify.sanitize(marked.parse(String(text ?? '')), { ...PURIFY, RETURN_DOM: true });
    const names = members.map((m) => m.name).filter(Boolean).sort((a, b) => b.length - a.length);
    if (names.length) {
        const re = new RegExp(`@(${names.map(escapeRe).join('|')})`, 'gi');
        const has = new RegExp(re.source, 'i');
        const walker = document.createTreeWalker(doc, NodeFilter.SHOW_TEXT);
        const nodes = [];
        while (walker.nextNode()) if (has.test(walker.currentNode.data) && !walker.currentNode.parentElement?.closest('a,code,pre')) nodes.push(walker.currentNode);
        for (const node of nodes) {
            const frag = document.createDocumentFragment();
            let last = 0;
            node.data.replace(re, (m, _n, i) => {
                frag.append(node.data.slice(last, i), Object.assign(document.createElement('span'), { className: 'mention', textContent: m }));
                last = i + m.length;
            });
            frag.append(node.data.slice(last));
            node.replaceWith(frag);
        }
    }
    return doc.innerHTML;
}

export function fmtTime(min) {
    if (!min) return '0m';
    const out = [];
    for (const [u, size] of [['w', 2400], ['d', 480], ['h', 60], ['m', 1]]) {
        const n = Math.floor(min / size);
        if (n) { out.push(n + u); min %= size; }
    }
    return out.join(' ');
}
