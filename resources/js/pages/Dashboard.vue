<script setup lang="ts">
import { onMounted, onUnmounted, ref } from 'vue';
import axios from 'axios';

interface RejectRate {
    total_ok: number;
    total_reject: number;
    percent: number | null;
}

interface MonthlyRejectP {
    tanggal: string;
    hari: number;
    label: string;
    total_ok: number;
    total_reject: number;
}

interface ParetoItem {
    part_name: string;
    kode_part: string;
    reject_qty: number;
    cumulative_percent: number;
}

interface DashboardSummary {
    periode: 'hari_ini' | 'hari_kemarin';
    tanggal: string;
    monthly_reject_p: MonthlyRejectP[];
    reject_welding: RejectRate;
    reject_stamping: RejectRate;
    pareto_welding: ParetoItem[];
    pareto_stamping: ParetoItem[];
}

const dashboard = ref<DashboardSummary | null>(null);
const periode = ref<'hari_ini' | 'hari_kemarin'>('hari_ini');
const loading = ref(true);
const errorMessage = ref('');

function formatTanggal(tanggal: string): string {
    if (!tanggal) return '-';

    const date = new Date(`${tanggal}T00:00:00`);

    return date.toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'long',
        year: 'numeric',
    });
}

async function loadDashboard() {
    loading.value = true;
    errorMessage.value = '';

    try {
        const response = await axios.get('/api/dashboard', {
            params: {
                periode: periode.value,
            },
        });

        dashboard.value = response.data;
    } catch (error: any) {
        console.error('Gagal mengambil data dashboard:', error);

        errorMessage.value =
            error.response?.data?.message ??
            'Gagal mengambil data dashboard.';
    } finally {
        loading.value = false;
    }
}

function ubahPeriode(value: 'hari_ini' | 'hari_kemarin') {
    if (periode.value === value) return;

    periode.value = value;
    loadDashboard();
}

// =============================================
// MONTHLY REJECT P CHART
// =============================================

// =============================================
// MONTHLY REJECT P CHART
// =============================================

function getMonthlyMax(): number {
    if (!dashboard.value?.monthly_reject_p.length) return 1;

    return Math.max(
        ...dashboard.value.monthly_reject_p.map(
            (item) => item.total_ok + item.total_reject,
        ),
        1,
    );
}

function getMonthlyOkHeight(item: MonthlyRejectP): number {
    return (item.total_ok / getMonthlyMax()) * 100;
}

function getMonthlyRejectHeight(item: MonthlyRejectP): number {
    return (item.total_reject / getMonthlyMax()) * 100;
}

// =============================================
// PARETO CHART
// =============================================

function getMaxReject(data: ParetoItem[]): number {
    if (!data.length) return 0;

    return Math.max(...data.map((item) => item.reject_qty), 1);
}

function getBarWidth(qty: number, data: ParetoItem[]): number {
    const max = getMaxReject(data);

    if (!max) return 0;

    return (qty / max) * 100;
}

function getChartPointX(index: number, data: ParetoItem[]): number {
    if (data.length === 0) return 50;

    return ((index + 0.5) / data.length) * 100;
}

function getChartPointY(percent: number): number {
    const top = 10;
    const bottom = 90;

    return bottom - (percent / 100) * (bottom - top);
}

function getParetoPoints(data: ParetoItem[]): string {
    return data
        .map((item, index) => {
            const x = getChartPointX(index, data);
            const y = getChartPointY(item.cumulative_percent);

            return `${x},${y}`;
        })
        .join(' ');
}

let refreshInterval: ReturnType<typeof setInterval> | undefined;

onMounted(() => {
    loadDashboard();

    refreshInterval = setInterval(() => {
        loadDashboard();
    }, 30_000);
});

onUnmounted(() => {
    if (refreshInterval) {
        clearInterval(refreshInterval);
    }
});
</script>

<template>
    <div class="min-h-screen bg-[#f5f6f8] p-6">
        <div class="mx-auto max-w-[1600px]">

            <!-- HEADER -->
            <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">
                        Quality Dashboard
                    </h1>

                    <p class="mt-1 text-sm text-gray-500">
                        Real-time analytics metrics overview.
                    </p>

                    <div v-if="dashboard" class="mt-2 text-xs text-gray-500">
                        Data QC tanggal:
                        <span class="font-semibold text-gray-700">
                            {{ formatTanggal(dashboard.tanggal) }}
                        </span>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <span class="mr-1 text-sm font-medium text-gray-600">
                        Periode:
                    </span>

                    <button
                        type="button"
                        class="rounded-lg border px-4 py-2 text-sm font-medium transition"
                        :class="periode === 'hari_ini'
                            ? 'border-blue-600 bg-blue-600 text-white'
                            : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50'"
                        :disabled="loading"
                        @click="ubahPeriode('hari_ini')"
                    >
                        Hari Ini
                    </button>

                    <button
                        type="button"
                        class="rounded-lg border px-4 py-2 text-sm font-medium transition"
                        :class="periode === 'hari_kemarin'
                            ? 'border-blue-600 bg-blue-600 text-white'
                            : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50'"
                        :disabled="loading"
                        @click="ubahPeriode('hari_kemarin')"
                    >
                        Hari Kemarin
                    </button>
                </div>
            </div>

            <!-- LOADING -->
            <div
                v-if="loading"
                class="rounded-xl border border-gray-200 bg-white p-10 text-center shadow-sm"
            >
                <p class="text-sm text-gray-500">
                    Memuat data dashboard...
                </p>
            </div>

            <!-- ERROR -->
            <div
                v-else-if="errorMessage"
                class="rounded-xl border border-red-200 bg-red-50 p-6"
            >
                <p class="font-semibold text-red-700">
                    Gagal memuat dashboard
                </p>

                <p class="mt-1 text-sm text-red-600">
                    {{ errorMessage }}
                </p>

                <button
                    type="button"
                    class="mt-4 rounded-lg bg-red-600 px-4 py-2 text-sm font-medium text-white hover:bg-red-700"
                    @click="loadDashboard"
                >
                    Coba Lagi
                </button>
            </div>

            <!-- DASHBOARD -->
            <template v-else-if="dashboard">

                <!-- ========================================= -->
                <!-- GRAFIK REJECT P BULANAN -->
                <!-- ========================================= -->

                <!-- ========================================= -->
                <!-- GRAFIK REJECT P -->
                <!-- ========================================= -->

                <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">

                    <div class="mb-6">
                        <h2 class="text-base font-bold text-gray-900">
                            Grafik Reject Production
                        </h2>
                    </div>

                    <!-- LEGEND -->
                    <div class="mb-5 flex flex-wrap gap-4">

                        <div class="flex items-center gap-2 text-sm">
                            <div class="h-3 w-3 rounded bg-emerald-500"></div>
                            <span class="text-gray-600">Qty OK</span>
                        </div>

                        <div class="flex items-center gap-2 text-sm">
                            <div class="h-3 w-3 rounded bg-red-500"></div>
                            <span class="text-gray-600">Qty Reject</span>
                        </div>

                    </div>

                    <!-- CHART -->
                    <div class="overflow-x-auto">

                        <div class="flex h-96 min-w-[900px] items-end gap-2 border-b border-gray-200 px-3">

                            <div
                                v-for="item in dashboard.monthly_reject_p"
                                :key="item.tanggal"
                                class="flex h-full min-w-0 flex-1 flex-col items-center justify-end"
                            >
                            <!-- TOTAL DI ATAS BATANG -->
                            <div class="mb-2 text-center text-xs font-semibold text-gray-700">
                                {{
                                    (item.total_ok + item.total_reject)
                                        .toLocaleString('id-ID')
                                }}
                            </div>

                                <!-- STACKED BAR -->
                                <div class="flex h-[280px] w-full max-w-16 flex-col justify-end">

                                    <!-- REJECT -->
                                    <div
                                        v-if="item.total_reject > 0"
                                        class="flex w-full items-center justify-center rounded-t-sm bg-red-500 text-xs font-bold text-white transition-all"
                                        :style="{
                                            height: `${getMonthlyRejectHeight(item)}%`,
                                            minHeight: '24px'
                                        }"
                                        :title="`Qty Reject: ${item.total_reject.toLocaleString('id-ID')}`"
                                    >
                                        <span class="px-1">
                                            {{ item.total_reject.toLocaleString('id-ID') }}
                                        </span>
                                    </div>

                                    <!-- OK -->
                                    <div
                                        v-if="item.total_ok > 0"
                                        class="flex w-full items-center justify-center bg-emerald-500 text-xs font-bold text-white transition-all"
                                        :style="{
                                            height: `${getMonthlyOkHeight(item)}%`,
                                            minHeight: '24px'
                                        }"
                                        :title="`Qty OK: ${item.total_ok.toLocaleString('id-ID')}`"
                                    >
                                        <span class="px-1">
                                            {{ item.total_ok.toLocaleString('id-ID') }}
                                        </span>
                                    </div>

                                </div>

                                <!-- DATE -->
                                <div class="mt-3 h-8 text-center text-xs font-semibold text-gray-600">
                                    {{ item.label }}
                                </div>

                            </div>

                        </div>

                    </div>

</section>

                <!-- ========================================= -->
                <!-- REJECT RATE -->
                <!-- ========================================= -->

                <div class="mt-6 grid grid-cols-1 gap-5 xl:grid-cols-2">

                    <!-- WELDING -->

                    <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">

                        <div class="text-sm font-semibold uppercase tracking-wide text-gray-500">
                            Reject Rate Welding
                        </div>

                        <div class="mt-4 text-4xl font-bold tracking-tight text-red-600">
                            {{
                                dashboard.reject_welding.percent === null
                                    ? '—'
                                    : dashboard.reject_welding.percent.toLocaleString('id-ID', {
                                        minimumFractionDigits: 2,
                                        maximumFractionDigits: 2,
                                    }) + '%'
                            }}
                        </div>

                        <div class="mt-4 rounded-md bg-red-50 px-3 py-2 text-center text-xs font-semibold text-red-600">
                            Total Reject:
                            {{
                                dashboard.reject_welding.total_reject.toLocaleString('id-ID')
                            }}
                            /
                            Total OK:
                            {{
                                dashboard.reject_welding.total_ok.toLocaleString('id-ID')
                            }}
                        </div>

                    </section>

                    <!-- STAMPING -->

                    <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">

                        <div class="text-sm font-semibold uppercase tracking-wide text-gray-500">
                            Reject Rate Stamping
                        </div>

                        <div class="mt-4 text-4xl font-bold tracking-tight text-red-600">
                            {{
                                dashboard.reject_stamping.percent === null
                                    ? '—'
                                    : dashboard.reject_stamping.percent.toLocaleString('id-ID', {
                                        minimumFractionDigits: 2,
                                        maximumFractionDigits: 2,
                                    }) + '%'
                            }}
                        </div>

                        <div class="mt-4 rounded-md bg-red-50 px-3 py-2 text-center text-xs font-semibold text-red-600">
                            Total Reject:
                            {{
                                dashboard.reject_stamping.total_reject.toLocaleString('id-ID')
                            }}
                            /
                            Total OK:
                            {{
                                dashboard.reject_stamping.total_ok.toLocaleString('id-ID')
                            }}
                        </div>

                    </section>

                </div>

                <!-- ========================================= -->
                <!-- PARETO WELDING -->
                <!-- ========================================= -->

                <section class="mt-6 rounded-xl border border-gray-200 bg-white p-5 shadow-sm">

                    <div class="mb-5">
                        <h2 class="text-base font-bold text-gray-900">
                            Pareto Reject Part — Welding
                        </h2>

                        <p class="mt-1 text-sm text-gray-500">
                            Reject part Welding dan cumulative percentage.
                        </p>
                    </div>

                    <div
                        v-if="dashboard.pareto_welding.length === 0"
                        class="flex min-h-64 items-center justify-center rounded-lg border border-dashed border-gray-300 bg-gray-50 text-sm text-gray-500"
                    >
                        Belum ada data reject Welding untuk
                        {{ formatTanggal(dashboard.tanggal) }}.
                    </div>

                    <div v-else class="overflow-x-auto">

                        <div class="relative flex h-96 min-w-[800px] items-stretch gap-3 border-b border-gray-200 px-3">

                            <div
                                v-for="(item, index) in dashboard.pareto_welding"
                                :key="`welding-${item.kode_part}-${index}`"
                                class="relative flex min-w-0 flex-1 flex-col items-center justify-end"
                            >

                                <div class="mb-2 text-xs font-bold text-gray-800">
                                    {{ item.reject_qty.toLocaleString('id-ID') }}
                                </div>

                                <div class="relative flex h-64 w-full items-end justify-center">

                                    <div
                                        :class="['rounded-t-md bg-red-500 transition-all duration-300',
                                            dashboard.pareto_welding.length <= 3
                                                ? 'w-full max-w-24'
                                                : dashboard.pareto_welding.length <= 5
                                                    ? 'w-full max-w-20'
                                                    : 'w-full max-w-14'
                                        ]"
                                        :style="{
                                            height: `${Math.max(
                                                (item.reject_qty / getMaxReject(dashboard.pareto_welding)) * 100,
                                                2
                                            )}%`
                                        }"
                                        :title="`${item.part_name}: ${item.reject_qty} reject`"
                                    ></div>

                                </div>

                                <div class="mt-3 h-12 w-full overflow-hidden text-center text-xs text-gray-600">
                                    <div class="truncate font-semibold" :title="item.kode_part">
                                        {{ item.kode_part }}
                                    </div>

                                    <div class="mt-1 truncate" :title="item.part_name">
                                        {{ item.part_name }}
                                    </div>
                                </div>

                            </div>

                            <!-- CUMULATIVE LINE -->
                            <svg
                                class="pointer-events-none absolute inset-0 h-full w-full overflow-visible"
                                viewBox="0 0 100 100"
                                preserveAspectRatio="none"
                            >
                                <polyline
                                    v-if="dashboard.pareto_welding.length > 1"
                                    :points="getParetoPoints(dashboard.pareto_welding)"
                                    fill="none"
                                    stroke="#2563eb"
                                    stroke-width="1.5"
                                    vector-effect="non-scaling-stroke"
                                />

                                <circle
                                    v-for="(item, index) in dashboard.pareto_welding"
                                    :key="`welding-point-${index}`"
                                    :cx="getChartPointX(index, dashboard.pareto_welding)"
                                    :cy="getChartPointY(item.cumulative_percent)"
                                    r="1.5"
                                    fill="#2563eb"
                                />
                                <text
                                    v-for="(item, index) in dashboard.pareto_welding"
                                    :key="`welding-label-${index}`"
                                    :x="getChartPointX(index, dashboard.pareto_welding)"
                                    :y="getChartPointY(item.cumulative_percent) - 4"
                                    text-anchor="middle"
                                    fill="#2563eb"
                                    font-size="3.5"
                                    font-weight="bold"
                                >
                                    {{ item.cumulative_percent }}%
                                </text>
                            </svg>

                        </div>

                        <div class="mt-4 flex items-center gap-2 text-sm">
                            <div class="h-3 w-3 rounded-full bg-blue-600"></div>
                            <span class="text-gray-600">
                                Cumulative Percentage
                            </span>
                        </div>

                    </div>

                </section>

                <!-- ========================================= -->
                <!-- PARETO STAMPING -->
                <!-- ========================================= -->

                <section class="mt-6 rounded-xl border border-gray-200 bg-white p-5 shadow-sm">

                    <div class="mb-5">
                        <h2 class="text-base font-bold text-gray-900">
                            Pareto Reject Part — Stamping
                        </h2>

                        <p class="mt-1 text-sm text-gray-500">
                            Reject part Stamping dan cumulative percentage.
                        </p>
                    </div>

                    <div
                        v-if="dashboard.pareto_stamping.length === 0"
                        class="flex min-h-64 items-center justify-center rounded-lg border border-dashed border-gray-300 bg-gray-50 text-sm text-gray-500"
                    >
                        Belum ada data reject Stamping untuk
                        {{ formatTanggal(dashboard.tanggal) }}.
                    </div>

                    <div v-else class="overflow-x-auto">

                        <div class="relative flex h-96 min-w-[800px] items-stretch gap-3 border-b border-gray-200 px-3">

                            <div
                                v-for="(item, index) in dashboard.pareto_stamping"
                                :key="`stamping-${item.kode_part}-${index}`"
                                class="relative flex min-w-0 flex-1 flex-col items-center justify-end"
                            >

                                <div class="mb-2 text-xs font-bold text-gray-800">
                                    {{ item.reject_qty.toLocaleString('id-ID') }}
                                </div>

                                <div class="relative flex h-64 w-full items-end justify-center">

                                    <div
                                        :class="['rounded-t-md bg-orange-500 transition-all duration-300',
                                                dashboard.pareto_stamping.length <= 3
                                                    ? 'w-full max-w-24'
                                                    : dashboard.pareto_stamping.length <= 5
                                                        ? 'w-full max-w-20'
                                                        : 'w-full max-w-14'
                                            ]"
                                        :style="{
                                            height: `${Math.max(
                                                (item.reject_qty / getMaxReject(dashboard.pareto_stamping)) * 100,
                                                2
                                            )}%`
                                        }"
                                        :title="`${item.part_name}: ${item.reject_qty} reject`"
                                    ></div>

                                </div>

                                <div class="mt-3 h-12 w-full overflow-hidden text-center text-xs text-gray-600">
                                    <div class="truncate font-semibold" :title="item.kode_part">
                                        {{ item.kode_part }}
                                    </div>

                                    <div class="mt-1 truncate" :title="item.part_name">
                                        {{ item.part_name }}
                                    </div>
                                </div>

                            </div>

                            <!-- CUMULATIVE LINE -->
                            <svg
                                class="pointer-events-none absolute inset-0 h-full w-full overflow-visible"
                                viewBox="0 0 100 100"
                                preserveAspectRatio="none"
                            >
                                <polyline
                                    v-if="dashboard.pareto_stamping.length > 1"
                                    :points="getParetoPoints(dashboard.pareto_stamping)"
                                    fill="none"
                                    stroke="#2563eb"
                                    stroke-width="1.5"
                                    vector-effect="non-scaling-stroke"
                                />

                                <circle
                                    v-for="(item, index) in dashboard.pareto_stamping"
                                    :key="`stamping-point-${index}`"
                                    :cx="getChartPointX(index, dashboard.pareto_stamping)"
                                    :cy="getChartPointY(item.cumulative_percent)"
                                    r="1.5"
                                    fill="#2563eb"
                                />
                                <!-- LABEL PERCENTAGE -->
                                <!-- LABEL PERCENTAGE -->
                                <text
                                    v-for="(item, index) in dashboard.pareto_stamping"
                                    :key="`stamping-label-${index}`"
                                    :x="getChartPointX(index, dashboard.pareto_stamping)"
                                    :y="getChartPointY(item.cumulative_percent) - 4"
                                    text-anchor="middle"
                                    fill="#2563eb"
                                    font-size="3.5"
                                    font-weight="bold"
                                >
                                    {{ item.cumulative_percent }}%
                                </text>
                            </svg>

                        </div>

                        <div class="mt-4 flex items-center gap-2 text-sm">
                            <div class="h-3 w-3 rounded-full bg-blue-600"></div>
                            <span class="text-gray-600">
                                Cumulative Percentage
                            </span>
                        </div>

                    </div>

                </section>

            </template>

        </div>
    </div>
</template>