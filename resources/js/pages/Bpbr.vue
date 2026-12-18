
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

interface Bpbr {
    id: number;
    kode_part: string;
    part_name: string;
    part_number: string;
    lot: string | null;
    proses: string;
    qty: number;
    master_reject_ngr_id?: number | null;
    jenis_reject?: string | null;
    keterangan: string | null;
    tanggal_qc: string;
    shift: string;
}

const data = ref<Bpbr[]>([]);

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

const formatQty = (value: number) =>
    Number(value).toLocaleString('id-ID');

const formatKeteranganNg = (item: Bpbr): string => {
    const jenis = String(item.jenis_reject ?? '').trim();
    const keterangan = String(item.keterangan ?? '').trim();

    if (jenis && keterangan) return `${jenis} - ${keterangan}`;

    return jenis || keterangan || '-';
};

// Mengambil data BPBR
async function getData() {
    loading.value = true;
    errorMessage.value = '';

    try {
        const response = await axios.get('/api/reports/bpbr', {
            params: {
                tanggal_qc: tanggalQc.value || undefined,
                shift_id: shiftId.value || undefined,
                line: lineFilter.value || undefined,
            },
        });

        data.value = response.data.data ?? [];

        if (response.data.line_options) {
            lineOptions.value = response.data.line_options;
        }

        resetPage();
    } catch (error: any) {
        errorMessage.value =
            error.response?.data?.message ??
            'Gagal mengambil data BPBR.';

        data.value = [];
    } finally {
        loading.value = false;
    }
}

// Reset filter ke kondisi awal
function resetFilter() {
    tanggalQc.value = new Date().toLocaleDateString('en-CA', {
        timeZone: 'Asia/Jakarta',
    });

    shiftId.value = '';
    lineFilter.value = '';

    getData();
}

// Mencegah karakter HTML masuk ke hasil cetak
function escapeHtml(value: unknown): string {
    return String(value ?? '-').replace(/[&<>"']/g, (char) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;',
    })[char] ?? char);
}


function printReport() {
    if (loading.value) return;

    if (data.value.length === 0) {
        window.alert('Tidak ada data BPBR untuk dicetak.');
        return;
    }

    const printWindow = window.open('', '_blank');

    if (!printWindow) {
        window.alert('Popup diblokir. Izinkan popup untuk halaman LHQC.');
        return;
    }

    const escapeHtml = (value: unknown): string =>
        String(value ?? '-').replace(/[&<>"']/g, (char) => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;',
        })[char] ?? char);

    const tanggal = tanggalQc.value
        ? new Date(`${tanggalQc.value}T00:00:00`).toLocaleDateString('id-ID', {
            day: '2-digit',
            month: 'long',
            year: 'numeric',
        })
        : '-';

    const shift = shiftId.value
        ? `Shift ${shiftId.value}`
        : 'Semua Shift';

    const line = lineFilter.value || 'Semua Line';

    const rows = data.value.map((item, index) => `
        <tr>
            <td class="center">${index + 1}</td>
            <td>${escapeHtml(item.part_name)}</td>
            <td>${escapeHtml(item.part_number)}</td>
            <td class="center">${escapeHtml(item.lot || '-')}</td>
            <td class="center">${formatQty(item.qty)}</td>
            <td>${escapeHtml(formatKeteranganNg(item))}</td>
        </tr>
    `).join('');

    printWindow.document.write(`
        <!DOCTYPE html>
        <html lang="id">
        <head>
            <meta charset="UTF-8">
            <title>Form-BPBR</title>

            <style>
                @page {
                    size: A4 landscape;
                    margin: 10mm;
                }

                * {
                    box-sizing: border-box;
                }

                body {
                    margin: 0;
                    padding: 0;
                    font-family: Arial, Helvetica, sans-serif;
                    color: #000;
                    font-size: 11pt;
                }

                .document-title {
                    text-align: center;
                    font-size: 16pt;
                    font-weight: bold;
                    margin: 0 0 12px;
                }

                .document-header {
                    display: grid;
                    grid-template-columns: 1fr 1fr;
                    column-gap: 35px;
                    margin-bottom: 20px;
                    min-height: 75px;
                }

                .header-left,
                .header-right {
                    display: flex;
                    flex-direction: column;
                    gap: 5px;
                }

                .header-right {
                    padding-left: 25px;
                    padding-top: 35px;
                }

                .header-row {
                    display: grid;
                    grid-template-columns: 90px 12px 1fr;
                    align-items: end;
                    min-height: 18px;
                }

                .header-right .header-row {
                    grid-template-columns: 75px 12px 1fr;
                }

                .header-value {
                    min-height: 18px;
                    border-bottom: 1px dotted #000;
                    padding-left: 4px;
                }

                table {
                    width: 100%;
                    border-collapse: collapse;
                    table-layout: fixed;
                    font-size: 11pt;
                }

                th,
                td {
                    border: 1px solid #000;
                    padding: 9px 8px;
                    vertical-align: middle;
                    overflow-wrap: break-word;
                }

                th {
                    background-color: #ffff66 !important;
                    color: #000 !important;
                    text-align: center;
                    font-size: 12pt;
                    font-weight: bold;
                    height: 38px;
                    -webkit-print-color-adjust: exact;
                    print-color-adjust: exact;
                }

                td {
                    height: 32px;
                }

                .center {
                    text-align: center;
                }

                .col-no {
                    width: 4%;
                }

                .col-name {
                    width: 32%;
                }

                .col-part {
                    width: 20%;
                }

                .col-lot {
                    width: 13%;
                }

                .col-qty {
                    width: 7%;
                }

                .col-keterangan {
                    width: 24%;
                }

                thead {
                    display: table-header-group;
                }

                tr {
                    break-inside: avoid;
                }
            </style>
        </head>

        <body>
            <h1 class="document-title">
                BUKTI PENYERAHAN BARANG REPAIR
            </h1>

            <div class="document-header">
                <div class="header-left">
                    <div class="header-row">
                        <span>Hari / tanggal</span>
                        <span>:</span>
                        <span class="header-value">${escapeHtml(tanggal)}</span>
                    </div>

                    <div class="header-row">
                        <span>Shift</span>
                        <span>:</span>
                        <span class="header-value">${escapeHtml(shift)}</span>
                    </div>
                    <div class="header-row">
                        <span>No. BPBR</span>
                        <span>:</span>
                        <span class="header-value"></span>
                    </div>
                </div>

                <div class="header-right">
                    <div class="header-row">
                        <span>Line</span>
                        <span>:</span>
                        <span class="header-value">${escapeHtml(line)}</span>
                    </div>

                    <div class="header-row">
                        <span>Shift</span>
                        <span>:</span>
                        <span class="header-value">${escapeHtml(shift)}</span>
                    </div>
                </div>
            </div>

            <table>
                <colgroup>
                    <col class="col-no">
                    <col class="col-name">
                    <col class="col-part">
                    <col class="col-lot">
                    <col class="col-qty">
                    <col class="col-keterangan">
                </colgroup>

                <thead>
                    <tr>
                        <th>No</th>
                        <th>Part Name</th>
                        <th>Part No</th>
                        <th>Lot No</th>
                        <th>Qty</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>

                <tbody>
                    ${rows}
                </tbody>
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

// Export laporan ke CSV
function exportCsv() {
    if (loading.value) return;

    if (data.value.length === 0) {
        window.alert('Tidak ada data BPBR untuk diekspor.');
        return;
    }

    const headers = [
        'Part Name',
        'Nomor Part',
        'Lot',
        'Proses',
        'QTY',
        'Keterangan',
    ];

    const rows = data.value.map((item) => [
        item.part_name,
        item.part_number,
        item.lot ?? '',
        item.proses,
        item.qty,
        formatKeteranganNg(item),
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
    link.download = 'bpbr.csv';

    document.body.appendChild(link);
    link.click();
    link.remove();

    URL.revokeObjectURL(url);
}

// Ambil data hari ini saat halaman dibuka
onMounted(() => {
    getData();
});
</script>

<template>
    <div class="min-h-screen bg-gray-100 p-6">
        <div class="mx-auto max-w-7xl">

            <!-- Header -->
            <div class="mb-6">
                <h1 class="text-2xl font-bold text-gray-800">
                    BPBR
                </h1>

                <p class="mt-1 text-sm text-gray-500">
                    BUKTI PENYERAHAN BARANG REPAIR.
                </p>
            </div>

            <!-- Error Message -->
            <div
                v-if="errorMessage"
                class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"
            >
                {{ errorMessage }}
            </div>

            <!-- Main Card -->
            <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">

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
                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                :disabled="loading"
                                class="flex h-10 items-center gap-2 rounded-lg bg-blue-600 px-5 text-sm font-semibold text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50"
                                @click="getData"
                            >
                                <Search class="h-4 w-4" />
                                Search
                            </button>

                            <button
                                type="button"
                                :disabled="loading"
                                class="flex h-10 items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 text-sm font-medium text-gray-700 transition hover:bg-gray-100 disabled:opacity-50"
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
                    <table class="w-full min-w-[900px] text-sm">

                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold text-gray-700">
                                    Part Name
                                </th>

                                <th class="px-4 py-3 text-left font-semibold text-gray-700">
                                    Nomor Part
                                </th>

                                <th class="px-4 py-3 text-left font-semibold text-gray-700">
                                    Lot
                                </th>

                                <th class="px-4 py-3 text-left font-semibold text-gray-700">
                                    Proses
                                </th>

                                <th class="px-4 py-3 text-right font-semibold text-gray-700">
                                    QTY
                                </th>

                                <th class="px-4 py-3 text-left font-semibold text-gray-700">
                                    Keterangan
                                </th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-200">

                            <!-- Loading -->
                            <tr v-if="loading">
                                <td
                                    colspan="6"
                                    class="px-4 py-8 text-center text-gray-500"
                                >
                                    Memuat data...
                                </td>
                            </tr>

                            <!-- Empty -->
                            <tr v-else-if="data.length === 0">
                                <td
                                    colspan="6"
                                    class="px-4 py-8 text-center text-gray-500"
                                >
                                    Tidak ada data BPBR.
                                </td>
                            </tr>

                            <!-- Data -->
                            <tr
                                v-for="item in paginated"
                                v-else
                                :key="item.id"
                                class="transition hover:bg-gray-50"
                            >
                                <td class="px-4 py-3 text-gray-700">
                                    {{ item.part_name }}
                                </td>

                                <td class="px-4 py-3 text-gray-700">
                                    {{ item.part_number }}
                                </td>

                                <td class="px-4 py-3 text-gray-700">
                                    {{ item.lot || '-' }}
                                </td>

                                <td class="px-4 py-3 text-gray-700">
                                    {{ item.proses }}
                                </td>

                                <td class="px-4 py-3 text-right font-semibold text-gray-900">
                                    {{ formatQty(item.qty) }}
                                </td>

                                <td class="px-4 py-3 text-gray-700">
                                    {{ formatKeteranganNg(item) }}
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

                <!-- Action Buttons -->
                <div class="mt-5 flex justify-end gap-3">
                    <button
                        type="button"
                        :disabled="loading || data.length === 0"
                        class="flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50"
                        @click="printReport"
                    >
                        <Printer class="h-4 w-4" />
                        Print
                    </button>

                    <button
                        type="button"
                        :disabled="loading || data.length === 0"
                        class="flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50"
                        @click="exportCsv"
                    >
                        Export CSV
                    </button>
                </div>

            </div>
        </div>
    </div>
</template>
