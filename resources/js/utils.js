import { reactive } from 'vue';

export const ui = reactive({ create: false, defaults: {} });

export const openCreate = (defaults = {}) => Object.assign(ui, { create: true, defaults });

export const TYPES = {
    epic: { label: 'Epic', icon: '⚡', cls: 'bg-purple-600' },
    story: { label: 'Story', icon: '▮', cls: 'bg-green-600' },
    task: { label: 'Task', icon: '✓', cls: 'bg-sky-600' },
    bug: { label: 'Bug', icon: '●', cls: 'bg-red-600' },
    subtask: { label: 'Subtask', icon: '↳', cls: 'bg-cyan-500' },
};

export const PRIORITIES = {
    highest: { icon: '⇈', cls: 'text-red-600' },
    high: { icon: '↑', cls: 'text-orange-500' },
    medium: { icon: '=', cls: 'text-amber-500' },
    low: { icon: '↓', cls: 'text-sky-600' },
    lowest: { icon: '⇊', cls: 'text-sky-400' },
};

export const CATEGORY = {
    todo: { label: 'To do', cls: 'bg-slate-200 text-slate-700' },
    in_progress: { label: 'In progress', cls: 'bg-blue-100 text-blue-700' },
    done: { label: 'Done', cls: 'bg-green-100 text-green-700' },
};

export const ROLE_CLS = { owner: 'bg-amber-100 text-amber-800', admin: 'bg-violet-100 text-violet-700', member: 'bg-slate-100 text-slate-600' };

export const fmtDate = (d) => (d ? new Date(d).toLocaleDateString(undefined, { day: 'numeric', month: 'short', year: 'numeric' }) : '—');

export function ago(d) {
    const s = Math.floor((Date.now() - new Date(d)) / 1000);
    for (const [unit, sec] of [['y', 31536000], ['mo', 2592000], ['d', 86400], ['h', 3600], ['m', 60]]) {
        if (s >= sec) return `${Math.floor(s / sec)}${unit} ago`;
    }
    return 'just now';
}

export const isOverdue = (issue) => issue.due_date && issue.status?.category !== 'done' && new Date(issue.due_date) < new Date(new Date().toDateString());

export const confirmed = (msg) => window.confirm(msg);
