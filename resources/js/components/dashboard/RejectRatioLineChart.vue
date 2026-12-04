<script setup lang="ts">
import { computed } from 'vue';

export interface DailyPoint {
    tanggal: string;
    label: string;
    total_ok: number;
    total_reject: number;
    percent: number | null;
}

const props = withDefaults(
    defineProps<{
        daily: DailyPoint[];
        target?: number | null;
        color?: string;
    }>(),
    {
        target: null,
        color: '#dc2626',
    },
);

// Area plot: 8% - 92% tinggi.
const TOP = 8;
const BOTTOM = 92;

const maxY = computed(() => {
    const values = props.daily
        .map((item) => item.percent ?? 0)
        .concat(props.target ?? 0);

    const max = Math.max(...values, 0);

    return max > 0 ? max * 1.2 : 1;
});

function x(index: number): number {
    return ((index + 0.5) / props.daily.length) * 100;
}

function y(percent: number): number {
    return BOTTOM - (percent / maxY.value) * (BOTTOM - TOP);
}

// Satu garis menyambung semua tanggal yang ada datanya;
// tanggal tanpa produksi dilewati (tidak memutus garis).
const validPoints = computed(() =>
    props.daily
        .map((item, index) => (item.percent === null ? null : `${x(index)},${y(item.percent)}`))
        .filter((point): point is string => point !== null),
);

const linePoints = computed(() => validPoints.value.join(' '));

const yTicks = computed(() =>
    [0, 0.25, 0.5, 0.75, 1].map((ratio) => ({
        value: maxY.value * ratio,
        top: y(maxY.value * ratio),
    })),
);

function fmt(value: number): string {
    return value.toLocaleString('id-ID', { maximumFractionDigits: 2 });
}
</script>

<template>
    <div class="flex gap-2">
        <!-- Sumbu Y -->
        <div class="relative h-56 w-10 shrink-0 text-right text-[10px] text-gray-400">
            <div
                v-for="tick in yTicks"
                :key="tick.top"
                class="absolute right-0 -translate-y-1/2"
                :style="{ top: `${tick.top}%` }"
            >
                {{ fmt(tick.value) }}%
            </div>
        </div>

        <div class="min-w-0 flex-1 overflow-x-auto">
            <div class="min-w-[520px]">
                <div class="relative h-56 border-b border-l border-gray-200">
                    <!-- grid -->
                    <div
                        v-for="tick in yTicks"
                        :key="`g-${tick.top}`"
                        class="absolute inset-x-0 border-t border-dashed border-gray-100"
                        :style="{ top: `${tick.top}%` }"
                    ></div>

                    <svg
                        class="absolute inset-0 h-full w-full overflow-visible"
                        viewBox="0 0 100 100"
                        preserveAspectRatio="none"
                    >
                        <polyline
                            v-if="validPoints.length > 1"
                            :points="linePoints"
                            fill="none"
                            :stroke="color"
                            stroke-width="2"
                            stroke-linejoin="round"
                            vector-effect="non-scaling-stroke"
                        />

                        <!-- garis target -->
                        <line
                            v-if="target !== null"
                            x1="0"
                            x2="100"
                            :y1="y(target)"
                            :y2="y(target)"
                            stroke="#111827"
                            stroke-width="1.5"
                            stroke-dasharray="6 4"
                            vector-effect="non-scaling-stroke"
                        />
                    </svg>

                    <!-- titik -->
                    <template v-for="(item, index) in daily" :key="item.tanggal">
                        <div
                            v-if="item.percent !== null"
                            class="group absolute z-10 h-2.5 w-2.5 -translate-x-1/2 -translate-y-1/2 rounded-full ring-2 ring-white"
                            :style="{ left: `${x(index)}%`, top: `${y(item.percent)}%`, backgroundColor: color }"
                        >
                            <!-- Label persentase (selalu tampil) -->
                            <div
                                class="pointer-events-none absolute bottom-3 left-1/2 -translate-x-1/2 whitespace-nowrap rounded bg-white/80 px-1 text-[10px] font-bold"
                                :style="{ color }"
                            >
                                {{ item.percent.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}%
                            </div>

                            <!-- Tooltip saat hover -->
                            <div class="pointer-events-none absolute left-1/2 top-3 z-20 hidden -translate-x-1/2 whitespace-nowrap rounded bg-gray-900 px-2 py-1 text-[10px] text-white group-hover:block">
                                Tgl {{ item.label }}: {{ fmt(item.percent) }}%
                                ({{ item.total_reject.toLocaleString('id-ID') }} / {{ item.total_ok.toLocaleString('id-ID') }})
                            </div>
                        </div>
                    </template>

                    <!-- label T -->
                    <div
                        v-if="target !== null"
                        class="absolute right-0 flex h-6 w-6 -translate-y-1/2 translate-x-1/2 items-center justify-center rounded-full border-2 border-gray-900 bg-white text-[11px] font-bold text-gray-900"
                        :style="{ top: `${y(target)}%` }"
                        :title="`Target: ${fmt(target)}%`"
                    >
                        T
                    </div>
                </div>

                <!-- Sumbu X (tanggal) -->
                <div class="flex">
                    <div
                        v-for="item in daily"
                        :key="`x-${item.tanggal}`"
                        class="mt-1 flex-1 text-center text-[10px] text-gray-500"
                    >
                        {{ item.label }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
