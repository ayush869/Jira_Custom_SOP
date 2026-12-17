import { reactive } from 'vue';
import { marked } from 'marked';
import DOMPurify from 'dompurify';

export const ui = reactive({ create: false, defaults: {}, issueId: null });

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

export const confirmed = (msg) => window.confirm(msg);

export const clean = (obj) => Object.fromEntries(Object.entries(obj).filter(([, v]) => v !== '' && v != null));

export function debounce(fn, ms = 300) {
    let t;
    return (...args) => {
        clearTimeout(t);
        t = setTimeout(() => fn(...args), ms);
    };
}

marked.setOptions({ breaks: true, gfm: true });
DOMPurify.addHook('afterSanitizeAttributes', (n) => n.tagName === 'A' && n.setAttribute('target', '_blank') && n.setAttribute('rel', 'noopener'));

const escapeRe = (s) => s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');

export function md(text, members = []) {
    let html = DOMPurify.sanitize(marked.parse(text ?? ''));
    const names = members.map((m) => m.name).sort((a, b) => b.length - a.length);
    if (names.length) html = html.replace(new RegExp(`@(${names.map(escapeRe).join('|')})`, 'gi'), '<span class="mention">@$1</span>');
    return html;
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
