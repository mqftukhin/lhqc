<script setup lang="ts">
import { computed, ref } from 'vue';
import axios from 'axios';
import { usePage } from '@inertiajs/vue3';
import { Pencil, Trash2, RotateCcw, X, Save, AlertTriangle } from '@lucide/vue';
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

const page = usePage<any>();
const isAdmin = computed(() => page.props.auth?.user?.role === 'admin');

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
const savingEdit = ref(false);
const deleting = ref(false);

const errorMessage = ref('');
const successMessage = ref('');

const showEditModal = ref(false);
const showDeleteModal = ref(false);
const selectedRecord = ref<BpbwipRecord | null>(null);
const editForm = ref({
    tanggal_produksi: '',
    qty: 1,
    keterangan: '',
});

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

function openEdit(record: BpbwipRecord) {
    selectedRecord.value = record;
    editForm.value = {
        tanggal_produksi: record.tanggal_transaksi || new Date().toLocaleDateString('en-CA'),
        qty: Number(record.qty),
        keterangan: record.keterangan ?? '',
    };
    errorMessage.value = '';
    successMessage.value = '';
    showEditModal.value = true;
}

function closeEditModal() {
    if (savingEdit.value) return;
    showEditModal.value = false;
    selectedRecord.value = null;
}

async function saveEdit() {
    if (!selectedRecord.value || !isAdmin.value) return;

    if (!editForm.value.tanggal_produksi) {
        errorMessage.value = 'Tanggal produksi wajib diisi.';
        return;
    }
    if (!Number.isInteger(Number(editForm.value.qty)) || Number(editForm.value.qty) < 1) {
        errorMessage.value = 'Qty harus bilangan bulat minimal 1.';
        return;
    }

    savingEdit.value = true;
    errorMessage.value = '';
    successMessage.value = '';

    try {
        const response = await axios.put(`/api/bpbwip/${selectedRecord.value.id}`, {
            kode_part: selectedRecord.value.kode_part,
            tanggal_produksi: editForm.value.tanggal_produksi,
            qty: Number(editForm.value.qty),
            keterangan: editForm.value.keterangan.trim() || null,
        });

        showEditModal.value = false;
        selectedRecord.value = null;
        successMessage.value = response.data.message ?? 'Data BPBWIP berhasil diperbarui.';
        await ambilRiwayat();
    } catch (error: any) {
        if (error.response?.status === 422) {
            const errors = error.response.data.errors;
            const firstError = errors ? Object.values(errors)[0] : null;
            errorMessage.value = Array.isArray(firstError)
                ? String(firstError[0])
                : error.response.data.message ?? 'Data yang dikirim tidak valid.';
        } else {
            errorMessage.value = error.response?.data?.message ?? 'Gagal memperbarui data BPBWIP.';
        }
    } finally {
        savingEdit.value = false;
    }
}

function confirmDelete(record: BpbwipRecord) {
    selectedRecord.value = record;
    errorMessage.value = '';
    successMessage.value = '';
    showDeleteModal.value = true;
}

function closeDeleteModal() {
    if (deleting.value) return;
    showDeleteModal.value = false;
    selectedRecord.value = null;
}

async function deleteRecord() {
    if (!selectedRecord.value || !isAdmin.value) return;

    deleting.value = true;
    errorMessage.value = '';
    successMessage.value = '';

    try {
        const response = await axios.delete(`/api/bpbwip/${selectedRecord.value.id}`);
        showDeleteModal.value = false;
        selectedRecord.value = null;
        successMessage.value = response.data.message ?? 'Data BPBWIP berhasil dihapus.';
        await ambilRiwayat();
    } catch (error: any) {
        errorMessage.value = error.response?.data?.message ?? 'Gagal menghapus data BPBWIP.';
    } finally {
        deleting.value = false;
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
                            Tanggal Mulai
                        </label>
                        <input
                            v-model="tanggalMulai"
                            type="date"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm"
                        />
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-600">
                            Tanggal Akhir 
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
                                <th v-if="isAdmin" class="px-4 py-3 text-center">Action</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr v-if="loadingRecords">
                                <td
                                    :colspan="isAdmin ? 8 : 7"
                                    class="px-4 py-8 text-center text-gray-500"
                                >
                                    Memuat data...
                                </td>
                            </tr>

                            <tr v-else-if="records.length === 0">
                                <td
                                    :colspan="isAdmin ? 8 : 7"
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

                                <td v-if="isAdmin" class="px-4 py-3">
                                    <div class="flex items-center justify-center gap-2">
                                        <button
                                            type="button"
                                            title="Edit"
                                            class="rounded-md p-2 text-blue-600 transition hover:bg-blue-50"
                                            @click="openEdit(record)"
                                        >
                                            <Pencil class="h-4 w-4" />
                                        </button>
                                        <button
                                            type="button"
                                            title="Hapus"
                                            class="rounded-md p-2 text-red-600 transition hover:bg-red-50"
                                            @click="confirmDelete(record)"
                                        >
                                            <Trash2 class="h-4 w-4" />
                                        </button>
                                    </div>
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

        <!-- EDIT MODAL -->
        <div v-if="showEditModal && selectedRecord" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" @click.self="closeEditModal">
            <div class="w-full max-w-xl rounded-xl bg-white shadow-2xl">
                <div class="flex items-start justify-between border-b border-gray-200 px-6 py-5">
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900">Edit BPBWIP</h2>
                        <p class="mt-1 text-sm text-gray-500">Perbarui data penerimaan BPBWIP.</p>
                    </div>
                    <button type="button" class="rounded-lg p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-700" @click="closeEditModal">
                        <X class="h-5 w-5" />
                    </button>
                </div>
                <div class="space-y-4 px-6 py-5">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700">Kode Part</label>
                            <input :value="selectedRecord.kode_part" disabled class="h-10 w-full rounded-lg border border-gray-300 bg-gray-100 px-3 text-sm text-gray-600" />
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700">Nama Part</label>
                            <input :value="selectedRecord.part_name" disabled class="h-10 w-full rounded-lg border border-gray-300 bg-gray-100 px-3 text-sm text-gray-600" />
                        </div>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700">Tanggal Produksi</label>
                        <input v-model="editForm.tanggal_produksi" type="date" class="h-10 w-full rounded-lg border border-gray-300 px-3 text-sm outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500" />
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700">Qty Masuk</label>
                        <input v-model.number="editForm.qty" type="number" min="1" step="1" class="h-10 w-full rounded-lg border border-gray-300 px-3 text-sm outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500" />
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700">Keterangan</label>
                        <textarea v-model="editForm.keterangan" rows="2" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"></textarea>
                    </div>
                </div>
                <div class="flex justify-end gap-2 border-t border-gray-200 px-6 py-4">
                    <button type="button" :disabled="savingEdit" class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50" @click="closeEditModal">Batal</button>
                    <button type="button" :disabled="savingEdit" class="flex items-center gap-2 rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-50" @click="saveEdit">
                        <Save class="h-4 w-4" />
                        {{ savingEdit ? 'Menyimpan...' : 'Simpan Perubahan' }}
                    </button>
                </div>
            </div>
        </div>

        <!-- DELETE CONFIRMATION MODAL -->
        <div v-if="showDeleteModal && selectedRecord" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" @click.self="closeDeleteModal">
            <div class="w-full max-w-md rounded-xl bg-white shadow-2xl">
                <div class="p-6">
                    <div class="mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-red-100">
                        <AlertTriangle class="h-6 w-6 text-red-600" />
                    </div>
                    <h2 class="text-lg font-semibold text-gray-900">Hapus Data BPBWIP?</h2>
                    <p class="mt-2 text-sm leading-6 text-gray-600">
                        Apakah Anda yakin ingin menghapus data BPBWIP untuk part <strong>{{ selectedRecord.part_name }}</strong> (lot <strong>{{ selectedRecord.lot }}</strong>)?
                    </p>
                </div>
                <div class="flex justify-end gap-2 border-t border-gray-200 px-6 py-4">
                    <button type="button" :disabled="deleting" class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50" @click="closeDeleteModal">Batal</button>
                    <button type="button" :disabled="deleting" class="flex items-center gap-2 rounded-lg bg-red-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-red-700 disabled:opacity-50" @click="deleteRecord">
                        <Trash2 class="h-4 w-4" />
                        {{ deleting ? 'Menghapus...' : 'Ya, Hapus' }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>