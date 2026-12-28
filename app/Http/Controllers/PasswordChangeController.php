<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class PasswordChangeController extends Controller
{
    public function show()
    {
        return view('auth.change-password');
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string'],
            'role' => ['required', 'in:owner,pekerja'],
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:6', 'confirmed', 'different:current_password'],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'role.required' => 'Kategori wajib dipilih.',
            'role.in' => 'Kategori tidak valid.',
            'current_password.required' => 'Password saat ini wajib diisi.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
            'password.different' => 'Password baru harus berbeda dari password saat ini.',
        ]);

        $user = User::where('name', $validated['name'])
            ->where('role', $validated['role'])
            ->where('is_active', true)
            ->first();

        if (! $user || ! Hash::check($validated['current_password'], $user->password)) {
            return back()->withErrors([
                'current_password' => 'Nama, kategori, atau password saat ini tidak sesuai.',
            ])->onlyInput('name', 'role');
        }

        $user->forceFill([
            'password' => $validated['password'],
            'must_change_password' => false,
        ])->save();

        // Cabut seluruh sesi & token lama agar password lama/sementara tidak bisa dipakai lagi.
        $user->tokens()->delete();

        $sessionTable = config('session.table', 'sessions');

        if ($sessionTable) {
            DB::table($sessionTable)->where('user_id', $user->id)->delete();
        }

        return redirect()->route('login')
            ->with('success', 'Password berhasil diganti. Silakan masuk dengan password baru Anda.');
    }
}
