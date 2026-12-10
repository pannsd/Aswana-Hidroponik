<?php

namespace App\Http\Controllers;

use App\Models\InventoryItem;
use App\Models\Order;
use App\Models\PlantingTable;
use App\Models\TablePlanting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'name' => ['required', 'string'],
            'password' => ['required'],
            'role' => ['required', 'in:owner,pekerja'],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'password.required' => 'Password wajib diisi.',
            'role.required' => 'Peran wajib dipilih.',
            'role.in' => 'Peran tidak valid.',
        ]);

        $credentials['is_active'] = true;

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->user()->forceFill(['last_login_at' => now()])->save();
            $request->session()->regenerate();
            return redirect()->intended(route('dashboard'))
                ->with('success', 'Berhasil masuk sebagai ' . Auth::user()->name);
        }

        $inactiveUser = User::where('name', $credentials['name'])
            ->where('role', $credentials['role'])
            ->first();

        if (
            $inactiveUser
            && ! $inactiveUser->is_active
            && Hash::check($credentials['password'], $inactiveUser->password)
        ) {
            return back()->withErrors([
                'name' => 'Akun ini dinonaktifkan. Hubungi owner untuk mengaktifkan kembali.',
            ])->onlyInput('name', 'role');
        }

        return back()->withErrors([
            'name' => 'Nama, password, atau peran tidak sesuai.',
        ])->onlyInput('name', 'role');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:users,name'],
            'role' => ['required', 'in:owner,pekerja'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.unique' => 'Nama sudah terdaftar, gunakan nama lain.',
            'role.in' => 'Pilih peran Owner atau Pekerja.',
            'password.min' => 'Password minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        User::create($validated);

        return redirect()->route('login')
            ->with('success', 'Akun berhasil dibuat. Silakan masuk dengan akun barumu.');
    }

    public function dashboard()
    {
        $totalUsers = User::count();
        $totalOwner = User::where('role', 'owner')->count();
        $totalPekerja = User::where('role', 'pekerja')->count();

        $totalMeja = PlantingTable::count();
        $totalKapasitas = (int) PlantingTable::sum('kapasitas_lubang');
        $totalTanamanAktif = (int) TablePlanting::where('status', 'aktif')->sum('jumlah_tanam');
        $sisaLubang = max(0, $totalKapasitas - $totalTanamanAktif);
        $totalSiklusPanen = TablePlanting::where('status', 'panen')->count();

        // Ringkasan pesanan minggu ini (Senin–Minggu).
        $startOfWeek = now()->startOfWeek();
        $weekDays = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
        $weeklySales = [];

        for ($i = 0; $i < 7; $i++) {
            $day = $startOfWeek->copy()->addDays($i);

            $weeklySales[] = (int) Order::query()
                ->whereDate('tanggal_pesanan', $day->toDateString())
                ->sum('total_ikat');
        }

        $weeklyOrderTotal = Order::query()
            ->whereBetween('tanggal_pesanan', [
                $startOfWeek->toDateString(),
                now()->endOfWeek()->toDateString(),
            ])
            ->count();

        $todayOrderCount = Order::query()
            ->whereDate('tanggal_pesanan', now()->toDateString())
            ->count();

        $pendingBatches = Order::query()
            ->where('status', 'perlu_dipersiapkan')
            ->count();

        $siapPanenCount = TablePlanting::query()
            ->where('status', 'aktif')
            ->get()
            ->filter(fn (TablePlanting $planting) => $planting->stage === 'siap_panen')
            ->count();

        $nextHarvest = TablePlanting::with('plantingTable')
            ->where('status', 'aktif')
            ->whereNotNull('tanggal_panen')
            ->orderBy('tanggal_panen')
            ->first();

        $totalItems = InventoryItem::count();
        $lowStockCount = InventoryItem::lowStock()->count();

        $view = auth()->user()?->role === 'owner' ? 'dashboard' : 'dashboard-pekerja';

        return view($view, compact(
            'totalUsers',
            'totalOwner',
            'totalPekerja',
            'totalMeja',
            'totalKapasitas',
            'totalTanamanAktif',
            'sisaLubang',
            'totalSiklusPanen',
            'weekDays',
            'weeklySales',
            'weeklyOrderTotal',
            'todayOrderCount',
            'pendingBatches',
            'siapPanenCount',
            'nextHarvest',
            'totalItems',
            'lowStockCount'
        ));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah keluar dari sistem.');
    }
}