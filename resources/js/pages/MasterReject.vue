<script setup lang="ts">
import { onMounted, ref } from 'vue';
import axios from 'axios';
import ImportExcel from '@/components/ImportExcel.vue';
import type { ImportColumn } from '@/components/ImportExcel.vue';
import { Pencil, Plus, RotateCcw, Search, Trash2, X } from '@lucide/vue';
import TablePagination from '@/components/TablePagination.vue';
import { useTablePagination } from '@/composables/useTablePagination';

interface MasterReject {
    id: number;
    jenis_reject: string;
    proses: 'STAMPING' | 'WELDING' | 'SEMUA';
    is_active: boolean;
}

interface FormState {
    jenis_reject: string;
    proses: 'STAMPING' | 'WELDING' | 'SEMUA';
    is_active: boolean;
}

const importColumns: ImportColumn[] = [
    { key: 'jenis_reject', label: 'Jenis Reject', required: true, example: 'PENYOK' },
    { key: 'proses', label: 'Proses (STAMPING/WELDING/SEMUA)', required: true, example: 'WELDING' },
];

const rows = ref<MasterReject[]>([]);
const loading = ref(false);
const saving = ref(false);
const search = ref('');
const errorMessage = ref('');
const successMessage = ref('');
const isEditing = ref(false);
const editingId = ref<number | null>(null);

const form = ref<FormState>({ jenis_reject: '', proses: 'WELDING', is_active: true });

const { currentPage, totalPages, paginated, startData, endData, changePage, resetPage } = useTablePagination(rows);

async function getData() {
    loading.value = true;
    errorMessage.value = '';
    try {
        const res = await axios.get('/api/master-rejects', { params: { search: search.value || undefined } });
        rows.value = res.data.data ?? [];
        resetPage();
    } catch (e: any) {
        errorMessage.value = e.response?.data?.message ?? 'Gagal mengambil data master reject.';
    } finally {
        loading.value = false;
    }
}

function resetForm() {
    form.value = { jenis_reject: '', proses: 'WELDING', is_active: true };
    isEditing.value = false;
    editingId.value = null;
}

function editRow(item: MasterReject) {
    isEditing.value = true;
    editingId.value = item.id;
    form.value = { jenis_reject: item.jenis_reject, proses: item.proses, is_active: item.is_active };
    successMessage.value = '';
    errorMessage.value = '';
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

async function save() {
    errorMessage.value = '';
    successMessage.value = '';
    if (!form.value.jenis_reject.trim()) { errorMessage.value = 'Jenis reject wajib diisi.'; return; }
    saving.value = true;
    try {
        const payload = {
            jenis_reject: form.value.jenis_reject.trim(),
            proses: form.value.proses,
            is_active: form.value.is_active,
        };
        if (isEditing.value && editingId.value !== null) {
            await axios.put(`/api/master-rejects/${editingId.value}`, payload);
            successMessage.value = 'Master reject berhasil diperbarui.';
        } else {
            await axios.post('/api/master-rejects', payload);
            successMessage.value = 'Master reject berhasil ditambahkan.';
        }
        resetForm();
        await getData();
    } catch (e: any) {
        const errors = e.response?.data?.errors;
        if (errors) {
            const first = Object.values(errors)[0] as any;
            errorMessage.value = Array.isArray(first) ? first[0] : String(first);
        } else {
            errorMessage.value = e.response?.data?.message ?? 'Gagal menyimpan master reject.';
        }
    } finally {
        saving.value = false;
    }
}

async function removeRow(item: MasterReject) {
    const ok = window.confirm(`Hapus master reject "${item.jenis_reject}" (${item.proses})?`);
    if (!ok) return;
    errorMessage.value = '';
    successMessage.value = '';
    try {
        await axios.delete(`/api/master-rejects/${item.id}`);
        successMessage.value = 'Master reject berhasil dihapus.';
        if (editingId.value === item.id) resetForm();
        await getData();
    } catch (e: any) {
        errorMessage.value = e.response?.data?.message ?? 'Gagal menghapus master reject.';
    }
}

function badgeProses(p: string) {
    if (p === 'SEMUA') return 'bg-purple-100 text-purple-700';
    if (p === 'WELDING') return 'bg-blue-100 text-blue-700';
    return 'bg-orange-100 text-orange-700';
}

onMounted(getData);
</script>

<template>
    <div class="min-h-screen bg-gray-100 p-6">
        <div class="mx-auto max-w-6xl">
            <div class="mb-6">
                <h1 class="text-2xl font-bold text-gray-800">MASTER REJECT</h1>
                <p class="mt-1 text-sm text-gray-500">
                    Master jenis reject untuk pengelompokan pareto. Pilih proses STAMPING/WELDING, atau SEMUA jika berlaku untuk keduanya.
                </p>
            </div>

            <div v-if="successMessage" class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">{{ successMessage }}</div>
            <div v-if="errorMessage" class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ errorMessage }}</div>

            <div class="mb-6 rounded-xl bg-white p-6 shadow-sm">
                <div class="mb-4 flex items-center justify-between gap-4">
                    <h2 class="text-lg font-semibold text-gray-800">{{ isEditing ? 'Edit Master Reject' : 'Tambah Master Reject' }}</h2>
                    <button v-if="isEditing" type="button" class="inline-flex items-center gap-2 rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50" @click="resetForm">
                        <X class="h-4 w-4" /> Batal Edit
                    </button>
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-700">Jenis Reject <span class="text-red-500">*</span></label>
                        <input v-model="form.jenis_reject" type="text" placeholder="Contoh: PENYOK" class="h-11 w-full rounded-lg border border-gray-300 px-3 text-sm text-gray-800 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100" @keyup.enter="save" />
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-700">Proses Reject <span class="text-red-500">*</span></label>
                        <select v-model="form.proses" class="h-11 w-full rounded-lg border border-gray-300 px-3 text-sm text-gray-800 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                            <option value="STAMPING">STAMPING</option>
                            <option value="WELDING">WELDING</option>
                            <option value="SEMUA">SEMUA (Stamping & Welding)</option>
                        </select>
                        <p class="mt-1 text-xs text-gray-500">Pilih SEMUA jika jenis reject ini berlaku untuk kedua proses.</p>
                    </div>
                    <div class="flex items-end">
                        <label class="inline-flex h-11 items-center gap-2 text-sm text-gray-700">
                            <input v-model="form.is_active" type="checkbox" class="h-4 w-4 rounded border-gray-300" />
                            Aktif (tampil di pilihan input)
                        </label>
                    </div>
                </div>

                <div class="mt-5 flex flex-wrap gap-3">
                    <button type="button" class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-60" :disabled="saving" @click="save">
                        <Plus v-if="!isEditing" class="h-4 w-4" />
                        <Pencil v-else class="h-4 w-4" />
                        {{ saving ? 'Menyimpan...' : isEditing ? 'Update Master Reject' : 'Simpan Master Reject' }}
                    </button>
                    <button type="button" class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50" @click="resetForm">
                        <RotateCcw class="h-4 w-4" /> Reset Form
                    </button>
                </div>
            </div>

            <div class="mb-6">
                <ImportExcel
                    title="Import Master Reject dari Excel"
                    template-name="template-master-reject"
                    :columns="importColumns"
                    endpoint="/api/master-rejects/import"
                    @imported="getData()"
                />
            </div>

            <div class="rounded-xl bg-white p-6 shadow-sm">
                <div class="mb-4 flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                    <div>
                        <h2 class="text-lg font-semibold text-gray-800">Daftar Master Reject</h2>
                        <p class="text-sm text-gray-500">Total: {{ rows.length }} data</p>
                    </div>
                    <div class="flex w-full flex-col gap-3 md:w-auto md:flex-row">
                        <input v-model="search" type="text" placeholder="Cari jenis reject / proses..." class="h-11 w-full rounded-lg border border-gray-300 px-3 text-sm text-gray-800 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100 md:w-80" @keyup.enter="getData" />
                        <button type="button" class="inline-flex items-center justify-center gap-2 rounded-lg bg-gray-800 px-4 py-2.5 text-sm font-medium text-white hover:bg-gray-900" @click="getData">
                            <Search class="h-4 w-4" /> Cari
                        </button>
                        <button type="button" class="inline-flex items-center justify-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50" @click="search=''; getData()">Reset</button>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full border-collapse text-sm">
                        <thead>
                            <tr class="bg-gray-50 text-left text-gray-700">
                                <th class="border-b px-4 py-3 font-semibold">No</th>
                                <th class="border-b px-4 py-3 font-semibold">Jenis Reject</th>
                                <th class="border-b px-4 py-3 font-semibold">Proses</th>
                                <th class="border-b px-4 py-3 font-semibold">Status</th>
                                <th class="border-b px-4 py-3 font-semibold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-if="loading"><td colspan="5" class="px-4 py-6 text-center text-gray-500">Memuat data...</td></tr>
                            <tr v-else-if="rows.length === 0"><td colspan="5" class="px-4 py-6 text-center text-gray-500">Data master reject belum tersedia.</td></tr>
                            <tr v-for="(item, index) in paginated" :key="item.id" class="hover:bg-gray-50">
                                <td class="border-b px-4 py-3 text-gray-700">{{ startData + index }}</td>
                                <td class="border-b px-4 py-3 font-medium text-gray-800">{{ item.jenis_reject }}</td>
                                <td class="border-b px-4 py-3">
                                    <span :class="['inline-flex rounded-full px-2.5 py-1 text-xs font-semibold', badgeProses(item.proses)]">{{ item.proses }}</span>
                                </td>
                                <td class="border-b px-4 py-3">
                                    <span :class="['inline-flex rounded-full px-2.5 py-1 text-xs font-semibold', item.is_active ? 'bg-green-100 text-green-700' : 'bg-gray-200 text-gray-600']">{{ item.is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                </td>
                                <td class="border-b px-4 py-3">
                                    <div class="flex flex-wrap gap-2">
                                        <button type="button" class="inline-flex items-center gap-1 rounded-lg bg-amber-500 px-3 py-2 text-xs font-medium text-white hover:bg-amber-600" @click="editRow(item)"><Pencil class="h-3.5 w-3.5" /> Edit</button>
                                        <button type="button" class="inline-flex items-center gap-1 rounded-lg bg-red-600 px-3 py-2 text-xs font-medium text-white hover:bg-red-700" @click="removeRow(item)"><Trash2 class="h-3.5 w-3.5" /> Hapus</button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <TablePagination :page="currentPage" :total-pages="totalPages" :start-data="startData" :end-data="endData" :total="rows.length" @update:page="changePage" />
            </div>
        </div>
    </div>
</template>
