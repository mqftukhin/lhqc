<script setup lang="ts">
import { computed } from 'vue';

export interface ParetoBar {
    label: string;
    sublabel?: string | null;
    reject_qty: number;
    cumulative_percent: number;
    // Opsional: nilai batang selain qty (mis. reject rate %) & tooltip.
    value?: number;
    tooltip?: string;
}

const props = withDefaults(
    defineProps<{
        items: ParetoBar[];
        barClass?: string;
        emptyText?: string;
        // 'qty' = angka biasa, 'percent' = 2 desimal + '%'.
        valueFormat?: 'qty' | 'percent';
        showCumulative?: boolean;
    }>(),
    {
        barClass: 'bg-red-500',
        emptyText: 'Belum ada data reject.',
        valueFormat: 'qty',
        showCumulative: true,
    },
);

function barValue(item: ParetoBar): number {
    return item.value ?? item.reject_qty;
}

function formatValue(value: number): string {
    if (props.valueFormat === 'percent') {
        return value.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + '%';
    }

    return value.toLocaleString('id-ID');
}

function barTooltip(item: ParetoBar): string {
    return item.tooltip ?? `${item.label}: ${formatValue(barValue(item))} reject`;
}

const maxQty = computed(() =>
    Math.max(...props.items.map((item) => barValue(item)), props.valueFormat === 'percent' ? 0.01 : 1),
);

// Semua item ditampilkan: lebar grafik bertambah sesuai jumlah item
// (minimal 64px per batang), sisanya bisa di-scroll horizontal.
const chartMinWidth = computed(() => `${Math.max(480, props.items.length * 64)}px`);

function pointX(index: number): number {
    return ((index + 0.5) / props.items.length) * 100;
}

// Area batang: 10% - 90% tinggi SVG.
function pointY(percent: number): number {
    return 90 - (percent / 100) * 80;
}

const linePoints = computed(() =>
    props.items
        .map((item, index) => `${pointX(index)},${pointY(item.cumulative_percent)}`)
        .join(' '),
);
</script>

<template>
    <div
        v-if="items.length === 0"
        class="flex min-h-64 items-center justify-center rounded-lg border border-dashed border-gray-300 bg-gray-50 px-4 text-center text-sm text-gray-500"
    >
        {{ emptyText }}
    </div>

    <div v-else>
        <div class="overflow-x-auto pb-2">
            <div class="relative" :style="{ minWidth: chartMinWidth }">
                <!-- Batang rapat (tanpa jarak), dipisah garis putih 1px -->
                <div class="relative flex h-72 items-stretch border-b border-gray-200 px-2">
                    <div
                        v-for="(item, index) in items"
                        :key="`${item.label}-${index}`"
                        class="flex min-w-0 flex-1 flex-col items-center justify-end"
                    >
                        <div class="mb-1 text-xs font-bold text-gray-800">
                            {{ formatValue(barValue(item)) }}
                        </div>

                        <div class="flex h-52 w-full items-end justify-center">
                            <div
                                :class="['w-full transition-all duration-300', barClass, index < items.length - 1 ? 'border-r border-white' : '']"
                                :style="{ height: `${Math.max((barValue(item) / maxQty) * 100, 2)}%` }"
                                :title="barTooltip(item)"
                            ></div>
                        </div>
                    </div>

                    <!-- CUMULATIVE LINE -->
                    <svg
                        v-if="showCumulative"
                        class="pointer-events-none absolute inset-0 h-full w-full overflow-visible"
                        viewBox="0 0 100 100"
                        preserveAspectRatio="none"
                    >
                        <polyline
                            v-if="items.length > 1"
                            :points="linePoints"
                            fill="none"
                            stroke="#2563eb"
                            stroke-width="1.5"
                            vector-effect="non-scaling-stroke"
                        />
                    </svg>

                    <!-- Titik & label dibuat HTML agar tidak gepeng -->
                    <div v-if="showCumulative" class="pointer-events-none absolute inset-0">
                        <div
                            v-for="(item, index) in items"
                            :key="`pt-${index}`"
                            class="absolute -translate-x-1/2 -translate-y-1/2"
                            :style="{ left: `${pointX(index)}%`, top: `${pointY(item.cumulative_percent)}%` }"
                        >
                            <div class="h-2 w-2 rounded-full bg-blue-600"></div>
                            <div class="absolute bottom-2 left-1/2 -translate-x-1/2 whitespace-nowrap text-[10px] font-bold text-blue-600">
                                {{ item.cumulative_percent }}%
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex px-2">
                    <div
                        v-for="(item, index) in items"
                        :key="`lbl-${index}`"
                        class="mt-2 min-w-0 flex-1 px-1 text-center text-[11px] text-gray-600"
                    >
                        <div class="truncate font-semibold" :title="item.label">
                            {{ item.label }}
                        </div>
                        <div v-if="item.sublabel" class="truncate" :title="item.sublabel">
                            {{ item.sublabel }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-3 flex items-center gap-2 text-xs">
            <template v-if="showCumulative">
                <div class="h-2.5 w-2.5 rounded-full bg-blue-600"></div>
                <span class="text-gray-600">Cumulative Percentage</span>
            </template>
            <span class="ml-auto text-gray-400">{{ items.length }} item</span>
        </div>
    </div>
</template>
