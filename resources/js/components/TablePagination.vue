<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{
    page: number;
    totalPages: number;
    startData: number;
    endData: number;
    total: number;
}>();

const emit = defineEmits<{ 'update:page': [page: number] }>();

const hasData = computed(() => props.total > 0);
</script>

<template>
    <div
        v-if="hasData"
        class="mt-5 flex flex-col gap-4 border-t border-gray-200 pt-4 sm:flex-row sm:items-center sm:justify-between"
    >
        <div class="text-sm text-gray-500">
            Menampilkan
            <span class="font-semibold text-gray-700">
                {{ startData }}–{{ endData }}
            </span>
            dari
            <span class="font-semibold text-gray-700">{{ total }}</span>
            data
        </div>

        <div class="flex items-center justify-end gap-2">
            <button
                type="button"
                :disabled="page <= 1"
                class="rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40"
                @click="emit('update:page', page - 1)"
            >
                Previous
            </button>

            <span class="px-3 py-2 text-sm font-medium text-gray-700">
                {{ page }} / {{ totalPages }}
            </span>

            <button
                type="button"
                :disabled="page >= totalPages"
                class="rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40"
                @click="emit('update:page', page + 1)"
            >
                Next
            </button>
        </div>
    </div>
</template>
