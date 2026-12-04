<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import axios from 'axios';

import ParetoChart from '@/components/dashboard/ParetoChart.vue';
import type { ParetoBar } from '@/components/dashboard/ParetoChart.vue';

interface PartRateItem {
    part_name: string | null;
    kode_part: string;
    ok_qty: number;
    reject_qty: number;
    produksi_qty: number;
    percent: number | null;
    cumulative_percent?: number;
}

interface ParetoJenisItem {
    jenis: string;
    reject_qty: number;
    cumulative_percent: number;
    percent: number | null;
}

interface ProsesData {
    total_ok: number;
    total_reject: number;
    total_produksi: number;
    percent: number | null;
    pareto_part: PartRateItem[];
    reject_tanpa_ok: PartRateItem[];
    pareto_jenis: {
        kode_part: string | null;
        part_name: string | null;
        ok_qty: number | null;
        reject_qty: number | null;
        produksi_qty: number | null;
        percent: number | null;
        items: ParetoJenisItem[];
    };
}

interface MonitoringHarianData {
    tanggal: string;
    stamping: ProsesData;
    welding: ProsesData;
}

type ProsesKey = 'stamping' | 'welding';

const PROSES_LIST: { key: ProsesKey; nama: string; barClass: string }[] = [
    { key: 'stamping', nama: 'Stamping', barClass: 'bg-orange-500' },
    { key: 'welding', nama: 'Welding', barClass: 'bg-red-500' },
];

const data = ref<MonitoringHarianData | null>(null);
const loading = ref(true);
const errorMessage = ref('');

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
// FILTER TANGGAL (YYYY-MM-DD, waktu lokal)
// =============================================

function toIsoDate(date: Date): string {
    const y = date.getFullYear();
    const m = String(date.getMonth() + 1).padStart(2, '0');
    const d = String(date.getDate()).padStart(2, '0');

    return `${y}-${m}-${d}`;
}

function parseIsoDate(value: string): Date {
    const [y, m, d] = value.split('-').map(Number);

    return new Date(y, m - 1, d);
}

const todayIso = ref(toIsoDate(new Date()));
const tanggal = ref(todayIso.value);

const isHariIni = computed(() => tanggal.value === todayIso.value);

const tanggalLabel = computed(() =>
    parseIsoDate(tanggal.value).toLocaleDateString('id-ID', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    }),
);

function geserHari(delta: number) {
    const date = parseIsoDate(tanggal.value);

    date.setDate(date.getDate() + delta);

    const next = toIsoDate(date);

    tanggal.value = next > todayIso.value ? todayIso.value : next;
}

function keHariIni() {
    todayIso.value = toIsoDate(new Date());
    tanggal.value = todayIso.value;
}

watch(tanggal, (value) => {
    // Input date bisa dikosongkan user; kembalikan ke hari ini.
    if (!value) {
        tanggal.value = todayIso.value;

        return;
    }

    loadData();
});

async function loadData(showLoading = true) {
    if (showLoading) loading.value = true;
    errorMessage.value = '';

    try {
        const response = await axios.get('/api/monitoring-harian', {
            params: { tanggal: tanggal.value },
        });

        data.value = response.data;
    } catch (error: any) {
        console.error('Gagal mengambil data monitoring harian:', error);

        errorMessage.value = error.response?.data?.message ?? 'Gagal mengambil data monitoring harian.';
    } finally {
        loading.value = false;
    }
}

// =============================================
// PARETO
// =============================================

// Batang = reject rate (NG / (OK + NG) x 100);
// garis = jumlah rate berjalan / total rate.
function paretoPartBars(items: PartRateItem[]): ParetoBar[] {
    return items.map((item) => ({
        label: item.kode_part,
        sublabel: item.part_name,
        reject_qty: item.reject_qty,
        cumulative_percent: item.cumulative_percent ?? 0,
        value: item.percent ?? 0,
        tooltip: `${item.kode_part}: ${formatPersen(item.percent)} (NG ${formatAngka(item.reject_qty)} / Produksi ${formatAngka(item.produksi_qty)})`,
    }));
}

// Batang = NG jenis / produksi part tertinggi x 100; garis = kumulatif rate.
function paretoJenisBars(proses: ProsesData): ParetoBar[] {
    const produksi = proses.pareto_jenis.produksi_qty ?? 0;

    return proses.pareto_jenis.items.map((item) => ({
        label: item.jenis,
        reject_qty: item.reject_qty,
        cumulative_percent: item.cumulative_percent,
        value: item.percent ?? 0,
        tooltip: `${item.jenis}: ${formatPersen(item.percent)} (NG ${formatAngka(item.reject_qty)} / Produksi ${formatAngka(produksi)})`,
    }));
}

let refreshInterval: ReturnType<typeof setInterval> | undefined;

onMounted(() => {
    loadData();

    // Auto-refresh hanya saat melihat hari ini.
    refreshInterval = setInterval(() => {
        if (isHariIni.value) loadData(false);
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
                    <h1 class="text-2xl font-bold text-gray-900">Monitoring Harian</h1>
                    <p class="mt-1 text-sm text-gray-500">
                        Pareto reject {{ isHariIni ? 'hari ini, ' : '' }}{{ tanggalLabel }}.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 text-sm text-gray-600">
                    <span>Tanggal:</span>
                    <button
                        type="button"
                        class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-700 hover:bg-gray-50"
                        aria-label="Hari sebelumnya"
                        @click="geserHari(-1)"
                    >
                        ‹
                    </button>
                    <input
                        v-model="tanggal"
                        type="date"
                        :max="todayIso"
                        class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-800"
                        aria-label="Tanggal"
                    />
                    <button
                        type="button"
                        class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-700 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40"
                        aria-label="Hari berikutnya"
                        :disabled="isHariIni"
                        @click="geserHari(1)"
                    >
                        ›
                    </button>
                    <button
                        type="button"
                        class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40"
                        :disabled="isHariIni"
                        @click="keHariIni"
                    >
                        Hari Ini
                    </button>
                </div>
            </div>

            <!-- LOADING -->
            <div v-if="loading" class="rounded-xl border border-gray-200 bg-white p-10 text-center shadow-sm">
                <p class="text-sm text-gray-500">Memuat data monitoring harian...</p>
            </div>

            <!-- ERROR -->
            <div v-else-if="errorMessage && !data" class="rounded-xl border border-red-200 bg-red-50 p-6">
                <p class="font-semibold text-red-700">Gagal memuat monitoring harian</p>
                <p class="mt-1 text-sm text-red-600">{{ errorMessage }}</p>
                <button
                    type="button"
                    class="mt-4 rounded-lg bg-red-600 px-4 py-2 text-sm font-medium text-white hover:bg-red-700"
                    @click="loadData()"
                >
                    Coba Lagi
                </button>
            </div>

            <template v-else-if="data">
                <!-- ========================================= -->
                <!-- BARIS 1: PARETO PART REJECT -->
                <!-- ========================================= -->
                <div class="grid grid-cols-1 gap-5 xl:grid-cols-2">
                    <section
                        v-for="proses in PROSES_LIST"
                        :key="`pareto-part-${proses.key}`"
                        class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm"
                    >
                        <div class="mb-4">
                            <h2 class="text-base font-bold text-gray-900">Pareto Part Reject {{ proses.nama }}</h2>
                        </div>

                        <ParetoChart
                            :items="paretoPartBars(data[proses.key].pareto_part)"
                            :bar-class="proses.barClass"
                            value-format="percent"
                            :empty-text="`Belum ada data reject ${proses.nama} tanggal ${tanggalLabel}.`"
                        />

                        <p
                            v-if="data[proses.key].reject_tanpa_ok.length"
                            class="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800"
                        >
                            NG tanpa OK di tanggal ini (rate tidak bisa dihitung):
                            <template v-for="(item, i) in data[proses.key].reject_tanpa_ok" :key="item.kode_part">
                                <span class="font-semibold">{{ item.kode_part }}</span>
                                ({{ formatAngka(item.reject_qty) }} pcs){{ i < data[proses.key].reject_tanpa_ok.length - 1 ? ', ' : '' }}
                            </template>
                        </p>
                    </section>
                </div>

                <!-- ========================================= -->
                <!-- BARIS 2: PARETO JENIS REJECT (PART TERTINGGI) -->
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
                                <template v-if="data[proses.key].pareto_jenis.kode_part">
                                    Part reject rate tertinggi:
                                    <span class="font-semibold text-gray-800">
                                        {{ data[proses.key].pareto_jenis.kode_part }}
                                    </span>
                                    <template v-if="data[proses.key].pareto_jenis.part_name">
                                        — {{ data[proses.key].pareto_jenis.part_name }}
                                    </template>
                                </template>
                                <template v-else>Jenis reject dari part dengan reject rate tertinggi.</template>
                            </p>
                        </div>

                        <ParetoChart
                            :items="paretoJenisBars(data[proses.key])"
                            bar-class="bg-amber-500"
                            value-format="percent"
                            :empty-text="`Belum ada data jenis reject ${proses.nama} tanggal ${tanggalLabel}.`"
                        />
                    </section>
                </div>
            </template>
        </div>
    </div>
</template>
