import { ref } from 'vue';

// Lebar sidebar (px) yang bisa diatur user dengan menarik tepi kanan sidebar.
// Disimpan di localStorage per browser.
export const SIDEBAR_WIDTH_DEFAULT = 256;
export const SIDEBAR_WIDTH_MIN = 200;
export const SIDEBAR_WIDTH_MAX = 480;

const STORAGE_KEY = 'lhqc-sidebar-width';

function clamp(value: number): number {
    return Math.min(SIDEBAR_WIDTH_MAX, Math.max(SIDEBAR_WIDTH_MIN, Math.round(value)));
}

function readStored(): number {
    if (typeof window === 'undefined') return SIDEBAR_WIDTH_DEFAULT;

    const stored = Number(window.localStorage.getItem(STORAGE_KEY));

    return Number.isFinite(stored) && stored > 0 ? clamp(stored) : SIDEBAR_WIDTH_DEFAULT;
}

// Satu state bersama untuk seluruh aplikasi.
const width = ref<number>(readStored());

export function useSidebarWidth() {
    function setWidth(value: number) {
        width.value = clamp(value);
    }

    function save() {
        window.localStorage.setItem(STORAGE_KEY, String(width.value));
    }

    function reset() {
        width.value = SIDEBAR_WIDTH_DEFAULT;
        window.localStorage.removeItem(STORAGE_KEY);
    }

    return { width, setWidth, save, reset };
}
