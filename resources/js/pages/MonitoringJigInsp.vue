<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue';
import axios from 'axios';
import {
    AlertTriangle,
    CheckCircle2,
    Clock,
    RefreshCw,
    Wrench,
} from '@lucide/vue';

type JigStatus = 'ok' | 'preventive' | 'overdue';

interface JigMonitoringSummary {
    total: number;
    ok: number;
    preventive: number;
    overdue: number;
}

interface JigMonitoringResponse {
    message: string;
    threshold_percent: number;
    year: number;
    available_years: number[];
    monthly_preventive: Record<string, number>;
    summary: JigMonitoringSummary;
}

const summary = ref<JigMonitoringSummary>({
    total: 0,
    ok: 0,
    preventive: 0,
    overdue: 0,
});
const thresholdPercent = ref(6);

const loading = ref(true);
const errorMessage = ref('');

const year = ref(new Date().getFullYear());
const availableYears = ref<number[]>([new Date().getFullYear()]);
const monthlyPreventive = ref<Record<string, number>>({});

const namaBulan = [
    'Jan',
    'Feb',
    'Mar',
    'Apr',
    'Mei',
    'Jun',
    'Jul',
    'Agu',
    'Sep',
    'Okt',
    'Nov',
    'Des',
];

interface DonutSegment {
    key: JigStatus;
    label: string;
    color: string;
    value: number;
    percent: number;
    dasharray: string;
    dashoffset: number;
}

const donutTotal = computed(
    () => summary.value.ok + summary.value.preventive + summary.value.overdue,
);

const donutSegments = computed<DonutSegment[]>(() => {
    const sumber: Array<{
        key: JigStatus;
        label: string;
        color: string;
        value: number;
    }> = [
        {
            key: 'ok',
            label: 'OK',
            color: '#22c55e',
            value: summary.value.ok,
        },
        {
            key: 'preventive',
            label: 'Preventive',
            color: '#f59e0b',
            value: summary.value.preventive,
        },
        {
            key: 'overdue',
            label: 'Overdue',
            color: '#ef4444',
            value: summary.value.overdue,
        },
    ];

    let offset = 0;

    return sumber.map((segment) => {
        const percent =
            donutTotal.value > 0 ? (segment.value / donutTotal.value) * 100 : 0;

        const hasil: DonutSegment = {
            ...segment,
            percent,
            dasharray: `${percent} ${100 - percent}`,
            dashoffset: -offset,
        };

        offset += percent;

        return hasil;
    });
});

const totalPreventiveTahun = computed(() =>
    Array.from({ length: 12 }, (_, index) => nilaiBulan(index + 1)).reduce(
        (total, nilai) => total + nilai,
        0,
    ),
);

const maxBulanan = computed(() =>
    Math.max(
        1,
        ...Array.from({ length: 12 }, (_, index) => nilaiBulan(index + 1)),
    ),
);

function nilaiBulan(bulan: number): number {
    return Number(monthlyPreventive.value[String(bulan)] ?? 0);
}

function tinggiBulan(bulan: number): string {
    return `${(nilaiBulan(bulan) / maxBulanan.value) * 100}%`;
}

function bulanSekarang(): number {
    return new Date().getMonth() + 1;
}

function isBulanSekarang(bulan: number): boolean {
    return year.value === new Date().getFullYear() && bulan === bulanSekarang();
}

function formatAngka(value: number): string {
    return value.toLocaleString('id-ID');
}

async function loadData(showLoading = true) {
    if (showLoading) loading.value = true;
    errorMessage.value = '';

    try {
        const response = await axios.get<JigMonitoringResponse>(
            '/api/monitoring-jig-insp',
            {
                params: {
                    year: year.value,
                },
            },
        );

        summary.value = response.data.summary;
        thresholdPercent.value = response.data.threshold_percent;
        year.value = response.data.year;
        availableYears.value = response.data.available_years ?? [
            response.data.year,
        ];
        monthlyPreventive.value = response.data.monthly_preventive ?? {};
    } catch (error: any) {
        console.error('Gagal mengambil data monitoring jig:', error);

        errorMessage.value =
            error.response?.data?.message ??
            'Gagal mengambil data monitoring jig insp.';
    } finally {
        loading.value = false;
    }
}

let refreshInterval: ReturnType<typeof setInterval> | undefined;

onMounted(() => {
    loadData();

    refreshInterval = setInterval(() => {
        loadData(false);
    }, 60_000);
});

onUnmounted(() => {
    if (refreshInterval) clearInterval(refreshInterval);
});
</script>

<template>
    <div class="min-h-screen bg-[#f5f6f8] p-4 md:p-6">
        <div class="mx-auto max-w-[1600px]">
            <!-- HEADER -->
            <div
                class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between"
            >
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">
                        Monitoring JIG Insp
                    </h1>

                    <p class="mt-1 text-sm text-gray-500">
                        Sisa stroke dihitung dari total strokes Master Jig
                        dikurangi pemakaian INPUT QC FINAL (OK + NG R + NG T).
                        Status preventive jika pemakaian mencapai
                        {{ 100 - thresholdPercent }}% strokes.
                    </p>
                </div>

                <button
                    type="button"
                    class="flex items-center justify-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50"
                    :disabled="loading"
                    @click="loadData()"
                >
                    <RefreshCw
                        class="h-4 w-4"
                        :class="{ 'animate-spin': loading }"
                    />
                    Refresh
                </button>
            </div>

            <!-- ERROR -->
            <div
                v-if="errorMessage"
                class="mb-6 flex items-start justify-between gap-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700"
            >
                <span>{{ errorMessage }}</span>
                <button
                    type="button"
                    class="rounded-lg bg-red-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-red-700"
                    @click="loadData()"
                >
                    Coba Lagi
                </button>
            </div>

            <!-- SUMMARY -->
            <div
                class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4"
            >
                <div
                    class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm"
                >
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-500">
                                Total JIG
                            </p>
                            <p class="mt-2 text-3xl font-bold text-gray-900">
                                {{ formatAngka(summary.total) }}
                            </p>
                        </div>
                        <div class="rounded-lg bg-gray-100 p-3 text-gray-600">
                            <Wrench class="h-6 w-6" />
                        </div>
                    </div>
                </div>

                <div
                    class="rounded-xl border border-green-200 bg-white p-5 shadow-sm"
                >
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-green-700">OK</p>
                            <p class="mt-2 text-3xl font-bold text-green-700">
                                {{ formatAngka(summary.ok) }}
                            </p>
                        </div>
                        <div class="rounded-lg bg-green-50 p-3 text-green-600">
                            <CheckCircle2 class="h-6 w-6" />
                        </div>
                    </div>
                </div>

                <div
                    class="rounded-xl border border-amber-200 bg-white p-5 shadow-sm"
                >
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-amber-700">
                                Preventive
                            </p>
                            <p class="mt-2 text-3xl font-bold text-amber-700">
                                {{ formatAngka(summary.preventive) }}
                            </p>
                        </div>
                        <div class="rounded-lg bg-amber-50 p-3 text-amber-600">
                            <Clock class="h-6 w-6" />
                        </div>
                    </div>
                </div>

                <div
                    class="rounded-xl border border-red-200 bg-white p-5 shadow-sm"
                >
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-red-700">
                                Overdue
                            </p>
                            <p class="mt-2 text-3xl font-bold text-red-700">
                                {{ formatAngka(summary.overdue) }}
                            </p>
                        </div>
                        <div class="rounded-lg bg-red-50 p-3 text-red-600">
                            <AlertTriangle class="h-6 w-6" />
                        </div>
                    </div>
                </div>
            </div>

            <!-- CHARTS -->
            <div class="mb-6 grid grid-cols-1 gap-4 lg:grid-cols-5">
                <!-- Donut -->
                <div
                    class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm lg:col-span-2"
                >
                    <div class="mb-4">
                        <h2 class="text-lg font-semibold text-gray-900">
                            Komposisi Status JIG
                        </h2>
                        <p class="mt-1 text-xs text-gray-500">
                            Perbandingan jig OK, preventive, dan overdue saat
                            ini.
                        </p>
                    </div>

                    <div
                        class="flex flex-col items-center gap-5 sm:flex-row lg:flex-col xl:flex-row"
                    >
                        <div class="relative h-44 w-44 shrink-0">
                            <svg
                                class="h-44 w-44 -rotate-90"
                                viewBox="0 0 42 42"
                            >
                                <circle
                                    cx="21"
                                    cy="21"
                                    r="15.9155"
                                    fill="none"
                                    stroke="#e5e7eb"
                                    stroke-width="5"
                                />
                                <circle
                                    v-for="segment in donutSegments"
                                    :key="segment.key"
                                    cx="21"
                                    cy="21"
                                    r="15.9155"
                                    fill="none"
                                    :stroke="segment.color"
                                    stroke-width="5"
                                    pathLength="100"
                                    :stroke-dasharray="segment.dasharray"
                                    :stroke-dashoffset="segment.dashoffset"
                                />
                            </svg>

                            <div
                                class="absolute inset-0 flex flex-col items-center justify-center"
                            >
                                <span class="text-3xl font-bold text-gray-900">
                                    {{ formatAngka(donutTotal) }}
                                </span>
                                <span class="text-xs text-gray-500">
                                    Total JIG
                                </span>
                            </div>
                        </div>

                        <div class="w-full flex-1 space-y-2.5">
                            <div
                                v-for="segment in donutSegments"
                                :key="segment.key"
                                class="flex items-center justify-between gap-3"
                            >
                                <div class="flex items-center gap-2">
                                    <span
                                        class="h-3 w-3 rounded-full"
                                        :style="{
                                            backgroundColor: segment.color,
                                        }"
                                    ></span>
                                    <span class="text-sm text-gray-600">
                                        {{ segment.label }}
                                    </span>
                                </div>

                                <div class="flex items-baseline gap-2">
                                    <span
                                        class="text-sm font-semibold text-gray-900"
                                    >
                                        {{ formatAngka(segment.value) }}
                                    </span>
                                    <span
                                        class="w-12 text-right text-xs text-gray-400"
                                    >
                                        {{
                                            segment.percent.toLocaleString(
                                                'id-ID',
                                                {
                                                    maximumFractionDigits: 1,
                                                },
                                            )
                                        }}%
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Bar chart -->
                <div
                    class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm lg:col-span-3"
                >
                    <div
                        class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between"
                    >
                        <div>
                            <h2 class="text-lg font-semibold text-gray-900">
                                Rekap Preventive per Bulan
                            </h2>
                            <p class="mt-1 text-xs text-gray-500">
                                Jumlah reset preventive yang disetujui admin
                                tiap bulan pada tahun {{ year }}.
                            </p>
                        </div>

                        <select
                            v-model.number="year"
                            class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-800 outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                            @change="loadData()"
                        >
                            <option
                                v-for="tahun in availableYears"
                                :key="tahun"
                                :value="tahun"
                            >
                                {{ tahun }}
                            </option>
                        </select>
                    </div>

                    <div class="flex h-56 items-end gap-1.5 sm:gap-2">
                        <div
                            v-for="bulan in 12"
                            :key="bulan"
                            class="flex h-full flex-1 flex-col items-center justify-end"
                        >
                            <span
                                class="mb-1 text-[11px] font-semibold"
                                :class="
                                    nilaiBulan(bulan) > 0
                                        ? 'text-gray-700'
                                        : 'text-gray-300'
                                "
                            >
                                {{ nilaiBulan(bulan) }}
                            </span>

                            <div class="flex w-full flex-1 items-end">
                                <div
                                    class="w-full rounded-t transition-colors"
                                    :class="
                                        isBulanSekarang(bulan)
                                            ? 'bg-blue-600'
                                            : 'bg-blue-400 hover:bg-blue-500'
                                    "
                                    :style="{
                                        height: tinggiBulan(bulan),
                                        minHeight:
                                            nilaiBulan(bulan) > 0 ? '2px' : '0',
                                    }"
                                    :title="`${namaBulan[bulan - 1]} ${year}: ${nilaiBulan(bulan)} reset preventive`"
                                ></div>
                            </div>

                            <span
                                class="mt-2 text-[11px]"
                                :class="
                                    isBulanSekarang(bulan)
                                        ? 'font-semibold text-blue-700'
                                        : 'text-gray-500'
                                "
                            >
                                {{ namaBulan[bulan - 1] }}
                            </span>
                        </div>
                    </div>

                    <div
                        class="mt-4 flex flex-col gap-1 border-t border-gray-100 pt-3 text-xs text-gray-500 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <span>
                            Total tahun {{ year }}:
                            <span class="font-semibold text-gray-700">
                                {{ formatAngka(totalPreventiveTahun) }}
                            </span>
                            reset preventive disetujui.
                        </span>
                        <span>Batang biru tua menandai bulan berjalan.</span>
                    </div>
                </div>
            </div>

        </div>
    </div>
</template>
