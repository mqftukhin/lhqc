
<script setup lang="ts">
import { ref, onMounted, computed } from 'vue';
import axios from 'axios';
import ImportExcel from '@/components/ImportExcel.vue';
import type { ImportColumn } from '@/components/ImportExcel.vue';
import {
    Pencil,
    Plus,
    RotateCcw,
    Search,
    Trash2,
    X,
} from '@lucide/vue';

interface MasterPart {
    id: number;
    kode_part: string;
    parent_kode: string | null;
    part_number: string;
    part_name: string;
    project: string | null;
    customer: string | null;
    proses: string | null;
    line: string | null;
}

interface MasterPartForm {
    kode_part: string;
    parent_kode: string;
    part_number: string;
    part_name: string;
    project: string;
    customer: string;
    proses: string;
    line: string;
}

// Kolom template import Excel
const importColumns: ImportColumn[] = [
    { key: 'kode_part', label: 'Kode Part', required: true, example: 'FS202-W' },
    { key: 'parent_kode', label: 'Parent Kode', example: 'FS202' },
    { key: 'part_number', label: 'Part Number', required: true, example: '12345-ABC-000' },
    { key: 'part_name', label: 'Part Name', required: true, example: 'Bracket Front' },
    { key: 'project', label: 'Project', required: true, example: 'Project A' },
    { key: 'customer', label: 'Customer', required: true, example: 'Customer A' },
    { key: 'proses', label: 'Proses', required: true, example: 'WELDING' },
    { key: 'line', label: 'Line', example: 'Line 1' },
];

const masterParts = ref<MasterPart[]>([]);

const loading = ref(false);
const saving = ref(false);

const errorMessage = ref('');
const successMessage = ref('');

const search = ref('');
// Pagination
const currentPage = ref(1);
const perPage = 10;

const totalPages = computed(() => {
    return Math.max(1, Math.ceil(masterParts.value.length / perPage));
});

const paginatedParts = computed(() => {
    const start = (currentPage.value - 1) * perPage;

    return masterParts.value.slice(start, start + perPage);
});

const startData = computed(() => {
    if (masterParts.value.length === 0) return 0;

    return (currentPage.value - 1) * perPage + 1;
});

const endData = computed(() => {
    return Math.min(
        currentPage.value * perPage,
        masterParts.value.length,
    );
});

function changePage(page: number) {
    if (page < 1 || page > totalPages.value) return;

    currentPage.value = page;
}

const isEditing = ref(false);
const editingId = ref<number | null>(null);

const emptyForm = (): MasterPartForm => ({
    kode_part: '',
    parent_kode: '',
    part_number: '',
    part_name: '',
    project: '',
    customer: '',
    proses: '',
    line: '',
});

const form = ref<MasterPartForm>(emptyForm());

// Ambil Data Master Part
async function getMasterParts() {
    loading.value = true;
    errorMessage.value = '';

    try {
        const response = await axios.get('/api/master-parts', {
            params: {
                search: search.value || undefined,
            },
        });

        masterParts.value = response.data.data ?? [];
    } catch (error: any) {
        errorMessage.value =
            error.response?.data?.message ??
            'Gagal mengambil data master part.';
    } finally {
        loading.value = false;
    }
}

function cariData() {
    currentPage.value = 1;
    getMasterParts();
}

function resetSearch() {
    search.value = '';
    currentPage.value = 1;
    getMasterParts();
}

// Reset Form
function resetForm() {
    form.value = emptyForm();

    isEditing.value = false;
    editingId.value = null;
}

// Edit
function editMasterPart(item: MasterPart) {
    isEditing.value = true;
    editingId.value = item.id;

    form.value = {
        kode_part: item.kode_part,
        parent_kode: item.parent_kode ?? '',
        part_number: item.part_number,
        part_name: item.part_name,
        project: item.project ?? '',
        customer: item.customer ?? '',
        proses: item.proses ?? '',
        line: item.line ?? '',
    };

    successMessage.value = '';
    errorMessage.value = '';

    window.scrollTo({
        top: 0,
        behavior: 'smooth',
    });
}

// Simpan / Update
async function simpanMasterPart() {
    errorMessage.value = '';
    successMessage.value = '';

    if (!form.value.kode_part.trim()) {
        errorMessage.value = 'Kode part wajib diisi.';
        return;
    }

    if (!form.value.part_number.trim()) {
        errorMessage.value = 'Part number wajib diisi.';
        return;
    }

    if (!form.value.part_name.trim()) {
        errorMessage.value = 'Part name wajib diisi.';
        return;
    }

    saving.value = true;

    try {
        const payload = {
            kode_part: form.value.kode_part.trim(),
            parent_kode: form.value.parent_kode.trim() || null,
            part_number: form.value.part_number.trim(),
            part_name: form.value.part_name.trim(),
            project: form.value.project.trim() || null,
            customer: form.value.customer.trim() || null,
            proses: form.value.proses.trim() || null,
            line: form.value.line.trim() || null,
        };

        if (isEditing.value && editingId.value !== null) {
            await axios.put(
                `/api/master-parts/${editingId.value}`,
                payload
            );

            successMessage.value =
                'Master part berhasil diperbarui.';
        } else {
            await axios.post(
                '/api/master-parts',
                payload
            );

            successMessage.value =
                'Master part berhasil ditambahkan.';
        }

        resetForm();
        await getMasterParts();
    } catch (error: any) {
        if (error.response?.status === 422) {
            const errors = error.response?.data?.errors;

            if (errors) {
                const firstError = Object.values(errors)[0];

                errorMessage.value = Array.isArray(firstError)
                    ? String(firstError[0])
                    : String(firstError);
            } else {
                errorMessage.value =
                    error.response?.data?.message ??
                    'Data yang dimasukkan tidak valid.';
            }
        } else {
            errorMessage.value =
                error.response?.data?.message ??
                'Gagal menyimpan master part.';
        }
    } finally {
        saving.value = false;
    }
}

// Delete
async function hapusMasterPart(item: MasterPart) {
    const yakin = window.confirm(
        `Apakah Anda yakin ingin menghapus master part "${item.kode_part}"?`
    );

    if (!yakin) return;

    errorMessage.value = '';
    successMessage.value = '';

    try {
        await axios.delete(`/api/master-parts/${item.id}`);

        successMessage.value =
            'Master part berhasil dihapus.';

        await getMasterParts();
    } catch (error: any) {
        errorMessage.value =
            error.response?.data?.message ??
            'Master part gagal dihapus.';
    }
}

// Lifecycle
onMounted(() => {
    getMasterParts();
});
</script>

<template>
    <div class="min-h-screen bg-gray-100 p-4 md:p-6">
        <div class="mx-auto max-w-7xl">

            <!-- Header -->
            <div class="mb-6">
                <h1 class="text-2xl font-bold text-gray-800">
                    Master Part
                </h1>

                <p class="mt-1 text-sm text-gray-500">
                    Kelola data master part.
                </p>
            </div>

            <!-- Message -->
            <div
                v-if="successMessage"
                class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-700"
            >
                {{ successMessage }}
            </div>

            <div
                v-if="errorMessage"
                class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700"
            >
                {{ errorMessage }}
            </div>

            <!-- Table -->
            <div class="mb-6 rounded-xl bg-white p-5 shadow-sm md:p-6">

                <!-- Table Header -->
                <div class="mb-5 flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                    <div>
                        <h2 class="text-lg font-semibold text-gray-800">
                            Daftar Master Part
                        </h2>
                    </div>

                    <!-- Search -->
                    <div class="flex flex-wrap gap-2">
                        <div class="relative">
                            <Search
                                class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
                            />

                            <input
                                v-model="search"
                                type="text"
                                placeholder="Cari kode, nama, line..."
                                class="w-full rounded-lg border border-gray-300 py-2 pl-9 pr-3 text-sm text-gray-900 outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 md:w-64"
                                @keyup.enter="cariData"
                            />
                        </div>

                        <button
                            type="button"
                            class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700"
                            @click="cariData"
                        >
                            Cari
                        </button>

                        <button
                            type="button"
                            title="Reset"
                            class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-gray-600 hover:bg-gray-50"
                            @click="resetSearch"
                        >
                            <RotateCcw class="h-4 w-4" />
                        </button>
                    </div>
                </div>

                <!-- Table -->
                <div class="overflow-x-auto rounded-lg border border-gray-200">
                    <table class="min-w-[1550px] w-full text-sm">

                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold text-gray-700">
                                    No
                                </th>

                                <th class="px-4 py-3 text-left font-semibold text-gray-700">
                                    Kode Part
                                </th>

                                <th class="px-4 py-3 text-left font-semibold text-gray-700">
                                    Parent Kode
                                </th>

                                <th class="px-4 py-3 text-left font-semibold text-gray-700">
                                    Part Number
                                </th>

                                <th class="px-4 py-3 text-left font-semibold text-gray-700">
                                    Part Name
                                </th>

                                <th class="px-4 py-3 text-left font-semibold text-gray-700">
                                    Project
                                </th>

                                <th class="px-4 py-3 text-left font-semibold text-gray-700">
                                    Customer
                                </th>

                                <th class="px-4 py-3 text-left font-semibold text-gray-700">
                                    Proses
                                </th>

                                <th class="px-4 py-3 text-left font-semibold text-gray-700">
                                    Line
                                </th>

                                <th class="px-4 py-3 text-center font-semibold text-gray-700">
                                    Action
                                </th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-200">

                            <!-- Loading -->
                            <tr v-if="loading">
                                <td
                                    colspan="10"
                                    class="px-4 py-8 text-center text-gray-500"
                                >
                                    Memuat data...
                                </td>
                            </tr>

                            <!-- Empty -->
                            <tr v-else-if="masterParts.length === 0">
                                <td
                                    colspan="10"
                                    class="px-4 py-8 text-center text-gray-500"
                                >
                                    Data master part belum tersedia.
                                </td>
                            </tr>

                            <!-- Data -->
                            <tr
                                v-for="(item, index) in paginatedParts"
                                v-else
                                :key="item.id"
                                class="hover:bg-gray-50"
                            >
                                <td class="px-4 py-3 text-gray-700">
                                    {{ startData + index }}
                                </td>

                                <td class="px-4 py-3 font-medium text-gray-900">
                                    {{ item.kode_part }}
                                </td>

                                <td class="px-4 py-3 text-gray-700">
                                    {{ item.parent_kode || '-' }}
                                </td>

                                <td class="px-4 py-3 text-gray-700">
                                    {{ item.part_number }}
                                </td>

                                <td class="px-4 py-3 text-gray-700">
                                    {{ item.part_name }}
                                </td>

                                <td class="px-4 py-3 text-gray-700">
                                    {{ item.project || '-' }}
                                </td>

                                <td class="px-4 py-3 text-gray-700">
                                    {{ item.customer || '-' }}
                                </td>

                                <td class="px-4 py-3 text-gray-700">
                                    {{ item.proses || '-' }}
                                </td>

                                <td class="px-4 py-3 font-medium text-gray-700">
                                    {{ item.line || '-' }}
                                </td>

                                <td class="px-4 py-3">
                                    <div class="flex justify-center gap-2">

                                        <button
                                            type="button"
                                            title="Edit"
                                            class="rounded-lg border border-blue-200 bg-blue-50 p-2 text-blue-600 hover:bg-blue-100"
                                            @click="editMasterPart(item)"
                                        >
                                            <Pencil class="h-4 w-4" />
                                        </button>

                                        <button
                                            type="button"
                                            title="Hapus"
                                            class="rounded-lg border border-red-200 bg-red-50 p-2 text-red-600 hover:bg-red-100"
                                            @click="hapusMasterPart(item)"
                                        >
                                            <Trash2 class="h-4 w-4" />
                                        </button>

                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                            <!-- Pagination -->
                <div
                    class="mt-5 flex flex-col gap-4 border-t border-gray-200 pt-4 sm:flex-row sm:items-center sm:justify-between"
                >
                    <!-- Informasi Data -->
                    <div class="text-sm text-gray-500">
                        Menampilkan
                        <span class="font-semibold text-gray-700">
                            {{ startData }}–{{ endData }}
                        </span>
                        dari
                        <span class="font-semibold text-gray-700">
                            {{ masterParts.length }}
                        </span>
                        data
                    </div>

                    <!-- Tombol Pagination -->
                    <div class="flex items-center justify-end gap-2">

                        <!-- Previous -->
                        <button
                            type="button"
                            :disabled="currentPage === 1"
                            class="rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40"
                            @click="changePage(currentPage - 1)"
                        >
                            Previous
                        </button>

                        <!-- Halaman -->
                        <span class="px-3 py-2 text-sm font-medium text-gray-700">
                            {{ currentPage }} / {{ totalPages }}
                        </span>

                        <!-- Next -->
                        <button
                            type="button"
                            :disabled="currentPage >= totalPages"
                            class="rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40"
                            @click="changePage(currentPage + 1)"
                        >
                            Next
                        </button>

                    </div>
                </div>
            </div>

            <!-- Import Excel -->
            <ImportExcel
                title="Master Part"
                endpoint="/api/master-parts/import"
                template-name="Template_Import_Master_Part.xlsx"
                :columns="importColumns"
                @imported="getMasterParts"
            />

            <!-- Form -->
            <div class="mb-6 rounded-xl bg-white p-5 shadow-sm md:p-6">

                <div class="mb-5 flex items-center justify-between">
                    <div>
                        <h2 class="text-lg font-semibold text-gray-800">
                            {{ isEditing ? 'Edit Master Part' : 'Tambah Master Part' }}
                        </h2>

                        <p class="mt-1 text-sm text-gray-500">
                            {{
                                isEditing
                                    ? 'Perbarui data master part.'
                                    : 'Tambahkan data part baru.'
                            }}
                        </p>
                    </div>

                    <button
                        v-if="isEditing"
                        type="button"
                        class="flex items-center gap-2 rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
                        @click="resetForm"
                    >
                        <X class="h-4 w-4" />
                        Batal Edit
                    </button>
                </div>

                <div class="grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3">

                    <!-- Kode Part -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">
                            Kode Part <span class="text-red-500">*</span>
                        </label>

                        <input
                            v-model="form.kode_part"
                            type="text"
                            placeholder="Kode part"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-900 outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                        />
                    </div>

                    <!-- Parent Kode -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">
                            Parent Kode
                        </label>

                        <input
                            v-model="form.parent_kode"
                            type="text"
                            placeholder="Parent kode"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-900 outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                        />
                    </div>

                    <!-- Part Number -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">
                            Part Number <span class="text-red-500">*</span>
                        </label>

                        <input
                            v-model="form.part_number"
                            type="text"
                            placeholder="Part number"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-900 outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                        />
                    </div>

                    <!-- Part Name -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">
                            Part Name <span class="text-red-500">*</span>
                        </label>

                        <input
                            v-model="form.part_name"
                            type="text"
                            placeholder="Nama part"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-900 outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                        />
                    </div>

                    <!-- Project -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">
                            Project
                        </label>

                        <input
                            v-model="form.project"
                            type="text"
                            placeholder="Project"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-900 outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                        />
                    </div>

                    <!-- Customer -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">
                            Customer
                        </label>

                        <input
                            v-model="form.customer"
                            type="text"
                            placeholder="Customer"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-900 outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                        />
                    </div>

                    <!-- Proses -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">
                            Proses
                        </label>

                        <input
                            v-model="form.proses"
                            type="text"
                            placeholder="Proses"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-900 outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                        />
                    </div>

                    <!-- Line -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">
                            Line
                        </label>

                        <input
                            v-model="form.line"
                            type="text"
                            placeholder="Line"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-900 outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                        />
                    </div>
                </div>

                <!-- Form Buttons -->
                <div class="mt-6 flex justify-end gap-3 border-t border-gray-200 pt-5">

                    <button
                        type="button"
                        :disabled="saving"
                        class="rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50"
                        @click="resetForm"
                    >
                        Reset
                    </button>

                    <button
                        type="button"
                        class="flex items-center gap-2 rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50"
                        :disabled="saving"
                        @click="simpanMasterPart"
                    >
                        <Plus v-if="!isEditing" class="h-4 w-4" />
                        <Pencil v-else class="h-4 w-4" />

                        {{
                            saving
                                ? 'Menyimpan...'
                                : isEditing
                                    ? 'Update Master Part'
                                    : 'Tambah Master Part'
                        }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
