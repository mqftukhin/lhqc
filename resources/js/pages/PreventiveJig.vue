<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import axios from 'axios';
import TablePagination from '@/components/TablePagination.vue';
import { useTablePagination } from '@/composables/useTablePagination';
import {
    AlertTriangle,
    Check,
    CheckCircle2,
    Clock,
    RefreshCw,
    RotateCcw,
    Search,
    Wrench,
    X,
} from '@lucide/vue';

type JigStatus = 'ok' | 'preventive' | 'overdue';
type ResetStatus = 'pending' | 'approved' | 'rejected';

interface JigMonitoringItem {
    id: number;
    kode_jig: string;
    parent_kode: string | null;
    part_number: string;
    part_name: string;
    customer: string | null;
    tool_inspect: string;
    method_inspect: string | null;
    strokes: number;
    ok_strokes: number;
    ngr_strokes: number;
    ngt_strokes: number;
    used_strokes: number;
    remaining_strokes: number;
    usage_percent: number;
    status: JigStatus;
    last_qc_date: string | null;
    usage_offset: number;
    reset_cycle: number;
    last_reset_at: string | null;
    pending_reset: boolean;
}

interface JigMonitoringSummary {
    total: number;
    ok: number;
    preventive: number;
    overdue: number;
    pending_reset: number;
}

interface JigMonitoringResponse {
    message: string;
    threshold_percent: number;
    summary: JigMonitoringSummary;
    data: JigMonitoringItem[];
}

interface JigResetRequest {
    id: number;
    master_jig_id: number;
    kode_jig: string | null;
    part_name: string | null;
    status: ResetStatus;
    usage_at_request: number;
    note: string | null;
    admin_note: string | null;
    requester: string | null;
    reviewer: string | null;
    reviewed_at: string | null;
    created_at: string | null;
}

const page = usePage();

const role = computed(
    () =>
        (page.props.auth as { user?: { role?: string } } | undefined)?.user
            ?.role ?? null,
);

const isAdmin = computed(() => role.value === 'admin');
const canRequest = computed(() => role.value === 'operator_1');

const jigs = ref<JigMonitoringItem[]>([]);
const summary = ref<JigMonitoringSummary>({
    total: 0,
    ok: 0,
    preventive: 0,
    overdue: 0,
    pending_reset: 0,
});
const thresholdPercent = ref(6);

const loading = ref(true);
const errorMessage = ref('');
const actionMessage = ref('');

const search = ref('');
type StatusFilter = '' | 'perlu' | JigStatus;
const statusFilter = ref<StatusFilter>('perlu');

const resetRequests = ref<JigResetRequest[]>([]);
const requestsLoading = ref(true);
const requestsError = ref('');
const requestActionError = ref('');

const showResetModal = ref(false);
const selectedJig = ref<JigMonitoringItem | null>(null);
const resetNote = ref('');
const resetFormError = ref('');
const submittingReset = ref(false);

const pendingResetCount = computed(
    () =>
        resetRequests.value.filter((item) => item.status === 'pending').length,
);

const approvedResetCount = computed(
    () =>
        resetRequests.value.filter((item) => item.status === 'approved').length,
);

const jigTampil = computed(() => {
    const keyword = search.value.trim().toLowerCase();

    return jigs.value
        .filter((item) => {
            if (statusFilter.value === '') return true;
            if (statusFilter.value === 'perlu') return item.status !== 'ok';

            return item.status === statusFilter.value;
        })
        .filter((item) => {
            if (keyword === '') return true;

            return [
                item.kode_jig,
                item.parent_kode,
                item.part_number,
                item.part_name,
                item.customer,
                item.tool_inspect,
            ]
                .filter(Boolean)
                .some((value) => String(value).toLowerCase().includes(keyword));
        });
});

const thereIsFilter = computed(
    () => search.value !== '' || statusFilter.value !== 'perlu',
);

const {
    currentPage: jigPage,
    totalPages: jigTotalPages,
    paginated: jigPaginated,
    startData: jigStartData,
    endData: jigEndData,
    changePage: changeJigPage,
    resetPage: resetJigPage,
} = useTablePagination(jigTampil);

watch([search, statusFilter], () => resetJigPage());

const requestSearch = ref('');
const requestStatusFilter = ref<'' | ResetStatus>('');

const resetRequestsTampil = computed(() => {
    const keyword = requestSearch.value.trim().toLowerCase();

    return resetRequests.value
        .filter(
            (item) =>
                requestStatusFilter.value === '' ||
                item.status === requestStatusFilter.value,
        )
        .filter((item) => {
            if (keyword === '') return true;

            return [
                item.kode_jig,
                item.part_name,
                item.requester,
                item.reviewer,
                item.note,
                item.admin_note,
            ]
                .filter(Boolean)
                .some((value) => String(value).toLowerCase().includes(keyword));
        });
});

const thereIsRequestFilter = computed(
    () => requestSearch.value !== '' || requestStatusFilter.value !== '',
);

const {
    currentPage: requestPage,
    totalPages: requestTotalPages,
    paginated: requestPaginated,
    startData: requestStartData,
    endData: requestEndData,
    changePage: changeRequestPage,
    resetPage: resetRequestPage,
} = useTablePagination(resetRequestsTampil);

watch([requestSearch, requestStatusFilter], () => resetRequestPage());

function resetRequestFilter() {
    requestSearch.value = '';
    requestStatusFilter.value = '';
    resetRequestPage();
}

function formatAngka(value: number): string {
    return value.toLocaleString('id-ID');
}

function formatTanggal(value: string | null): string {
    if (!value) return '-';

    const [y, m, d] = value.split('-').map(Number);

    return new Date(y, m - 1, d).toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    });
}

function formatDateTime(value: string | null): string {
    if (!value) return '-';

    const date = new Date(value.replace(' ', 'T'));

    if (Number.isNaN(date.getTime())) return value;

    return date.toLocaleString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
}

const statusLabel: Record<JigStatus, string> = {
    ok: 'OK',
    preventive: 'PREVENTIVE',
    overdue: 'OVERDUE',
};

const statusRowClass: Record<JigStatus, string> = {
    ok: '',
    preventive: 'bg-amber-50/40',
    overdue: 'bg-red-50/50',
};

const progressClass: Record<JigStatus, string> = {
    ok: 'bg-green-500',
    preventive: 'bg-amber-500',
    overdue: 'bg-red-500',
};

const resetStatusLabel: Record<ResetStatus, string> = {
    pending: 'MENUNGGU',
    approved: 'DISETUJUI',
    rejected: 'DITOLAK',
};

const resetStatusClass: Record<ResetStatus, string> = {
    pending: 'border-amber-200 bg-amber-50 text-amber-700',
    approved: 'border-green-200 bg-green-50 text-green-700',
    rejected: 'border-red-200 bg-red-50 text-red-700',
};

function usageBarWidth(item: JigMonitoringItem): string {
    return `${Math.min(100, Math.max(0, item.usage_percent))}%`;
}

async function loadJigs(showLoading = true) {
    if (showLoading) loading.value = true;
    errorMessage.value = '';

    try {
        const response = await axios.get<JigMonitoringResponse>(
            '/api/monitoring-jig-insp',
        );

        jigs.value = response.data.data ?? [];
        summary.value = response.data.summary;
        thresholdPercent.value = response.data.threshold_percent;
        resetJigPage();
    } catch (error: any) {
        console.error('Gagal mengambil data jig:', error);

        errorMessage.value =
            error.response?.data?.message ??
            'Gagal mengambil data jig untuk preventive.';
    } finally {
        loading.value = false;
    }
}

async function loadRequests(showLoading = true) {
    if (showLoading) requestsLoading.value = true;
    requestsError.value = '';

    try {
        const response = await axios.get('/api/jig-stroke-reset-requests');

        resetRequests.value = response.data.data ?? [];
        resetRequestPage();
    } catch (error: any) {
        requestsError.value =
            error.response?.data?.message ??
            'Gagal mengambil data pengajuan preventive.';
    } finally {
        requestsLoading.value = false;
    }
}

function resetFilter() {
    search.value = '';
    statusFilter.value = 'perlu';
    resetJigPage();
}

function openResetModal(item: JigMonitoringItem) {
    selectedJig.value = item;
    resetNote.value = '';
    resetFormError.value = '';
    showResetModal.value = true;
}

function closeResetModal() {
    showResetModal.value = false;
    selectedJig.value = null;
    resetNote.value = '';
    resetFormError.value = '';
}

async function submitReset() {
    if (!selectedJig.value) return;

    resetFormError.value = '';
    submittingReset.value = true;

    try {
        const response = await axios.post('/api/jig-stroke-reset-requests', {
            master_jig_id: selectedJig.value.id,
            note: resetNote.value.trim() || null,
        });

        actionMessage.value = response.data.message;

        closeResetModal();

        await Promise.all([loadJigs(false), loadRequests(false)]);
    } catch (error: any) {
        resetFormError.value =
            error.response?.data?.message ??
            'Gagal mengirim pengajuan preventive.';
    } finally {
        submittingReset.value = false;
    }
}

async function processRequest(
    item: JigResetRequest,
    action: 'approve' | 'reject',
    adminNote: string | null = null,
) {
    requestActionError.value = '';

    try {
        const response = await axios.put(
            `/api/jig-stroke-reset-requests/${item.id}/${action}`,
            { admin_note: adminNote },
        );

        actionMessage.value = response.data.message;

        await Promise.all([loadJigs(false), loadRequests(false)]);
    } catch (error: any) {
        requestActionError.value =
            error.response?.data?.message ??
            'Gagal memproses pengajuan preventive.';
    }
}

async function approveRequest(item: JigResetRequest) {
    const yakin = window.confirm(
        `Setujui preventive untuk jig ${item.kode_jig}? Pemakaian stroke akan kembali ke 0.`,
    );

    if (!yakin) return;

    await processRequest(item, 'approve');
}

async function rejectRequest(item: JigResetRequest) {
    const alasan = window.prompt(
        `Tolak pengajuan preventive untuk jig ${item.kode_jig}? Alasan (opsional):`,
        '',
    );

    if (alasan === null) return;

    await processRequest(item, 'reject', alasan.trim() || null);
}

let refreshInterval: ReturnType<typeof setInterval> | undefined;

onMounted(() => {
    loadJigs();
    loadRequests();

    refreshInterval = setInterval(() => {
        loadJigs(false);
        loadRequests(false);
    }, 60_000);
});

onUnmounted(() => {
    if (refreshInterval) clearInterval(refreshInterval);
});
</script>

<template>
    <div class="min-h-screen bg-[#f5f6f8] p-4 md:p-6">
        <div class="mx-auto max-w-[1600px]">
            <!-- HEADER -->
            <div
                class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between"
            >
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">
                        Preventive Jig
                    </h1>
                </div>

                <button
                    type="button"
                    class="flex items-center justify-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50"
                    :disabled="loading"
                    @click="
                        loadJigs();
                        loadRequests();
                    "
                >
                    <RefreshCw
                        class="h-4 w-4"
                        :class="{ 'animate-spin': loading }"
                    />
                    Refresh
                </button>
            </div>

            <!-- ACTION MESSAGE -->
            <div
                v-if="actionMessage"
                class="mb-4 flex items-start justify-between gap-3 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-700"
            >
                <span>{{ actionMessage }}</span>
                <button
                    type="button"
                    class="text-green-700 hover:text-green-900"
                    @click="actionMessage = ''"
                >
                    <X class="h-4 w-4" />
                </button>
            </div>

            <!-- SUMMARY -->
            <div
                class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4"
            >
                <div
                    class="rounded-xl border border-amber-200 bg-white p-5 shadow-sm"
                >
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-amber-700">
                                Preventive
                            </p>
                            <p class="mt-2 text-3xl font-bold text-amber-700">
                                {{ formatAngka(summary.preventive) }}
                            </p>
                        </div>
                        <div class="rounded-lg bg-amber-50 p-3 text-amber-600">
                            <Clock class="h-6 w-6" />
                        </div>
                    </div>
                </div>

                <div
                    class="rounded-xl border border-red-200 bg-white p-5 shadow-sm"
                >
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-red-700">
                                Overdue
                            </p>
                            <p class="mt-2 text-3xl font-bold text-red-700">
                                {{ formatAngka(summary.overdue) }}
                            </p>
                        </div>
                        <div class="rounded-lg bg-red-50 p-3 text-red-600">
                            <AlertTriangle class="h-6 w-6" />
                        </div>
                    </div>
                </div>

                <div
                    class="rounded-xl border border-blue-200 bg-white p-5 shadow-sm"
                >
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-blue-700">
                                Menunggu Approval
                            </p>
                            <p class="mt-2 text-3xl font-bold text-blue-700">
                                {{ formatAngka(pendingResetCount) }}
                            </p>
                        </div>
                        <div class="rounded-lg bg-blue-50 p-3 text-blue-600">
                            <RotateCcw class="h-6 w-6" />
                        </div>
                    </div>
                </div>

                <div
                    class="rounded-xl border border-green-200 bg-white p-5 shadow-sm"
                >
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-green-700">
                                Preventive Disetujui
                            </p>
                            <p class="mt-2 text-3xl font-bold text-green-700">
                                {{ formatAngka(approvedResetCount) }}
                            </p>
                        </div>
                        <div class="rounded-lg bg-green-50 p-3 text-green-600">
                            <CheckCircle2 class="h-6 w-6" />
                        </div>
                    </div>
                </div>
            </div>

            <!-- STATUS JIG INSPECTION -->
            <div
                class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm md:p-6"
            >
                <div
                    class="mb-5 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between"
                >
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900">
                            Status JIG Inspection
                        </h2>
                    </div>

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
                            />
                        </div>

                        <select
                            v-model="statusFilter"
                            class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-800 outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                        >
                            <option value="perlu">Preventive &amp; Overdue</option>
                            <option value="overdue">Overdue</option>
                            <option value="preventive">Preventive</option>
                            <option value="ok">OK</option>
                            <option value="">Semua Status</option>
                        </select>

                        <button
                            type="button"
                            title="Reset filter"
                            class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-gray-600 hover:bg-gray-50"
                            :disabled="!thereIsFilter"
                            @click="resetFilter"
                        >
                            <RotateCcw class="h-4 w-4" />
                        </button>
                    </div>
                </div>

                <div
                    v-if="loading && jigs.length === 0"
                    class="rounded-lg border border-gray-200 p-10 text-center text-sm text-gray-500"
                >
                    Memuat data jig...
                </div>

                <div
                    v-else-if="errorMessage && jigs.length === 0"
                    class="rounded-lg border border-red-200 bg-red-50 p-6"
                >
                    <p class="font-semibold text-red-700">
                        Gagal memuat data jig
                    </p>
                    <p class="mt-1 text-sm text-red-600">
                        {{ errorMessage }}
                    </p>
                    <button
                        type="button"
                        class="mt-4 rounded-lg bg-red-600 px-4 py-2 text-sm font-medium text-white hover:bg-red-700"
                        @click="loadJigs()"
                    >
                        Coba Lagi
                    </button>
                </div>

                <div
                    v-else
                    class="overflow-x-auto rounded-lg border border-gray-200"
                >
                    <table class="w-full min-w-[1100px] text-sm">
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
                                    Tool Inspect
                                </th>
                                <th
                                    class="px-4 py-3 text-right font-semibold text-gray-700"
                                >
                                    Strokes
                                </th>
                                <th
                                    class="px-4 py-3 text-left font-semibold text-gray-700"
                                >
                                    Pemakaian
                                </th>
                                <th
                                    class="px-4 py-3 text-left font-semibold text-gray-700"
                                >
                                    QC Terakhir
                                </th>
                                <th
                                    class="px-4 py-3 text-center font-semibold text-gray-700"
                                >
                                    Aksi
                                </th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-200">
                            <tr v-if="jigTampil.length === 0">
                                <td
                                    colspan="9"
                                    class="px-4 py-10 text-center text-gray-500"
                                >
                                    {{
                                        thereIsFilter
                                            ? 'Tidak ada jig yang cocok dengan filter.'
                                            : 'Tidak ada jig dengan status preventive atau overdue. Semua jig dalam status OK.'
                                    }}
                                </td>
                            </tr>

                            <tr
                                v-for="(item, index) in jigPaginated"
                                v-else
                                :key="item.id"
                                class="hover:bg-gray-50"
                                :class="statusRowClass[item.status]"
                            >
                                <td class="px-4 py-3 text-gray-700">
                                    {{ jigStartData + index }}
                                </td>

                                <td class="px-4 py-3 font-medium text-gray-900">
                                    <div>{{ item.kode_jig }}</div>
                                    <div
                                        class="text-xs font-normal text-gray-400"
                                    >
                                        parent: {{ item.parent_kode ?? '-' }}
                                        <template v-if="item.reset_cycle > 0">
                                            &middot; preventive ke-{{
                                                item.reset_cycle
                                            }}
                                        </template>
                                    </div>
                                </td>

                                <td class="px-4 py-3 text-gray-700">
                                    {{ item.part_number }}
                                </td>

                                <td class="px-4 py-3 text-gray-700">
                                    {{ item.part_name }}
                                </td>

                                <td class="px-4 py-3 text-gray-700">
                                    {{ item.tool_inspect }}
                                </td>

                                <td
                                    class="px-4 py-3 text-right font-medium text-gray-700"
                                >
                                    {{ formatAngka(item.strokes) }}
                                </td>

                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2">
                                        <div
                                            class="h-2 w-28 overflow-hidden rounded-full bg-gray-200"
                                        >
                                            <div
                                                class="h-full rounded-full"
                                                :class="
                                                    progressClass[item.status]
                                                "
                                                :style="{
                                                    width: usageBarWidth(item),
                                                }"
                                            ></div>
                                        </div>

                                        <span
                                            class="text-xs font-medium text-gray-600"
                                        >
                                            {{
                                                item.usage_percent.toLocaleString(
                                                    'id-ID',
                                                    {
                                                        minimumFractionDigits: 0,
                                                        maximumFractionDigits: 2,
                                                    },
                                                )
                                            }}%
                                        </span>
                                    </div>
                                </td>

                                <td class="px-4 py-3 text-gray-700">
                                    {{ formatTanggal(item.last_qc_date) }}
                                </td>

                                <td class="px-4 py-3 text-center">
                                    <button
                                        v-if="
                                            canRequest &&
                                            !item.pending_reset &&
                                            item.status !== 'ok'
                                        "
                                        type="button"
                                        class="inline-flex items-center gap-1 rounded-lg border border-amber-300 bg-amber-50 px-2.5 py-1.5 text-xs font-semibold text-amber-700 hover:bg-amber-100"
                                        @click="openResetModal(item)"
                                    >
                                        <RotateCcw class="h-3.5 w-3.5" />
                                        Ajukan Preventive
                                    </button>

                                    <span
                                        v-else-if="item.pending_reset"
                                        class="text-xs font-medium text-amber-600"
                                    >
                                        Menunggu approval
                                    </span>

                                    <span v-else class="text-xs text-gray-400">
                                        -
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <TablePagination
                    :page="jigPage"
                    :total-pages="jigTotalPages"
                    :start-data="jigStartData"
                    :end-data="jigEndData"
                    :total="jigTampil.length"
                    @update:page="changeJigPage"
                />

                <div
                    v-if="jigs.length > 0"
                    class="mt-4 flex flex-col gap-1 text-xs text-gray-500 sm:flex-row sm:items-center sm:justify-between"
                >
                    <span>
                        Total {{ formatAngka(summary.total) }} jig &middot;
                        {{ formatAngka(jigTampil.length) }} sesuai filter.
                    </span>
                    <span>
                        OK: pemakaian &lt; {{ 100 - thresholdPercent }}% strokes
                        &middot; Preventive: pemakaian &ge;
                        {{ 100 - thresholdPercent }}% strokes &middot; Overdue:
                        sisa &le; 0
                    </span>
                </div>
            </div>

            <!-- RIWAYAT PREVENTIVE -->
            <div
                class="mt-6 rounded-xl border border-gray-200 bg-white p-5 shadow-sm md:p-6"
            >
                <div
                    class="mb-5 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between"
                >
                    <div>
                        <h2
                            class="flex flex-wrap items-center gap-2 text-lg font-semibold text-gray-900"
                        >
                            Riwayat Preventive
                            <span
                                v-if="pendingResetCount > 0"
                                class="rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-700"
                            >
                                {{ pendingResetCount }} menunggu
                            </span>
                        </h2>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <div class="relative">
                            <Search
                                class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-gray-400"
                            />

                            <input
                                v-model="requestSearch"
                                type="text"
                                placeholder="Cari kode, part, pengaju..."
                                class="w-full rounded-lg border border-gray-300 py-2 pr-3 pl-9 text-sm text-gray-900 outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 md:w-64"
                            />
                        </div>

                        <select
                            v-model="requestStatusFilter"
                            class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-800 outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                        >
                            <option value="">Semua Status</option>
                            <option value="pending">Menunggu</option>
                            <option value="approved">Disetujui</option>
                            <option value="rejected">Ditolak</option>
                        </select>

                        <button
                            type="button"
                            title="Reset filter"
                            class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-gray-600 hover:bg-gray-50 disabled:opacity-50"
                            :disabled="!thereIsRequestFilter"
                            @click="resetRequestFilter"
                        >
                            <RotateCcw class="h-4 w-4" />
                        </button>

                        <button
                            type="button"
                            class="flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-700 hover:bg-gray-50 disabled:opacity-50"
                            :disabled="requestsLoading"
                            @click="loadRequests()"
                        >
                            <RefreshCw
                                class="h-4 w-4"
                                :class="{ 'animate-spin': requestsLoading }"
                            />
                            Muat Ulang
                        </button>
                    </div>
                </div>

                <div
                    v-if="requestActionError"
                    class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700"
                >
                    {{ requestActionError }}
                </div>

                <div
                    v-if="requestsLoading && resetRequests.length === 0"
                    class="rounded-lg border border-gray-200 p-8 text-center text-sm text-gray-500"
                >
                    Memuat pengajuan preventive...
                </div>

                <div
                    v-else-if="requestsError && resetRequests.length === 0"
                    class="rounded-lg border border-red-200 bg-red-50 p-5 text-sm text-red-700"
                >
                    {{ requestsError }}
                </div>

                <div
                    v-else
                    class="overflow-x-auto rounded-lg border border-gray-200"
                >
                    <table class="w-full min-w-[1050px] text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th
                                    class="px-4 py-3 text-left font-semibold text-gray-700"
                                >
                                    Waktu
                                </th>
                                <th
                                    class="px-4 py-3 text-left font-semibold text-gray-700"
                                >
                                    Kode Jig
                                </th>
                                <th
                                    class="px-4 py-3 text-left font-semibold text-gray-700"
                                >
                                    Part Name
                                </th>
                                <th
                                    class="px-4 py-3 text-right font-semibold text-gray-700"
                                >
                                    Pemakaian Saat Ajuan
                                </th>
                                <th
                                    class="px-4 py-3 text-left font-semibold text-gray-700"
                                >
                                    Diajukan Oleh
                                </th>
                                <th
                                    class="px-4 py-3 text-left font-semibold text-gray-700"
                                >
                                    Catatan
                                </th>
                                <th
                                    class="px-4 py-3 text-center font-semibold text-gray-700"
                                >
                                    Status
                                </th>
                                <th
                                    class="px-4 py-3 text-center font-semibold text-gray-700"
                                >
                                    Aksi
                                </th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-200">
                            <tr v-if="resetRequestsTampil.length === 0">
                                <td
                                    colspan="8"
                                    class="px-4 py-8 text-center text-gray-500"
                                >
                                    {{
                                        thereIsRequestFilter
                                            ? 'Tidak ada pengajuan yang cocok dengan filter.'
                                            : 'Belum ada pengajuan preventive.'
                                    }}
                                </td>
                            </tr>

                            <tr
                                v-for="item in requestPaginated"
                                v-else
                                :key="item.id"
                                class="hover:bg-gray-50"
                            >
                                <td
                                    class="px-4 py-3 whitespace-nowrap text-gray-600"
                                >
                                    {{ formatDateTime(item.created_at) }}
                                </td>

                                <td class="px-4 py-3 font-medium text-gray-900">
                                    {{ item.kode_jig ?? '-' }}
                                </td>

                                <td class="px-4 py-3 text-gray-700">
                                    {{ item.part_name ?? '-' }}
                                </td>

                                <td class="px-4 py-3 text-right text-gray-700">
                                    {{ formatAngka(item.usage_at_request) }}
                                </td>

                                <td class="px-4 py-3 text-gray-700">
                                    {{ item.requester ?? '-' }}
                                </td>

                                <td
                                    class="max-w-[240px] px-4 py-3 text-xs text-gray-600"
                                >
                                    <div>{{ item.note || '-' }}</div>
                                    <div
                                        v-if="item.admin_note"
                                        class="mt-1 text-red-600"
                                    >
                                        Admin: {{ item.admin_note }}
                                    </div>
                                </td>

                                <td class="px-4 py-3 text-center">
                                    <span
                                        class="inline-flex rounded-full border px-2.5 py-1 text-xs font-semibold"
                                        :class="resetStatusClass[item.status]"
                                    >
                                        {{ resetStatusLabel[item.status] }}
                                    </span>

                                    <div
                                        v-if="item.reviewed_at"
                                        class="mt-1 text-[11px] text-gray-400"
                                    >
                                        {{ item.reviewer ?? 'Admin' }} &middot;
                                        {{ formatDateTime(item.reviewed_at) }}
                                    </div>
                                </td>

                                <td class="px-4 py-3">
                                    <div
                                        v-if="
                                            isAdmin && item.status === 'pending'
                                        "
                                        class="flex justify-center gap-2"
                                    >
                                        <button
                                            type="button"
                                            title="Setujui"
                                            class="inline-flex items-center gap-1 rounded-lg border border-green-200 bg-green-50 px-2.5 py-1.5 text-xs font-semibold text-green-700 hover:bg-green-100"
                                            @click="approveRequest(item)"
                                        >
                                            <Check class="h-3.5 w-3.5" />
                                            Setujui
                                        </button>

                                        <button
                                            type="button"
                                            title="Tolak"
                                            class="inline-flex items-center gap-1 rounded-lg border border-red-200 bg-red-50 px-2.5 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-100"
                                            @click="rejectRequest(item)"
                                        >
                                            <X class="h-3.5 w-3.5" />
                                            Tolak
                                        </button>
                                    </div>

                                    <div
                                        v-else
                                        class="text-center text-xs text-gray-400"
                                    >
                                        -
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <TablePagination
                    :page="requestPage"
                    :total-pages="requestTotalPages"
                    :start-data="requestStartData"
                    :end-data="requestEndData"
                    :total="resetRequestsTampil.length"
                    @update:page="changeRequestPage"
                />

                <div
                    v-if="resetRequests.length > 0"
                    class="mt-4 text-xs text-gray-500"
                >
                    Total {{ formatAngka(resetRequests.length) }} pengajuan
                    &middot;
                    {{ formatAngka(resetRequestsTampil.length) }} sesuai filter.
                </div>
            </div>
        </div>

        <!-- MODAL AJUKAN PREVENTIVE -->
        <div
            v-if="showResetModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
            @click.self="closeResetModal"
        >
            <div class="w-full max-w-lg rounded-xl bg-white p-6 shadow-xl">
                <div class="mb-4 flex items-start justify-between gap-4">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">
                            Ajukan Preventive
                        </h3>
                    </div>

                    <button
                        type="button"
                        class="rounded-lg p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-600"
                        @click="closeResetModal"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <div
                    class="mb-4 grid grid-cols-2 gap-3 rounded-lg border border-gray-200 bg-gray-50 p-4 text-sm"
                >
                    <div>
                        <p class="text-xs text-gray-500">Kode Jig</p>
                        <p class="font-semibold text-gray-900">
                            {{ selectedJig?.kode_jig }}
                        </p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500">Part Name</p>
                        <p class="font-semibold text-gray-900">
                            {{ selectedJig?.part_name }}
                        </p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500">Strokes</p>
                        <p class="font-semibold text-gray-900">
                            {{ formatAngka(selectedJig?.strokes ?? 0) }}
                        </p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500">Terpakai</p>
                        <p class="font-semibold text-amber-700">
                            {{ formatAngka(selectedJig?.used_strokes ?? 0) }}
                        </p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500">Sisa</p>
                        <p class="font-semibold text-red-700">
                            {{
                                formatAngka(selectedJig?.remaining_strokes ?? 0)
                            }}
                        </p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500">Status</p>
                        <p class="font-semibold text-gray-900">
                            {{
                                selectedJig
                                    ? statusLabel[selectedJig.status]
                                    : '-'
                            }}
                        </p>
                    </div>
                </div>

                <label
                    class="mb-1 block text-sm font-medium text-gray-700"
                    for="reset-note"
                >
                    Catatan Preventive Maintenance
                </label>
                <textarea
                    id="reset-note"
                    v-model="resetNote"
                    rows="3"
                    maxlength="500"
                    placeholder="Contoh: preventive maintenance selesai, jig sudah dibersihkan."
                    class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-900 outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                ></textarea>

                <div
                    v-if="resetFormError"
                    class="mt-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700"
                >
                    {{ resetFormError }}
                </div>

                <div class="mt-5 flex justify-end gap-3">
                    <button
                        type="button"
                        class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
                        :disabled="submittingReset"
                        @click="closeResetModal"
                    >
                        Batal
                    </button>

                    <button
                        type="button"
                        class="flex items-center gap-2 rounded-lg bg-amber-600 px-4 py-2 text-sm font-medium text-white hover:bg-amber-700 disabled:cursor-not-allowed disabled:opacity-50"
                        :disabled="submittingReset"
                        @click="submitReset"
                    >
                        <RotateCcw class="h-4 w-4" />
                        {{ submittingReset ? 'Mengirim...' : 'Ajukan Preventive' }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
