<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search'));
        $status = $request->query('status');

        $users = User::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where('name', 'like', '%' . $search . '%');
            })
            ->when($status === 'aktif', fn ($query) => $query->where('is_active', true))
            ->when($status === 'nonaktif', fn ($query) => $query->where('is_active', false))
            ->orderByRaw('last_login_at IS NULL')
            ->orderByDesc('last_login_at')
            ->orderBy('name')
            ->get();

        $totalCount = User::count();
        $activeCount = User::where('is_active', true)->count();
        $inactiveCount = User::where('is_active', false)->count();

        return view('users.index', compact(
            'users',
            'search',
            'status',
            'totalCount',
            'activeCount',
            'inactiveCount'
        ));
    }

    public function create()
    {
        return view('users.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:users,name'],
            'role' => ['required', 'in:owner,pekerja'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'name.unique' => 'Nama sudah digunakan.',
            'password.min' => 'Password minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        User::create($validated);

        return redirect()->route('users.index')->with('success', 'User baru berhasil ditambahkan.');
    }

    public function edit(User $user)
    {
        return view('users.edit', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('users', 'name')->ignore($user->id)],
            'role' => ['required', 'in:owner,pekerja'],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'name.unique' => 'Nama sudah digunakan user lain.',
            'password.min' => 'Password minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        if ($user->id === Auth::id() && $validated['role'] !== $user->role) {
            return back()->with('error', 'Anda tidak dapat mengubah peran akun sendiri.');
        }

        $passwordChanged = filled($validated['password'] ?? null);

        if (! $passwordChanged) {
            unset($validated['password']);
        }

        $isOtherUser = $user->id !== Auth::id();

        if ($passwordChanged && $isOtherUser) {
            $validated['must_change_password'] = true;
        }

        $user->update($validated);

        if ($passwordChanged && $isOtherUser) {
            $this->terminateAccess($user);
        }

        return redirect()->route('users.index')->with('success', 'Data user berhasil diperbarui.');
    }

    /**
     * Aktifkan atau nonaktifkan akun pengguna.
     */
    public function updateStatus(Request $request, User $user)
    {
        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $isActive = (bool) $validated['is_active'];

        if (! $isActive && $user->id === Auth::id()) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
        }

        $user->update(['is_active' => $isActive]);

        if (! $isActive) {
            $this->terminateAccess($user);
        }

        return back()->with(
            'success',
            $isActive
                ? 'Akun ' . $user->name . ' berhasil diaktifkan.'
                : 'Akun ' . $user->name . ' berhasil dinonaktifkan.'
        );
    }

    /**
     * Reset password pengguna. Bila password tidak diisi, sistem membuat
     * password sementara dan menampilkannya satu kali.
     */
    public function resetPassword(Request $request, User $user)
    {
        $validated = $request->validate([
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
        ], [
            'password.min' => 'Password minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $password = filled($validated['password'] ?? null)
            ? $validated['password']
            : Str::password(10, symbols: false);

        $user->update([
            'password' => $password,
            'must_change_password' => $user->id !== Auth::id(),
        ]);
        $this->terminateAccess($user);

        return back()
            ->with('success', 'Password ' . $user->name . ' berhasil direset.')
            ->with('temporary_password', [
                'name' => $user->name,
                'password' => $password,
            ]);
    }

    /**
     * Hapus token mobile dan sesi web pengguna agar aksesnya langsung berhenti.
     */
    private function terminateAccess(User $user): void
    {
        if ($user->id === Auth::id()) {
            return;
        }

        $user->tokens()->delete();

        $sessionTable = config('session.table', 'sessions');

        if ($sessionTable) {
            DB::table($sessionTable)->where('user_id', $user->id)->delete();
        }
    }
}
