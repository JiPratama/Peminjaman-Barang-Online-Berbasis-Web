<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $query = User::query()->latest();

        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));

            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('nip', 'like', "%{$search}%")
                    ->orWhere('departemen', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role')) {
            $query->where('role', (string) $request->query('role'));
        }

        $users = $query->get();

        $stats = [
            'total' => User::count(),
            'admin' => User::where('role', 'admin')->count(),
            'karyawan' => User::where('role', 'karyawan')->count(),
            'nonaktif' => User::where('is_active', false)->count(),
        ];

        return view('page.manajemen-pengguna', compact('users', 'stats'));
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
            'kuota_pinjam' => ['required', 'integer', 'min:1', 'max:50'],
            'is_active' => ['required', 'boolean'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        User::create([
            'nip' => filled($validated['nip'] ?? null) ? trim((string) $validated['nip']) : null,
            'name' => trim($validated['name']),
            'email' => trim($validated['email']),
            'role' => $validated['role'],
            'departemen' => filled($validated['departemen'] ?? null) ? trim((string) $validated['departemen']) : null,
            'no_telepon' => filled($validated['no_telepon'] ?? null) ? trim((string) $validated['no_telepon']) : null,
            'kuota_pinjam' => (int) $validated['kuota_pinjam'],
            'is_active' => (bool) $validated['is_active'],
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()
            ->route('manajemen-pengguna.index')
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
            'kuota_pinjam' => ['required', 'integer', 'min:1', 'max:50'],
            'is_active' => ['required', 'boolean'],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
        ]);

        if (Auth::id() === $user->id && ($validated['role'] !== 'admin' || !(bool) $validated['is_active'])) {
            return redirect()
                ->route('manajemen-pengguna.index')
                ->with('error', 'Anda tidak dapat menurunkan peran atau menonaktifkan akun Anda sendiri.');
        }

        $data = [
            'nip' => filled($validated['nip'] ?? null) ? trim((string) $validated['nip']) : null,
            'name' => trim($validated['name']),
            'email' => trim($validated['email']),
            'role' => $validated['role'],
            'departemen' => filled($validated['departemen'] ?? null) ? trim((string) $validated['departemen']) : null,
            'no_telepon' => filled($validated['no_telepon'] ?? null) ? trim((string) $validated['no_telepon']) : null,
            'kuota_pinjam' => (int) $validated['kuota_pinjam'],
            'is_active' => (bool) $validated['is_active'],
        ];

        if (!empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);

        return redirect()
            ->route('manajemen-pengguna.index')
            ->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function destroy(User $user): RedirectResponse
    {
        if (Auth::id() === $user->id) {
            return redirect()
                ->route('manajemen-pengguna.index')
                ->with('error', 'Akun yang sedang digunakan tidak dapat dihapus.');
        }

        $user->delete();

        return redirect()
            ->route('manajemen-pengguna.index')
            ->with('success', 'Pengguna berhasil dihapus.');
    }
}
