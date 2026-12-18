<script setup lang="ts">
import { onMounted, ref } from 'vue';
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
import TablePagination from '@/components/TablePagination.vue';
import { useTablePagination } from '@/composables/useTablePagination';

// Kolom template import Excel
const importColumns: ImportColumn[] = [
    { key: 'id_op', label: 'ID OP', required: true, example: 'OP001' },
    { key: 'name_op', label: 'Name OP', required: true, example: 'Budi Santoso' },
];

interface MasterOp {
    id: number;
    id_op: string;
    name_op: string;
}

interface MasterOpForm {
    id_op: string;
    name_op: string;
}

const masterOps = ref<MasterOp[]>([]);

const {
    currentPage,
    totalPages,
    paginated,
    startData,
    endData,
    changePage,
    resetPage,
} = useTablePagination(masterOps);

const loading = ref(false);
const saving = ref(false);

const search = ref('');

const errorMessage = ref('');
const successMessage = ref('');

const isEditing = ref(false);
const editingId = ref<number | null>(null);

const form = ref<MasterOpForm>({
    id_op: '',
    name_op: '',
});

/*
|--------------------------------------------------------------------------
| Ambil Data Master OP
|--------------------------------------------------------------------------
*/

async function getMasterOps() {
    loading.value = true;
    errorMessage.value = '';

    try {
        const response = await axios.get('/api/master-ops', {
            params: {
                search: search.value || undefined,
            },
        });

        masterOps.value = response.data.data ?? [];
        resetPage();
    } catch (error: any) {
        errorMessage.value =
            error.response?.data?.message ??
            'Gagal mengambil data master operator.';
    } finally {
        loading.value = false;
    }
}

/*
|--------------------------------------------------------------------------
| Search
|--------------------------------------------------------------------------
*/

function cariData() {
    getMasterOps();
}

/*
|--------------------------------------------------------------------------
| Reset Search
|--------------------------------------------------------------------------
*/

function resetSearch() {
    search.value = '';
    getMasterOps();
}

/*
|--------------------------------------------------------------------------
| Reset Form
|--------------------------------------------------------------------------
*/

function resetForm() {
    form.value = {
        id_op: '',
        name_op: '',
    };

    isEditing.value = false;
    editingId.value = null;
}

/*
|--------------------------------------------------------------------------
| Edit
|--------------------------------------------------------------------------
*/

function editMasterOp(item: MasterOp) {
    isEditing.value = true;
    editingId.value = item.id;

    form.value = {
        id_op: item.id_op,
        name_op: item.name_op,
    };

    successMessage.value = '';
    errorMessage.value = '';

    window.scrollTo({
        top: 0,
        behavior: 'smooth',
    });
}

/*
|--------------------------------------------------------------------------
| Simpan / Update
|--------------------------------------------------------------------------
*/

async function simpanMasterOp() {
    errorMessage.value = '';
    successMessage.value = '';

    if (!form.value.id_op.trim()) {
        errorMessage.value = 'ID operator wajib diisi.';
        return;
    }

    if (!form.value.name_op.trim()) {
        errorMessage.value = 'Nama operator wajib diisi.';
        return;
    }

    saving.value = true;

    try {
        const payload = {
            id_op: form.value.id_op.trim(),
            name_op: form.value.name_op.trim(),
        };

        if (isEditing.value && editingId.value !== null) {
            await axios.put(
                `/api/master-ops/${editingId.value}`,
                payload
            );

            successMessage.value =
                'Master operator berhasil diperbarui.';
        } else {
            await axios.post(
                '/api/master-ops',
                payload
            );

            successMessage.value =
                'Master operator berhasil ditambahkan.';
        }

        resetForm();

        await getMasterOps();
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
                    'Data yang dimasukkan tidak valid.';
            }
        } else {
            errorMessage.value =
                error.response?.data?.message ??
                'Gagal menyimpan master operator.';
        }
    } finally {
        saving.value = false;
    }
}

/*
|--------------------------------------------------------------------------
| Delete
|--------------------------------------------------------------------------
*/

async function hapusMasterOp(item: MasterOp) {
    const yakin = window.confirm(
        `Apakah Anda yakin ingin menghapus operator "${item.id_op}"?`
    );

    if (!yakin) {
        return;
    }

    errorMessage.value = '';
    successMessage.value = '';

    try {
        await axios.delete(
            `/api/master-ops/${item.id}`
        );

        successMessage.value =
            'Master operator berhasil dihapus.';

        await getMasterOps();
    } catch (error: any) {
        errorMessage.value =
            error.response?.data?.message ??
            'Master operator gagal dihapus.';
    }
}

/*
|--------------------------------------------------------------------------
| Lifecycle
|--------------------------------------------------------------------------
*/

onMounted(() => {
    getMasterOps();
});
</script>

<template>
    <div class="min-h-screen bg-gray-100 p-6">
        <div class="mx-auto max-w-7xl">

            <!-- ===================================================== -->
            <!-- HEADER -->
            <!-- ===================================================== -->

            <div class="mb-6">
                <h1 class="text-2xl font-bold text-gray-800">
                    Master OP
                </h1>

                <p class="mt-1 text-sm text-gray-500">
                    Kelola data master operator
                </p>
            </div>

            <!-- ===================================================== -->
            <!-- MESSAGE -->
            <!-- ===================================================== -->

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

            <!-- ===================================================== -->
            <!-- TABLE -->
            <!-- ===================================================== -->

            <div class="mb-6 rounded-xl bg-white p-6 shadow-sm">

                <div
                    class="mb-5 flex flex-col gap-4 md:flex-row md:items-center md:justify-between"
                >
                    <div>
                        <h2 class="text-lg font-semibold text-gray-800">
                            Daftar Master OP
                        </h2>
                    </div>

                    <!-- Search -->
                    <div class="flex gap-2">

                        <div class="relative">
                            <Search
                                class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
                            />

                            <input
                                v-model="search"
                                type="text"
                                placeholder="Cari operator..."
                                class="w-64 rounded-lg border border-gray-300 py-2 pl-9 pr-3 text-sm text-gray-900 placeholder:text-gray-400 outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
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

                    <table class="w-full text-sm">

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
                                    ID Operator
                                </th>

                                <th
                                    class="px-4 py-3 text-left font-semibold text-gray-700"
                                >
                                    Nama Operator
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
                                    colspan="4"
                                    class="px-4 py-8 text-center text-gray-500"
                                >
                                    Memuat data...
                                </td>
                            </tr>

                            <!-- Empty -->
                            <tr
                                v-else-if="masterOps.length === 0"
                            >
                                <td
                                    colspan="4"
                                    class="px-4 py-8 text-center text-gray-500"
                                >
                                    Data master operator belum tersedia.
                                </td>
                            </tr>

                            <!-- Data -->
                            <tr
                                v-for="(item, index) in paginated"
                                v-else
                                :key="item.id"
                                class="hover:bg-gray-50"
                            >
                                <td class="px-4 py-3 text-gray-700">
                                    {{ startData + index }}
                                </td>

                                <td class="px-4 py-3 font-medium text-gray-900">
                                    {{ item.id_op }}
                                </td>

                                <td class="px-4 py-3 text-gray-700">
                                    {{ item.name_op }}
                                </td>

                                <td class="px-4 py-3">
                                    <div class="flex justify-center gap-2">

                                        <button
                                            type="button"
                                            title="Edit"
                                            class="rounded-lg border border-blue-200 bg-blue-50 p-2 text-blue-600 hover:bg-blue-100"
                                            @click="editMasterOp(item)"
                                        >
                                            <Pencil class="h-4 w-4" />
                                        </button>

                                        <button
                                            type="button"
                                            title="Hapus"
                                            class="rounded-lg border border-red-200 bg-red-50 p-2 text-red-600 hover:bg-red-100"
                                            @click="hapusMasterOp(item)"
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
                    :total="masterOps.length"
                    @update:page="changePage"
                />

                <!-- Total -->
                <div class="mt-4 text-sm text-gray-500">
                    Total data:
                    <span class="font-semibold text-gray-700">
                        {{ masterOps.length }}
                    </span>
                </div>

            </div>

            <!-- ===================================================== -->
            <!-- IMPORT EXCEL -->
            <!-- ===================================================== -->

            <ImportExcel
                title="Master Operator"
                endpoint="/api/master-ops/import"
                template-name="Template_Import_Master_Operator.xlsx"
                :columns="importColumns"
                @imported="getMasterOps"
            />

            <!-- ===================================================== -->
            <!-- FORM -->
            <!-- ===================================================== -->

            <div class="mb-6 rounded-xl bg-white p-6 shadow-sm">

                <div class="mb-5 flex items-center justify-between">
                    <div>
                        <h2 class="text-lg font-semibold text-gray-800">
                            {{
                                isEditing
                                    ? 'Edit Master Operator'
                                    : 'Tambah Master Operator'
                            }}
                        </h2>

                        <p class="mt-1 text-sm text-gray-500">
                            {{
                                isEditing
                                    ? 'Perbarui data operator.'
                                    : 'Tambahkan operator baru.'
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

                <div class="grid grid-cols-1 gap-5 md:grid-cols-2">

                    <!-- ID Operator -->
                    <div>
                        <label
                            class="mb-1 block text-sm font-medium text-gray-700"
                        >
                            ID Operator
                            <span class="text-red-500">*</span>
                        </label>

                        <input
                            v-model="form.id_op"
                            type="text"
                            placeholder="Contoh: 01"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-900 placeholder:text-gray-400 outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                        />
                    </div>

                    <!-- Nama Operator -->
                    <div>
                        <label
                            class="mb-1 block text-sm font-medium text-gray-700"
                        >
                            Nama Operator
                            <span class="text-red-500">*</span>
                        </label>

                        <input
                            v-model="form.name_op"
                            type="text"
                            placeholder="Nama operator"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-900 placeholder:text-gray-400 outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                        />
                    </div>

                </div>

                <!-- Buttons -->
                <div
                    class="mt-6 flex justify-end gap-3 border-t border-gray-200 pt-5"
                >
                    <button
                        type="button"
                        class="rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50"
                        @click="resetForm"
                    >
                        Reset
                    </button>

                    <button
                        type="button"
                        class="flex items-center gap-2 rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50"
                        :disabled="saving"
                        @click="simpanMasterOp"
                    >
                        <Plus
                            v-if="!isEditing"
                            class="h-4 w-4"
                        />

                        <Pencil
                            v-else
                            class="h-4 w-4"
                        />

                        {{
                            saving
                                ? 'Menyimpan...'
                                : isEditing
                                    ? 'Update Master OP'
                                    : 'Tambah Master OP'
                        }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>