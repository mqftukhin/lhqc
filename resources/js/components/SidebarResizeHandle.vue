<script setup lang="ts">
import { onUnmounted } from 'vue';

import { useSidebarWidth } from '@/composables/useSidebarWidth';

// Pegangan di tepi kanan sidebar: tarik untuk mengubah lebar,
// klik dua kali untuk kembali ke lebar default.
const { width, setWidth, save, reset } = useSidebarWidth();

let startX = 0;
let startWidth = 0;

function onPointerMove(event: PointerEvent) {
    setWidth(startWidth + (event.clientX - startX));
}

function stop() {
    document.body.classList.remove('sidebar-resizing');
    window.removeEventListener('pointermove', onPointerMove);
    window.removeEventListener('pointerup', stop);
    save();
}

function start(event: PointerEvent) {
    event.preventDefault();

    startX = event.clientX;
    startWidth = width.value;

    document.body.classList.add('sidebar-resizing');
    window.addEventListener('pointermove', onPointerMove);
    window.addEventListener('pointerup', stop);
}

function onKeydown(event: KeyboardEvent) {
    if (event.key === 'ArrowLeft') setWidth(width.value - 16);
    else if (event.key === 'ArrowRight') setWidth(width.value + 16);
    else return;

    event.preventDefault();
    save();
}

onUnmounted(stop);
</script>

<template>
    <div
        role="separator"
        aria-orientation="vertical"
        aria-label="Ubah lebar sidebar"
        :aria-valuenow="width"
        tabindex="0"
        title="Tarik untuk mengubah lebar sidebar · klik dua kali untuk reset"
        class="group/resize absolute inset-y-0 -right-1.5 z-30 hidden w-3 cursor-col-resize touch-none md:block group-data-[collapsible=icon]:hidden"
        @pointerdown="start"
        @dblclick="reset"
        @keydown="onKeydown"
    >
        <div
            class="mx-auto h-full w-0.5 rounded-full bg-transparent transition-colors group-hover/resize:bg-white/40 group-focus-visible/resize:bg-white/60"
        ></div>
    </div>
</template>
