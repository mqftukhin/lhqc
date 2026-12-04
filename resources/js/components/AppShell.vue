<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { SidebarProvider } from '@/components/ui/sidebar';
import { useSidebarWidth } from '@/composables/useSidebarWidth';
import type { AppVariant } from '@/types';

type Props = {
    variant?: AppVariant;
};

withDefaults(defineProps<Props>(), {
    variant: 'sidebar',
});

const isOpen = usePage().props.sidebarOpen;

// Lebar sidebar bisa diubah user (lihat SidebarResizeHandle.vue).
const { width: sidebarWidth } = useSidebarWidth();
</script>

<template>
    <div v-if="variant === 'header'" class="flex min-h-screen w-full flex-col">
        <slot />
    </div>
    <SidebarProvider
        v-else
        :default-open="isOpen"
        :style="{ '--sidebar-width': `${sidebarWidth}px` }"
    >
        <slot />
    </SidebarProvider>
</template>
