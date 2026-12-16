<script setup lang="ts">
import { onMounted, ref } from 'vue';
import axios from 'axios';
import {
    Printer,
    RotateCcw,
    Search,
} from '@lucide/vue';
import TablePagination from '@/components/TablePagination.vue';
import { useTablePagination } from '@/composables/useTablePagination';

interface Bpbfg {
    master_part_id: number;
    kode_part: string;
    part_name: string;
    part_number: string;
    qty: number;
}

const data = ref<Bpbfg[]>([]);
const hasSearched = ref(false);

const {
    currentPage,
    totalPages,
    paginated,
    startData,
    endData,
    changePage,
    resetPage,
} = useTablePagination(data);

const tanggalQc = ref(
    new Date().toLocaleDateString('en-CA', {
        timeZone: 'Asia/Jakarta',
    })
);

const shiftId = ref('');
const lineFilter = ref('');
const lineOptions = ref<string[]>([]);

const loading = ref(false);
const errorMessage = ref('');

async function getData(showResults = true) {
    loading.value = true;
    errorMessage.value = '';

    if (showResults) {
        hasSearched.value = true;
    }

    try {
        const response = await axios.get('/api/reports/bpbfg', {
            params: {
                tanggal_qc: tanggalQc.value || undefined,
                shift_id: shiftId.value || undefined,
                line: lineFilter.value || undefined,
            },
        });

        data.value = response.data.data ?? [];
        lineOptions.value = response.data.line_options ?? [];
        resetPage();
    } catch (error: any) {
        errorMessage.value =
            error.response?.data?.message ??
            'Gagal mengambil data BPBFG.';
    } finally {
        loading.value = false;
    }
}

function resetFilter() {
    tanggalQc.value = new Date().toLocaleDateString('en-CA', {
        timeZone: 'Asia/Jakarta',
    });

    shiftId.value = '';
    lineFilter.value = '';

    getData();
}

function printReport() {
    if (loading.value) return;

    if (data.value.length === 0) {
        window.alert('Tidak ada data BPBFG untuk dicetak.');
        return;
    }

    const escapeHtml = (value: unknown) =>
        String(value ?? '-').replace(/[&<>"']/g, (char) => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;',
        })[char] ?? char);

    const rows = data.value.map((item) => `
        <tr>
            <td>${escapeHtml(item.part_name)}</td>
            <td>${escapeHtml(item.part_number)}</td>
            <td class="number">${Number(item.qty).toLocaleString('id-ID')}</td>
        </tr>
    `).join('');

    const printWindow = window.open('', '_blank');

    if (!printWindow) {
        window.alert('Popup diblokir. Izinkan popup untuk halaman LHQC.');
        return;
    }

    const tanggal = tanggalQc.value || 'Semua tanggal';
    const shift = shiftId.value
        ? `Shift ${shiftId.value}`
        : 'Semua Shift';
    const line = lineFilter.value || 'Semua Line';

    printWindow.document.write(`
        <!DOCTYPE html>
        <html lang="id">
        <head>
            <meta charset="UTF-8">
            <title>Form-BPBFG</title>
            <style>
                @page { size: portrait; margin: 15mm; }
                body { font-family: Arial, sans-serif; color: #111; }
                h2 { margin-bottom: 5px; }
                p { margin: 4px 0; font-size: 12px; }
                table {
                    width: 100%;
                    border-collapse: collapse;
                    margin-top: 18px;
                    font-size: 12px;
                }
                th, td {
                    border: 1px solid #aaa;
                    padding: 8px;
                }
                th { background: #eee; text-align: left; }
                .number { text-align: right; }
                thead { display: table-header-group; }
                tr { break-inside: avoid; }
            </style>
        </head>
        <body>
            <h2>Bukti Penyerahan Barang Finish Good</h2>
            <p>Tanggal: ${escapeHtml(tanggal)}</p>
            <p>Shift: ${escapeHtml(shift)}</p>
            <p>Line: ${escapeHtml(line)}</p>
            <table>
                <thead>
                    <tr>
                        <th>Part Name</th>
                        <th>Nomor Part</th>
                        <th>QTY</th>
                    </tr>
                </thead>
                <tbody>${rows}</tbody>
            </table>

            <script>
                window.onload = () => window.print();
                window.onafterprint = () => window.close();
            <\/script>
        </body>
        </html>
    `);

    printWindow.document.close();
}

function exportCsv() {
    if (loading.value) return;

    if (data.value.length === 0) {
        window.alert('Tidak ada data BPBFG untuk diekspor.');
        return;
    }

    const headers = ['Part Name', 'Nomor Part', 'QTY'];

    const rows = data.value.map((item) => [
        item.part_name,
        item.part_number,
        item.qty,
    ]);

    const escapeCsv = (value: unknown) =>
        `"${String(value ?? '').replace(/"/g, '""')}"`;

    const csv = [
        headers.map(escapeCsv).join(';'),
        ...rows.map((row) => row.map(escapeCsv).join(';')),
    ].join('\r\n');

    const blob = new Blob(['\uFEFF', csv], {
        type: 'text/csv;charset=utf-8;',
    });

    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');

    link.href = url;
    link.download = 'bpbfg.csv';
    document.body.appendChild(link);
    link.click();
    link.remove();

    setTimeout(() => URL.revokeObjectURL(url), 1000);
}

onMounted(() => {
    getData();
});

</script>

<template>
    <div class="min-h-screen bg-gray-100 p-6">
        <div class="mx-auto max-w-7xl">

            <div class="mb-6">
                <h1 class="text-2xl font-bold text-gray-800">
                    BPBFG 
                </h1>

                <p class="mt-1 text-sm text-gray-500">
                    BUKTI PENYERAHAN BARANG FINISH GOOD.
                </p>
            </div>

            <div
                v-if="errorMessage"
                class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"
            >
                {{ errorMessage }}
            </div>

            <div class="rounded-xl bg-white p-6 shadow-sm">

                <!-- Filter -->

            <!-- Filter -->
<div class="mb-5">
    <div class="flex flex-wrap items-end gap-4">

        <!-- Tanggal QC -->
        <div class="w-full sm:w-50">
            <label class="mb-1.5 block text-xs font-semibold text-gray-600">
                Tanggal 
            </label>

            <input
                v-model="tanggalQc"
                type="date"
                class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-800 outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
            />
        </div>

        <!-- Shift -->
        <div class="w-full sm:w-50">
            <label class="mb-1.5 block text-xs font-semibold text-gray-600">
                Shift
            </label>

            <select
                v-model="shiftId"
                class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-800 outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
            >
                <option value="">Semua Shift</option>
                <option value="1">Shift 1</option>
                <option value="2">Shift 2</option>
                <option value="3">Shift 3</option>
            </select>
        </div>

        <!-- Line -->
        <div class="w-full sm:w-50">
            <label class="mb-1.5 block text-xs font-semibold text-gray-600">
                Line
            </label>

            <select
                v-model="lineFilter"
                class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-800 outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
            >
                <option value="">Semua Line</option>

                <option
                    v-for="line in lineOptions"
                    :key="line"
                    :value="line"
                >
                    {{ line }}
                </option>
            </select>
        </div>

        <!-- Search dan Reset -->
        <div class="flex w-full items-center gap-2 sm:w-auto">
            <button
                type="button"
                class="flex h-10 items-center gap-2 rounded-lg bg-blue-600 px-5 text-sm font-semibold text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50"
                :disabled="loading"
                @click="() => getData()"
            >
                <Search class="h-4 w-4" />
                Search
            </button>
            <button
                type="button"
                :disabled="loading"
                class="flex h-10 items-center gap-2 rounded-lg border border-gray-300 bg-white px-5 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-50"
                @click="resetFilter"
            >
                <RotateCcw class="h-4 w-4" />
                Reset
            </button>
        </div>

    </div>
</div>
                <!-- Table -->
                <div class="overflow-x-auto rounded-lg border border-gray-200">

                    <table class="w-full text-sm">

                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold text-gray-700">
                                    Part Name
                                </th>

                                <th class="px-4 py-3 text-left font-semibold text-gray-700">
                                    Nomor Part
                                </th>

                                <th class="px-4 py-3 text-right font-semibold text-gray-700">
                                    QTY
                                </th>
                            </tr>
                        </thead>

                            <tbody class="divide-y divide-gray-200">

                                <!-- Belum melakukan pencarian -->
                                <tr v-if="!hasSearched && !loading">
                                    <td
                                        colspan="3"
                                        class="px-4 py-10 text-center text-gray-400"
                                    >
                                        Silakan pilih filter, kemudian tekan Search untuk menampilkan data.
                                    </td>
                                </tr>

                                <!-- Loading -->
                                <tr v-else-if="loading">
                                    <td
                                        colspan="3"
                                        class="px-4 py-8 text-center text-gray-500"
                                    >
                                        Memuat data...
                                    </td>
                                </tr>

                                <!-- Tidak ada hasil -->
                                <tr v-else-if="data.length === 0">
                                    <td
                                        colspan="3"
                                        class="px-4 py-8 text-center text-gray-500"
                                    >
                                        Tidak ada data BPBFG.
                                    </td>
                                </tr>

                                <!-- Hasil pencarian -->
                                <tr
                                    v-for="item in paginated"
                                    v-else
                                    :key="item.master_part_id"
                                    class="hover:bg-gray-50"
                                >
                                    <td class="px-4 py-3 text-gray-700">
                                        {{ item.part_name }}
                                    </td>

                                    <td class="px-4 py-3 text-gray-700">
                                        {{ item.part_number }}
                                    </td>

                                    <td class="px-4 py-3 text-right font-semibold text-gray-900">
                                        {{ Number(item.qty).toLocaleString('id-ID') }}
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
                    :total="data.length"
                    @update:page="changePage"
                />

                <!-- Actions -->
                <div class="mt-5 flex justify-end gap-3">

                    <button
                        type="button"
                        class="flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 disabled:opacity-50"
                        :disabled="loading || data.length === 0"
                        @click="printReport"
                    >
                        <Printer class="h-4 w-4" />
                        Print
                    </button>

                    <button
                        type="button"
                        class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 disabled:opacity-50"
                        :disabled="loading || data.length === 0"
                        @click="exportCsv"
                    >
                        Export 
                    </button>
                </div>

            </div>
        </div>
    </div>
</template>