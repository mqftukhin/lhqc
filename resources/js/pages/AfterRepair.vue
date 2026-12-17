
<script setup lang="ts">
import { computed, ref } from 'vue';
import axios from 'axios';

interface MasterPart {
    id: number;
    kode_part: string;
    part_number: string;
    part_name: string;
}

interface AfterRepairRecord {
    id: number;
    tanggal_repair: string;
    shift?: string;
    kode_part: string;
    part_name: string;
    part_number?: string;
    nama_operator: string;
    qty_ok: number;
    keterangan?: string | null;
}

const getToday = () => {
    const now = new Date();
    const year = now.getFullYear();
    const month = String(now.getMonth() + 1).padStart(2, '0');
    const day = String(now.getDate()).padStart(2, '0');

    return `${year}-${month}-${day}`;
};

/*
|--------------------------------------------------------------------------
| FORM BPBAR
|--------------------------------------------------------------------------
*/

const kodePart = ref('');
const part = ref<MasterPart | null>(null);

const namaOperator = ref('');
const qtyOk = ref<number | null>(null);
const keterangan = ref('');
const tanggalRepair = ref(getToday());

const loadingPart = ref(false);
const saving = ref(false);

const errorMessage = ref('');
const successMessage = ref('');

const partFound = computed(() => part.value !== null);

/*
|--------------------------------------------------------------------------
| CARI MASTER PART
|--------------------------------------------------------------------------
*/

async function cariPart() {
    const kode = kodePart.value.trim();

    errorMessage.value = '';
    successMessage.value = '';
    part.value = null;

    if (!kode) {
        errorMessage.value = 'Kode part wajib diisi.';
        return;
    }

    loadingPart.value = true;

    try {
        const response = await axios.get(
            `/api/master-part/${encodeURIComponent(kode)}`
        );

        part.value = response.data.data ?? response.data;
    } catch (error: unknown) {
        if (axios.isAxiosError(error)) {
            errorMessage.value =
                error.response?.data?.message ??
                'Kode part tidak ditemukan atau gagal mengambil data.';
        } else {
            errorMessage.value = 'Terjadi kesalahan saat mencari part.';
        }
    } finally {
        loadingPart.value = false;
    }
}

/*
|--------------------------------------------------------------------------
| VALIDASI QTY
|--------------------------------------------------------------------------
*/

function validateQty(value: number | null): boolean {
    return value !== null
        && Number.isInteger(Number(value))
        && Number(value) >= 0;
}

/*
|--------------------------------------------------------------------------
| SIMPAN BPBAR
|--------------------------------------------------------------------------
*/
async function simpanData() {
    errorMessage.value = '';
    successMessage.value = '';

    if (!partFound.value) {
        errorMessage.value = 'Cari dan pilih kode part yang valid.';
        return;
    }

    if (!namaOperator.value.trim()) {
        errorMessage.value = 'PIC Repair wajib diisi.';
        return;
    }

    if (!validateQty(qtyOk.value) || Number(qtyOk.value) < 1) {
        errorMessage.value = 'Qty OK harus bilangan bulat minimal 1.';
        return;
    }

    if (!tanggalRepair.value) {
        errorMessage.value = 'Tanggal Repair wajib diisi.';
        return;
    }

    saving.value = true;

    try {
        const response = await axios.post('/api/after-repairs', {
            kode_part: part.value!.kode_part,
            nama_operator: namaOperator.value.trim(),
            qty_after_repair: Number(qtyOk.value),
            tanggal_repair: tanggalRepair.value,
            keterangan: keterangan.value.trim() || null,
        });

        successMessage.value =
            response.data.message ??
            'Data BPBAR berhasil disimpan.';

        resetForm(false);

        if (kodePartFilter.value.trim()) {
            await cariRiwayat();
        }
    } catch (error: unknown) {
        if (axios.isAxiosError(error)) {
            if (error.response?.status === 422) {
                const errors = error.response.data.errors;
                const firstError = errors
                    ? Object.values(errors)[0]
                    : null;

                errorMessage.value = Array.isArray(firstError)
                    ? String(firstError[0])
                    : error.response.data.message ??
                      'Data yang dikirim tidak valid.';
            } else {
                errorMessage.value =
                    error.response?.data?.message ??
                    'Data BPBAR gagal disimpan.';
            }
        } else {
            errorMessage.value =
                'Terjadi kesalahan saat menyimpan data.';
        }
    } finally {
        saving.value = false;
    }
}

/*
|--------------------------------------------------------------------------
| RESET FORM INPUT
|--------------------------------------------------------------------------
*/

function resetForm(clearMessages = true) {
    kodePart.value = '';
    part.value = null;

    namaOperator.value = '';
    qtyOk.value = null;
    keterangan.value = '';
    tanggalRepair.value = getToday();

    if (clearMessages) {
        errorMessage.value = '';
        successMessage.value = '';
    }
}

/*
|--------------------------------------------------------------------------
| FILTER RIWAYAT AFTER REPAIR
|--------------------------------------------------------------------------
*/

const records = ref<AfterRepairRecord[]>([]);

const kodePartFilter = ref('');
const tanggalMulai = ref('');
const tanggalAkhir = ref('');

const loadingRiwayat = ref(false);
const sudahCariRiwayat = ref(false);
const errorRiwayat = ref('');

const currentPage = ref(1);
const perPage = 10;

async function cariRiwayat() {
    errorRiwayat.value = '';

    const kode = kodePartFilter.value.trim();

    // Kode part wajib diisi agar tidak mengambil semua data.
    if (!kode) {
        records.value = [];
        sudahCariRiwayat.value = false;
        errorRiwayat.value = 'Masukkan Kode Part untuk mencari riwayat.';
        return;
    }

    if (
        tanggalMulai.value &&
        tanggalAkhir.value &&
        tanggalMulai.value > tanggalAkhir.value
    ) {
        records.value = [];
        sudahCariRiwayat.value = true;
        errorRiwayat.value =
            'Tanggal Mulai tidak boleh melebihi Tanggal Akhir.';
        return;
    }

    loadingRiwayat.value = true;
    sudahCariRiwayat.value = true;
    currentPage.value = 1;

    try {
        const params: Record<string, string> = {
            search: kode,
        };

        if (tanggalMulai.value) {
            params.tanggal_mulai = tanggalMulai.value;
        }

        if (tanggalAkhir.value) {
            params.tanggal_akhir = tanggalAkhir.value;
        }

        const response = await axios.get('/api/reports/after-repair', {
            params,
        });

        records.value = response.data.data ?? [];
    } catch (error: unknown) {
        records.value = [];

        if (axios.isAxiosError(error)) {
            errorRiwayat.value =
                error.response?.data?.message ??
                'Gagal mengambil riwayat After Repair.';
        } else {
            errorRiwayat.value =
                'Terjadi kesalahan saat mengambil riwayat.';
        }
    } finally {
        loadingRiwayat.value = false;
    }
}

/*
|--------------------------------------------------------------------------
| RESET FILTER RIWAYAT
|--------------------------------------------------------------------------
*/

function resetFilterRiwayat() {
    kodePartFilter.value = '';
    tanggalMulai.value = '';
    tanggalAkhir.value = '';

    records.value = [];
    sudahCariRiwayat.value = false;
    errorRiwayat.value = '';
    currentPage.value = 1;
}

/*
|--------------------------------------------------------------------------
| FORMAT TANGGAL
|--------------------------------------------------------------------------
*/

function formatTanggal(tanggal: string): string {
    if (!tanggal) return '-';

    const [tahun, bulan, hari] = tanggal.substring(0, 10).split('-');

    return `${hari}/${bulan}/${tahun}`;
}

/*
|--------------------------------------------------------------------------
| TOTAL DATA DAN PAGINATION
|--------------------------------------------------------------------------
*/

const totalQtyOk = computed(() => {
    return records.value.reduce(
        (total, record) =>
            total + Number(record.qty_ok || 0),
        0,
    );
});


const totalPages = computed(() => {
    return Math.max(1, Math.ceil(records.value.length / perPage));
});

const paginatedRecords = computed(() => {
    const start = (currentPage.value - 1) * perPage;

    return records.value.slice(start, start + perPage);
});

const startRecord = computed(() => {
    if (records.value.length === 0) return 0;

    return (currentPage.value - 1) * perPage + 1;
});

const endRecord = computed(() => {
    return Math.min(
        currentPage.value * perPage,
        records.value.length,
    );
});

</script>

<template>
    <div class="min-h-screen bg-slate-50 p-4 text-slate-800 md:p-6">
        <div class="mx-auto max-w-7xl">

            <!-- HEADER -->
            <div class="mb-6">
                <h1 class="text-2xl font-bold text-slate-900">
                    BPBAR
                </h1>

                <p class="mt-1 text-sm text-slate-500">
                    BUKTI PENYERAHAN BARANG AFTER REPAIR
                </p>
            </div>

            <!-- SUCCESS MESSAGE -->
            <div
                v-if="successMessage"
                class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-700"
            >
                {{ successMessage }}
            </div>

            <!-- ERROR MESSAGE -->
            <div
                v-if="errorMessage"
                class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700"
            >
                {{ errorMessage }}
            </div>

            <!-- FORM INPUT BPBAR -->
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm md:p-6">

                <h2 class="mb-5 border-b border-slate-200 pb-3 text-lg font-semibold text-slate-800">
                    Hasil Repair
                </h2>

                <div class="grid grid-cols-1 gap-5 md:grid-cols-2">

                    <!-- KODE PART -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">
                            Kode Part
                        </label>

                        <div class="flex gap-2">
                            <input
                                v-model="kodePart"
                                type="text"
                                placeholder="Masukkan kode part"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                                @keyup.enter="cariPart"
                                @input="part = null"
                            />

                            <button
                                type="button"
                                :disabled="loadingPart"
                                class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 disabled:opacity-50"
                                @click="cariPart"
                            >
                                {{ loadingPart ? '...' : 'Cari' }}
                            </button>
                        </div>

                        <p
                            v-if="partFound"
                            class="mt-1 text-xs text-green-600"
                        >
                            Kode part ditemukan.
                        </p>
                    </div>

                    <!-- NAMA PART -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">
                            Nama Part
                        </label>

                        <input
                            :value="part?.part_name ?? ''"
                            readonly
                            class="w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-sm text-slate-700"
                        />
                    </div>

                    <!-- NOMOR PART -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">
                            Nomor Part
                        </label>

                        <input
                            :value="part?.part_number ?? ''"
                            readonly
                            class="w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-sm text-slate-700"
                        />
                    </div>

                    <!-- TANGGAL REPAIR -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">
                            Tanggal Repair
                        </label>

                        <input
                            v-model="tanggalRepair"
                            type="date"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                        />
                    </div>

                    <!-- QTY OK -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">
                            Qty OK
                        </label>

                        <input
                            v-model.number="qtyOk"
                            type="number"
                            min="0"
                            step="1"
                            placeholder="Qty OK"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                        />
                    </div>

                    <!-- PIC REPAIR -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">
                            PIC Repair
                        </label>

                        <input
                            v-model="namaOperator"
                            type="text"
                            maxlength="150"
                            placeholder="Nama PIC Repair"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                        />
                    </div>

                    <!-- KETERANGAN -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">
                            Keterangan
                        </label>

                        <textarea
                            v-model="keterangan"
                            rows="1"
                            maxlength="1000"
                            placeholder="Keterangan hasil repair..."
                            class="w-full resize-y rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                        ></textarea>
                    </div>
                </div>

                <!-- BUTTON FORM -->
                <div class="mt-8 flex flex-col-reverse justify-end gap-3 border-t border-slate-200 pt-5 sm:flex-row">
                    <button
                        type="button"
                        :disabled="saving"
                        class="rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50 disabled:opacity-50"
                        @click="resetForm()"
                    >
                         <RotateCcw class="h-4 w-4" />
                        Reset
                    </button>

                    <button
                        type="button"
                        :disabled="saving || loadingPart || !partFound || !validateQty(qtyOk) || Number(qtyOk) < 1"
                        class="rounded-lg bg-green-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-green-700 disabled:cursor-not-allowed disabled:opacity-50"
                        @click="simpanData"
                    >
                        {{ saving ? 'Menyimpan...' : 'Submit' }}
                    </button>
                </div>
            </div>

            <!-- RIWAYAT DATA AFTER REPAIR -->
            <div class="mt-6 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

                <!-- HEADER -->
                <div class="border-b border-slate-200 p-5">
                    <h2 class="text-lg font-bold text-slate-800">
                        Riwayat Data After Repair
                    </h2>
                </div>

                <!-- FILTER -->
                <div class="grid grid-cols-1 gap-4 border-b border-slate-200 bg-slate-50 p-4 md:grid-cols-[1.2fr_1fr_1fr_auto] md:items-end">

                    <!-- KODE PART FILTER -->
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-slate-700">
                            Kode Part
                        </label>

                        <input
                            v-model="kodePartFilter"
                            type="text"
                            placeholder="Masukkan kode part"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-800 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                            @keyup.enter="cariRiwayat"
                        />
                    </div>

                    <!-- TANGGAL MULAI -->
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-slate-700">
                            Tanggal Mulai
                        </label>

                        <input
                            v-model="tanggalMulai"
                            type="date"
                            :max="tanggalAkhir || undefined"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-800 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                        />
                    </div>

                    <!-- TANGGAL AKHIR -->
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-slate-700">
                            Tanggal Akhir
                        </label>

                        <input
                            v-model="tanggalAkhir"
                            type="date"
                            :min="tanggalMulai || undefined"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-800 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                        />
                    </div>

                    <!-- BUTTON FILTER -->
                    <div class="flex gap-2">
                        <button
                            type="button"
                            :disabled="loadingRiwayat"
                            class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100 disabled:opacity-50"
                            @click="resetFilterRiwayat"
                        >
                            Reset
                        </button>

                        <button
                            type="button"
                            :disabled="loadingRiwayat"
                            class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-blue-700 disabled:opacity-50"
                            @click="cariRiwayat"
                        >
                            {{ loadingRiwayat ? 'Memuat...' : 'Cari' }}
                        </button>
                    </div>
                </div>

                <!-- ERROR RIWAYAT -->
                <div
                    v-if="errorRiwayat"
                    class="m-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"
                >
                    {{ errorRiwayat }}
                </div>

                <!-- INFO JUMLAH DATA -->
                <div
                    v-if="sudahCariRiwayat && !loadingRiwayat && !errorRiwayat"
                    class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-3"
                >
                    <p class="text-sm text-slate-500">
                        Ditemukan
                        <span class="font-semibold text-slate-800">
                            {{ records.length }}
                        </span>
                        data After Repair
                    </p>

                    <div class="flex gap-4 text-sm">
                        <span class="text-emerald-700">
                            Qty OK:
                            <strong>{{ totalQtyOk.toLocaleString('id-ID') }}</strong>
                        </span>
                    </div>
                </div>

                <!-- TABEL -->
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[1050px] text-left text-sm">

                        <thead class="bg-slate-100 text-xs font-semibold uppercase tracking-wide text-slate-600">
                            <tr>
                                <th class="px-4 py-3.5">No.</th>
                                <th class="px-4 py-3.5">Tanggal Repair</th>
                                <th class="px-4 py-3.5">Kode Part</th>
                                <th class="px-4 py-3.5">Nama Part</th>
                                <th class="px-4 py-3.5 text-right">Qty OK</th>
                                <th class="px-4 py-3.5">PIC Repair</th>
                                <th class="px-4 py-3.5">Keterangan</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100">

                            <!-- LOADING -->
                            <tr v-if="loadingRiwayat">
                                <td
                                    colspan="7"
                                    class="px-4 py-12 text-center text-slate-500"
                                >
                                    Memuat data After Repair...
                                </td>
                            </tr>

                            <!-- BELUM CARI -->
                            <tr v-else-if="!sudahCariRiwayat">
                                <td
                                    colspan="7"
                                    class="px-4 py-12 text-center"
                                >
                                    <div class="flex flex-col items-center">
                                        <p class="mt-3 text-sm font-semibold text-slate-700">
                                            Tidak ada data After Repair.
                                        </p>
                                    </div>
                                </td>
                            </tr>

                            <!-- DATA KOSONG -->
                            <tr v-else-if="records.length === 0">
                                <td
                                    colspan="7"
                                    class="px-4 py-12 text-center text-sm text-slate-500"
                                >
                                    Tidak ada data After Repair untuk filter tersebut.
                                </td>
                            </tr>

                            <!-- DATA -->
                            <tr
                                v-for="(record, index) in paginatedRecords"
                                v-else
                                :key="record.id"
                                class="transition-colors hover:bg-slate-50"
                            >
                                <td class="px-4 py-3.5 text-slate-500">
                                    {{ startRecord + index }}
                                </td>

                                <td class="whitespace-nowrap px-4 py-3.5 text-slate-700">
                                    {{ formatTanggal(record.tanggal_repair) }}
                                </td>

                                <td class="whitespace-nowrap px-4 py-3.5 font-semibold text-slate-800">
                                    {{ record.kode_part }}
                                </td>

                                <td class="px-4 py-3.5 text-slate-700">
                                    {{ record.part_name }}
                                </td>

                                <td class="px-4 py-3.5 text-right font-semibold tabular-nums text-emerald-700">
                                    {{ Number(record.qty_ok || 0).toLocaleString('id-ID') }}
                                </td>

                                <td class="whitespace-nowrap px-4 py-3.5 text-slate-700">
                                    {{ record.nama_operator || '-' }}
                                </td>

                                <td class="max-w-[250px] px-4 py-3.5 text-slate-600">
                                    <span class="line-clamp-2">
                                        {{ record.keterangan || '-' }}
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- PAGINATION -->
                <div
                    v-if="sudahCariRiwayat && records.length > 0"
                    class="flex flex-col gap-3 border-t border-slate-200 bg-white p-4 sm:flex-row sm:items-center sm:justify-between"
                >
                    <p class="text-xs text-slate-500">
                        Menampilkan
                        <strong>{{ startRecord }}–{{ endRecord }}</strong>
                        dari
                        <strong>{{ records.length }}</strong>
                        data
                    </p>

                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="currentPage--"
                            :disabled="currentPage <= 1"
                            class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40"
                        >
                            Sebelumnya
                        </button>

                        <span class="whitespace-nowrap text-xs font-semibold text-slate-600">
                            Halaman {{ currentPage }} / {{ totalPages }}
                        </span>

                        <button
                            type="button"
                            @click="currentPage++"
                            :disabled="currentPage >= totalPages"
                            class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40"
                        >
                            Berikutnya
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
