<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Pengaturan Akun.
 * Khusus Admin melalui middleware route.
 */
class UserController extends Controller
{
    private const ROLES = ['admin', 'operator_1', 'operator_2', 'viewer'];

    private const MESSAGES = [
        'required' => ':attribute wajib diisi.',
        'string' => ':attribute harus berupa teks.',
        'max' => ':attribute maksimal :max karakter.',
        'min' => ':attribute minimal :min karakter.',
        'unique' => ':attribute sudah digunakan akun lain.',
        'email' => ':attribute tidak valid.',
        'in' => ':attribute tidak valid.',
        'confirmed' => 'Konfirmasi :attribute tidak sama.',
        'regex' => ':attribute hanya boleh berisi huruf kecil, angka, titik, strip, dan garis bawah.',
    ];

    private const ATTRIBUTES = [
        'name' => 'Nama',
        'username' => 'Username',
        'email' => 'Email',
        'role' => 'Role',
        'password' => 'Kata sandi',
    ];

    /**
     * Daftar semua akun.
     */
    public function index(Request $request): JsonResponse
    {
        $users = User::query()
            ->orderBy('name')
            ->get();

        return response()->json([
            'message' => 'Data akun berhasil diambil.',
            'current_user_id' => $request->user()->id,
            'data' => $users->map(fn (User $user) => $this->format($user))->values(),
        ]);
    }

    /**
     * Tambah akun baru.
     */
    public function store(Request $request): JsonResponse
    {
        $request->merge($this->normalize($request));

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:50', 'regex:/^[a-z0-9._-]+$/', 'unique:users,username'],
            'email' => ['nullable', 'email', 'max:150', 'unique:users,email'],
            'role' => ['required', Rule::in(self::ROLES)],
            'password' => ['required', 'string', 'min:8', 'max:100', 'confirmed'],
        ], self::MESSAGES, self::ATTRIBUTES);

        $user = new User();

        $user->forceFill([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'] ?? $this->placeholderEmail($validated['username']),
            'role' => $validated['role'],
            'password' => $validated['password'],
            'email_verified_at' => now(),
        ])->save();

        return response()->json([
            'message' => "Akun \"{$user->username}\" berhasil ditambahkan.",
            'data' => $this->format($user),
        ], 201);
    }

    /**
     * Edit data akun (tanpa kata sandi).
     */
    public function update(Request $request, User $user): JsonResponse
    {
        $request->merge($this->normalize($request));

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => [
                'required', 'string', 'max:50', 'regex:/^[a-z0-9._-]+$/',
                Rule::unique('users', 'username')->ignore($user->id),
            ],
            'email' => [
                'nullable', 'email', 'max:150',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'role' => ['required', Rule::in(self::ROLES)],
        ], self::MESSAGES, self::ATTRIBUTES);

        DB::transaction(function () use ($request, $user, $validated) {
            if ($validated['role'] !== 'admin' && $user->role === 'admin') {
                if ($user->id === $request->user()->id) {
                    throw ValidationException::withMessages([
                        'role' => 'Anda tidak dapat menurunkan role akun Anda sendiri.',
                    ]);
                }

                $this->ensureAnotherAdminExists($user);
            }

            $user->forceFill([
                'name' => $validated['name'],
                'username' => $validated['username'],
                'email' => $validated['email'] ?? $this->placeholderEmail($validated['username']),
                'role' => $validated['role'],
            ])->save();
        });

        return response()->json([
            'message' => "Akun \"{$user->username}\" berhasil diperbarui.",
            'data' => $this->format($user->fresh()),
        ]);
    }

    /**
     * Reset kata sandi akun.
     * Sesi login akun tersebut di perangkat lain akan dikeluarkan.
     */
    public function resetPassword(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'max:100', 'confirmed'],
        ], self::MESSAGES, self::ATTRIBUTES);

        $user->forceFill([
            'password' => $validated['password'],
            'remember_token' => null,
        ])->save();

        // Keluarkan sesi akun ini, kecuali sesi admin yang sedang dipakai.
        DB::table('sessions')
            ->where('user_id', $user->id)
            ->where('id', '<>', $request->session()->getId())
            ->delete();

        return response()->json([
            'message' => "Kata sandi akun \"{$user->username}\" berhasil direset.",
        ]);
    }

    /**
     * Hapus akun.
     */
    public function destroy(Request $request, User $user): JsonResponse
    {
        if ($user->id === $request->user()->id) {
            throw ValidationException::withMessages([
                'user' => 'Anda tidak dapat menghapus akun Anda sendiri.',
            ]);
        }

        DB::transaction(function () use ($user) {
            if ($user->role === 'admin') {
                $this->ensureAnotherAdminExists($user);
            }

            DB::table('sessions')->where('user_id', $user->id)->delete();

            $user->delete();
        });

        return response()->json([
            'message' => "Akun \"{$user->username}\" berhasil dihapus.",
        ]);
    }

    /**
     * Pastikan masih ada admin lain selain akun ini.
     */
    private function ensureAnotherAdminExists(User $user): void
    {
        $otherAdmins = User::query()
            ->where('role', 'admin')
            ->whereKeyNot($user->id)
            ->lockForUpdate()
            ->count();

        if ($otherAdmins === 0) {
            throw ValidationException::withMessages([
                'role' => 'Minimal harus ada satu akun Administrator.',
            ]);
        }
    }

    /**
     * Rapikan input: trim, username huruf kecil, email kosong = null.
     */
    private function normalize(Request $request): array
    {
        $email = trim((string) $request->input('email', ''));

        return [
            'name' => trim((string) $request->input('name', '')),
            'username' => strtolower(trim((string) $request->input('username', ''))),
            'email' => $email === '' ? null : strtolower($email),
        ];
    }

    /**
     * Kolom email wajib di database, sedangkan login memakai username.
     * Jika email tidak diisi, gunakan email internal.
     */
    private function placeholderEmail(string $username): string
    {
        return $username . '@lhqc.local';
    }

    private function format(User $user): array
    {
        $email = (string) $user->email;

        return [
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'email' => str_ends_with($email, '@lhqc.local') ? null : $email,
            'role' => $user->role,
            'created_at' => $user->created_at?->toDateTimeString(),
        ];
    }
}
