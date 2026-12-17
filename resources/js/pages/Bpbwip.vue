<script setup lang="ts">
import { computed, ref } from 'vue';
import axios from 'axios';
import TablePagination from '@/components/TablePagination.vue';
import { useTablePagination } from '@/composables/useTablePagination';

interface MasterPart {
    id: number;
    kode_part: string;
    part_number: string;
    part_name: string;
}

interface BpbwipRecord {
    id: number;
    kode_part: string;
    part_name: string;
    part_number: string;
    lot: string;
    tanggal_transaksi: string;
    qty: number;
    keterangan: string | null;
    created_at: string;
}

const kodePart = ref('');
const part = ref<MasterPart | null>(null);

const tanggalProduksi = ref(new Date().toLocaleDateString('en-CA'));
const qty = ref<number | null>(null);
const keterangan = ref('');

const tanggalMulai = ref('');
const tanggalAkhir = ref('');
const search = ref('');

const records = ref<BpbwipRecord[]>([]);
const hasSearched = ref(false);

const {
    currentPage,
    totalPages,
    paginated,
    startData,
    endData,
    changePage,
    resetPage,
} = useTablePagination(records);

const loadingPart = ref(false);
const loadingRecords = ref(false);
const saving = ref(false);

const errorMessage = ref('');
const successMessage = ref('');

const partFound = computed(() => part.value !== null);

// Lot otomatis berdasarkan tanggal produksi: ddmmyy.
const lot = computed(() => {
    if (!tanggalProduksi.value) return '';

    const [year, month, day] = tanggalProduksi.value.split('-');

    if (!year || !month || !day) return '';

    return `${day}${month}${year.slice(2)}`;
});

// Cari Master Part.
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
    } catch (error: any) {
        errorMessage.value =
            error.response?.data?.message ??
            'Kode part tidak ditemukan atau gagal mengambil data.';
    } finally {
        loadingPart.value = false;
    }
}

async function ambilRiwayat() {
    hasSearched.value = true;
    loadingRecords.value = true;

    try {
        const response = await axios.get('/api/bpbwip', {
            params: {
                tanggal_mulai: tanggalMulai.value || undefined,
                tanggal_akhir: tanggalAkhir.value || undefined,
                search: search.value.trim() || undefined,
            },
        });

        records.value = response.data.data ?? [];
        resetPage();
    } catch (error: any) {
        errorMessage.value =
            error.response?.data?.message ??
            'Gagal mengambil riwayat BPBWIP.';
    } finally {
        loadingRecords.value = false;
    }
}

// Simpan penerimaan stok BPBWIP.
async function simpanData() {
    errorMessage.value = '';
    successMessage.value = '';

    if (!partFound.value) {
        errorMessage.value = 'Cari dan pilih kode part yang valid.';
        return;
    }

    if (!tanggalProduksi.value) {
        errorMessage.value = 'Tanggal produksi wajib diisi.';
        return;
    }

    if (
        qty.value === null ||
        !Number.isInteger(Number(qty.value)) ||
        Number(qty.value) < 1
    ) {
        errorMessage.value = 'Qty harus bilangan bulat minimal 1.';
        return;
    }

    saving.value = true;

    try {
        const response = await axios.post('/api/bpbwip', {
            kode_part: part.value!.kode_part,
            tanggal_produksi: tanggalProduksi.value,
            qty: Number(qty.value),
            // Keterangan hanya dikirim sesuai input manual operator.
            keterangan: keterangan.value.trim() || null,
        });

        successMessage.value =
            response.data.message ?? 'BPBWIP berhasil disimpan.';

        resetForm(false);
    } catch (error: any) {
        if (error.response?.status === 422) {
            const errors = error.response.data.errors;
            const firstError = errors ? Object.values(errors)[0] : null;

            errorMessage.value = Array.isArray(firstError)
                ? String(firstError[0])
                : error.response.data.message ??
                  'Data yang dikirim tidak valid.';
        } else {
            errorMessage.value =
                error.response?.data?.message ??
                'BPBWIP gagal disimpan.';
        }
    } finally {
        saving.value = false;
    }
}

// Reset form.
function resetForm(clearMessages = true) {
    kodePart.value = '';
    part.value = null;
    tanggalProduksi.value = new Date().toLocaleDateString('en-CA');
    qty.value = null;
    keterangan.value = '';

    if (clearMessages) {
        errorMessage.value = '';
        successMessage.value = '';
    }
}

// Format tanggal.
function formatTanggal(tanggal: string) {
    if (!tanggal) return '-';

    return new Date(`${tanggal}T00:00:00`).toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    });
}

// Format angka.
function formatQty(value: number) {
    return Number(value).toLocaleString('id-ID');
}

</script>

<template>
    <div class="min-h-screen bg-gray-100 p-6">
        <div class="mx-auto max-w-7xl">
            <!-- Header -->
            <div class="mb-6">
                <h1 class="text-2xl font-bold text-gray-800">
                    BPBWIP
                </h1>
                <p class="mt-1 text-sm text-gray-500">
                    BUKTI PENYERAHAN BARANG WORK IN PROCCES.
                </p>
            </div>

            <!-- Pesan berhasil -->
            <div
                v-if="successMessage"
                class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-700"
            >
                {{ successMessage }}
            </div>

            <!-- Pesan error -->
            <div
                v-if="errorMessage"
                class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700"
            >
                {{ errorMessage }}
            </div>

            <!-- Satu box untuk seluruh input BPBWIP -->
            <div class="rounded-xl bg-white p-6 shadow-sm">
                <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                    <!-- Kode Part -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">
                            Kode Part
                        </label>

                        <div class="flex gap-2">
                            <input
                                v-model="kodePart"
                                type="text"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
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

                    <!-- Nomor Part -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">
                            Nomor Part
                        </label>

                        <input
                            :value="part?.part_number ?? ''"
                            readonly
                            class="w-full rounded-lg border border-gray-200 bg-gray-100 px-3 py-2 text-sm text-gray-700"
                        />
                    </div>

                    <!-- Nama Part -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">
                            Nama Part
                        </label>

                        <input
                            :value="part?.part_name ?? ''"
                            readonly
                            class="w-full rounded-lg border border-gray-200 bg-gray-100 px-3 py-2 text-sm text-gray-700"
                        />
                    </div>

                    <!-- Tanggal Produksi: langsung setelah Nama Part -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">
                            Tanggal Produksi
                        </label>

                        <input
                            v-model="tanggalProduksi"
                            type="date"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                        />

                        <p class="mt-1 text-xs text-gray-500">
                            <span class="font-semibold text-blue-600">
                                {{ lot || '-' }}
                            </span>
                        </p>
                    </div>

                    <!-- Qty Masuk -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">
                            Qty Masuk
                        </label>

                        <input
                            v-model.number="qty"
                            type="number"
                            min="1"
                            step="1"
                            placeholder="Masukkan jumlah"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                        />
                    </div>

                    <!-- Keterangan Manual -->
                    <div class="md:col-span-1">
                        <label class="mb-1 block text-sm font-medium text-gray-700">
                            Keterangan
                        </label>

                        <textarea
                            v-model="keterangan"
                            rows="1"
                            placeholder="Tulis keterangan"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                        ></textarea>
                    </div>
                </div>

                <!-- Tombol -->
                <div class="mt-8 flex justify-end gap-3 border-t border-gray-200 pt-5">
                    <button
                        type="button"
                        class="rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50"
                        @click="resetForm()"
                    >
                         <RotateCcw class="h-4 w-4" />
                        Reset
                    </button>

                    <button
                        type="button"
                        :disabled="saving || loadingPart"
                        class="rounded-lg bg-green-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-green-700 disabled:cursor-not-allowed disabled:opacity-50"
                        @click="simpanData"
                    >
                        {{ saving ? 'Menyimpan...' : 'Submit' }}
                    </button>
                </div>
            </div>

            <!-- Riwayat BPBWIP tetap terpisah -->
            <div class="mt-8 rounded-xl bg-white p-6 shadow-sm">
                <div class="mb-5">
                    <h2 class="text-lg font-semibold text-gray-800">
                        BPBWIP Record
                    </h2>
                </div>

                <!-- Filter -->
                <div class="mb-5 grid grid-cols-1 gap-3 md:grid-cols-4">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-600">
                            Tanggal Mulai Transaksi
                        </label>
                        <input
                            v-model="tanggalMulai"
                            type="date"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm"
                        />
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-600">
                            Tanggal Akhir Transaksi
                        </label>
                        <input
                            v-model="tanggalAkhir"
                            type="date"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm"
                        />
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-600">
                            Cari Part / Lot
                        </label>
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Kode part, nama, atau lot"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm"
                            @keyup.enter="ambilRiwayat"
                        />
                    </div>

                    <div class="flex items-end gap-2">
                        <button
                            type="button"
                            class="flex-1 rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700"
                            @click="ambilRiwayat"
                        >
                            Filter
                        </button>

                        <button
                            type="button"
                            class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50"
                            @click="
                                tanggalMulai = '';
                                tanggalAkhir = '';
                                search = '';
                                records = [];
                                hasSearched = false;
                            "
                        >
                            Reset
                        </button>
                    </div>
                </div>

                <!-- Tabel -->
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[850px] border-collapse text-left text-sm">
                        <thead>
                            <tr class="border-y border-gray-200 bg-gray-50 text-xs uppercase text-gray-600">
                                <th class="px-4 py-3">No</th>
                                <th class="px-4 py-3">Tgl Transaksi</th>
                                <th class="px-4 py-3">Kode Part</th>
                                <th class="px-4 py-3">Nama Part</th>
                                <th class="px-4 py-3">Lot</th>
                                <th class="px-4 py-3 text-right">Qty Masuk</th>
                                <th class="px-4 py-3">Keterangan</th>
                            </tr>
                        </thead>

                        <tbody>
                            
                            <tr v-if="loadingRecords">
                                <td
                                    colspan="7"
                                    class="px-4 py-8 text-center text-gray-500"
                                >
                                    Memuat data...
                                </td>
                            </tr>

                            <tr v-else-if="records.length === 0">
                                <td
                                    colspan="7"
                                    class="px-4 py-8 text-center text-gray-500"
                                >
                                    Data Tidak Ada
                                </td>
                            </tr>

                            <tr
                                v-for="(record, index) in paginated"
                                :key="record.id"
                                class="border-b border-gray-100 hover:bg-gray-50"
                            >
                                <td class="px-4 py-3">
                                    {{ startData + index }}
                                </td>

                                <td class="whitespace-nowrap px-4 py-3">
                                    {{ formatTanggal(record.tanggal_transaksi) }}
                                </td>

                                <td class="px-4 py-3 font-medium text-gray-800">
                                    {{ record.kode_part }}
                                </td>

                                <td class="px-4 py-3">
                                    {{ record.part_name }}
                                </td>

                                <td class="px-4 py-3 font-medium">
                                    {{ record.lot }}
                                </td>

                                <td class="px-4 py-3 text-right font-semibold">
                                    {{ formatQty(record.qty) }}
                                </td>

                                <td class="px-4 py-3">
                                    {{ record.keterangan || '-' }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <TablePagination
                    :page="currentPage"
                    :total-pages="totalPages"
                    :start-data="startData"
                    :end-data="endData"
                    :total="records.length"
                    @update:page="changePage"
                />
            </div>
        </div>
    </div>
</template>