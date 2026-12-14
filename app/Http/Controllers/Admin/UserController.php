<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    private const ROLES = ['admin', 'staff', 'customer'];

    public function index(Request $request): View
    {
        $role = $request->query('role');
        $search = trim((string) ($request->query('q') ?? $request->query('search') ?? ''));

        $users = User::query()
            ->when(in_array($role, self::ROLES, true), fn ($q) => $q->where('role', $role))
            ->when($search !== '', function ($q) use ($search) {
                $term = '%' . mb_strtolower($search) . '%';
                $q->where(function ($sub) use ($term) {
                    $sub->whereRaw('LOWER(name) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(email) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(COALESCE(phone, \'\')) LIKE ?', [$term]);
                });
            })
            ->orderBy('role')
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('admin.users.index', compact('users', 'role', 'search'));
    }

    public function create(): View
    {
        return view('admin.users.form', ['user' => null, 'roles' => self::ROLES]);
    }

    public function store(Request $request): RedirectResponse
    {
        // ini validasi: input form tambah akun pengguna baru
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:500'],
            'role' => ['required', Rule::in(self::ROLES)],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        User::create($validated); // password otomatis di-hash oleh cast 'hashed'

        return redirect()->route('admin.users.index')->with('success', 'Akun berhasil dibuat.');
    }

    public function edit(User $user): View
    {
        return view('admin.users.form', ['user' => $user, 'roles' => self::ROLES]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        // ini validasi: input form edit data akun pengguna
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:500'],
            'role' => ['required', Rule::in(self::ROLES)],
            'password' => ['nullable', 'confirmed', Password::min(8)],
        ]);

        // ini validasi: proteksi agar admin tidak menurunkan role akunnya sendiri
        if ($user->id === $request->user()->id && $validated['role'] !== 'admin') {
            return back()->withInput()->withErrors(['role' => 'Anda tidak dapat mengubah role akun Anda sendiri.']);
        }

        if (empty($validated['password'])) {
            unset($validated['password']);
        }

        $user->update($validated);

        return redirect()->route('admin.users.index')->with('success', 'Akun berhasil diperbarui.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        // ini validasi: larang menghapus akun sendiri atau akun yang sudah memiliki riwayat transaksi/ulasan
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        if ($user->bookings()->exists() || $user->reviews()->exists()) {
            return back()->with('error', 'Akun memiliki riwayat transaksi/ulasan dan tidak dapat dihapus.');
        }

        $user->delete();

        return back()->with('success', 'Akun berhasil dihapus.');
    }

    public function toggleBlacklist(Request $request, User $user): RedirectResponse
    {
        // ini validasi: proteksi agar admin tidak mem-blacklist akunnya sendiri
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat mem-blacklist akun Anda sendiri.');
        }

        // ini validasi: input alasan blacklist
        $validated = $request->validate([
            'blacklist_reason' => ['nullable', 'string', 'max:255'],
        ]);

        $newState = ! $user->is_blacklisted;
        $user->update([
            'is_blacklisted' => $newState,
            'blacklist_reason' => $newState ? ($validated['blacklist_reason'] ?? 'Pelanggaran ketentuan rental') : null,
            'blacklisted_at' => $newState ? now() : null,
        ]);

        $action = $newState ? 'user.blacklisted' : 'user.unblacklisted';
        $desc = $newState
            ? "User {$user->name} ({$user->email}) dimasukkan ke blacklist. Alasan: {$user->blacklist_reason}"
            : "User {$user->name} ({$user->email}) dihapus dari blacklist.";
        \App\Models\AdminActivityLog::log($action, $user, $desc);

        return back()->with('success', $newState ? 'Akun berhasil dimasukkan ke daftar blacklist.' : 'Akun berhasil dipulihkan dari blacklist.');
    }
}