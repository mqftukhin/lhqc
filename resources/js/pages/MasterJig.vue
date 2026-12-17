<script setup lang="ts">
import { ref, onMounted, computed } from 'vue';
import axios from 'axios';
import { Pencil, Plus, RotateCcw, Search, Trash2, X } from '@lucide/vue';

interface MasterJig {
    id: number;
    kode_jig: string;
    part_number: string;
    part_name: string;
    customer: string | null;
    tool_inspect: string;
    method_inspect: string | null;
    strokes: number;
}

interface MasterJigForm {
    kode_jig: string;
    part_number: string;
    part_name: string;
    customer: string;
    tool_inspect: string;
    method_inspect: string;
    strokes: number | string;
}

const masterJigs = ref<MasterJig[]>([]);

const loading = ref(false);
const saving = ref(false);

const errorMessage = ref('');
const successMessage = ref('');

const search = ref('');
// Pagination
const currentPage = ref(1);
const perPage = 10;

const totalPages = computed(() => {
    return Math.max(1, Math.ceil(masterJigs.value.length / perPage));
});

const paginatedJigs = computed(() => {
    const start = (currentPage.value - 1) * perPage;

    return masterJigs.value.slice(start, start + perPage);
});

const startData = computed(() => {
    if (masterJigs.value.length === 0) return 0;

    return (currentPage.value - 1) * perPage + 1;
});

const endData = computed(() => {
    return Math.min(currentPage.value * perPage, masterJigs.value.length);
});

function changePage(page: number) {
    if (page < 1 || page > totalPages.value) return;

    currentPage.value = page;
}

const isEditing = ref(false);
const editingId = ref<number | null>(null);

const emptyForm = (): MasterJigForm => ({
    kode_jig: '',
    part_number: '',
    part_name: '',
    customer: '',
    tool_inspect: '',
    method_inspect: '',
    strokes: '',
});

const form = ref<MasterJigForm>(emptyForm());

// Ambil Data Master Jig
async function getMasterJigs() {
    loading.value = true;
    errorMessage.value = '';

    try {
        const response = await axios.get('/api/master-jigs', {
            params: {
                search: search.value || undefined,
            },
        });

        masterJigs.value = response.data.data ?? [];
    } catch (error: any) {
        errorMessage.value =
            error.response?.data?.message ?? 'Gagal mengambil data master jig.';
    } finally {
        loading.value = false;
    }
}

function cariData() {
    currentPage.value = 1;
    getMasterJigs();
}

function resetSearch() {
    search.value = '';
    currentPage.value = 1;
    getMasterJigs();
}

// Reset Form
function resetForm() {
    form.value = emptyForm();

    isEditing.value = false;
    editingId.value = null;
}

// Edit
function editMasterJig(item: MasterJig) {
    isEditing.value = true;
    editingId.value = item.id;

    form.value = {
        kode_jig: item.kode_jig,
        part_number: item.part_number,
        part_name: item.part_name,
        customer: item.customer ?? '',
        tool_inspect: item.tool_inspect,
        method_inspect: item.method_inspect ?? '',
        strokes: item.strokes,
    };

    successMessage.value = '';
    errorMessage.value = '';

    window.scrollTo({
        top: 0,
        behavior: 'smooth',
    });
}

// Simpan / Update
async function simpanMasterJig() {
    errorMessage.value = '';
    successMessage.value = '';

    if (!form.value.kode_jig.trim()) {
        errorMessage.value = 'Kode Jig wajib diisi.';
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

    if (!form.value.tool_inspect.trim()) {
        errorMessage.value = 'Tool inspect wajib diisi.';
        return;
    }

    const strokes = Number(form.value.strokes);

    if (!Number.isFinite(strokes) || strokes < 0) {
        errorMessage.value = 'Strokes harus berupa angka 0 atau lebih.';
        return;
    }

    saving.value = true;

    try {
        const payload = {
            kode_jig: form.value.kode_jig.trim(),
            part_number: form.value.part_number.trim(),
            part_name: form.value.part_name.trim(),
            customer: form.value.customer.trim() || null,
            tool_inspect: form.value.tool_inspect.trim(),
            method_inspect: form.value.method_inspect.trim() || null,
            strokes: Math.trunc(strokes),
        };

        if (isEditing.value && editingId.value !== null) {
            await axios.put(`/api/master-jigs/${editingId.value}`, payload);

            successMessage.value = 'Master jig berhasil diperbarui.';
        } else {
            await axios.post('/api/master-jigs', payload);

            successMessage.value = 'Master jig berhasil ditambahkan.';
        }

        resetForm();
        await getMasterJigs();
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
                error.response?.data?.message ?? 'Gagal menyimpan master jig.';
        }
    } finally {
        saving.value = false;
    }
}

// Delete
async function hapusMasterJig(item: MasterJig) {
    const yakin = window.confirm(
        `Apakah Anda yakin ingin menghapus master jig "${item.kode_jig}"?`,
    );

    if (!yakin) return;

    errorMessage.value = '';
    successMessage.value = '';

    try {
        await axios.delete(`/api/master-jigs/${item.id}`);

        successMessage.value = 'Master jig berhasil dihapus.';

        await getMasterJigs();
    } catch (error: any) {
        errorMessage.value =
            error.response?.data?.message ?? 'Master jig gagal dihapus.';
    }
}

// Lifecycle
onMounted(() => {
    getMasterJigs();
});
</script>

<template>
    <div class="min-h-screen bg-gray-100 p-4 md:p-6">
        <div class="mx-auto max-w-7xl">
            <!-- Header -->
            <div class="mb-6">
                <h1 class="text-2xl font-bold text-gray-800">Master Jig</h1>

                <p class="mt-1 text-sm text-gray-500">
                    Kelola data master jig inspection dan total strokes.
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

            <!-- Form -->
            <div class="mb-6 rounded-xl bg-white p-5 shadow-sm md:p-6">
                <div class="mb-5 flex items-center justify-between">
                    <div>
                        <h2 class="text-lg font-semibold text-gray-800">
                            {{
                                isEditing
                                    ? 'Edit Master Jig'
                                    : 'Tambah Master Jig'
                            }}
                        </h2>

                        <p class="mt-1 text-sm text-gray-500">
                            {{
                                isEditing
                                    ? 'Perbarui data master jig.'
                                    : 'Tambahkan data jig baru.'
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

                <div
                    class="grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3"
                >
                    <!-- Kode Jig -->
                    <div>
                        <label
                            class="mb-1 block text-sm font-medium text-gray-700"
                        >
                            Kode Jig <span class="text-red-500">*</span>
                        </label>

                        <input
                            v-model="form.kode_jig"
                            type="text"
                            placeholder="Kode Jig (contoh: 5000322)"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-900 outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                        />

                        <p class="mt-1 text-xs text-gray-500">
                            3 angka terakhir menjadi parent kode acuan ke Master
                            Part (contoh: 5000322 &rarr; 322).
                        </p>
                    </div>

                    <!-- Part Number -->
                    <div>
                        <label
                            class="mb-1 block text-sm font-medium text-gray-700"
                        >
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
                        <label
                            class="mb-1 block text-sm font-medium text-gray-700"
                        >
                            Part Name <span class="text-red-500">*</span>
                        </label>

                        <input
                            v-model="form.part_name"
                            type="text"
                            placeholder="Nama part"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-900 outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                        />
                    </div>

                    <!-- Customer -->
                    <div>
                        <label
                            class="mb-1 block text-sm font-medium text-gray-700"
                        >
                            Customer
                        </label>

                        <input
                            v-model="form.customer"
                            type="text"
                            placeholder="Customer"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-900 outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                        />
                    </div>

                    <!-- Tool Inspect -->
                    <div>
                        <label
                            class="mb-1 block text-sm font-medium text-gray-700"
                        >
                            Tool Inspect <span class="text-red-500">*</span>
                        </label>

                        <input
                            v-model="form.tool_inspect"
                            type="text"
                            placeholder="Tool / jig inspect"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-900 outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                        />
                    </div>

                    <!-- Strokes -->
                    <div>
                        <label
                            class="mb-1 block text-sm font-medium text-gray-700"
                        >
                            Strokes <span class="text-red-500">*</span>
                        </label>

                        <input
                            v-model="form.strokes"
                            type="number"
                            min="0"
                            step="1"
                            placeholder="Total strokes"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-900 outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                        />
                    </div>

                    <!-- Method Inspect -->
                    <div class="md:col-span-2 lg:col-span-3">
                        <label
                            class="mb-1 block text-sm font-medium text-gray-700"
                        >
                            Method Inspect
                        </label>

                        <textarea
                            v-model="form.method_inspect"
                            rows="3"
                            placeholder="Metode inspeksi"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-900 outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                        ></textarea>
                    </div>
                </div>

                <!-- Form Buttons -->
                <div
                    class="mt-6 flex justify-end gap-3 border-t border-gray-200 pt-5"
                >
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
                        @click="simpanMasterJig"
                    >
                        <Plus v-if="!isEditing" class="h-4 w-4" />
                        <Pencil v-else class="h-4 w-4" />

                        {{
                            saving
                                ? 'Menyimpan...'
                                : isEditing
                                  ? 'Update Master Jig'
                                  : 'Tambah Master Jig'
                        }}
                    </button>
                </div>
            </div>

            <!-- Table -->
            <div class="rounded-xl bg-white p-5 shadow-sm md:p-6">
                <!-- Table Header -->
                <div
                    class="mb-5 flex flex-col gap-4 md:flex-row md:items-center md:justify-between"
                >
                    <div>
                        <h2 class="text-lg font-semibold text-gray-800">
                            Daftar Master Jig
                        </h2>
                    </div>

                    <!-- Search -->
                    <div class="flex flex-wrap gap-2">
                        <div class="relative">
                            <Search
                                class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-gray-400"
                            />

                            <input
                                v-model="search"
                                type="text"
                                placeholder="Cari kode, nama, tool..."
                                class="w-full rounded-lg border border-gray-300 py-2 pr-3 pl-9 text-sm text-gray-900 outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 md:w-64"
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
                    <table class="w-full min-w-[1200px] text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th
                                    class="px-4 py-3 text-left font-semibold text-gray-700"
                                >
                                    No
                                </th>

                                <th
                                    class="px-4 py-3 text-left font-semibold text-gray-700"
                                >
                                    Kode Jig
                                </th>

                                <th
                                    class="px-4 py-3 text-left font-semibold text-gray-700"
                                >
                                    Part Number
                                </th>

                                <th
                                    class="px-4 py-3 text-left font-semibold text-gray-700"
                                >
                                    Part Name
                                </th>

                                <th
                                    class="px-4 py-3 text-left font-semibold text-gray-700"
                                >
                                    Customer
                                </th>

                                <th
                                    class="px-4 py-3 text-left font-semibold text-gray-700"
                                >
                                    Tool Inspect
                                </th>

                                <th
                                    class="px-4 py-3 text-left font-semibold text-gray-700"
                                >
                                    Method Inspect
                                </th>

                                <th
                                    class="px-4 py-3 text-right font-semibold text-gray-700"
                                >
                                    Strokes
                                </th>

                                <th
                                    class="px-4 py-3 text-center font-semibold text-gray-700"
                                >
                                    Action
                                </th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-200">
                            <!-- Loading -->
                            <tr v-if="loading">
                                <td
                                    colspan="9"
                                    class="px-4 py-8 text-center text-gray-500"
                                >
                                    Memuat data...
                                </td>
                            </tr>

                            <!-- Empty -->
                            <tr v-else-if="masterJigs.length === 0">
                                <td
                                    colspan="9"
                                    class="px-4 py-8 text-center text-gray-500"
                                >
                                    Data master jig belum tersedia.
                                </td>
                            </tr>

                            <!-- Data -->
                            <tr
                                v-for="(item, index) in paginatedJigs"
                                v-else
                                :key="item.id"
                                class="hover:bg-gray-50"
                            >
                                <td class="px-4 py-3 text-gray-700">
                                    {{ startData + index }}
                                </td>

                                <td class="px-4 py-3 font-medium text-gray-900">
                                    {{ item.kode_jig }}
                                </td>

                                <td class="px-4 py-3 text-gray-700">
                                    {{ item.part_number }}
                                </td>

                                <td class="px-4 py-3 text-gray-700">
                                    {{ item.part_name }}
                                </td>

                                <td class="px-4 py-3 text-gray-700">
                                    {{ item.customer || '-' }}
                                </td>

                                <td class="px-4 py-3 text-gray-700">
                                    {{ item.tool_inspect }}
                                </td>

                                <td class="px-4 py-3 text-gray-700">
                                    {{ item.method_inspect || '-' }}
                                </td>

                                <td
                                    class="px-4 py-3 text-right font-medium text-gray-700"
                                >
                                    {{ item.strokes.toLocaleString('id-ID') }}
                                </td>

                                <td class="px-4 py-3">
                                    <div class="flex justify-center gap-2">
                                        <button
                                            type="button"
                                            title="Edit"
                                            class="rounded-lg border border-blue-200 bg-blue-50 p-2 text-blue-600 hover:bg-blue-100"
                                            @click="editMasterJig(item)"
                                        >
                                            <Pencil class="h-4 w-4" />
                                        </button>

                                        <button
                                            type="button"
                                            title="Hapus"
                                            class="rounded-lg border border-red-200 bg-red-50 p-2 text-red-600 hover:bg-red-100"
                                            @click="hapusMasterJig(item)"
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
                            {{ masterJigs.length }}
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
                        <span
                            class="px-3 py-2 text-sm font-medium text-gray-700"
                        >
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
        </div>
    </div>
</template>
