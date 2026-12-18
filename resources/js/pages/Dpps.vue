
<script setup lang="ts">
import { onMounted, ref } from 'vue';
import axios from 'axios';
import {
    Download,
    Printer,
    RotateCcw,
    Search,
} from '@lucide/vue';
import TablePagination from '@/components/TablePagination.vue';
import { useTablePagination } from '@/composables/useTablePagination';

interface Dpps {
    id: string;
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

const data = ref<Dpps[]>([]);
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

const getToday = () =>
    new Date().toLocaleDateString('en-CA', {
        timeZone: 'Asia/Jakarta',
    });

const tanggalMulai = ref(getToday());
const tanggalAkhir = ref(getToday());
const shiftId = ref('');
const lineFilter = ref('');

const loading = ref(false);
const errorMessage = ref('');

const totalQty = () =>
    data.value.reduce(
        (total, item) => total + Number(item.qty || 0),
        0
    );

const formatQty = (value: number) =>
    Number(value).toLocaleString('id-ID');

const formatKeteranganNg = (item: Dpps): string => {
    const jenis = String(item.jenis_reject ?? '').trim();
    const keterangan = String(item.keterangan ?? '').trim();

    if (jenis && keterangan) return `${jenis} - ${keterangan}`;

    return jenis || keterangan || '-';
};

const formatDate = (value: string) => {
    if (!value) return '-';

    return new Date(`${value}T00:00:00`).toLocaleDateString(
        'id-ID',
        {
            day: '2-digit',
            month: 'long',
            year: 'numeric',
        }
    );
};

// Mengambil data DPPS
// Mengambil data DPPS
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
            },
        });

        data.value = response.data.data ?? [];
        lineOptions.value = response.data.line_options ?? [];
        resetPage();
    } catch (error: any) {
        errorMessage.value =
            error.response?.data?.message ??
            'Gagal mengambil data DPPS.';

        data.value = [];
    } finally {
        loading.value = false;
    }
}

// Reset filter ke hari ini
function resetFilter() {
    tanggalMulai.value = getToday();
    tanggalAkhir.value = getToday();
    shiftId.value = '';
    lineFilter.value = '';

    getData();
}

// Mengamankan teks untuk HTML Print
function escapeHtml(value: unknown): string {
    return String(value ?? '-').replace(/[&<>"']/g, (char) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;',
    })[char] ?? char);
}

// Print DPPS
function printReport() {
    if (loading.value) return;

    if (data.value.length === 0) {
        window.alert('Tidak ada data DPPS untuk dicetak.');
        return;
    }

    const printWindow = window.open('', '_blank');

    if (!printWindow) {
        window.alert('Popup diblokir. Izinkan popup untuk halaman LHQC.');
        return;
    }

    const periode =
    `${formatDate(tanggalMulai.value)} s/d ${formatDate(tanggalAkhir.value)}`;
    const shift = shiftId.value
        ? `Shift ${shiftId.value}`
        : 'Semua Shift';

    const line = lineFilter.value || 'Semua Line';

    // Satu halaman berisi maksimal 20 baris.
    const pageSize = 20;
    const pages: Dpps[][] = [];

    for (let i = 0; i < data.value.length; i += pageSize) {
        pages.push(data.value.slice(i, i + pageSize));
    }

    const pageHtml = pages.map((pageData, pageIndex) => {
        const rows = Array.from(
            { length: pageSize },
            (_, index) => {
                const item = pageData[index];
                const number = pageIndex * pageSize + index + 1;

                if (!item) {
                    return `
                        <tr>
                            <td class="center">${number}</td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td class="center"></td>
                            <td class="center"></td>
                            <td></td>
                        </tr>
                    `;
                }

                return `
                    <tr>
                        <td class="center">${number}</td>
                        <td>${escapeHtml(item.part_name)}</td>
                        <td>${escapeHtml(item.part_number)}</td>
                        <td>${escapeHtml(item.proses)}</td>
                        <td class="center">${formatQty(item.qty)}</td>
                        <td class="center">${escapeHtml(item.lot || '-')}</td>
                        <td>${escapeHtml(formatKeteranganNg(item))}</td>
                    </tr>
                `;
            }
        ).join('');

        return `
            <section class="print-page">
                <h1>
                    DATA PEMBUANGAN PART " NG SCRAP "
                    <br />
                    ( DPPS )
                </h1>

                <div class="document-header">
                    <div class="header-left">
                        <div class="header-row">
                            <span>Periode</span>
                            <span>:</span>
                            <span class="header-value">${escapeHtml(periode)}</span>
                        </div>

                        <div class="header-row">
                            <span>Shift</span>
                            <span>:</span>
                            <span class="header-value">${escapeHtml(shift)}</span>
                        </div>

                        <div class="header-row">
                            <span>No. DPPS</span>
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
                    </div>
                </div>

                <table>
                    <colgroup>
                        <col style="width: 3%">
                        <col style="width: 20%">
                        <col style="width: 10%">
                        <col style="width: 15%">
                        <col style="width: 12%">
                        <col style="width: 12%">
                        <col style="width: 28%">
                    </colgroup>

                    <thead>
                        <tr>
                            <th>NO</th>
                            <th>PART NAME</th>
                            <th>PART NO</th>
                            <th>PROSES</th>
                            <th>QTY</th>
                            <th>LOT NO.</th>
                            <th>KETERANGAN (NG)</th>
                        </tr>
                    </thead>

                    <tbody>
                        ${rows}
                    </tbody>
                </table>
            </section>
        `;
    }).join('');

    printWindow.document.write(`
        <!DOCTYPE html>
        <html lang="id">
        <head>
            <meta charset="UTF-8">
            <title>Form-DPPS</title>

            <style>
                @page {
                    size: A4 portrait;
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
                    font-size: 9pt;
                }

                .print-page {
                    width: 100%;
                    page-break-after: always;
                    break-after: page;
                }

                .print-page:last-child {
                    page-break-after: auto;
                    break-after: auto;
                }

                h1 {
                    text-align: center;
                    font-size: 14pt;
                    line-height: 1.4;
                    margin: 0 0 15px;
                    font-weight: bold;
                }

                .document-header {
                    display: grid;
                    grid-template-columns: 1fr 1fr;
                    min-height: 65px;
                    margin-bottom: 12px;
                }

                .header-left,
                .header-right {
                    display: flex;
                    flex-direction: column;
                    gap: 4px;
                }

                .header-right {
                    padding-top: 0;
                    padding-left: 25px;
                }

                .header-row {
                    display: grid;
                    grid-template-columns: 65px 10px 1fr;
                    align-items: end;
                    min-height: 16px;
                }

                .header-value {
                    min-height: 16px;
                    border-bottom: 1px dotted #000;
                    padding-left: 3px;
                }

                table {
                    width: 100%;
                    border-collapse: collapse;
                    table-layout: fixed;
                    font-size: 8pt;
                }

                th,
                td {
                    border: 1px solid #000;
                    padding: 5px 4px;
                    vertical-align: middle;
                    overflow-wrap: break-word;
                }

                th {
                    height: 28px;
                    text-align: center;
                    font-weight: bold;
                }

                td {
                    height: 25px;
                }

                .center {
                    text-align: center;
                }

                thead {
                    display: table-header-group;
                }

                tr {
                    page-break-inside: avoid;
                    break-inside: avoid;
                }
            </style>
        </head>

        <body>
            ${pageHtml}

            <script>
                window.onload = () => window.print();
                window.onafterprint = () => window.close();
            <\/script>
        </body>
        </html>
    `);

    printWindow.document.close();
}

// Export CSV
function exportCsv() {
    if (loading.value) return;

    if (data.value.length === 0) {
        window.alert('Tidak ada data DPPS untuk diekspor.');
        return;
    }

    const headers = [
        'No',
        'Part Name',
        'Part No',
        'Proses',
        'QTY',
        'Lot No',
        'Keterangan (NG)',
    ];

    const rows = data.value.map((item, index) => [
        index + 1,
        item.part_name,
        item.part_number,
        item.proses,
        item.qty,
        item.lot ?? '',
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
    link.download =
    `DPPS_${tanggalMulai.value || 'awal'}_sd_${tanggalAkhir.value || 'akhir'}.csv`;

    document.body.appendChild(link);
    link.click();
    link.remove();

    URL.revokeObjectURL(url);
}

onMounted(() => {
    getData();
});
</script>

<template>
    <div class="min-h-screen bg-gray-100 p-6">
        <div class="mx-auto max-w-7xl">

            <!-- Header halaman -->
            <div class="mb-6">
                <h1 class="text-2xl font-bold text-gray-800">
                    DPPS
                </h1>

                <p class="mt-1 text-sm text-gray-500">
                    DATA PEMBUANGAN PART "NG SCRAP".
                </p>
            </div>

            <!-- Pesan error -->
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

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label class="mb-1.5 block text-xs font-medium text-gray-600">
                                    Tanggal Mulai
                                </label>

                                <input
                                    v-model="tanggalMulai"
                                    type="date"
                                    class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-900 outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                                />
                            </div>

                            <div>
                                <label class="mb-1.5 block text-xs font-medium text-gray-600">
                                    Tanggal Akhir
                                </label>

                                <input
                                    v-model="tanggalAkhir"
                                    type="date"
                                    :min="tanggalMulai || undefined"
                                    class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-900 outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                                />
                            </div>
                        </div>


                        <div class="w-full sm:w-50">
                            <label class="mb-1.5 block text-xs font-semibold text-gray-600">
                                Shift
                            </label>

                            <select
                                v-model="shiftId"
                                class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-800 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                            >
                                <option value="">Semua Shift</option>
                                <option value="1">Shift 1</option>
                                <option value="2">Shift 2</option>
                                <option value="3">Shift 3</option>
                            </select>
                        </div>

                      <div class="w-full sm:w-50">
                            <label class="mb-1.5 block text-xs font-semibold text-gray-600">
                                Line
                            </label>

                            <select
                                v-model="lineFilter"
                                class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-800 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                            >
                                <option value="">Semua Line</option>
                                <option value="Final A">FINAL A</option>
                                <option value="Final B">FINAL B</option>
                                <option value="QC LINE">QC LINE</option>
                            </select>
                        </div>

                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                :disabled="loading"
                                class="flex h-10 items-center gap-2 rounded-lg bg-blue-600 px-5 text-sm font-semibold text-white transition hover:bg-blue-700 disabled:opacity-50"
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

                <!-- Tabel DPPS -->
                <div class="overflow-x-auto rounded-lg border border-gray-200">
                    <table class="w-full min-w-[850px] text-sm">

                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-center font-semibold text-gray-700">
                                    No
                                </th>

                                <th class="px-4 py-3 text-left font-semibold text-gray-700">
                                    Part Name
                                </th>

                                <th class="px-4 py-3 text-left font-semibold text-gray-700">
                                    Part No
                                </th>

                                <th class="px-4 py-3 text-left font-semibold text-gray-700">
                                    Proses
                                </th>

                                <th class="px-4 py-3 text-right font-semibold text-gray-700">
                                    Qty
                                </th>

                                <th class="px-4 py-3 text-left font-semibold text-gray-700">
                                    Lot No.
                                </th>

                                <th class="px-4 py-3 text-left font-semibold text-gray-700">
                                    Keterangan (NG)
                                </th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-200">

                            <tr v-if="loading">
                                <td colspan="7" class="px-4 py-8 text-center text-gray-500">
                                    Memuat data...
                                </td>
                            </tr>

                            <tr v-else-if="data.length === 0">
                                <td colspan="7" class="px-4 py-8 text-center text-gray-500">
                                    Tidak ada data DPPS.
                                </td>
                            </tr>

                            <tr
                                v-for="(item, index) in paginated"
                                v-else
                                :key="item.id"
                                class="transition hover:bg-gray-50"
                            >
                                <td class="px-4 py-3 text-center text-gray-600">
                                    {{ startData + index }}
                                </td>

                                <td class="px-4 py-3 text-gray-700">
                                    {{ item.part_name }}
                                </td>

                                <td class="px-4 py-3 text-gray-700">
                                    {{ item.part_number }}
                                </td>

                                <td class="px-4 py-3 text-gray-700">
                                    {{ item.proses }}
                                </td>

                                <td class="px-4 py-3 text-right font-semibold text-gray-900">
                                    {{ formatQty(item.qty) }}
                                </td>

                                <td class="px-4 py-3 text-gray-700">
                                    {{ item.lot || '-' }}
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

                <!-- Print dan Export -->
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
                        <Download class="h-4 w-4" />
                        Export CSV
                    </button>
                </div>

            </div>
        </div>
    </div>
</template>
