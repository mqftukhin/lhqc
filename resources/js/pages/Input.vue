
<script setup lang="ts">
import { ref, computed } from 'vue';
import axios from 'axios';

interface MasterPart {
    id: number;
    kode_part: string;
    part_number: string;
    part_name: string;
    project: string | null;
    customer: string | null;
    proses: string | null;
}

interface MasterOp {
    id: number;
    id_op: string;
    name_op: string;
}

// Master Reject
interface MasterRejectOption { id: number; jenis_reject: string; proses: string }
const rejectOptions = ref<MasterRejectOption[]>([]);
const loadingReject = ref(false);
const masterRejectId = ref<number | ''>('');
const masterRejectNgrId = ref<number | ''>('');


// Master Part
const kodePart = ref('');
const part = ref<MasterPart | null>(null);
const loadingPart = ref(false);

// Master Operator
const idOp = ref('');
const operator = ref<MasterOp | null>(null);
const loadingOp = ref(false);

// Waktu
const timeAwal = ref('');
const timeAkhir = ref('');

// Lot / Tanggal Produksi
const lot = ref('');

// Hasil QC
const ok = ref(0);
const ngr = ref(0);
const ketNgr = ref('');
const ngt = ref(0);
const ketNgt = ref('');
const ketLosttime = ref('');

// Status
const saving = ref(false);
const errorMessage = ref('');
const successMessage = ref('');

const partFound = computed(() => part.value !== null);
const operatorFound = computed(() => operator.value !== null);

// Format tanggal produksi menjadi DDMMYY
function formatLotDate(date: string): string {
    if (!date) return '';

    const [year, month, day] = date.split('-');

    return `${day}${month}${year.slice(-2)}`;
}

async function loadRejectOptions(proses?: string | null) {
    rejectOptions.value = [];
    masterRejectId.value = '';
    masterRejectNgrId.value = '';
    masterRejectNgrId.value = '';
    if (!proses) return;
    loadingReject.value = true;
    try {
        const res = await axios.get('/api/master-rejects/options', { params: { proses } });
        rejectOptions.value = res.data.data ?? [];
    } catch {
        rejectOptions.value = [];
    } finally {
        loadingReject.value = false;
    }
}

// Cari Master Part
async function cariPart() {
    const kode = kodePart.value.trim();

    if (!kode) {
        part.value = null;
        rejectOptions.value = [];
        masterRejectId.value = '';
        masterRejectNgrId.value = '';
        masterRejectNgrId.value = '';
        errorMessage.value = 'Kode part wajib diisi.';
        return;
    }

    loadingPart.value = true;
    errorMessage.value = '';
    successMessage.value = '';

    try {
        const response = await axios.get(
            `/api/master-part/${encodeURIComponent(kode)}`
        );

        part.value = response.data.data ?? response.data;
        await loadRejectOptions(part.value?.proses ?? null);
    } catch (error: any) {
        part.value = null;
        rejectOptions.value = [];
        masterRejectId.value = '';

        if (error.response?.status === 404) {
            errorMessage.value = `Kode part "${kode}" tidak ditemukan.`;
        } else {
            errorMessage.value =
                error.response?.data?.message ??
                'Gagal mengambil data master part.';
        }
    } finally {
        loadingPart.value = false;
    }
}

// Cari Master Operator
async function cariOperator() {
    const id = idOp.value.trim();

    if (!id) {
        operator.value = null;
        errorMessage.value = 'ID operator wajib diisi.';
        return;
    }

    loadingOp.value = true;
    errorMessage.value = '';
    successMessage.value = '';

    try {
        const response = await axios.get(
            `/api/master-op/${encodeURIComponent(id)}`
        );

        operator.value = response.data.data ?? response.data;
    } catch (error: any) {
        operator.value = null;

        if (error.response?.status === 404) {
            errorMessage.value = `ID operator "${id}" tidak ditemukan.`;
        } else {
            errorMessage.value =
                error.response?.data?.message ??
                'Gagal mengambil data master operator.';
        }
    } finally {
        loadingOp.value = false;
    }
}

// Simpan Data QC
async function simpanData() {
    errorMessage.value = '';
    successMessage.value = '';

    // Validasi Master Part
    if (!partFound.value) {
        errorMessage.value = 'Silakan cari dan pilih kode part yang valid.';
        return;
    }

    // Validasi Operator
    if (!operatorFound.value) {
        errorMessage.value = 'Silakan cari dan pilih ID operator yang valid.';
        return;
    }

    // Validasi Waktu
    if (!timeAwal.value) {
        errorMessage.value = 'Jam awal wajib diisi.';
        return;
    }

    if (!timeAkhir.value) {
        errorMessage.value = 'Jam akhir wajib diisi.';
        return;
    }

    // Validasi urutan waktu
    const [jamAwal, menitAwal] = timeAwal.value.split(':').map(Number);
    const [jamAkhir, menitAkhir] = timeAkhir.value.split(':').map(Number);

    const awalMenit = jamAwal * 60 + menitAwal;
    const akhirMenit = jamAkhir * 60 + menitAkhir;

    const melewatiTengahMalam =
        akhirMenit < awalMenit &&
        jamAwal >= 23 &&
        jamAkhir <= 7;

    if (akhirMenit <= awalMenit && !melewatiTengahMalam) {
        errorMessage.value =
            'Jam akhir harus lebih besar dari jam awal, kecuali proses melewati tengah malam pada Shift 3.';
        return;
    }

    // Validasi Lot
    if (!lot.value) {
        errorMessage.value = 'Tanggal produksi wajib diisi.';
        return;
    }

    // Validasi jumlah QC
    if (
        !Number.isInteger(Number(ok.value)) ||
        Number(ok.value) < 0 ||
        !Number.isInteger(Number(ngr.value)) ||
        Number(ngr.value) < 0 ||
        !Number.isInteger(Number(ngt.value)) ||
        Number(ngt.value) < 0
    ) {
        errorMessage.value = 'Qty harus berupa bilangan bulat minimal 0.';
        return;
    }

    saving.value = true;

    try {
        const payload = {
            kode_part: kodePart.value.trim(),
            id_op: idOp.value.trim(),

            time_awal: `${timeAwal.value}:00`,
            time_akhir: `${timeAkhir.value}:00`,

            // Tanggal produksi YYYY-MM-DD menjadi DDMMYY
            lot: formatLotDate(lot.value),

            ok: Number(ok.value) || 0,

            ngr: Number(ngr.value) || 0,
            ket_ngr: ketNgr.value.trim() || null,

            ngt: Number(ngt.value) || 0,
            master_reject_id: masterRejectId.value === '' ? null : Number(masterRejectId.value),
            ket_ngt: ketNgt.value.trim() || null,

            ket_losttime: ketLosttime.value.trim() || null,
        };

        await axios.post('/api/qc-records', payload);

        successMessage.value = 'Data QC berhasil disimpan.';

        resetForm();
    } catch (error: any) {
        if (error.response?.status === 422) {
            const errors = error.response?.data?.errors;

            if (errors) {
                const firstError = Object.values(errors)[0];

                if (Array.isArray(firstError)) {
                    errorMessage.value = firstError[0] as string;
                } else {
                    errorMessage.value = String(firstError);
                }
            } else {
                errorMessage.value =
                    error.response?.data?.message ??
                    'Data yang dikirim tidak valid.';
            }
        } else {
            errorMessage.value =
                error.response?.data?.message ??
                'Data QC gagal disimpan.';
        }
    } finally {
        saving.value = false;
    }
}

// Reset Form
function resetForm() {
    kodePart.value = '';
    part.value = null;
    rejectOptions.value = [];
    masterRejectId.value = '';

    idOp.value = '';
    operator.value = null;

    timeAwal.value = '';
    timeAkhir.value = '';

    lot.value = '';

    ok.value = 0;

    ngr.value = 0;
    masterRejectNgrId.value = '';
    ketNgr.value = '';

    ngt.value = 0;
    masterRejectId.value = '';
    masterRejectNgrId.value = '';
    ketNgt.value = '';

    ketLosttime.value = '';

    errorMessage.value = '';
    successMessage.value = '';
}
</script>

<template>
    <div class="min-h-screen bg-gray-100 p-6">
        <div class="mx-auto max-w-7xl">

            <!-- Header -->
            <div class="mb-6">
                <h1 class="text-2xl font-bold text-gray-800">
                    INPUT QC
                </h1>

                <p class="mt-1 text-sm text-gray-500">
                    INPUT HASIL FINAL INSPECTION
                </p>
            </div>

            <!-- Pesan Berhasil -->
            <div
                v-if="successMessage"
                class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-700"
            >
                {{ successMessage }}
            </div>

            <!-- Pesan Error -->
            <div
                v-if="errorMessage"
                class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700"
            >
                {{ errorMessage }}
            </div>

            <!-- Form Utama -->
            <div class="rounded-xl bg-white p-6 shadow-sm">

                <!-- MASTER PART -->
                <div class="mb-8">
                    <h2 class="mb-5 border-b border-gray-300 pb-3 text-lg font-semibold text-gray-800">
                        Master Part
                    </h2>

                    <div class="grid grid-cols-1 gap-x-5 gap-y-5 md:grid-cols-2">

                        <!-- Kode Part -->
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">
                                Kode Part
                            </label>

                            <div class="flex gap-2">
                                <input
                                    v-model="kodePart"
                                    type="text"
                                    placeholder="Contoh: 1000066"
                                    class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-900 placeholder:text-gray-400 outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                                    @keyup.enter="cariPart"
                                    @input="part = null"
                                />

                                <button
                                    type="button"
                                    :disabled="loadingPart"
                                    class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50"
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

                        <!-- Part Number -->
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">
                                Part Number
                            </label>

                            <input
                                :value="part?.part_number ?? ''"
                                type="text"
                                readonly
                                class="w-full rounded-lg border border-gray-200 bg-gray-100 px-3 py-2 text-sm text-gray-700"
                            />
                        </div>

                        <!-- Part Name -->
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">
                                Part Name
                            </label>

                            <input
                                :value="part?.part_name ?? ''"
                                type="text"
                                readonly
                                class="w-full rounded-lg border border-gray-200 bg-gray-100 px-3 py-2 text-sm text-gray-700"
                            />
                        </div>

                        <!-- Customer -->
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">
                                Customer
                            </label>

                            <input
                                :value="part?.customer ?? ''"
                                type="text"
                                readonly
                                class="w-full rounded-lg border border-gray-200 bg-gray-100 px-3 py-2 text-sm text-gray-700"
                            />
                        </div>

                    </div>
                </div>

                <!-- PROCESS INSPECTION -->
                <div class="mb-8">
                    <h2 class="mb-5 border-b border-gray-300 pb-3 text-lg font-semibold text-gray-800">
                        Process Inspection
                    </h2>
                    <div class="grid grid-cols-1 gap-x-5 gap-y-5 md:grid-cols-2">

                        <!-- ID Operator -->
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">
                                ID Operator
                            </label>

                            <div class="flex gap-2">
                                <input
                                    v-model="idOp"
                                    type="text"
                                    placeholder="Contoh: 01"
                                    class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-900 placeholder:text-gray-400 outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                                    @keyup.enter="cariOperator"
                                    @input="operator = null"
                                />

                                <button
                                    type="button"
                                    :disabled="loadingOp"
                                    class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50"
                                    @click="cariOperator"
                                >
                                    {{ loadingOp ? '...' : 'Cari' }}
                                </button>
                            </div>

                            <p
                                v-if="operatorFound"
                                class="mt-1 text-xs text-green-600"
                            >
                                Operator ditemukan.
                            </p>
                        </div>

                        <!-- Nama Operator -->
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">
                                Nama Operator
                            </label>

                            <input
                                :value="operator?.name_op ?? ''"
                                type="text"
                                readonly
                                class="w-full rounded-lg border border-gray-200 bg-gray-100 px-3 py-2 text-sm text-gray-700"
                            />
                        </div>

                        <!-- Jam Awal -->
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">
                                Jam Awal
                            </label>

                            <input
                                v-model="timeAwal"
                                type="time"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-900 outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                            />
                        </div>

                        <!-- Jam Akhir -->
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">
                                Jam Akhir
                            </label>

                            <input
                                v-model="timeAkhir"
                                type="time"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-900 outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                            />
                        </div>

                        <!-- Lot -->
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">
                                Lot
                            </label>

                            <input
                                v-model="lot"
                                type="date"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-900 outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                            />

                            <p class="mt-1 text-xs text-gray-500">
                                Pilih tanggal produksi.
                                <span
                                    v-if="lot"
                                    class="font-semibold text-blue-600"
                                >
                                    Lot: {{ formatLotDate(lot) }}
                                </span>
                            </p>
                        </div>

                        <!-- OK -->
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">
                                OK
                            </label>

                            <input
                                v-model.number="ok"
                                type="number"
                                min="0"
                                step="1"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-900 outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                            />
                        </div>

                        <!-- NG Repair -->
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">
                                NG Repair
                            </label>

                            <input
                                v-model.number="ngr"
                                type="number"
                                min="0"
                                step="1"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-900 outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                            />
                        </div>

                        <!-- Jenis Reject (NG Repair) -->
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">
                                Jenis Reject (NG Repair) <span v-if="Number(ngr) > 0" class="text-red-500">*</span>
                            </label>
                            <select
                                v-model="masterRejectNgrId"
                                :disabled="!partFound || loadingReject"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-900 outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 disabled:bg-gray-100"
                            >
                                <option value="">{{ loadingReject ? 'Memuat jenis reject...' : (partFound ? 'Pilih jenis reject' : 'Cari part dulu') }}</option>
                                <option v-for="opt in rejectOptions" :key="'ngr-'+opt.id" :value="opt.id">{{ opt.jenis_reject }} ({{ opt.proses }})</option>
                            </select>
                            <p class="mt-1 text-xs text-gray-500">Wajib diisi saat NG Repair &gt; 0. Opsi mengikuti proses part.</p>
                        </div>

                        <!-- NG Total -->
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">
                                NG Total
                            </label>

                            <input
                                v-model.number="ngt"
                                type="number"
                                min="0"
                                step="1"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-900 outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                            />
                        </div>

                        <!-- Jenis Reject (NGT) -->
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">
                                Jenis Reject (NGT) <span v-if="Number(ngt) > 0" class="text-red-500">*</span>
                            </label>
                            <select
                                v-model="masterRejectId"
                                :disabled="!partFound || loadingReject"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-900 outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 disabled:bg-gray-100"
                            >
                                <option value="">{{ loadingReject ? 'Memuat jenis reject...' : (partFound ? 'Pilih jenis reject' : 'Cari part dulu') }}</option>
                                <option v-for="opt in rejectOptions" :key="opt.id" :value="opt.id">{{ opt.jenis_reject }} ({{ opt.proses }})</option>
                            </select>
                            <p class="mt-1 text-xs text-gray-500">Opsi mengikuti proses part{{ part?.proses ? ' (' + part.proses + ')' : '' }}. Pilihan SEMUA berlaku untuk semua proses.</p>
                        </div>



                        <!-- Losttime -->
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">
                                Ket. Losttime
                            </label>

                            <textarea
                                v-model="ketLosttime"
                                rows="1"
                                placeholder="Keterangan losttime"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-900 placeholder:text-gray-400 outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                            ></textarea>
                        </div>

                    </div>
                </div>

                <!-- Tombol -->
                <div class="flex justify-end gap-3 border-t border-gray-200 pt-5">
                    <button
                        type="button"
                        class="rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm font-medium text-gray-700 transition hover:bg-gray-50"
                        @click="resetForm"
                    >
                         <RotateCcw class="h-4 w-4" />
                        Reset
                    </button>

                    <button
                        type="button"
                        :disabled="saving || loadingPart || loadingOp"
                        class="rounded-lg bg-green-600 px-5 py-2.5 text-sm font-medium text-white transition hover:bg-green-700 disabled:cursor-not-allowed disabled:opacity-50"
                        @click="simpanData"
                    >
                        {{ saving ? 'Menyimpan...' : 'Submit' }}
                    </button>
                </div>

            </div>
        </div>
    </div>
</template>
