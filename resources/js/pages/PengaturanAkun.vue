<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue';
import axios from 'axios';
import TablePagination from '@/components/TablePagination.vue';
import { useTablePagination } from '@/composables/useTablePagination';
import {
    Eye,
    EyeOff,
    KeyRound,
    Pencil,
    Plus,
    Search,
    Trash2,
    X,
} from '@lucide/vue';

type Role = 'admin' | 'operator_1' | 'operator_2' | 'viewer';

interface UserAccount {
    id: number;
    name: string;
    username: string;
    email: string | null;
    role: Role;
    created_at: string | null;
}

interface UserForm {
    name: string;
    username: string;
    email: string;
    role: Role;
    password: string;
    password_confirmation: string;
}

const roleOptions: { value: Role; label: string; description: string }[] = [
    { value: 'admin', label: 'Administrator', description: 'Akses penuh, termasuk pengaturan akun' },
    { value: 'operator_1', label: 'Operator 1', description: 'Input QC Final, BPBFG, BPBR, DPPS, QC Line DPPS' },
    { value: 'operator_2', label: 'Operator 2', description: 'BPBWIP, BPBAR, BPBR, DPPS' },
    { value: 'viewer', label: 'Viewer', description: 'Dashboard, Monitoring Harian, BPBFG, DPPS, Kartu Stock (hanya melihat)' },
];

const roleBadge: Record<Role, string> = {
    admin: 'bg-purple-100 text-purple-700',
    operator_1: 'bg-blue-100 text-blue-700',
    operator_2: 'bg-teal-100 text-teal-700',
    viewer: 'bg-gray-100 text-gray-700',
};

function roleLabel(role: Role): string {
    return roleOptions.find((r) => r.value === role)?.label ?? role;
}

const users = ref<UserAccount[]>([]);
const currentUserId = ref<number | null>(null);

const loading = ref(false);
const saving = ref(false);

const errorMessage = ref('');
const successMessage = ref('');

const search = ref('');

const isEditing = ref(false);
const editingId = ref<number | null>(null);
const showPassword = ref(false);

const emptyForm = (): UserForm => ({
    name: '',
    username: '',
    email: '',
    role: 'operator_1',
    password: '',
    password_confirmation: '',
});

const form = ref<UserForm>(emptyForm());

const filteredUsers = computed(() => {
    const keyword = search.value.trim().toLowerCase();

    if (!keyword) return users.value;

    return users.value.filter((user) =>
        [user.name, user.username, user.email ?? '', roleLabel(user.role)]
            .some((value) => value.toLowerCase().includes(keyword)),
    );
});

const {
    currentPage,
    totalPages,
    paginated,
    startData,
    endData,
    changePage,
    resetPage,
} = useTablePagination(filteredUsers);

watch(search, () => resetPage());

function firstError(error: any, fallback: string): string {
    const errors = error.response?.data?.errors;

    if (errors) {
        const first = Object.values(errors)[0];

        return Array.isArray(first) ? String(first[0]) : String(first);
    }

    return error.response?.data?.message ?? fallback;
}

// Ambil data akun
async function getUsers() {
    loading.value = true;

    try {
        const response = await axios.get('/api/users');

        users.value = response.data.data ?? [];
        currentUserId.value = response.data.current_user_id ?? null;
        resetPage();
    } catch (error: any) {
        errorMessage.value = firstError(error, 'Gagal mengambil data akun.');
    } finally {
        loading.value = false;
    }
}

function resetForm() {
    form.value = emptyForm();
    isEditing.value = false;
    editingId.value = null;
    showPassword.value = false;
}

function editUser(user: UserAccount) {
    isEditing.value = true;
    editingId.value = user.id;

    form.value = {
        name: user.name,
        username: user.username,
        email: user.email ?? '',
        role: user.role,
        password: '',
        password_confirmation: '',
    };

    errorMessage.value = '';
    successMessage.value = '';

    window.scrollTo({ top: 0, behavior: 'smooth' });
}

// Simpan / Update
async function simpanUser() {
    errorMessage.value = '';
    successMessage.value = '';

    if (!form.value.name.trim()) {
        errorMessage.value = 'Nama wajib diisi.';
        return;
    }

    if (!form.value.username.trim()) {
        errorMessage.value = 'Username wajib diisi.';
        return;
    }

    if (!isEditing.value) {
        if (form.value.password.length < 8) {
            errorMessage.value = 'Kata sandi minimal 8 karakter.';
            return;
        }

        if (form.value.password !== form.value.password_confirmation) {
            errorMessage.value = 'Konfirmasi kata sandi tidak sama.';
            return;
        }
    }

    saving.value = true;

    try {
        const payload = {
            name: form.value.name.trim(),
            username: form.value.username.trim().toLowerCase(),
            email: form.value.email.trim() || null,
            role: form.value.role,
        };

        let response;

        if (isEditing.value && editingId.value !== null) {
            response = await axios.put(`/api/users/${editingId.value}`, payload);
        } else {
            response = await axios.post('/api/users', {
                ...payload,
                password: form.value.password,
                password_confirmation: form.value.password_confirmation,
            });
        }

        successMessage.value = response.data.message;

        resetForm();
        await getUsers();
    } catch (error: any) {
        errorMessage.value = firstError(error, 'Gagal menyimpan akun.');
    } finally {
        saving.value = false;
    }
}

// Hapus
async function hapusUser(user: UserAccount) {
    const yakin = window.confirm(
        `Apakah Anda yakin ingin menghapus akun "${user.username}" (${user.name})?\nAkun yang dihapus tidak dapat dikembalikan.`,
    );

    if (!yakin) return;

    errorMessage.value = '';
    successMessage.value = '';

    try {
        const response = await axios.delete(`/api/users/${user.id}`);

        successMessage.value = response.data.message;

        if (editingId.value === user.id) {
            resetForm();
        }

        await getUsers();
    } catch (error: any) {
        errorMessage.value = firstError(error, 'Akun gagal dihapus.');
    }
}

// Reset kata sandi (modal)
const resetTarget = ref<UserAccount | null>(null);
const resetPassword = ref('');
const resetConfirmation = ref('');
const resetError = ref('');
const resetLoading = ref(false);
const showResetPassword = ref(false);

function openReset(user: UserAccount) {
    resetTarget.value = user;
    resetPassword.value = '';
    resetConfirmation.value = '';
    resetError.value = '';
    showResetPassword.value = false;
}

function closeReset() {
    if (resetLoading.value) return;

    resetTarget.value = null;
}

function generatePassword() {
    const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
    const random = new Uint32Array(10);

    crypto.getRandomValues(random);

    const value = Array.from(random, (n) => chars[n % chars.length]).join('');

    resetPassword.value = value;
    resetConfirmation.value = value;
    showResetPassword.value = true;
}

async function submitReset() {
    if (!resetTarget.value) return;

    resetError.value = '';

    if (resetPassword.value.length < 8) {
        resetError.value = 'Kata sandi minimal 8 karakter.';
        return;
    }

    if (resetPassword.value !== resetConfirmation.value) {
        resetError.value = 'Konfirmasi kata sandi tidak sama.';
        return;
    }

    resetLoading.value = true;

    try {
        const response = await axios.put(
            `/api/users/${resetTarget.value.id}/password`,
            {
                password: resetPassword.value,
                password_confirmation: resetConfirmation.value,
            },
        );

        successMessage.value = response.data.message;
        errorMessage.value = '';
        resetLoading.value = false;
        closeReset();
    } catch (error: any) {
        resetError.value = firstError(error, 'Gagal mereset kata sandi.');
    } finally {
        resetLoading.value = false;
    }
}

onMounted(() => {
    getUsers();
});
</script>

<template>
    <div class="min-h-screen bg-gray-100 p-4 md:p-6">
        <div class="mx-auto max-w-7xl">

            <!-- Header -->
            <div class="mb-6">
                <h1 class="text-2xl font-bold text-gray-800">
                    Pengaturan Akun
                </h1>
                <p class="mt-1 text-sm text-gray-500">
                    Tambah, edit, reset kata sandi, dan hapus akun pengguna.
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
                            {{ isEditing ? 'Edit Akun' : 'Tambah Akun' }}
                        </h2>
                        <p class="mt-1 text-sm text-gray-500">
                            {{
                                isEditing
                                    ? 'Perbarui data akun. Untuk mengganti kata sandi gunakan tombol Reset Sandi.'
                                    : 'Buat akun baru untuk pengguna.'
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

                <div class="grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-4">
                    <!-- Nama -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">
                            Nama <span class="text-red-500">*</span>
                        </label>
                        <input
                            v-model="form.name"
                            type="text"
                            placeholder="Nama lengkap"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-900 outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                        />
                    </div>

                    <!-- Username -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">
                            Username <span class="text-red-500">*</span>
                        </label>
                        <input
                            v-model="form.username"
                            type="text"
                            autocomplete="off"
                            placeholder="contoh: budi.qc"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-900 outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                        />
                        <p class="mt-1 text-xs text-gray-500">
                            Dipakai untuk login. Huruf kecil, angka, titik, strip.
                        </p>
                    </div>

                    <!-- Email -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">
                            Email
                        </label>
                        <input
                            v-model="form.email"
                            type="email"
                            autocomplete="off"
                            placeholder="Opsional"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-900 outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                        />
                    </div>

                    <!-- Role -->
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">
                            Role <span class="text-red-500">*</span>
                        </label>
                        <select
                            v-model="form.role"
                            class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                        >
                            <option
                                v-for="option in roleOptions"
                                :key="option.value"
                                :value="option.value"
                            >
                                {{ option.label }}
                            </option>
                        </select>
                        <p class="mt-1 text-xs text-gray-500">
                            {{ roleOptions.find((r) => r.value === form.role)?.description }}
                        </p>
                    </div>

                    <!-- Password (hanya saat tambah) -->
                    <template v-if="!isEditing">
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">
                                Kata Sandi <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <input
                                    v-model="form.password"
                                    :type="showPassword ? 'text' : 'password'"
                                    autocomplete="new-password"
                                    placeholder="Minimal 8 karakter"
                                    class="w-full rounded-lg border border-gray-300 px-3 py-2 pr-10 text-sm text-gray-900 outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                                />
                                <button
                                    type="button"
                                    class="absolute right-2 top-1/2 -translate-y-1/2 p-1 text-gray-400 hover:text-gray-600"
                                    :title="showPassword ? 'Sembunyikan' : 'Tampilkan'"
                                    @click="showPassword = !showPassword"
                                >
                                    <EyeOff v-if="showPassword" class="h-4 w-4" />
                                    <Eye v-else class="h-4 w-4" />
                                </button>
                            </div>
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700">
                                Konfirmasi Kata Sandi <span class="text-red-500">*</span>
                            </label>
                            <input
                                v-model="form.password_confirmation"
                                :type="showPassword ? 'text' : 'password'"
                                autocomplete="new-password"
                                placeholder="Ulangi kata sandi"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-900 outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                            />
                        </div>
                    </template>
                </div>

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
                        @click="simpanUser"
                    >
                        <Plus v-if="!isEditing" class="h-4 w-4" />
                        <Pencil v-else class="h-4 w-4" />
                        {{
                            saving
                                ? 'Menyimpan...'
                                : isEditing
                                    ? 'Update Akun'
                                    : 'Tambah Akun'
                        }}
                    </button>
                </div>
            </div>

            <!-- Table -->
            <div class="rounded-xl bg-white p-5 shadow-sm md:p-6">
                <div class="mb-5 flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                    <h2 class="text-lg font-semibold text-gray-800">
                        Daftar Akun
                        <span class="ml-1 text-sm font-normal text-gray-500">
                            ({{ users.length }})
                        </span>
                    </h2>

                    <div class="relative">
                        <Search
                            class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
                        />
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Cari nama, username, role..."
                            class="w-full rounded-lg border border-gray-300 py-2 pl-9 pr-3 text-sm text-gray-900 outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 md:w-64"
                        />
                    </div>
                </div>

                <div class="overflow-x-auto rounded-lg border border-gray-200">
                    <table class="w-full min-w-[800px] text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold text-gray-700">No</th>
                                <th class="px-4 py-3 text-left font-semibold text-gray-700">Nama</th>
                                <th class="px-4 py-3 text-left font-semibold text-gray-700">Username</th>
                                <th class="px-4 py-3 text-left font-semibold text-gray-700">Email</th>
                                <th class="px-4 py-3 text-left font-semibold text-gray-700">Role</th>
                                <th class="px-4 py-3 text-center font-semibold text-gray-700">Action</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-200">
                            <tr v-if="loading">
                                <td colspan="6" class="px-4 py-8 text-center text-gray-500">
                                    Memuat data...
                                </td>
                            </tr>

                            <tr v-else-if="filteredUsers.length === 0">
                                <td colspan="6" class="px-4 py-8 text-center text-gray-500">
                                    Data akun tidak ditemukan.
                                </td>
                            </tr>

                            <tr
                                v-for="(user, index) in paginated"
                                v-else
                                :key="user.id"
                                class="hover:bg-gray-50"
                            >
                                <td class="px-4 py-3 text-gray-700">{{ startData + index }}</td>

                                <td class="px-4 py-3 font-medium text-gray-900">
                                    {{ user.name }}
                                    <span
                                        v-if="user.id === currentUserId"
                                        class="ml-2 rounded-full bg-green-100 px-2 py-0.5 text-xs font-medium text-green-700"
                                    >
                                        Anda
                                    </span>
                                </td>

                                <td class="px-4 py-3 text-gray-700">{{ user.username }}</td>

                                <td class="px-4 py-3 text-gray-700">{{ user.email || '-' }}</td>

                                <td class="px-4 py-3">
                                    <span
                                        class="rounded-full px-2.5 py-1 text-xs font-medium"
                                        :class="roleBadge[user.role]"
                                    >
                                        {{ roleLabel(user.role) }}
                                    </span>
                                </td>

                                <td class="px-4 py-3">
                                    <div class="flex justify-center gap-2">
                                        <button
                                            type="button"
                                            title="Edit"
                                            class="rounded-lg border border-blue-200 bg-blue-50 p-2 text-blue-600 hover:bg-blue-100"
                                            @click="editUser(user)"
                                        >
                                            <Pencil class="h-4 w-4" />
                                        </button>

                                        <button
                                            type="button"
                                            title="Reset Kata Sandi"
                                            class="flex items-center gap-1 rounded-lg border border-amber-200 bg-amber-50 px-2 py-2 text-xs font-medium text-amber-700 hover:bg-amber-100"
                                            @click="openReset(user)"
                                        >
                                            <KeyRound class="h-4 w-4" />
                                            Reset Sandi
                                        </button>

                                        <button
                                            type="button"
                                            :title="user.id === currentUserId ? 'Tidak dapat menghapus akun sendiri' : 'Hapus'"
                                            :disabled="user.id === currentUserId"
                                            class="rounded-lg border border-red-200 bg-red-50 p-2 text-red-600 hover:bg-red-100 disabled:cursor-not-allowed disabled:opacity-40"
                                            @click="hapusUser(user)"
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
                    :total="filteredUsers.length"
                    @update:page="changePage"
                />
            </div>
        </div>

        <!-- Modal Reset Kata Sandi -->
        <div
            v-if="resetTarget"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
            @click.self="closeReset"
        >
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-lg">
                <div class="mb-4 flex items-start justify-between">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-800">
                            Reset Kata Sandi
                        </h3>
                        <p class="mt-1 text-sm text-gray-500">
                            Akun: <span class="font-medium text-gray-700">{{ resetTarget.name }}</span>
                            ({{ resetTarget.username }})
                        </p>
                    </div>
                    <button
                        type="button"
                        class="rounded-lg p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-600"
                        @click="closeReset"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <div
                    v-if="resetError"
                    class="mb-4 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700"
                >
                    {{ resetError }}
                </div>

                <div class="space-y-4">
                    <div>
                        <div class="mb-1 flex items-center justify-between">
                            <label class="text-sm font-medium text-gray-700">
                                Kata Sandi Baru
                            </label>
                            <button
                                type="button"
                                class="text-xs font-medium text-blue-600 hover:underline"
                                @click="generatePassword"
                            >
                                Buat otomatis
                            </button>
                        </div>
                        <div class="relative">
                            <input
                                v-model="resetPassword"
                                :type="showResetPassword ? 'text' : 'password'"
                                autocomplete="new-password"
                                placeholder="Minimal 8 karakter"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 pr-10 text-sm text-gray-900 outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                            />
                            <button
                                type="button"
                                class="absolute right-2 top-1/2 -translate-y-1/2 p-1 text-gray-400 hover:text-gray-600"
                                @click="showResetPassword = !showResetPassword"
                            >
                                <EyeOff v-if="showResetPassword" class="h-4 w-4" />
                                <Eye v-else class="h-4 w-4" />
                            </button>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">
                            Konfirmasi Kata Sandi
                        </label>
                        <input
                            v-model="resetConfirmation"
                            :type="showResetPassword ? 'text' : 'password'"
                            autocomplete="new-password"
                            placeholder="Ulangi kata sandi"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-900 outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                        />
                    </div>

                    <p class="text-xs text-gray-500">
                        Akun ini akan otomatis keluar dari perangkat lain. Sampaikan kata sandi baru kepada pengguna.
                    </p>
                </div>

                <div class="mt-6 flex justify-end gap-3">
                    <button
                        type="button"
                        :disabled="resetLoading"
                        class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50"
                        @click="closeReset"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        :disabled="resetLoading"
                        class="flex items-center gap-2 rounded-lg bg-amber-600 px-4 py-2 text-sm font-medium text-white hover:bg-amber-700 disabled:opacity-50"
                        @click="submitReset"
                    >
                        <KeyRound class="h-4 w-4" />
                        {{ resetLoading ? 'Menyimpan...' : 'Reset Kata Sandi' }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
