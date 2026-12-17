<script setup lang="ts">
import { ref } from 'vue';
import axios from 'axios';
import * as XLSX from 'xlsx';
import { Download, FileSpreadsheet, Upload, X } from '@lucide/vue';

export interface ImportColumn {
    key: string;
    label: string;
    required?: boolean;
    example?: string;
}

interface RowError {
    row: number;
    messages: string[];
}

const props = defineProps<{
    title: string;
    endpoint: string;
    templateName: string;
    columns: ImportColumn[];
}>();

const emit = defineEmits<{
    imported: [];
}>();

const fileInput = ref<HTMLInputElement | null>(null);
const fileName = ref('');
const rows = ref<Record<string, string>[]>([]);

const importing = ref(false);
const errorMessage = ref('');
const successMessage = ref('');
const rowErrors = ref<RowError[]>([]);

// Samakan penulisan header: "Kode Part *" -> "kode_part"
function normalizeHeader(value: unknown): string {
    return String(value ?? '')
        .replace(/\*/g, '')
        .trim()
        .toLowerCase()
        .replace(/[\s-]+/g, '_');
}

function resetMessages() {
    errorMessage.value = '';
    successMessage.value = '';
    rowErrors.value = [];
}

function clearFile() {
    fileName.value = '';
    rows.value = [];

    if (fileInput.value) {
        fileInput.value.value = '';
    }
}

// Download template Excel
function downloadTemplate() {
    const header = props.columns.map((col) =>
        col.required ? `${col.label} *` : col.label,
    );
    const sheet = XLSX.utils.aoa_to_sheet([header]);

    sheet['!cols'] = props.columns.map((col) => ({
        wch: Math.max(col.label.length + 4, (col.example ?? '').length + 2, 14),
    }));

    const petunjuk = XLSX.utils.aoa_to_sheet([
        ['PETUNJUK IMPORT ' + props.title.toUpperCase()],
        [],
        ['1. Isi data mulai baris ke-2 pada sheet "Data".'],
        ['2. Jangan mengubah nama kolom di baris pertama.'],
        ['3. Kolom bertanda * wajib diisi.'],
        ['4. Jika kode sudah ada di sistem, datanya akan diperbarui.'],
        ['5. Jika ada baris yang salah, seluruh import dibatalkan dan daftar error akan ditampilkan.'],
        ['6. Untuk kode yang diawali angka 0 (contoh: 007), format kolomnya sebagai Text sebelum diisi.'],
        [],
        ['Kolom', 'Wajib', 'Contoh'],
        ...props.columns.map((col) => [
            col.label,
            col.required ? 'Ya' : 'Tidak',
            col.example ?? '',
        ]),
    ]);

    petunjuk['!cols'] = [{ wch: 30 }, { wch: 10 }, { wch: 25 }];

    const workbook = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(workbook, sheet, 'Data');
    XLSX.utils.book_append_sheet(workbook, petunjuk, 'Petunjuk');

    XLSX.writeFile(workbook, props.templateName);
}

// Baca file Excel yang dipilih
async function onFileChange(event: Event) {
    resetMessages();
    rows.value = [];

    const file = (event.target as HTMLInputElement).files?.[0];

    if (!file) {
        fileName.value = '';
        return;
    }

    fileName.value = file.name;

    if (file.size > 5 * 1024 * 1024) {
        errorMessage.value = 'Ukuran file maksimal 5 MB.';
        clearFile();
        return;
    }

    try {
        const buffer = await file.arrayBuffer();
        const workbook = XLSX.read(buffer, { type: 'array' });

        // Pakai sheet "Data" jika ada, selain itu sheet pertama.
        const sheetName = workbook.SheetNames.includes('Data')
            ? 'Data'
            : workbook.SheetNames[0];

        const sheet = workbook.Sheets[sheetName];

        const raw = XLSX.utils.sheet_to_json<unknown[]>(sheet, {
            header: 1,
            raw: false,
            defval: '',
            blankrows: true,
        });

        if (raw.length < 2) {
            errorMessage.value = 'File tidak berisi data. Isi data mulai baris ke-2.';
            clearFile();
            return;
        }

        const headers = (raw[0] ?? []).map(normalizeHeader);

        // Cocokkan header file dengan kolom template.
        const columnIndex: Record<string, number> = {};

        for (const col of props.columns) {
            const idx = headers.findIndex(
                (h) => h === col.key || h === normalizeHeader(col.label),
            );

            if (idx !== -1) {
                columnIndex[col.key] = idx;
            }
        }

        const missing = props.columns
            .filter((col) => col.required && columnIndex[col.key] === undefined)
            .map((col) => col.label);

        if (missing.length > 0) {
            errorMessage.value =
                'Kolom berikut tidak ditemukan: ' +
                missing.join(', ') +
                '. Gunakan template yang disediakan.';
            clearFile();
            return;
        }

        // Baris kosong di akhir diabaikan, tetapi baris kosong di tengah
        // tetap dikirim agar nomor baris error sesuai dengan Excel.
        const dataRows = raw.slice(1).map((line) => {
            const item: Record<string, string> = {};

            for (const col of props.columns) {
                const idx = columnIndex[col.key];
                item[col.key] =
                    idx === undefined ? '' : String(line[idx] ?? '').trim();
            }

            return item;
        });

        while (
            dataRows.length > 0 &&
            Object.values(dataRows[dataRows.length - 1]).every((v) => v === '')
        ) {
            dataRows.pop();
        }

        if (dataRows.length === 0) {
            errorMessage.value = 'File tidak berisi data. Isi data mulai baris ke-2.';
            clearFile();
            return;
        }

        rows.value = dataRows;
    } catch {
        errorMessage.value = 'File tidak dapat dibaca. Pastikan file berformat Excel (.xlsx / .xls).';
        clearFile();
    }
}

// Kirim data ke server
async function importData() {
    if (rows.value.length === 0) return;

    resetMessages();
    importing.value = true;

    try {
        const response = await axios.post(props.endpoint, {
            rows: rows.value,
        });

        successMessage.value = response.data.message;
        clearFile();
        emit('imported');
    } catch (error: any) {
        errorMessage.value =
            error.response?.data?.message ?? 'Import gagal diproses.';
        rowErrors.value = error.response?.data?.row_errors ?? [];
    } finally {
        importing.value = false;
    }
}
</script>

<template>
    <div class="mb-6 rounded-xl bg-white p-5 shadow-sm md:p-6">
        <div class="mb-4 flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
            <div>
                <h2 class="text-lg font-semibold text-gray-800">
                    Import {{ title }} dari Excel
                </h2>
                <p class="mt-1 text-sm text-gray-500">
                    Download template, isi datanya, lalu upload untuk menyimpan banyak data sekaligus.
                </p>
            </div>

            <button
                type="button"
                class="flex items-center justify-center gap-2 rounded-lg border border-green-600 px-4 py-2 text-sm font-medium text-green-700 hover:bg-green-50"
                @click="downloadTemplate"
            >
                <Download class="h-4 w-4" />
                Download Template
            </button>
        </div>

        <div class="flex flex-col gap-3 md:flex-row md:items-center">
            <label
                class="flex flex-1 cursor-pointer items-center gap-3 rounded-lg border border-dashed border-gray-300 px-4 py-3 text-sm text-gray-600 hover:border-blue-400 hover:bg-blue-50"
            >
                <FileSpreadsheet class="h-5 w-5 shrink-0 text-green-600" />
                <span class="truncate">
                    {{ fileName || 'Pilih file Excel (.xlsx / .xls)' }}
                </span>
                <span
                    v-if="rows.length > 0"
                    class="ml-auto shrink-0 rounded-full bg-blue-100 px-2 py-0.5 text-xs font-medium text-blue-700"
                >
                    {{ rows.length }} baris
                </span>
                <input
                    ref="fileInput"
                    type="file"
                    accept=".xlsx,.xls"
                    class="hidden"
                    @change="onFileChange"
                />
            </label>

            <button
                v-if="fileName"
                type="button"
                title="Batal"
                class="flex items-center justify-center rounded-lg border border-gray-300 px-3 py-3 text-gray-600 hover:bg-gray-50"
                :disabled="importing"
                @click="clearFile(); resetMessages()"
            >
                <X class="h-4 w-4" />
            </button>

            <button
                type="button"
                class="flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-5 py-3 text-sm font-medium text-white hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50"
                :disabled="rows.length === 0 || importing"
                @click="importData"
            >
                <Upload class="h-4 w-4" />
                {{ importing ? 'Mengimport...' : 'Import Data' }}
            </button>
        </div>

        <div
            v-if="successMessage"
            class="mt-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-700"
        >
            {{ successMessage }}
        </div>

        <div
            v-if="errorMessage"
            class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"
        >
            <p class="font-medium">{{ errorMessage }}</p>

            <ul
                v-if="rowErrors.length > 0"
                class="mt-2 max-h-60 list-disc space-y-1 overflow-y-auto pl-5"
            >
                <li v-for="item in rowErrors" :key="item.row">
                    <span class="font-semibold">Baris {{ item.row }}:</span>
                    {{ item.messages.join(' ') }}
                </li>
            </ul>
        </div>
    </div>
</template>
