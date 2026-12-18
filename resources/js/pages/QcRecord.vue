
<script setup lang="ts">
import axios from 'axios';
import { onMounted, ref } from 'vue';

import {
    Download,
    Pencil,
    Printer,
    RotateCcw,
    Search,
    Trash2,
} from '@lucide/vue';

import TablePagination from '@/components/TablePagination.vue';
import { useTablePagination } from '@/composables/useTablePagination';

interface QcRecord {
    id: number;
    tanggal_qc: string;
    time_awal: string;
    time_akhir: string;

    kode_part: string;
    line: string | null;
    proses?: string | null;
    part_number: string;
    part_name: string;
    customer: string;
    proses: string;

    id_op: string;
    name_op: string;
    shift: string;

    lot: string | null;

    ok: number;
    ngr: number;
    master_reject_ngr_id?: number | null;
    jenis_reject_ngr?: string | null;
    ket_ngr: string | null;

    ngt: number;
    master_reject_id?: number | null;
    jenis_reject_ngt?: string | null;
    ket_ngt: string | null;

    ket_losttime: string | null;
}

const records = ref<QcRecord[]>([]);
const loading = ref(true);
const error = ref('');

const {
    currentPage,
    totalPages,
    paginated,
    startData,
    endData,
    changePage,
    resetPage,
} = useTablePagination(records);

function tanggalHariIni(): string {
    return new Intl.DateTimeFormat('en-CA', {
        timeZone: 'Asia/Jakarta',
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
    }).format(new Date());
}

const tanggalQcFilter = ref(tanggalHariIni());
const shiftIdFilter = ref('');
const kodePartFilter = ref('');
const operatorIdFilter = ref('');

const showEditModal = ref(false);
const selectedRecord = ref<QcRecord | null>(null);
const editLoading = ref(false);
const editError = ref('');
interface MasterRejectOption { id:number; jenis_reject:string; proses:string }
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

function editQcRecord(record: QcRecord) {
    selectedRecord.value = { ...record } as any;
    editError.value = '';
    void loadRejectOptions((record as any).proses ?? null);
    showEditModal.value = true;
}

async function saveQcRecord() {
    if (!selectedRecord.value) return;

    editLoading.value = true;
    editError.value = '';

    const record = selectedRecord.value;

    try {
        await axios.put(`/api/qc-records/${record.id}`, {
            kode_part: record.kode_part,
            id_op: record.id_op,
            time_awal: record.time_awal,
            time_akhir: record.time_akhir,
            lot: record.lot,
            ok: record.ok,
            ngr: record.ngr,
            master_reject_ngr_id: (record as any).master_reject_ngr_id ?? null,
            ket_ngr: null,
            ngt: record.ngt,
            master_reject_id: (record as any).master_reject_id ?? null,
            ket_ngt: null,
            ket_losttime: record.ket_losttime,
        });

        showEditModal.value = false;
        selectedRecord.value = null;

        await getQcRecords();

        window.alert('Data QC berhasil diperbarui.');
    } catch (err: any) {
        console.error('Gagal memperbarui QC Record:', err);

        editError.value =
            err.response?.data?.message ??
            'Data QC gagal diperbarui. Periksa kembali data yang dimasukkan.';
    } finally {
        editLoading.value = false;
    }
}

async function getQcRecords() {
    loading.value = true;
    error.value = '';

    try {
        const params: Record<string, string> = {
            tanggal_qc: tanggalQcFilter.value,
        };

        if (shiftIdFilter.value !== '') {
            params.shift_id = shiftIdFilter.value;
        }

        if (kodePartFilter.value.trim() !== '') {
            params.kode_part = kodePartFilter.value.trim();
        }

        if (operatorIdFilter.value !== '') {
            params.id_op = operatorIdFilter.value;
        }

        const response = await axios.get('/api/qc-records', {
            params,
        });

        records.value = response.data.data ?? [];
        resetPage();
    } catch (err) {
        console.error('Gagal mengambil QC Record:', err);
        error.value = 'Gagal mengambil data QC Record.';
    } finally {
        loading.value = false;
    }
}

function filterQcRecords() {
    getQcRecords();
}

function resetFilter() {
    tanggalQcFilter.value = tanggalHariIni();
    shiftIdFilter.value = '';
    kodePartFilter.value = '';
    operatorIdFilter.value = '';

    getQcRecords();
}

function printQcRecords() {
    if (records.value.length === 0) {
        window.alert('Tidak ada data untuk dicetak.');
        return;
    }

    const columns: [string, keyof QcRecord][] = [
        ['Tanggal QC', 'tanggal_qc'],
        ['Jam Awal', 'time_awal'],
        ['Jam Akhir', 'time_akhir'],
        ['Kode Part', 'kode_part'],
        ['Line', 'line'],
        ['Part Number', 'part_number'],
        ['Part Name', 'part_name'],
        ['Customer', 'customer'],
        ['Proses', 'proses'],
        ['Lot', 'lot'],
        ['ID OP', 'id_op'],
        ['Nama OP', 'name_op'],
        ['Shift', 'shift'],
        ['OK', 'ok'],
        ['NGR', 'ngr'],
        ['Jenis Reject NGR', 'ket_ngr'],
        ['NGT', 'ngt'],
        ['Jenis Reject NGT', 'ket_ngt'],
        ['Ket. Losttime', 'ket_losttime'],
    ];

    const escapeHtml = (value: unknown) =>
        String(value ?? '-').replace(/[&<>"']/g, (char) => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;',
        })[char] ?? char);

    const headers = columns
        .map(([label]) => `<th>${escapeHtml(label)}</th>`)
        .join('');

    const rows = records.value.map((record) =>
        `<tr>${columns.map(([, key]) =>
            `<td>${escapeHtml(record[key])}</td>`
        ).join('')}</tr>`
    ).join('');

    const printWindow = window.open('', '_blank');

    if (!printWindow) {
        window.alert('Popup diblokir. Izinkan popup untuk halaman LHQC.');
        return;
    }

    printWindow.document.write(`
        <!DOCTYPE html>
        <html lang="id">
        <head>
            <meta charset="UTF-8">
            <title>QC Record</title>
            <style>
                @page {
                    size: landscape;
                    margin: 10mm;
                }

                body {
                    font-family: Arial, sans-serif;
                    color: #111;
                }

                h2 {
                    margin-bottom: 6px;
                }

                p {
                    font-size: 12px;
                }

                table {
                    width: 100%;
                    border-collapse: collapse;
                    font-size: 9px;
                }

                th, td {
                    border: 1px solid #aaa;
                    padding: 5px;
                    text-align: left;
                    overflow-wrap: anywhere;
                }

                th {
                    background: #eee;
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
            <h2>QC Record Management</h2>
            <p>Total data: ${records.value.length}</p>

            <table>
                <thead>
                    <tr>${headers}</tr>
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

function exportQcRecords() {
    if (records.value.length === 0) {
        window.alert('Tidak ada data untuk diekspor.');
        return;
    }

    const headers = [
        'Tanggal QC',
        'Jam Awal',
        'Jam Akhir',
        'Kode Part',
        'Line',
        'Part Number',
        'Part Name',
        'Customer',
        'Proses',
        'Lot',
        'ID OP',
        'Nama OP',
        'Shift',
        'OK',
        'NGR',
        'Jenis Reject NGR',
        'NGT',
        'Jenis Reject NGT',
        'Ket. Losttime',
    ];

    const rows = records.value.map((record) => [
        record.tanggal_qc,
        record.time_awal,
        record.time_akhir,
        record.kode_part,
        record.line ?? '',
        record.part_number,
        record.part_name,
        record.customer,
        record.proses,
        record.lot ?? '',
        record.id_op,
        record.name_op,
        record.shift,
        record.ok,
        record.ngr,
        ((record as any).jenis_reject_ngr ?? record.ket_ngr ?? ''),
        record.ngt,
        ((record as any).jenis_reject_ngt ?? record.ket_ngt ?? ''),
        record.ket_losttime ?? '',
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

    const tanggal = tanggalHariIni();

    link.href = url;
    link.download = `QC_Record_${tanggal}.csv`;

    document.body.appendChild(link);
    link.click();
    link.remove();

    URL.revokeObjectURL(url);
}

async function deleteQcRecord(id: number) {
    const confirmed = window.confirm(
        'Apakah kamu yakin ingin menghapus data QC ini?',
    );

    if (!confirmed) return;

    try {
        await axios.delete(`/api/qc-records/${id}`);
        await getQcRecords();

        window.alert('Data QC berhasil dihapus.');
    } catch (err: any) {
        console.error('Gagal menghapus QC Record:', err);

        window.alert(
            err.response?.data?.message ?? 'Data QC gagal dihapus.',
        );
    }
}

onMounted(() => {
    getQcRecords();
});
</script>

<template>
    <div class="min-h-full bg-[#f4f6f8] px-6 py-9 text-[#151719]">

        <!-- Header -->
        <div class="mb-[18px]">
            <h1 class="text-[18px] font-semibold tracking-[-0.4px]">
                QC Record Management
            </h1>

            <p class="mt-[3px] text-[11px] text-[#757c83]">
                Complete oversight of Inspection input records.
            </p>
        </div>

        <!-- Filter -->
        <div class="mb-4 rounded-[10px] border border-[#dfe3e8] bg-white p-4 shadow-[0_1px_2px_rgba(0,0,0,0.02)]">
            <div class="flex flex-wrap items-end gap-3">

                <div class="w-full min-w-[180px] flex-1">
                    <label
                        for="tanggal_qc"
                        class="mb-1.5 block text-[11px] font-semibold text-[#4d5359]"
                    >
                        Tanggal QC
                    </label>

                    <input
                        id="tanggal_qc"
                        v-model="tanggalQcFilter"
                        type="date"
                        class="h-9 w-full rounded-[5px] border border-[#cfd5da] bg-white px-3 text-[12px]"
                    />
                </div>

                <div class="w-full min-w-[160px] flex-1">
                    <label
                        for="shift_id"
                        class="mb-1.5 block text-[11px] font-semibold text-[#4d5359]"
                    >
                        Shift
                    </label>

                    <select
                        id="shift_id"
                        v-model="shiftIdFilter"
                        class="h-9 w-full rounded-[5px] border border-[#cfd5da] bg-white px-3 text-[12px]"
                    >
                        <option value="">Semua Shift</option>
                        <option value="1">Shift 1</option>
                        <option value="2">Shift 2</option>
                        <option value="3">Shift 3</option>
                    </select>
                </div>

                <div class="w-full min-w-[180px] flex-1">
                    <label
                        for="kode_part"
                        class="mb-1.5 block text-[11px] font-semibold text-[#4d5359]"
                    >
                        Kode Part
                    </label>

                    <input
                        id="kode_part"
                        v-model="kodePartFilter"
                        type="text"
                        placeholder="Contoh: FS202-W"
                        class="h-9 w-full rounded-[5px] border border-[#cfd5da] bg-white px-3 text-[12px]"
                        @keyup.enter="filterQcRecords"
                    />
                </div>

                <div class="w-full min-w-[180px] flex-1">
                    <label
                        for="operator_id"
                        class="mb-1.5 block text-[11px] font-semibold text-[#4d5359]"
                    >
                        Operator
                    </label>

                    <input
                        id="operator_id"
                        v-model="operatorIdFilter"
                        type="text"
                        placeholder="Contoh: 01"
                        class="h-9 w-full rounded-[5px] border border-[#cfd5da] bg-white px-3 text-[12px]"
                        @keyup.enter="filterQcRecords"
                    />
                </div>

                <button
                    type="button"
                    class="flex h-9 items-center gap-1.5 rounded-[5px] bg-[#1870cf] px-4 text-[12px] font-semibold text-white hover:bg-[#145fae] disabled:opacity-50"
                    :disabled="loading"
                    @click="filterQcRecords"
                >
                    <Search class="h-3.5 w-3.5" />
                    Filter
                </button>

                <button
                    type="button"
                    class="flex h-9 items-center gap-1.5 rounded-[5px] border border-[#cfd5da] bg-white px-4 text-[12px] font-semibold text-[#4d5359] hover:bg-[#f4f6f8]"
                    :disabled="loading"
                    @click="resetFilter"
                >
                    <RotateCcw class="h-3.5 w-3.5" />
                    Reset
                </button>

            </div>
        </div>

        <!-- Table Panel -->
        <div class="overflow-hidden rounded-[10px] border border-[#dfe3e8] bg-white shadow-[0_1px_2px_rgba(0,0,0,0.02)]">

            <!-- Loading -->
            <div
                v-if="loading"
                class="px-6 py-10 text-center text-[13px] text-[#707780]"
            >
                Loading data QC...
            </div>

            <!-- Error -->
            <div
                v-else-if="error"
                class="px-6 py-10 text-center text-[13px] text-[#d92c3a]"
            >
                {{ error }}
            </div>

            <!-- Empty -->
            <div
                v-else-if="records.length === 0"
                class="px-6 py-10 text-center text-[13px] text-[#707780]"
            >
                Tidak ada data QC Record.
            </div>

            <!-- Table -->
            <div v-else class="overflow-x-auto">
                <table class="min-w-[2000px] w-full border-collapse text-[12px]">
                    <thead>
                        <tr>
                            <th class="table-header">Tanggal QC</th>
                            <th class="table-header">Jam Awal</th>
                            <th class="table-header">Jam Akhir</th>
                            <th class="table-header">Kode Part</th>
                            <th class="table-header">Line</th>
                            <th class="table-header">Part Number</th>
                            <th class="table-header">Part Name</th>
                            <th class="table-header">Customer</th>
                            <th class="table-header">Proses</th>
                            <th class="table-header">Lot</th>
                            <th class="table-header">ID OP</th>
                            <th class="table-header">Nama OP</th>
                            <th class="table-header">Shift</th>
                            <th class="table-header text-right">OK</th>
                            <th class="table-header text-right">NGR</th>
                            <th class="table-header">Jenis Reject NGR</th>
                            <th class="table-header text-right">NGT</th>
                            <th class="table-header">Jenis Reject NGT</th>
                            <th class="table-header">Ket. Losttime</th>
                            <th class="table-header text-center">Action</th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr
                            v-for="(record, index) in paginated"
                            :key="record.id"
                            class="transition-colors hover:bg-[#eef3f8]"
                        >
                            <td :class="['table-cell', index % 2 ? 'bg-[#f8fafc]' : 'bg-white']">
                                {{ record.tanggal_qc }}
                            </td>

                            <td :class="['table-cell whitespace-nowrap', index % 2 ? 'bg-[#f8fafc]' : 'bg-white']">
                                {{ record.time_awal }}
                            </td>

                            <td :class="['table-cell whitespace-nowrap', index % 2 ? 'bg-[#f8fafc]' : 'bg-white']">
                                {{ record.time_akhir }}
                            </td>

                            <td :class="['table-cell font-semibold', index % 2 ? 'bg-[#f8fafc]' : 'bg-white']">
                                {{ record.kode_part }}
                            </td>

                            <td :class="['table-cell font-medium', index % 2 ? 'bg-[#f8fafc]' : 'bg-white']">
                                {{ record.line || '-' }}
                            </td>

                            <td :class="['table-cell', index % 2 ? 'bg-[#f8fafc]' : 'bg-white']">
                                {{ record.part_number }}
                            </td>

                            <td :class="['table-cell', index % 2 ? 'bg-[#f8fafc]' : 'bg-white']">
                                {{ record.part_name }}
                            </td>

                            <td :class="['table-cell', index % 2 ? 'bg-[#f8fafc]' : 'bg-white']">
                                {{ record.customer }}
                            </td>

                            <td :class="['table-cell', index % 2 ? 'bg-[#f8fafc]' : 'bg-white']">
                                {{ record.proses }}
                            </td>

                            <td :class="['table-cell', index % 2 ? 'bg-[#f8fafc]' : 'bg-white']">
                                {{ record.lot ?? '-' }}
                            </td>

                            <td :class="['table-cell', index % 2 ? 'bg-[#f8fafc]' : 'bg-white']">
                                {{ record.id_op }}
                            </td>

                            <td :class="['table-cell', index % 2 ? 'bg-[#f8fafc]' : 'bg-white']">
                                {{ record.name_op }}
                            </td>

                            <td :class="['table-cell', index % 2 ? 'bg-[#f8fafc]' : 'bg-white']">
                                {{ record.shift }}
                            </td>

                            <td :class="['table-cell text-right font-semibold', index % 2 ? 'bg-[#f8fafc]' : 'bg-white']">
                                {{ Number(record.ok).toLocaleString('id-ID') }}
                            </td>

                            <td :class="['table-cell text-right', index % 2 ? 'bg-[#f8fafc]' : 'bg-white']">
                                {{ Number(record.ngr).toLocaleString('id-ID') }}
                            </td>

                            <td :class="['table-cell max-w-[250px] whitespace-normal', index % 2 ? 'bg-[#f8fafc]' : 'bg-white']">
                                {{ (record as any).jenis_reject_ngr ?? (record.ket_ngr ?? '-') }}
                            </td>

                            <td :class="['table-cell text-right', index % 2 ? 'bg-[#f8fafc]' : 'bg-white']">
                                {{ Number(record.ngt).toLocaleString('id-ID') }}
                            </td>

                            <td :class="['table-cell max-w-[250px] whitespace-normal', index % 2 ? 'bg-[#f8fafc]' : 'bg-white']">
                                {{ (record as any).jenis_reject_ngt ?? (record.ket_ngt ?? '-') }}
                            </td>

                            <td :class="['table-cell max-w-[250px] whitespace-normal', index % 2 ? 'bg-[#f8fafc]' : 'bg-white']">
                                {{ record.ket_losttime ?? '-' }}
                            </td>

                            <td :class="['table-cell text-center', index % 2 ? 'bg-[#f8fafc]' : 'bg-white']">
                                <div class="flex justify-center gap-1">
                                    <button
                                        type="button"
                                        class="rounded-[4px] p-1.5 text-[#1870cf] transition-colors hover:bg-[#eef3f8]"
                                        title="Edit"
                                        @click="editQcRecord(record)"
                                    >
                                        <Pencil class="h-4 w-4" />
                                    </button>

                                    <button
                                        type="button"
                                        class="rounded-[4px] p-1.5 text-[#d84750] transition-colors hover:bg-[#fde8e8]"
                                        title="Delete"
                                        @click="deleteQcRecord(record.id)"
                                    >
                                        <Trash2 class="h-4 w-4" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div
                v-if="!loading && !error && records.length > 0"
                class="px-4 pb-4"
            >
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

        <!-- Print & Export -->
        <div class="mt-4 flex justify-end gap-3">
            <button
                type="button"
                :disabled="loading || records.length === 0"
                class="flex h-9 items-center gap-2 rounded-[5px] border border-[#1870cf] bg-white px-5 text-[12px] font-semibold text-[#1870cf] transition hover:bg-[#eef5ff] disabled:cursor-not-allowed disabled:opacity-50"
                @click="printQcRecords"
            >
                <Printer class="h-4 w-4" />
                Print
            </button>

            <button
                type="button"
                :disabled="loading || records.length === 0"
                class="flex h-9 items-center gap-2 rounded-[5px] bg-[#16834a] px-5 text-[12px] font-semibold text-white transition hover:bg-[#126b3c] disabled:cursor-not-allowed disabled:opacity-50"
                @click="exportQcRecords"
            >
                <Download class="h-4 w-4" />
                Export CSV
            </button>
        </div>

        <!-- Modal Edit QC Record -->
        <div
            v-if="showEditModal && selectedRecord"
            class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-black/40 p-4"
            @click.self="showEditModal = false"
        >
            <div class="my-auto w-full max-w-3xl rounded-xl bg-white p-6 shadow-xl">
                <div class="mb-5 flex items-center justify-between">
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900">
                            Edit QC Record
                        </h2>
                        <p class="mt-1 text-sm text-gray-500">
                            Perbarui data pemeriksaan kualitas.
                        </p>
                    </div>

                    <button
                        type="button"
                        class="rounded p-2 text-gray-500 hover:bg-gray-100"
                        @click="showEditModal = false"
                    >
                        ✕
                    </button>
                </div>

                <form @submit.prevent="saveQcRecord">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">

                        <div>
                            <label class="mb-1 block text-sm font-medium">
                                Kode Part
                            </label>
                            <input
                                v-model="selectedRecord.kode_part"
                                required
                                class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm"
                            />
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-medium">
                                ID Operator
                            </label>
                            <input
                                v-model="selectedRecord.id_op"
                                required
                                class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm"
                            />
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-medium">
                                Jam Awal
                            </label>
                            <input
                                v-model="selectedRecord.time_awal"
                                type="time"
                                step="1"
                                required
                                class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm"
                            />
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-medium">
                                Jam Akhir
                            </label>
                            <input
                                v-model="selectedRecord.time_akhir"
                                type="time"
                                step="1"
                                required
                                class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm"
                            />
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-medium">
                                Lot
                            </label>
                            <input
                                v-model="selectedRecord.lot"
                                class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm"
                            />
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-medium">
                                OK
                            </label>
                            <input
                                v-model.number="selectedRecord.ok"
                                type="number"
                                min="0"
                                required
                                class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm"
                            />
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-medium">
                                NGR
                            </label>
                            <input
                                v-model.number="selectedRecord.ngr"
                                type="number"
                                min="0"
                                required
                                class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm"
                            />
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-medium">
                                NGT
                            </label>
                            <input
                                v-model.number="selectedRecord.ngt"
                                type="number"
                                min="0"
                                required
                                class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm"
                            />
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-medium">
                                Jenis Reject (NG Repair) <span v-if="Number(selectedRecord.ngr) > 0" class="text-red-500">*</span>
                            </label>
                            <select v-model="(selectedRecord as any).master_reject_ngr_id" :disabled="loadingReject" class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm disabled:bg-gray-100">
                                <option :value="null">Pilih jenis reject</option>
                                <option v-for="opt in rejectOptions" :key="'ngr-'+opt.id" :value="opt.id">{{ opt.jenis_reject }}</option>
                            </select>
                            <p class="mt-1 text-xs text-gray-500">Opsi mengikuti proses ({{ (selectedRecord as any).proses }}). Pilihan SEMUA berlaku untuk semua proses.</p>
                        </div>

                                                <div>
                            <label class="mb-1 block text-sm font-medium">
                                Jenis Reject (NGT) <span v-if="Number(selectedRecord.ngt) > 0" class="text-red-500">*</span>
                            </label>
                            <select v-model="selectedRecord.master_reject_id" :disabled="loadingReject" class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm disabled:bg-gray-100">
                                <option :value="null">Pilih jenis reject</option>
                                <option v-for="opt in rejectOptions" :key="opt.id" :value="opt.id">{{ opt.jenis_reject }}</option>
                            </select>
                            <p class="mt-1 text-xs text-gray-500">Opsi mengikuti proses ({{ selectedRecord.proses }}). Pilihan SEMUA berlaku untuk semua proses.</p>
                        </div>



                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-sm font-medium">
                                Keterangan Losttime
                            </label>
                            <textarea
                                v-model="selectedRecord.ket_losttime"
                                rows="2"
                                class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm"
                            ></textarea>
                        </div>
                    </div>

                    <p
                        v-if="editError"
                        class="mt-4 rounded-md bg-red-50 p-3 text-sm text-red-600"
                    >
                        {{ editError }}
                    </p>

                    <div class="mt-6 flex justify-end gap-3">
                        <button
                            type="button"
                            class="rounded-md border border-gray-300 px-4 py-2 text-sm hover:bg-gray-50"
                            :disabled="editLoading"
                            @click="showEditModal = false"
                        >
                            Batal
                        </button>

                        <button
                            type="submit"
                            :disabled="editLoading"
                            class="rounded-md bg-[#1870cf] px-5 py-2 text-sm font-semibold text-white hover:bg-[#145fae] disabled:opacity-50"
                        >
                            {{ editLoading ? 'Menyimpan...' : 'Simpan Perubahan' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</template>

<style scoped>
.table-header {
    height: 40px;
    padding: 0 12px;
    border-bottom: 1px solid #dfe3e7;
    background: #f4f5f6;
    color: #4d5359;
    text-align: left;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    white-space: nowrap;
}

.table-cell {
    min-height: 42px;
    padding: 9px 12px;
    border-bottom: 1px solid #edf0f2;
    color: #42474c;
    vertical-align: top;
}
</style>
