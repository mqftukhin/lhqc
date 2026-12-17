<script setup lang="ts">
import { computed, onMounted, onUnmounted, reactive, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import axios from 'axios';

import ParetoChart from '@/components/dashboard/ParetoChart.vue';
import type { ParetoBar } from '@/components/dashboard/ParetoChart.vue';
import RejectRatioLineChart from '@/components/dashboard/RejectRatioLineChart.vue';
import type { DailyPoint } from '@/components/dashboard/RejectRatioLineChart.vue';

interface DailyItem extends DailyPoint {
    hari: number;
}

interface ParetoPartItem {
    part_name: string | null;
    kode_part: string;
    reject_qty: number;
    cumulative_percent: number;
}

interface ParetoJenisItem {
    jenis: string;
    reject_qty: number;
    cumulative_percent: number;
}

interface ProsesData {
    daily: DailyItem[];
    target_percent: number | null;
    pareto_part: ParetoPartItem[];
    pareto_jenis: {
        kode_part: string | null;
        part_name: string | null;
        items: ParetoJenisItem[];
    };
}

interface DashboardSummary {
    periode: { bulan: number; tahun: number; start: string; end: string };
    summary: { total_ok: number; total_reject: number; percent: number | null };
    global_daily: DailyItem[];
    stamping: ProsesData;
    welding: ProsesData;
}

type ProsesKey = 'stamping' | 'welding';

const PROSES_LIST: { key: ProsesKey; kode: 'STAMPING' | 'WELDING'; nama: string; color: string; barClass: string }[] = [
    { key: 'stamping', kode: 'STAMPING', nama: 'Stamping', color: '#ea580c', barClass: 'bg-orange-500' },
    { key: 'welding', kode: 'WELDING', nama: 'Welding', color: '#dc2626', barClass: 'bg-red-500' },
];

const page = usePage();

const isAdmin = computed(
    () => (page.props.auth as { user?: { role?: string } } | undefined)?.user?.role === 'admin',
);

const dashboard = ref<DashboardSummary | null>(null);
const loading = ref(true);
const errorMessage = ref('');

// Form target (khusus admin)
const targetEdit = reactive<Record<ProsesKey, { open: boolean; value: string; saving: boolean; error: string }>>({
    stamping: { open: false, value: '', saving: false, error: '' },
    welding: { open: false, value: '', saving: false, error: '' },
});

const periodeLabel = computed(() => {
    if (!dashboard.value) return '-';

    const { bulan, tahun } = dashboard.value.periode;

    return new Date(tahun, bulan - 1, 1).toLocaleDateString('id-ID', {
        month: 'long',
        year: 'numeric',
    });
});

function formatAngka(value: number): string {
    return value.toLocaleString('id-ID');
}

function formatPersen(value: number | null): string {
    if (value === null) return '—';

    return (
        value.toLocaleString('id-ID', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }) + '%'
    );
}

// =============================================
// FILTER BULAN & TAHUN
// =============================================

const today = new Date();
const filterBulan = ref(today.getMonth() + 1);
const filterTahun = ref(today.getFullYear());

const BULAN_OPTIONS = Array.from({ length: 12 }, (_, i) => ({
    value: i + 1,
    label: new Date(2000, i, 1).toLocaleDateString('id-ID', { month: 'long' }),
}));

const TAHUN_OPTIONS = Array.from({ length: 6 }, (_, i) => today.getFullYear() - i);

const isBulanBerjalan = computed(
    () => filterBulan.value === today.getMonth() + 1 && filterTahun.value === today.getFullYear(),
);

watch([filterBulan, filterTahun], () => loadDashboard());

async function loadDashboard(showLoading = true) {
    if (showLoading) loading.value = true;
    errorMessage.value = '';

    try {
        const response = await axios.get('/api/dashboard', {
            params: { bulan: filterBulan.value, tahun: filterTahun.value },
        });

        dashboard.value = response.data;
    } catch (error: any) {
        console.error('Gagal mengambil data dashboard:', error);

        errorMessage.value = error.response?.data?.message ?? 'Gagal mengambil data dashboard.';
    } finally {
        loading.value = false;
    }
}

// =============================================
// GRAFIK GLOBAL (batang OK + Reject, garis Reject Rate)
// =============================================

const globalMaxQty = computed(() => {
    if (!dashboard.value) return 1;

    return Math.max(...dashboard.value.global_daily.map((item) => item.total_ok + item.total_reject), 1);
});

const globalMaxPercent = computed(() => {
    if (!dashboard.value) return 1;

    const max = Math.max(...dashboard.value.global_daily.map((item) => item.percent ?? 0), 0);

    return max > 0 ? max * 1.15 : 1;
});

// Batang memakai maksimal 80% tinggi area agar ada ruang label total.
function barHeight(qty: number): number {
    return (qty / globalMaxQty.value) * 80;
}

function globalX(index: number): number {
    const count = dashboard.value?.global_daily.length ?? 1;

    return ((index + 0.5) / count) * 100;
}

function globalY(percent: number): number {
    return 95 - (percent / globalMaxPercent.value) * 85;
}

// Satu garis menyambung semua tanggal yang ada datanya;
// tanggal tanpa produksi dilewati (tidak memutus garis).
const globalRatePoints = computed(() => {
    if (!dashboard.value) return '';

    return dashboard.value.global_daily
        .map((item, index) => (item.percent === null ? null : `${globalX(index)},${globalY(item.percent)}`))
        .filter((point): point is string => point !== null)
        .join(' ');
});

const globalRatePointCount = computed(
    () => dashboard.value?.global_daily.filter((item) => item.percent !== null).length ?? 0,
);

const globalPercentTicks = computed(() =>
    [0, 0.5, 1].map((ratio) => ({
        label: (globalMaxPercent.value * ratio).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + '%',
        top: globalY(globalMaxPercent.value * ratio),
    })),
);

// =============================================
// PARETO
// =============================================

function paretoPartBars(items: ParetoPartItem[]): ParetoBar[] {
    return items.map((item) => ({
        label: item.kode_part,
        sublabel: item.part_name,
        reject_qty: item.reject_qty,
        cumulative_percent: item.cumulative_percent,
    }));
}

function paretoJenisBars(items: ParetoJenisItem[]): ParetoBar[] {
    return items.map((item) => ({
        label: item.jenis,
        reject_qty: item.reject_qty,
        cumulative_percent: item.cumulative_percent,
    }));
}

// =============================================
// TARGET
// =============================================

function bukaTarget(key: ProsesKey) {
    const current = dashboard.value?.[key].target_percent;

    targetEdit[key].value = current === null || current === undefined ? '' : String(current);
    targetEdit[key].error = '';
    targetEdit[key].open = true;
}

async function simpanTarget(key: ProsesKey, kode: string) {
    const state = targetEdit[key];
    const raw = state.value.trim().replace(',', '.');

    state.saving = true;
    state.error = '';

    try {
        await axios.put('/api/dashboard/targets', {
            proses: kode,
            target_percent: raw === '' ? null : Number(raw),
        });

        state.open = false;
        await loadDashboard(false);
    } catch (error: any) {
        state.error = error.response?.data?.message ?? 'Gagal menyimpan target.';
    } finally {
        state.saving = false;
    }
}

let refreshInterval: ReturnType<typeof setInterval> | undefined;

onMounted(() => {
    loadDashboard();

    // Auto-refresh hanya saat melihat bulan berjalan.
    refreshInterval = setInterval(() => {
        if (isBulanBerjalan.value) loadDashboard(false);
    }, 30_000);
});

onUnmounted(() => {
    if (refreshInterval) clearInterval(refreshInterval);
});
</script>

<template>
    <div class="min-h-screen bg-[#f5f6f8] p-6">
        <div class="mx-auto max-w-[1600px]">
            <!-- HEADER -->
            <div class="mb-6 flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">Quality Dashboard</h1>
                    <p class="mt-1 text-sm text-gray-500">
                        Rekap reject {{ isBulanBerjalan ? 'bulan berjalan' : periodeLabel }}.
                    </p>
                </div>

                <div class="flex items-center gap-2 text-sm text-gray-600">
                    <span>Periode:</span>
                    <select
                        v-model.number="filterBulan"
                        class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-800"
                        aria-label="Bulan"
                    >
                        <option v-for="bulan in BULAN_OPTIONS" :key="bulan.value" :value="bulan.value">
                            {{ bulan.label }}
                        </option>
                    </select>
                    <select
                        v-model.number="filterTahun"
                        class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-800"
                        aria-label="Tahun"
                    >
                        <option v-for="tahun in TAHUN_OPTIONS" :key="tahun" :value="tahun">{{ tahun }}</option>
                    </select>
                </div>
            </div>

            <!-- LOADING -->
            <div v-if="loading" class="rounded-xl border border-gray-200 bg-white p-10 text-center shadow-sm">
                <p class="text-sm text-gray-500">Memuat data dashboard...</p>
            </div>

            <!-- ERROR -->
            <div v-else-if="errorMessage && !dashboard" class="rounded-xl border border-red-200 bg-red-50 p-6">
                <p class="font-semibold text-red-700">Gagal memuat dashboard</p>
                <p class="mt-1 text-sm text-red-600">{{ errorMessage }}</p>
                <button
                    type="button"
                    class="mt-4 rounded-lg bg-red-600 px-4 py-2 text-sm font-medium text-white hover:bg-red-700"
                    @click="loadDashboard()"
                >
                    Coba Lagi
                </button>
            </div>

            <template v-else-if="dashboard">
                <!-- ========================================= -->
                <!-- BARIS 1: REJECT RATIO GLOBAL + KPI -->
                <!-- ========================================= -->
                <div class="grid grid-cols-1 gap-5 xl:grid-cols-4">
                    <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm xl:col-span-3">
                        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                            <h2 class="text-base font-bold text-gray-900">Reject Ratio Global</h2>

                            <div class="flex flex-wrap gap-4 text-xs">
                                <div class="flex items-center gap-2">
                                    <div class="h-3 w-3 rounded bg-emerald-500"></div>
                                    <span class="text-gray-600">Qty OK</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <div class="h-3 w-3 rounded bg-red-500"></div>
                                    <span class="text-gray-600">Qty Reject</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <div class="h-0.5 w-4 bg-blue-600"></div>
                                    <span class="text-gray-600">Reject Rate (%)</span>
                                </div>
                            </div>
                        </div>

                        <div class="overflow-x-auto">
                            <div class="flex min-w-[900px]">
                                <div class="min-w-0 flex-1">
                                    <div class="relative flex h-80 items-stretch gap-1 border-b border-gray-200 px-1">
                                        <div
                                            v-for="item in dashboard.global_daily"
                                            :key="item.tanggal"
                                            class="flex min-w-0 flex-1 flex-col items-center justify-end"
                                        >
                                            <div
                                                v-if="item.total_ok + item.total_reject > 0"
                                                class="mb-1 text-[10px] font-semibold text-gray-700"
                                            >
                                                {{ formatAngka(item.total_ok + item.total_reject) }}
                                            </div>

                                            <div
                                                class="flex w-full max-w-10 flex-col justify-end"
                                                :style="{ height: `${barHeight(item.total_ok + item.total_reject)}%` }"
                                            >
                                                <div
                                                    v-if="item.total_reject > 0"
                                                    class="w-full rounded-t-sm bg-red-500"
                                                    :style="{
                                                        height: `${(item.total_reject / (item.total_ok + item.total_reject)) * 100}%`,
                                                        minHeight: '3px',
                                                    }"
                                                    :title="`Tgl ${item.label} — Qty Reject: ${formatAngka(item.total_reject)}`"
                                                ></div>
                                                <div
                                                    v-if="item.total_ok > 0"
                                                    class="w-full flex-1 bg-emerald-500"
                                                    :class="{ 'rounded-t-sm': item.total_reject === 0 }"
                                                    :title="`Tgl ${item.label} — Qty OK: ${formatAngka(item.total_ok)}`"
                                                ></div>
                                            </div>
                                        </div>

                                        <!-- Garis Reject Rate -->
                                        <svg
                                            class="pointer-events-none absolute inset-0 h-full w-full overflow-visible"
                                            viewBox="0 0 100 100"
                                            preserveAspectRatio="none"
                                        >
                                            <polyline
                                                v-if="globalRatePointCount > 1"
                                                :points="globalRatePoints"
                                                fill="none"
                                                stroke="#2563eb"
                                                stroke-width="2"
                                                stroke-linejoin="round"
                                                vector-effect="non-scaling-stroke"
                                            />
                                        </svg>

                                        <template v-for="(item, index) in dashboard.global_daily" :key="`rate-${item.tanggal}`">
                                            <div
                                                v-if="item.percent !== null"
                                                class="group absolute z-10 h-2.5 w-2.5 -translate-x-1/2 -translate-y-1/2 rounded-full bg-blue-600 ring-2 ring-white"
                                                :style="{ left: `${globalX(index)}%`, top: `${globalY(item.percent)}%` }"
                                            >
                                                <!-- Label persentase (selalu tampil) -->
                                                <div class="pointer-events-none absolute bottom-3 left-1/2 -translate-x-1/2 whitespace-nowrap rounded bg-white/80 px-1 text-[10px] font-bold text-blue-600">
                                                    {{ formatPersen(item.percent) }}
                                                </div>

                                                <!-- Tooltip saat hover -->
                                                <div class="pointer-events-none absolute left-1/2 top-3 hidden -translate-x-1/2 whitespace-nowrap rounded bg-gray-900 px-2 py-1 text-[10px] text-white group-hover:block">
                                                    Tgl {{ item.label }}: {{ formatPersen(item.percent) }}
                                                    ({{ formatAngka(item.total_reject) }} / {{ formatAngka(item.total_ok) }})
                                                </div>
                                            </div>
                                        </template>
                                    </div>

                                    <!-- Tanggal -->
                                    <div class="flex gap-1 px-1">
                                        <div
                                            v-for="item in dashboard.global_daily"
                                            :key="`d-${item.tanggal}`"
                                            class="mt-1 flex-1 text-center text-[10px] font-semibold text-gray-500"
                                        >
                                            {{ item.label }}
                                        </div>
                                    </div>
                                </div>

                                <!-- Sumbu kanan (%) -->
                                <div class="relative h-80 w-12 shrink-0 text-[10px] text-blue-600">
                                    <div
                                        v-for="tick in globalPercentTicks"
                                        :key="tick.top"
                                        class="absolute left-1 -translate-y-1/2"
                                        :style="{ top: `${tick.top}%` }"
                                    >
                                        {{ tick.label }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- KPI -->
                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-3 xl:grid-cols-1">
                        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                            <div class="text-sm font-semibold uppercase tracking-wide text-gray-500">OK</div>
                            <div class="mt-3 text-4xl font-bold tracking-tight text-emerald-600">
                                {{ formatAngka(dashboard.summary.total_ok) }}
                            </div>
                        </section>

                        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                            <div class="text-sm font-semibold uppercase tracking-wide text-gray-500">NG</div>
                            <div class="mt-3 text-4xl font-bold tracking-tight text-red-600">
                                {{ formatAngka(dashboard.summary.total_reject) }}
                            </div>
                        </section>

                        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                            <div class="text-sm font-semibold uppercase tracking-wide text-gray-500">Reject Rate</div>
                            <div class="mt-3 text-4xl font-bold tracking-tight text-gray-900">
                                {{ formatPersen(dashboard.summary.percent) }}
                            </div>
                        </section>
                    </div>
                </div>

                <!-- ========================================= -->
                <!-- BARIS 2: REJECT RATIO PER PROSES -->
                <!-- ========================================= -->
                <div class="mt-6 grid grid-cols-1 gap-5 xl:grid-cols-2">
                    <section
                        v-for="proses in PROSES_LIST"
                        :key="`ratio-${proses.key}`"
                        class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm"
                    >
                        <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <h2 class="text-base font-bold text-gray-900">Reject Ratio {{ proses.nama }}</h2>
                                <p class="mt-1 text-xs text-gray-500">
                                    Target:
                                    <span class="font-semibold text-gray-800">
                                        {{ formatPersen(dashboard[proses.key].target_percent) }}
                                    </span>
                                </p>
                            </div>

                            <div v-if="isAdmin">
                                <button
                                    v-if="!targetEdit[proses.key].open"
                                    type="button"
                                    class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50"
                                    @click="bukaTarget(proses.key)"
                                >
                                    Atur Target
                                </button>

                                <form
                                    v-else
                                    class="flex items-center gap-2"
                                    @submit.prevent="simpanTarget(proses.key, proses.kode)"
                                >
                                    <input
                                        v-model="targetEdit[proses.key].value"
                                        type="text"
                                        inputmode="decimal"
                                        placeholder="mis. 1,5"
                                        class="w-20 rounded-lg border border-gray-300 px-2 py-1 text-xs"
                                    />
                                    <span class="text-xs text-gray-500">%</span>
                                    <button
                                        type="submit"
                                        class="rounded-lg bg-blue-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-blue-700 disabled:opacity-50"
                                        :disabled="targetEdit[proses.key].saving"
                                    >
                                        Simpan
                                    </button>
                                    <button
                                        type="button"
                                        class="text-xs text-gray-500 hover:text-gray-700"
                                        @click="targetEdit[proses.key].open = false"
                                    >
                                        Batal
                                    </button>
                                </form>

                                <p v-if="targetEdit[proses.key].error" class="mt-1 text-xs text-red-600">
                                    {{ targetEdit[proses.key].error }}
                                </p>
                            </div>
                        </div>

                        <RejectRatioLineChart
                            :daily="dashboard[proses.key].daily"
                            :target="dashboard[proses.key].target_percent"
                            :color="proses.color"
                        />
                    </section>
                </div>

                <!-- ========================================= -->
                <!-- BARIS 3: PARETO PART REJECT -->
                <!-- ========================================= -->
                <div class="mt-6 grid grid-cols-1 gap-5 xl:grid-cols-2">
                    <section
                        v-for="proses in PROSES_LIST"
                        :key="`pareto-part-${proses.key}`"
                        class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm"
                    >
                        <div class="mb-4">
                            <h2 class="text-base font-bold text-gray-900">Pareto Part Reject {{ proses.nama }}</h2>
                            <p class="mt-1 text-xs text-gray-500">Semua part, urut dari reject terbanyak.</p>
                        </div>

                        <ParetoChart
                            :items="paretoPartBars(dashboard[proses.key].pareto_part)"
                            :bar-class="proses.barClass"
                            :empty-text="`Belum ada data reject ${proses.nama} bulan ${periodeLabel}.`"
                        />
                    </section>
                </div>

                <!-- ========================================= -->
                <!-- BARIS 4: PARETO JENIS REJECT (PART TERTINGGI) -->
                <!-- ========================================= -->
                <div class="mt-6 grid grid-cols-1 gap-5 xl:grid-cols-2">
                    <section
                        v-for="proses in PROSES_LIST"
                        :key="`pareto-jenis-${proses.key}`"
                        class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm"
                    >
                        <div class="mb-4">
                            <h2 class="text-base font-bold text-gray-900">Pareto Jenis Reject {{ proses.nama }}</h2>
                            <p class="mt-1 text-xs text-gray-500">
                                <template v-if="dashboard[proses.key].pareto_jenis.kode_part">
                                    Part reject tertinggi:
                                    <span class="font-semibold text-gray-800">
                                        {{ dashboard[proses.key].pareto_jenis.kode_part }}
                                    </span>
                                    <template v-if="dashboard[proses.key].pareto_jenis.part_name">
                                        — {{ dashboard[proses.key].pareto_jenis.part_name }}
                                    </template>
                                </template>
                                <template v-else>Jenis reject dari part dengan reject tertinggi.</template>
                            </p>
                        </div>

                        <ParetoChart
                            :items="paretoJenisBars(dashboard[proses.key].pareto_jenis.items)"
                            bar-class="bg-amber-500"
                            :empty-text="`Belum ada data jenis reject ${proses.nama} bulan ${periodeLabel}.`"
                        />
                    </section>
                </div>
            </template>
        </div>
    </div>
</template>
