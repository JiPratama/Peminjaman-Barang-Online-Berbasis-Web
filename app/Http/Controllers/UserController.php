<?php

namespace App\Http\Controllers;

use App\Models\Peminjaman;
use App\Models\User;
use App\Services\PeminjamanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(
        private readonly PeminjamanService $peminjamanService,
    ) {}

    public function index(Request $request): View
    {
        $stats = [
            'total' => User::count(),
            'admin' => User::where('role', 'admin')->count(),
            'karyawan' => User::where('role', 'karyawan')->count(),
            'nonaktif' => User::where('is_active', false)->count(),
        ];

        $query = User::query()
            ->withSum([
                'peminjamans as pinjaman_aktif' => fn ($q) => $q->whereIn('status', Peminjaman::STATUS_AKTIF),
            ], 'jumlah');

        if ($request->filled('search')) {
            $search = $this->peminjamanService->escapeLike(trim((string) $request->input('search')));

            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('nip', 'like', "%{$search}%")
                    ->orWhere('departemen', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role') && in_array($request->input('role'), ['admin', 'karyawan'], true)) {
            $query->where('role', (string) $request->input('role'));
        }

        if ($request->input('status') === 'aktif') {
            $query->where('is_active', true);
        } elseif ($request->input('status') === 'nonaktif') {
            $query->where('is_active', false);
        }

        $users = $query->orderBy('name')->paginate(10)->withQueryString();

        return view('page.manajemen-pengguna', compact('stats', 'users'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nip' => ['nullable', 'string', 'max:30', 'unique:users,nip'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::in(['admin', 'karyawan'])],
            'departemen' => ['nullable', 'string', 'max:100'],
            'no_telepon' => ['nullable', 'string', 'max:20'],
            'kuota_pinjam' => ['required', 'integer', 'min:1', 'max:20'],
            'is_active' => ['required', 'boolean'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.unique' => 'Email sudah terdaftar.',
            'nip.unique' => 'NIP sudah terdaftar.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        User::create([
            'nip' => $validated['nip'] ?? null,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'departemen' => $validated['departemen'] ?? null,
            'no_telepon' => $validated['no_telepon'] ?? null,
            'kuota_pinjam' => (int) $validated['kuota_pinjam'],
            'is_active' => (bool) $validated['is_active'],
            'password' => $validated['password'],
            'email_verified_at' => now(),
        ]);

        return redirect()
            ->route('pengguna.index')
            ->with('success', 'Pengguna baru berhasil ditambahkan.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'nip' => ['nullable', 'string', 'max:30', Rule::unique('users', 'nip')->ignore($user->id)],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in(['admin', 'karyawan'])],
            'departemen' => ['nullable', 'string', 'max:100'],
            'no_telepon' => ['nullable', 'string', 'max:20'],
            'kuota_pinjam' => ['required', 'integer', 'min:1', 'max:20'],
            'is_active' => ['required', 'boolean'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.unique' => 'Email sudah digunakan oleh pengguna lain.',
            'nip.unique' => 'NIP sudah digunakan oleh pengguna lain.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        $isSelf = $user->id === $request->user()->id;

        if ($isSelf && ($validated['role'] !== 'admin' || ! (bool) $validated['is_active'])) {
            return redirect()
                ->route('pengguna.index')
                ->with('error', 'Anda tidak dapat mengubah peran atau menonaktifkan akun Anda sendiri.');
        }

        $payload = [
            'nip' => $validated['nip'] ?? null,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'departemen' => $validated['departemen'] ?? null,
            'no_telepon' => $validated['no_telepon'] ?? null,
            'kuota_pinjam' => (int) $validated['kuota_pinjam'],
            'is_active' => (bool) $validated['is_active'],
        ];

        if (filled($validated['password'] ?? null)) {
            $payload['password'] = $validated['password'];
        }

        $user->update($payload);

        return redirect()
            ->route('pengguna.index')
            ->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return redirect()
                ->route('pengguna.index')
                ->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $user->update(['is_active' => ! $user->is_active]);

        $statusText = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('pengguna.index')
            ->with('success', "Akun {$user->name} berhasil {$statusText}.");
    }
}
