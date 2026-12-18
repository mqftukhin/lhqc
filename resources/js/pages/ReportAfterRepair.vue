<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import axios from 'axios';
import { usePage } from '@inertiajs/vue3';
import { Pencil, Trash2, Search, RotateCcw, X, Save, AlertTriangle } from '@lucide/vue';
import TablePagination from '@/components/TablePagination.vue';
import { useTablePagination } from '@/composables/useTablePagination';

type SourceType = 'qc_ngt' | 'dpps_manual';

interface MasterRejectOption { id: number; jenis_reject: string; proses: string }

interface DppsRecord {
    id: string;
    source_type: SourceType;
    source_label: string;
    source_id: number;
    kode_part: string;
    part_name: string;
    part_number: string;
    line: string | null;
    lot: string | null;
    proses: string;
    qty: number;
    master_reject_id?: number | null;
    jenis_reject?: string | null;
    keterangan: string | null;
    tanggal_qc: string;
    shift: string;
}

interface EditForm {
    qty: number;
    master_reject_id: number | '';
    keterangan: string;
}

const page = usePage<any>();
const isAdmin = computed(() => page.props.auth?.user?.role === 'admin');

const sourceLabels: Record<SourceType, string> = {
    qc_ngt: 'QC NG TOTAL',
    dpps_manual: 'DPPS QC LINE',
};

const data = ref<DppsRecord[]>([]);
const lineOptions = ref<string[]>([]);

const {
    currentPage,
    totalPages,
    paginated,
    startData,
    endData,
    changePage,
    resetPage,
} = useTablePagination(data);
const getToday = () => new Date().toLocaleDateString('en-CA', { timeZone: 'Asia/Jakarta' });

const tanggalMulai = ref(getToday());
const tanggalAkhir = ref(getToday());
const shiftId = ref('');
const lineFilter = ref('');
const sourceFilter = ref('');
const search = ref('');

const loading = ref(false);
const saving = ref(false);
const deleting = ref(false);
const errorMessage = ref('');
const successMessage = ref('');
const showEditModal = ref(false);
const showDeleteModal = ref(false);
const selectedRecord = ref<DppsRecord | null>(null);
const editForm = ref<EditForm>({ qty: 0, master_reject_id: '', keterangan: '' });
const rejectOptions = ref<MasterRejectOption[]>([]);
const loadingReject = ref(false);

async function loadRejectOptions(proses?: string | null) {
    rejectOptions.value = [];
    if (!proses) return;
    loadingReject.value = true;
    try {
        const res = await axios.get('/api/master-rejects/options', { params: { proses } });
        rejectOptions.value = res.data.data ?? [];
    } catch { rejectOptions.value = []; }
    finally { loadingReject.value = false; }
}

const totalQty = computed(() => data.value.reduce((total, item) => total + Number(item.qty || 0), 0));
const formatQty = (value: number) => Number(value || 0).toLocaleString('id-ID');

const formatDate = (value: string) => {
    if (!value) return '-';
    const date = new Date(`${value}T00:00:00`);
    if (Number.isNaN(date.getTime())) return value;
    return date.toLocaleDateString('id-ID', { day: '2-digit', month: '2-digit', year: 'numeric' });
};

async function getData() {
    loading.value = true;
    errorMessage.value = '';
    try {
        const response = await axios.get('/api/reports/dpps', {
            params: {
                tanggal_mulai: tanggalMulai.value || undefined,
                tanggal_akhir: tanggalAkhir.value || undefined,
                shift_id: shiftId.value || undefined,
                line: lineFilter.value || undefined,
                source_type: sourceFilter.value || undefined,
                search: search.value || undefined,
            },
        });
        data.value = response.data.data ?? [];
        lineOptions.value = response.data.line_options ?? [];
        resetPage();
    } catch (error: any) {
        errorMessage.value = error.response?.data?.message ?? 'Gagal mengambil data DPPS RECORD.';
        data.value = [];
    } finally {
        loading.value = false;
    }
}

function resetFilter() {
    tanggalMulai.value = getToday();
    tanggalAkhir.value = getToday();
    shiftId.value = '';
    lineFilter.value = '';
    sourceFilter.value = '';
    search.value = '';
    getData();
}

function editRecord(item: DppsRecord) {
    selectedRecord.value = item;
    editForm.value = {
        qty: Number(item.qty),
        master_reject_id: item.master_reject_id ?? '',
        keterangan: item.keterangan ?? '',
    };
    errorMessage.value = '';
    void loadRejectOptions(item.proses || undefined);
    showEditModal.value = true;
}

function closeEditModal() {
    if (saving.value) return;
    showEditModal.value = false;
    selectedRecord.value = null;
}

async function saveEdit() {
    if (!selectedRecord.value || !isAdmin.value) return;
    const item = selectedRecord.value;
    if (!Number.isInteger(editForm.value.qty) || editForm.value.qty < 0) {
        errorMessage.value = 'Qty harus berupa angka bulat dan tidak boleh negatif.';
        return;
    }

    saving.value = true;
    errorMessage.value = '';
    try {
                if (item.source_type === 'qc_ngt') {
            await axios.put(`/api/qc-records/${item.source_id}/ngt`, {
                ngt: editForm.value.qty,
                master_reject_id: editForm.value.master_reject_id === '' ? null : Number(editForm.value.master_reject_id),
                ket_ngt: editForm.value.keterangan,
            });
        } else {
            await axios.put(`/api/dpps-additionals/${item.source_id}`, {
                kode_part: item.kode_part,
                lot: item.lot,
                proses: item.proses ?? '',
                qty: editForm.value.qty,
                master_reject_id: editForm.value.master_reject_id === '' ? null : Number(editForm.value.master_reject_id),
                keterangan: editForm.value.keterangan,
            });
        }
        showEditModal.value = false;
        selectedRecord.value = null;
        successMessage.value = 'Data DPPS RECORD berhasil diperbarui.';
        await getData();
    } catch (error: any) {
        errorMessage.value = error.response?.data?.message ?? error.response?.data?.errors?.qty?.[0] ?? error.message ?? 'Gagal memperbarui data.';
    } finally {
        saving.value = false;
    }
}

function confirmDelete(item: DppsRecord) {
    selectedRecord.value = item;
    errorMessage.value = '';
    showDeleteModal.value = true;
}

function closeDeleteModal() {
    if (deleting.value) return;
    showDeleteModal.value = false;
    selectedRecord.value = null;
}

async function deleteRecord() {
    if (!selectedRecord.value || !isAdmin.value) return;
    const item = selectedRecord.value;
    deleting.value = true;
    errorMessage.value = '';
    try {
        if (item.source_type === 'qc_ngt') {
            await axios.delete(`/api/qc-records/${item.source_id}/ngt`);
        } else {
            await axios.delete(`/api/dpps-additionals/${item.source_id}`);
        }
        showDeleteModal.value = false;
        selectedRecord.value = null;
        successMessage.value = 'Data DPPS RECORD berhasil dihapus.';
        await getData();
    } catch (error: any) {
        errorMessage.value = error.response?.data?.message ?? 'Gagal menghapus data.';
    } finally {
        deleting.value = false;
    }
}

onMounted(getData);
</script>

<template>
    <div class="min-h-screen bg-gray-100 p-6">
        <div class="w-full">
            <!-- HEADER -->
            <div class="mb-6">
                <h1 class="text-2xl font-bold text-gray-800">DPPS RECORD</h1>
            </div>

            <!-- NOTIFICATIONS -->
            <div v-if="errorMessage" class="mb-4 flex items-start justify-between gap-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                <span>{{ errorMessage }}</span>
                <button type="button" @click="errorMessage = ''" class="shrink-0"><X class="h-4 w-4" /></button>
            </div>
            <div v-if="successMessage" class="mb-4 flex items-center justify-between gap-3 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
                <span>{{ successMessage }}</span>
                <button type="button" @click="successMessage = ''"><X class="h-4 w-4" /></button>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                <!-- FILTERS -->
                <div class="mb-5">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-gray-600">Tanggal Mulai</label>
                            <input v-model="tanggalMulai" type="date" class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500" />
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-gray-600">Tanggal Akhir</label>
                            <input v-model="tanggalAkhir" type="date" :min="tanggalMulai || undefined" class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500" />
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-gray-600">Shift</label>
                            <select v-model="shiftId" class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm outline-none focus:border-blue-500">
                                <option value="">Semua Shift</option><option value="1">Shift 1</option><option value="2">Shift 2</option><option value="3">Shift 3</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-gray-600">Line</label>
                            <select v-model="lineFilter" class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm outline-none focus:border-blue-500">
                                <option value="">Semua Line</option>
                                <option v-for="line in lineOptions" :key="line" :value="line">{{ line }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-gray-600">Sumber Data</label>
                            <select v-model="sourceFilter" class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm outline-none focus:border-blue-500">
                                <option value="">Semua Sumber</option><option value="qc_ngt">QC NG TOTAL</option><option value="dpps_manual">DPPS QC LINE</option>
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1.5 block text-xs font-semibold text-gray-600">Pencarian Part</label>
                            <input v-model="search" type="text" placeholder="Kode Part / Part Name / Part Number" class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500" @keyup.enter="getData" />
                        </div>
                        <div class="flex items-end gap-2">
                            <button type="button" :disabled="loading" @click="getData" class="flex h-10 flex-1 items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white transition hover:bg-blue-700 disabled:opacity-50"><Search class="h-4 w-4" />Search</button>
                            <button type="button" :disabled="loading" @click="resetFilter" class="flex h-10 items-center justify-center gap-2 rounded-lg border border-gray-300 bg-white px-4 text-sm font-medium text-gray-700 transition hover:bg-gray-100 disabled:opacity-50"><RotateCcw class="h-4 w-4" />Reset</button>
                        </div>
                    </div>
                </div>

                <!-- TABLE -->
                <div class="overflow-x-auto rounded-lg border border-gray-200">
                    <table class="w-full min-w-[1200px] text-sm">
                        <thead class="bg-gray-50"><tr>
                            <th class="px-4 py-3 text-center font-semibold text-gray-700">No</th>
                            <th class="px-4 py-3 text-left font-semibold text-gray-700">Tanggal</th>
                            <th class="px-4 py-3 text-left font-semibold text-gray-700">Sumber Data</th>
                            <th class="px-4 py-3 text-left font-semibold text-gray-700">Part Name</th>
                            <th class="px-4 py-3 text-left font-semibold text-gray-700">Part No</th>
                            <th class="px-4 py-3 text-left font-semibold text-gray-700">Proses</th>
                            <th class="px-4 py-3 text-right font-semibold text-gray-700">Qty</th>
                            <th class="px-4 py-3 text-left font-semibold text-gray-700">Lot No.</th>
                            <th class="px-4 py-3 text-left font-semibold text-gray-700">Jenis Reject</th>
                            <th class="px-4 py-3 text-center font-semibold text-gray-700">Shift</th>
                            <th v-if="isAdmin" class="px-4 py-3 text-center font-semibold text-gray-700">ACTION</th>
                        </tr></thead>
                        <tbody class="divide-y divide-gray-200">
                            <tr v-if="loading"><td :colspan="isAdmin ? 11 : 10" class="px-4 py-10 text-center text-gray-500">Memuat data DPPS RECORD...</td></tr>
                            <tr v-else-if="data.length === 0"><td :colspan="isAdmin ? 11 : 10" class="px-4 py-10 text-center text-gray-500">Tidak ada data DPPS RECORD.</td></tr>
                            <tr v-for="(item, index) in paginated" v-else :key="item.id" class="transition hover:bg-gray-50">
                                <td class="px-4 py-3 text-center text-gray-600">{{ startData + index }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-gray-700">{{ formatDate(item.tanggal_qc) }}</td>
                                <td class="px-4 py-3"><span class="inline-flex whitespace-nowrap rounded-md px-2.5 py-1 text-xs font-semibold" :class="{'bg-blue-50 text-blue-700': item.source_type === 'qc_ngt', 'bg-purple-50 text-purple-700': item.source_type === 'dpps_manual'}">{{ sourceLabels[item.source_type] }}</span></td>
                                <td class="px-4 py-3 text-gray-700">{{ item.part_name || '-' }}</td>
                                <td class="px-4 py-3 text-gray-700">{{ item.part_number || '-' }}</td>
                                <td class="px-4 py-3 text-gray-700">{{ item.proses || '-' }}</td>
                                <td class="px-4 py-3 text-right font-semibold text-gray-900">{{ formatQty(item.qty) }}</td>
                                <td class="px-4 py-3 text-gray-700">{{ item.lot || '-' }}</td>
                                <td class="px-4 py-3 text-gray-700">{{ item.jenis_reject || item.keterangan || '-' }}</td>
                                <td class="px-4 py-3 text-center text-gray-700">{{ item.shift || '-' }}</td>
                                <td v-if="isAdmin" class="px-4 py-3"><div class="flex items-center justify-center gap-2">
                                    <button type="button" title="Edit" @click="editRecord(item)" class="rounded-md p-2 text-blue-600 transition hover:bg-blue-50"><Pencil class="h-4 w-4" /></button>
                                    <button type="button" title="Hapus" @click="confirmDelete(item)" class="rounded-md p-2 text-red-600 transition hover:bg-red-50"><Trash2 class="h-4 w-4" /></button>
                                </div></td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <TablePagination
                    :page="currentPage"
                    :total-pages="totalPages"
                    :start-data="startData"
                    :end-data="endData"
                    :total="data.length"
                    @update:page="changePage"
                />

                <!-- SUMMARY -->
                <div class="mt-4 flex flex-wrap items-center justify-between gap-3 text-sm">
                    <div class="text-gray-500">Total data: <span class="font-semibold text-gray-800">{{ data.length }}</span></div>
                    <div class="text-gray-500">Total Qty: <span class="font-semibold text-gray-800">{{ formatQty(totalQty) }}</span></div>
                </div>
            </div>
        </div>

        <!-- EDIT MODAL -->
        <div v-if="showEditModal && selectedRecord" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" @click.self="closeEditModal">
            <div class="w-full max-w-xl rounded-xl bg-white shadow-2xl">
                <div class="flex items-start justify-between border-b border-gray-200 px-6 py-5">
                    <div><h2 class="text-lg font-semibold text-gray-900">Edit DPPS RECORD</h2><p class="mt-1 text-sm text-gray-500">Perbarui data {{ sourceLabels[selectedRecord.source_type] }}.</p></div>
                    <button type="button" @click="closeEditModal" class="rounded-lg p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-700"><X class="h-5 w-5" /></button>
                </div>
                <div class="space-y-4 px-6 py-5">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div><label class="mb-1.5 block text-sm font-medium text-gray-700">Kode Part</label><input :value="selectedRecord.kode_part" disabled class="h-10 w-full rounded-lg border border-gray-300 bg-gray-100 px-3 text-sm text-gray-600" /></div>
                        <div><label class="mb-1.5 block text-sm font-medium text-gray-700">Sumber Data</label><input :value="sourceLabels[selectedRecord.source_type]" disabled class="h-10 w-full rounded-lg border border-gray-300 bg-gray-100 px-3 text-sm text-gray-600" /></div>
                        <div><label class="mb-1.5 block text-sm font-medium text-gray-700">Part Name</label><input :value="selectedRecord.part_name" disabled class="h-10 w-full rounded-lg border border-gray-300 bg-gray-100 px-3 text-sm text-gray-600" /></div>
                        <div><label class="mb-1.5 block text-sm font-medium text-gray-700">Lot No.</label><input :value="selectedRecord.lot || '-'" disabled class="h-10 w-full rounded-lg border border-gray-300 bg-gray-100 px-3 text-sm text-gray-600" /></div>
                    </div>
                    <div><label class="mb-1.5 block text-sm font-medium text-gray-700">Qty</label><input v-model.number="editForm.qty" type="number" min="0" step="1" class="h-10 w-full rounded-lg border border-gray-300 px-3 text-sm outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500" /></div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700">Jenis Reject <span class="text-red-500">*</span></label>
                        <select v-model="editForm.master_reject_id" :disabled="saving || loadingReject" class="h-10 w-full rounded-lg border border-gray-300 px-3 text-sm outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 disabled:bg-gray-100">
                            <option value="">{{ loadingReject ? 'Memuat jenis reject...' : 'Pilih jenis reject' }}</option>
                            <option v-for="opt in rejectOptions" :key="opt.id" :value="opt.id">{{ opt.jenis_reject }}</option>
                        </select>
                        <p class="mt-1 text-xs text-gray-500">Opsi mengikuti proses ({{ selectedRecord?.proses ?? '-' }}). Pilihan SEMUA berlaku untuk semua proses.</p>
                    </div>



                    <div v-if="selectedRecord.source_type === 'qc_ngt'" class="rounded-lg border border-blue-100 bg-blue-50 p-3 text-xs text-blue-700">Perubahan hanya berlaku untuk Qty NGT dan Keterangan NGT. Data OK dan NGR tidak akan diubah.</div>
                </div>
                <div class="flex justify-end gap-2 border-t border-gray-200 px-6 py-4">
                    <button type="button" @click="closeEditModal" :disabled="saving" class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50">Batal</button>
                    <button type="button" @click="saveEdit" :disabled="saving" class="flex items-center gap-2 rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-50"><Save class="h-4 w-4" />{{ saving ? 'Menyimpan...' : 'Simpan Perubahan' }}</button>
                </div>
            </div>
        </div>

        <!-- DELETE CONFIRMATION MODAL -->
        <div v-if="showDeleteModal && selectedRecord" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" @click.self="closeDeleteModal">
            <div class="w-full max-w-md rounded-xl bg-white shadow-2xl">
                <div class="p-6">
                    <div class="mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-red-100"><AlertTriangle class="h-6 w-6 text-red-600" /></div>
                    <h2 class="text-lg font-semibold text-gray-900">Hapus Data DPPS?</h2>
                    <p class="mt-2 text-sm leading-6 text-gray-600">Apakah Anda yakin ingin menghapus data <strong>{{ sourceLabels[selectedRecord.source_type] }}</strong> untuk part <strong>{{ selectedRecord.part_name }}</strong>?</p>
                    <div v-if="selectedRecord.source_type === 'qc_ngt'" class="mt-3 rounded-lg bg-blue-50 p-3 text-xs text-blue-700">Hanya data NGT yang akan dihapus. Data QC lainnya tetap dipertahankan.</div>
                </div>
                <div class="flex justify-end gap-2 border-t border-gray-200 px-6 py-4">
                    <button type="button" @click="closeDeleteModal" :disabled="deleting" class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50">Batal</button>
                    <button type="button" @click="deleteRecord" :disabled="deleting" class="flex items-center gap-2 rounded-lg bg-red-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-red-700 disabled:opacity-50"><Trash2 class="h-4 w-4" />{{ deleting ? 'Menghapus...' : 'Ya, Hapus' }}</button>
                </div>
            </div>
        </div>
    </div>
</template>
