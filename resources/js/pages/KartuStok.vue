
<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Head } from '@inertiajs/vue3';
import axios from 'axios';
import TablePagination from '@/components/TablePagination.vue';
import { useTablePagination } from '@/composables/useTablePagination';

interface Part {
    id: number;
    kode_part: string;
    part_number: string;
    part_name: string;
    project: string;
    customer: string;
    proses: string;
    line: string | null;
}

interface StockBalance {
    before_check: number;
    before_repair: number;
    total: number;
}

interface StockHistory {
    id: number;
    tanggal_transaksi: string;
    tipe_transaksi: string;
    kategori_stok: string;
    lot: string;
    qty_masuk: number;
    qty_keluar: number;
    saldo_before_check: number;
    saldo_before_repair: number;
    keterangan: string | null;
}

interface StockResponse {
    message: string;
    part: Part;
    saldo: StockBalance;
    history: StockHistory[];
}

const kodePart = ref('');
const part = ref<Part | null>(null);
const saldo = ref<StockBalance | null>(null);
const history = ref<StockHistory[]>([]);

const loading = ref(false);
const errorMessage = ref('');
const hasSearched = ref(false);

interface StockSummaryItem {
    id: number;
    part_name: string;
    part_number: string;
    before_check: number;
}

const stockSummary = ref<StockSummaryItem[]>([]);
const summaryLoading = ref(false);
const summaryError = ref('');

const stockSummaryTampil = computed(() =>
    stockSummary.value.filter((item) => item.before_check > 0),
);

const {
    currentPage: summaryPage,
    totalPages: summaryTotalPages,
    paginated: summaryPaginated,
    startData: summaryStartData,
    endData: summaryEndData,
    changePage: changeSummaryPage,
    resetPage: resetSummaryPage,
} = useTablePagination(stockSummaryTampil);

watch(stockSummary, () => resetSummaryPage());

const fetchStockSummary = async () => {
    summaryLoading.value = true;
    summaryError.value = '';

    try {
        const response = await axios.get('/api/stock/summary');
        stockSummary.value = response.data.data ?? [];
    } catch (error: unknown) {
        stockSummary.value = [];
        summaryError.value = 'Gagal mengambil ringkasan stok.';
    } finally {
        summaryLoading.value = false;
    }
};

const tanggalMulai = ref('');
const tanggalAkhir = ref('');

const currentPage = ref(1);
const perPage = 10;

// Pencarian kode part
const searchStock = async () => {
    const kode = kodePart.value.trim();

    if (!kode) {
        errorMessage.value = 'Masukkan kode part terlebih dahulu.';
        return;
    }

    loading.value = true;
    errorMessage.value = '';
    hasSearched.value = true;

    try {
        const response = await axios.get<StockResponse>('/api/stock', {
            params: {
                kode_part: kode,
            },
        });

        part.value = response.data.part;
        saldo.value = response.data.saldo;
        history.value = response.data.history ?? [];

        tanggalMulai.value = '';
        tanggalAkhir.value = '';
        currentPage.value = 1;
    } catch (error: unknown) {
        part.value = null;
        saldo.value = null;
        history.value = [];

        if (axios.isAxiosError(error)) {
            errorMessage.value =
                error.response?.data?.message ??
                'Gagal mengambil data kartu stok.';
        } else {
            errorMessage.value = 'Terjadi kesalahan saat mengambil data.';
        }
    } finally {
        loading.value = false;
    }
};

// Format tanggal ke zona waktu Jakarta
const getJakartaDate = (value: string): string => {
    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return value.substring(0, 10);
    }

    const parts = new Intl.DateTimeFormat('en-CA', {
        timeZone: 'Asia/Jakarta',
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
    }).formatToParts(date);

    const year = parts.find((item) => item.type === 'year')?.value;
    const month = parts.find((item) => item.type === 'month')?.value;
    const day = parts.find((item) => item.type === 'day')?.value;

    return `${year}-${month}-${day}`;
};

const formatDateTime = (value: string): string => {
    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return value;
    }

    return new Intl.DateTimeFormat('id-ID', {
        timeZone: 'Asia/Jakarta',
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    }).format(date);
};

// Format angka
const formatNumber = (value: number | null | undefined): string => {
    return Number(value ?? 0).toLocaleString('id-ID');
};

// Filter transaksi berdasarkan tanggal
const filteredHistory = computed(() => {
    return history.value.filter((item) => {
        const tanggal = getJakartaDate(item.tanggal_transaksi);

        if (tanggalMulai.value && tanggal < tanggalMulai.value) {
            return false;
        }

        if (tanggalAkhir.value && tanggal > tanggalAkhir.value) {
            return false;
        }

        return true;
    });
});

// Pagination
const totalPages = computed(() => {
    return Math.max(1, Math.ceil(filteredHistory.value.length / perPage));
});

const paginatedHistory = computed(() => {
    const start = (currentPage.value - 1) * perPage;

    return filteredHistory.value.slice(start, start + perPage);
});

const startRecord = computed(() => {
    if (filteredHistory.value.length === 0) return 0;

    return (currentPage.value - 1) * perPage + 1;
});

const endRecord = computed(() => {
    return Math.min(
        currentPage.value * perPage,
        filteredHistory.value.length,
    );
});

watch([tanggalMulai, tanggalAkhir], () => {
    currentPage.value = 1;
});

// Reset filter
const resetFilter = () => {
    tanggalMulai.value = '';
    tanggalAkhir.value = '';
    currentPage.value = 1;
};

// Refresh data
const refreshStock = () => {
    if (part.value) {
        searchStock();
    }
};

// Pagination navigation
const previousPage = () => {
    if (currentPage.value > 1) {
        currentPage.value--;
    }
};

const nextPage = () => {
    if (currentPage.value < totalPages.value) {
        currentPage.value++;
    }
};

// Label transaksi
const transactionLabels: Record<string, string> = {
    bpbwip_in: 'BPBWIP',
    qc_out: 'QC',
    qc_ngr_in: 'QC - NGR',
    after_repair_out: 'BPBAR - Keluar',
    after_repair_in: 'BPBAR - Masuk',
};

const getTransactionLabel = (type: string): string => {
    return transactionLabels[type] ?? type;
};

// Warna kategori
const getCategoryClass = (category: string): string => {
    if (category === 'Before Check') {
        return 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200';
    }

    if (category === 'Before Repair') {
        return 'bg-blue-50 text-blue-700 ring-1 ring-blue-200';
    }

    return 'bg-slate-100 text-slate-700 ring-1 ring-slate-200';
};

fetchStockSummary();
</script>

<template>
    <Head title="Kartu Stok" />

    <div class="min-h-screen bg-slate-50 p-4 text-slate-800 md:p-6 lg:p-8">
        <div class="mx-auto flex w-full max-w-[1600px] flex-col gap-6">

            <!-- Header -->
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                        Kartu Stok
                    </h1>

                    <p class="mt-1 text-sm text-slate-500">
                        MONITORING PERGERAKAN STOK PART QUALITY.
                    </p>
                </div>

                <button
                    v-if="part"
                    type="button"
                    @click="refreshStock"
                    :disabled="loading"
                    class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 hover:border-slate-400 disabled:cursor-not-allowed disabled:opacity-50"
                >
                    <span :class="{ 'animate-spin': loading }">↻</span>
                    Refresh
                </button>
            </div>

            <!-- Search -->
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm md:p-5">
                <form
                    @submit.prevent="searchStock"
                    class="flex flex-col gap-3 sm:flex-row sm:items-end"
                >
                    <div class="flex-1">
                        <label
                            for="kode_part"
                            class="mb-2 block text-sm font-semibold text-slate-700"
                        >
                            Kode Part
                        </label>

                        <input
                            id="kode_part"
                            v-model="kodePart"
                            autocomplete="off"
                            type="text"
                            placeholder="Masukkan kode part..."
                            class="w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                        />
                    </div>

                    <button
                        type="submit"
                        :disabled="loading"
                        class="inline-flex h-10.5 items-center justify-center gap-2 rounded-lg bg-blue-600 px-6 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        <span v-if="loading">Mencari...</span>
                        <span v-else>Cari Stok</span>
                    </button>
                </form>

                <div
                    v-if="errorMessage"
                    class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"
                >
                    {{ errorMessage }}
                </div>
            </div>

            <!-- Empty State: Ringkasan Stok -->
            <div
                v-if="!part && !loading && !errorMessage"
                class="overflow-hidden rounded-xl border border-slate-200 bg-white"
            >

                <div v-if="summaryLoading" class="p-8 text-center">
                    <p class="text-sm text-slate-500">
                        Mengambil ringkasan stok...
                    </p>
                </div>

                <div v-else-if="summaryError" class="p-8 text-center">
                    <p class="text-sm text-red-500">
                        {{ summaryError }}
                    </p>
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50">
                            <tr class="border-b border-slate-200">
                                <th
                                    class="px-6 py-3 text-left font-semibold text-slate-600"
                                >
                                    Part Name
                                </th>
                                <th
                                    class="px-6 py-3 text-left font-semibold text-slate-600"
                                >
                                    Nomor Part
                                </th>
                                <th
                                    class="px-6 py-3 text-right font-semibold text-slate-600"
                                >
                                    Qty Before Check
                                </th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr
                               v-for="item in summaryPaginated"
                                :key="item.id"
                                class="border-b border-slate-100 hover:bg-slate-50"
                            >
                                <td class="px-6 py-3 text-slate-700">
                                    {{ item.part_name }}
                                </td>
                                <td class="px-6 py-3 text-slate-700">
                                    {{ item.part_number }}
                                </td>
                                <td class="px-6 py-3 text-right font-medium text-slate-800">
                                    {{ item.before_check }}
                                </td>
                            </tr>

                            <tr v-if="stockSummaryTampil.length === 0">
                                <td
                                    colspan="3"
                                    class="px-6 py-8 text-center text-slate-500"
                                >
                                    Belum ada data stok.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div
                    v-if="!summaryLoading && !summaryError"
                    class="px-6 pb-4"
                >
                    <TablePagination
                        :page="summaryPage"
                        :total-pages="summaryTotalPages"
                        :start-data="summaryStartData"
                        :end-data="summaryEndData"
                        :total="stockSummaryTampil.length"
                        @update:page="changeSummaryPage"
                    />
                </div>
            </div>

            <!-- Loading State -->
            <div
                v-if="loading && !part"
                class="flex min-h-[200px] items-center justify-center rounded-xl border border-slate-200 bg-white"
            >
                <p class="text-sm font-medium text-slate-500">
                    Mengambil data stok...
                </p>
            </div>

            <!-- Stock Content -->
            <template v-if="part && saldo">

                <!-- Part Information -->
                <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm md:p-5">
                    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="text-base font-bold text-slate-900">
                                Informasi Part
                            </h2>
                        </div>

                        <span class="rounded-full bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-700 ring-1 ring-blue-200">
                            {{ part.proses }}
                        </span>
                    </div>

                    <div class="grid grid-cols-1 gap-x-8 gap-y-5 sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <p class="text-xs font-medium text-slate-500">
                                Kode Part
                            </p>
                            <p class="mt-1.5 break-words text-sm font-semibold text-slate-900">
                                {{ part.kode_part }}
                            </p>
                        </div>

                        <div>
                            <p class="text-xs font-medium text-slate-500">
                                Part Number
                            </p>
                            <p class="mt-1.5 break-words text-sm font-semibold text-slate-900">
                                {{ part.part_number }}
                            </p>
                        </div>

                        <div>
                            <p class="text-xs font-medium text-slate-500">
                                Part Name
                            </p>
                            <p class="mt-1.5 break-words text-sm font-semibold text-slate-900">
                                {{ part.part_name }}
                            </p>
                        </div>

                        <div>
                            <p class="text-xs font-medium text-slate-500">
                                Line
                            </p>
                            <p class="mt-1.5 text-sm font-semibold text-slate-900">
                                {{ part.line || '-' }}
                            </p>
                        </div>

                        <div>
                            <p class="text-xs font-medium text-slate-500">
                                Project
                            </p>
                            <p class="mt-1.5 text-sm font-medium text-slate-800">
                                {{ part.project || '-' }}
                            </p>
                        </div>

                        <div>
                            <p class="text-xs font-medium text-slate-500">
                                Customer
                            </p>
                            <p class="mt-1.5 break-words text-sm font-medium text-slate-800">
                                {{ part.customer || '-' }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Stock Summary -->
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">

                    <!-- Before Check -->
                    <div class="overflow-hidden rounded-xl border border-emerald-200 bg-white shadow-sm">
                        <div class="border-b border-emerald-100 bg-emerald-50 px-5 py-3">
                            <div class="flex items-center gap-2">
                                <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                                <p class="text-sm font-bold tracking-wide text-emerald-800">
                                    BEFORE CHECK
                                </p>
                            </div>
                        </div>

                        <div class="p-5">
                            <p class="text-3xl font-bold tabular-nums text-emerald-700">
                                {{ formatNumber(saldo.before_check) }}
                            </p>
                        </div>
                    </div>

                    <!-- Before Repair -->
                    <div class="overflow-hidden rounded-xl border border-blue-200 bg-white shadow-sm">
                        <div class="border-b border-blue-100 bg-blue-50 px-5 py-3">
                            <div class="flex items-center gap-2">
                                <span class="h-2 w-2 rounded-full bg-blue-500"></span>
                                <p class="text-sm font-bold tracking-wide text-blue-800">
                                    BEFORE REPAIR
                                </p>
                            </div>
                        </div>

                        <div class="p-5">
                            <p class="text-3xl font-bold tabular-nums text-blue-700">
                                {{ formatNumber(saldo.before_repair) }}
                            </p>
                        </div>
                    </div>

                    <!-- Total -->
                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                        <div class="border-b border-slate-200 bg-slate-50 px-5 py-3">
                            <div class="flex items-center gap-2">
                                <span class="h-2 w-2 rounded-full bg-slate-500"></span>
                                <p class="text-sm font-bold tracking-wide text-slate-700">
                                    TOTAL STOK
                                </p>
                            </div>
                        </div>

                        <div class="p-5">
                            <p class="text-3xl font-bold tabular-nums text-slate-900">
                                {{ formatNumber(saldo.total) }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Transaction History -->
                <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

                    <!-- History Header -->
                    <div class="flex flex-col gap-3 border-b border-slate-200 p-4 md:flex-row md:items-center md:justify-between md:p-5">
                        <div>
                            <h2 class="text-base font-bold text-slate-900">
                                Riwayat Transaksi Stok
                            </h2>

                            <p class="mt-1 text-xs text-slate-500">
                                Kronologi seluruh pergerakan stok berdasarkan part.
                            </p>
                        </div>

                        <span class="w-fit rounded-full bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700">
                            {{ filteredHistory.length }} transaksi
                        </span>
                    </div>

                    <!-- Date Filters -->
                    <div class="grid grid-cols-1 gap-4 border-b border-slate-200 bg-slate-50 p-4 md:grid-cols-[1fr_1fr_auto] md:items-end">
                        <div>
                            <label
                                for="tanggal_mulai"
                                class="mb-2 block text-xs font-semibold text-slate-700"
                            >
                                Tanggal Mulai
                            </label>

                            <input
                                id="tanggal_mulai"
                                v-model="tanggalMulai"
                                type="date"
                                :max="tanggalAkhir || undefined"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-800 outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                            />
                        </div>

                        <div>
                            <label
                                for="tanggal_akhir"
                                class="mb-2 block text-xs font-semibold text-slate-700"
                            >
                                Tanggal Akhir
                            </label>

                            <input
                                id="tanggal_akhir"
                                v-model="tanggalAkhir"
                                type="date"
                                :min="tanggalMulai || undefined"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-800 outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                            />
                        </div>

                        <button
                            type="button"
                            @click="resetFilter"
                            class="h-10 rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 transition hover:bg-slate-100"
                        >
                            Reset Filter
                        </button>
                    </div>

                    <!-- Table -->
                    <div class="overflow-x-auto">                
                        <table class="w-full min-w-[1250px] text-sm">
                            <thead class="bg-slate-100 text-xs font-semibold uppercase tracking-wide text-slate-600">
                                <tr>
                                    <th rowspan="2" class="px-4 py-3 text-left align-middle">
                                        Tanggal
                                    </th>
                                    <th rowspan="2" class="px-4 py-3 text-left align-middle">
                                        Transaksi
                                    </th>
                                    <th rowspan="2" class="px-4 py-3 text-left align-middle">
                                        Lot
                                    </th>
                                    <th colspan="2" class="border-l border-slate-200 px-4 py-3 text-center text-emerald-700">
                                        Before Check
                                    </th>
                                    <th colspan="2" class="border-l border-slate-200 px-4 py-3 text-center text-blue-700">
                                        Before Repair
                                    </th>
                                    <th rowspan="2" class="border-l border-slate-200 bg-indigo-50 px-4 py-3 text-right align-middle text-indigo-800">
                                        Total Stock
                                    </th>
                                    <th rowspan="2" class="px-4 py-3 text-left align-middle">
                                        Keterangan
                                    </th>
                                </tr>
                                <tr>
                                    <th class="border-l border-slate-200 px-4 py-3 text-right">
                                        Masuk
                                    </th>
                                    <th class="px-4 py-3 text-right">
                                        Keluar
                                    </th>
                                    <th class="border-l border-slate-200 px-4 py-3 text-right">
                                        Masuk
                                    </th>
                                    <th class="px-4 py-3 text-right">
                                        Keluar
                                    </th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-slate-100 bg-white">
                                <tr
                                    v-for="item in paginatedHistory"
                                    :key="item.id"
                                    class="transition-colors hover:bg-slate-50"
                                >
                                    <td class="whitespace-nowrap px-4 py-3.5 text-slate-700">
                                        {{ formatDateTime(item.tanggal_transaksi) }}
                                    </td>

                                    <td class="px-4 py-3.5 font-semibold text-slate-800">
                                        {{ getTransactionLabel(item.tipe_transaksi) }}
                                    </td>

                                    <td class="px-4 py-3.5 font-medium text-slate-700">
                                        {{ item.lot || '-' }}
                                    </td>

                                    <!-- Before Check Masuk -->
                                    <td class="border-l border-slate-100 px-4 py-3.5 text-right font-semibold tabular-nums text-emerald-600">
                                        {{
                                            item.kategori_stok === 'Before Check' && item.qty_masuk > 0
                                                ? formatNumber(item.qty_masuk)
                                                : '-'
                                        }}
                                    </td>

                                    <!-- Before Check Keluar -->
                                    <td class="px-4 py-3.5 text-right font-semibold tabular-nums text-red-600">
                                        {{
                                            item.kategori_stok === 'Before Check' && item.qty_keluar > 0
                                                ? formatNumber(item.qty_keluar)
                                                : '-'
                                        }}
                                    </td>

                                    <!-- Before Repair Masuk -->
                                    <td class="border-l border-slate-100 px-4 py-3.5 text-right font-semibold tabular-nums text-emerald-600">
                                        {{
                                            item.kategori_stok === 'Before Repair' && item.qty_masuk > 0
                                                ? formatNumber(item.qty_masuk)
                                                : '-'
                                        }}
                                    </td>

                                    <!-- Before Repair Keluar -->
                                    <td class="px-4 py-3.5 text-right font-semibold tabular-nums text-red-600">
                                        {{
                                            item.kategori_stok === 'Before Repair' && item.qty_keluar > 0
                                                ? formatNumber(item.qty_keluar)
                                                : '-'
                                        }}
                                    </td>

                                    <!-- Total Stock -->
                                    <td class="border-l border-slate-100 bg-indigo-50/50 px-4 py-3.5 text-right font-bold tabular-nums text-indigo-800">
                                        {{
                                            formatNumber(
                                                Number(item.saldo_before_check || 0) +
                                                Number(item.saldo_before_repair || 0)
                                            )
                                        }}
                                    </td>

                                    <!-- Keterangan -->
                                    <td class="max-w-[280px] px-4 py-3.5 text-slate-600">
                                        <span class="line-clamp-2">
                                            {{ item.keterangan || '-' }}
                                        </span>
                                    </td>
                                </tr>

                                <tr v-if="paginatedHistory.length === 0">
                                    <td
                                        colspan="9"
                                        class="px-4 py-12 text-center text-sm text-slate-500"
                                    >
                                        Tidak ada transaksi pada periode yang dipilih.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <div class="flex flex-col gap-3 border-t border-slate-200 bg-white p-4 sm:flex-row sm:items-center sm:justify-between">
                        <p class="text-xs text-slate-500">
                            Menampilkan
                            <span class="font-semibold text-slate-700">{{ startRecord }}–{{ endRecord }}</span>
                            dari
                            <span class="font-semibold text-slate-700">{{ filteredHistory.length }}</span>
                            transaksi
                        </p>

                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                @click="previousPage"
                                :disabled="currentPage <= 1"
                                class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40"
                            >
                                Sebelumnya
                            </button>

                            <span class="whitespace-nowrap text-xs font-semibold text-slate-700">
                                Halaman {{ currentPage }} / {{ totalPages }}
                            </span>

                            <button
                                type="button"
                                @click="nextPage"
                                :disabled="currentPage >= totalPages"
                                class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40"
                            >
                                Berikutnya
                            </button>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </div>
</template>
