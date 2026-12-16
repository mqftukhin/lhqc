
<script setup lang="ts">
import { ref } from 'vue';
import axios from 'axios';
import {
    Search,
    Save,
    RotateCcw,
    ClipboardList,
    CheckCircle2,
    AlertCircle,
} from '@lucide/vue';

interface MasterPart {
    kode_part: string;
    part_name: string;
    part_number: string;
    proses?: string | null;
}
interface MasterRejectOption { id: number; jenis_reject: string; proses: string }

const kodePart = ref('');
const masterPart = ref<MasterPart | null>(null);

const tanggalLot = ref('');
const qty = ref<number | null>(null);
const keterangan = ref('');
const rejectOptions = ref<MasterRejectOption[]>([]);
const masterRejectId = ref<number | ''>('');
const loadingReject = ref(false);

const loadingPart = ref(false);
const saving = ref(false);

const successMessage = ref('');
const errorMessage = ref('');

// Mengubah YYYY-MM-DD menjadi DDMMYY
function formatTanggalLot(tanggal: string): string {
    if (!tanggal) return '';

    const [tahun, bulan, hari] = tanggal.split('-');

    return `${hari}${bulan}${tahun.slice(-2)}`;
}

async function loadRejectOptions(proses?: string | null) {
    rejectOptions.value = [];
    masterRejectId.value = '';
    if (!proses) return;
    loadingReject.value = true;
    try {
        const res = await axios.get('/api/master-rejects/options', { params: { proses } });
        rejectOptions.value = res.data.data ?? [];
    } catch { rejectOptions.value = []; }
    finally { loadingReject.value = false; }
}

async function searchPart() {
    successMessage.value = '';
    errorMessage.value = '';
    masterPart.value = null;
    rejectOptions.value = [];
    masterRejectId.value = '';

    if (!kodePart.value.trim()) {
        errorMessage.value = 'Kode Part wajib diisi.';
        return;
    }

    loadingPart.value = true;

    try {
        const response = await axios.get(
            `/api/master-part/${encodeURIComponent(kodePart.value.trim())}`
        );

        const result = response.data.data ?? response.data;

        if (!result.kode_part) {
            throw new Error('Kode Part tidak ditemukan.');
        }

        masterPart.value = {
            kode_part: result.kode_part,
            part_name: result.part_name,
            part_number: result.part_number,
            proses: result.proses ?? null,
        };

        kodePart.value = result.kode_part;
        await loadRejectOptions(masterPart.value.proses ?? null);
    } catch (error: any) {
        masterPart.value = null;

        errorMessage.value =
            error.response?.data?.message ??
            error.message ??
            'Kode Part tidak ditemukan.';
    } finally {
        loadingPart.value = false;
    }
}

function resetForm() {
    kodePart.value = '';
    masterPart.value = null;
    tanggalLot.value = '';
    qty.value = null;
    keterangan.value = '';
    rejectOptions.value = [];
    masterRejectId.value = '';

    successMessage.value = '';
    errorMessage.value = '';
}

async function saveData() {
    successMessage.value = '';
    errorMessage.value = '';

    if (!masterPart.value) {
        errorMessage.value = 'Cari Master Part terlebih dahulu.';
        return;
    }

    if (!tanggalLot.value) {
        errorMessage.value = 'Tanggal Lot wajib diisi.';
        return;
    }

    if (
        qty.value === null ||
        !Number.isInteger(qty.value) ||
        qty.value < 1
    ) {
        errorMessage.value = 'Qty harus bilangan bulat minimal 1.';
        return;
    }

    saving.value = true;

    try {
        const response = await axios.post('/api/dpps-additionals', {
            kode_part: masterPart.value.kode_part,
            lot: formatTanggalLot(tanggalLot.value),
            proses: masterPart.value.proses ?? '',
            qty: qty.value,
            master_reject_id: masterRejectId.value === '' ? null : Number(masterRejectId.value),
            keterangan: keterangan.value.trim() || null,
        });

        successMessage.value =
            response.data.message ?? 'DPPS Additional berhasil disimpan.';

        // Kosongkan form setelah berhasil
        kodePart.value = '';
        masterPart.value = null;
        tanggalLot.value = '';
        qty.value = null;
        keterangan.value = '';
        rejectOptions.value = [];
        masterRejectId.value = '';
    } catch (error: any) {
        const errors = error.response?.data?.errors;

        errorMessage.value = errors
            ? Object.values(errors).flat().join(' ')
            : error.response?.data?.message ??
              'Gagal menyimpan DPPS Additional.';
    } finally {
        saving.value = false;
    }
}
</script>

<template>
    <div class="min-h-screen bg-gray-100 p-4 sm:p-6">
        <div class="mx-auto max-w-7xl">

            <!-- HEADER -->
            <div class="mb-6">
                <h1 class="text-2xl font-bold text-gray-800">
                    QC LINE DPPS
                </h1>

                <p class="mt-1 text-sm text-gray-500">
                    INPUT DATA PEMBUANGAN PART NG "SCRAP" QUALITY LINE.
                </p>
            </div>

            <!-- NOTIFIKASI SUKSES -->
            <div
                v-if="successMessage"
                class="mb-5 flex items-center gap-2 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700"
            >
                <CheckCircle2 class="h-5 w-5 shrink-0" />
                {{ successMessage }}
            </div>

            <!-- NOTIFIKASI ERROR -->
            <div
                v-if="errorMessage"
                class="mb-5 flex items-center gap-2 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"
            >
                <AlertCircle class="h-5 w-5 shrink-0" />
                {{ errorMessage }}
            </div>

            <!-- FORM -->
            <div class="rounded-xl bg-white p-5 shadow-sm sm:p-7">
                <h2 class="mb-5 border-b border-gray-300 pb-3 text-lg font-semibold text-gray-800">
                        DPPS    
                </h2>
                <div class="grid grid-cols-1 gap-x-6 gap-y-5 md:grid-cols-2">
                    <!-- KODE PART -->
                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-700">
                            Kode Part
                            <span class="text-red-500">*</span>
                        </label>

                        <div class="flex gap-2">
                            <input
                                v-model="kodePart"
                                type="text"
                                placeholder="Masukkan Kode Part"
                                :disabled="loadingPart || saving"
                                class="h-11 min-w-0 flex-1 rounded-lg border border-gray-300 px-3 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100 disabled:bg-gray-100"
                                @keyup.enter="searchPart"
                            />

                            <button
                                type="button"
                                :disabled="loadingPart || saving"
                                class="flex h-11 shrink-0 items-center gap-2 rounded-lg bg-blue-600 px-4 text-sm font-medium text-white hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50"
                                @click="searchPart"
                            >
                                <Search class="h-4 w-4" />
                                {{ loadingPart ? 'Cari...' : 'Cari' }}
                            </button>
                        </div>
                    </div>

                    <!-- NAMA PART -->
                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-700">
                            Nama Part
                        </label>

                        <input
                            :value="masterPart?.part_name ?? ''"
                            type="text"
                            readonly
                            placeholder="Otomatis terisi"
                            class="h-11 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-sm text-gray-700 outline-none"
                        />
                    </div>

                    <!-- NOMOR PART -->
                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-700">
                            Nomor Part
                        </label>

                        <input
                            :value="masterPart?.part_number ?? ''"
                            type="text"
                            readonly
                            placeholder="Otomatis terisi"
                            class="h-11 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 text-sm text-gray-700 outline-none"
                        />
                    </div>

                    <!-- TANGGAL LOT -->
                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-700">
                            Lot / Tanggal
                            <span class="text-red-500">*</span>
                        </label>

                        <input
                            v-model="tanggalLot"
                            type="date"
                            class="h-11 w-full rounded-lg border border-gray-300 px-3 text-sm text-gray-700 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                        />
                    </div>

                    <!-- QTY -->
                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-700">
                            Qty
                            <span class="text-red-500">*</span>
                        </label>

                        <input
                            v-model.number="qty"
                            type="number"
                            min="1"
                            step="1"
                            placeholder="Masukkan Qty"
                            class="h-11 w-full rounded-lg border border-gray-300 px-3 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                        />
                    </div>

                                        <!-- JENIS REJECT -->
                    <div class="md:col-span-2">
                        <label class="mb-2 block text-sm font-medium text-gray-700">
                            Jenis Reject <span class="text-red-500">*</span>
                        </label>
                        <select
                            v-model="masterRejectId"
                            :disabled="!masterPart || loadingReject || saving"
                            class="h-11 w-full rounded-lg border border-gray-300 px-3 text-sm text-gray-800 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100 disabled:bg-gray-100"
                        >
                            <option value="">{{ loadingReject ? 'Memuat jenis reject...' : (masterPart ? 'Pilih jenis reject' : 'Cari part dulu') }}</option>
                            <option v-for="opt in rejectOptions" :key="opt.id" :value="opt.id">{{ opt.jenis_reject }} ({{ opt.proses }})</option>
                        </select>
                        <p class="mt-1 text-xs text-gray-500">Opsi mengikuti proses part{{ masterPart?.proses ? ' (' + masterPart.proses + ')' : '' }}. Pilihan SEMUA berlaku untuk semua proses.</p>
                    </div>



                </div>

                <!-- BUTTON -->
                <div class="mt-7 flex flex-wrap justify-end gap-3 border-t border-gray-100 pt-5">

                    <button
                        type="button"
                        :disabled="saving || loadingPart"
                        class="flex h-11 items-center gap-2 rounded-lg border border-gray-300 px-5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50"
                        @click="resetForm"
                    >
                        <RotateCcw class="h-4 w-4" />
                        Reset
                    </button>

                    <button
                        type="button"
                        :disabled="saving || loadingPart || !masterPart"
                        class="flex h-11 items-center gap-2 rounded-lg bg-blue-600 px-6 text-sm font-medium text-white hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50"
                        @click="saveData"
                    >
                        <Save class="h-4 w-4" />
                        {{ saving ? 'Menyimpan...' : 'Submit' }}
                    </button>

                </div>
            </div>

        </div>
    </div>
</template>
