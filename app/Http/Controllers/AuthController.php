<?php

namespace App\Http\Controllers;

use App\Models\BatchPlant;
use App\Models\InventoryItem;
use App\Models\NutritionUsage;
use App\Models\Order;
use App\Models\PlantingTable;
use App\Models\Tandon;
use App\Models\User;
use App\Services\NutritionUsageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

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

        $user = User::where('name', $credentials['name'])
            ->where('role', $credentials['role'])
            ->where('is_active', true)
            ->first();

        if ($user && $user->must_change_password && Hash::check($credentials['password'], $user->password)) {
            return back()->withErrors([
                'password' => 'Password sementara harus diganti lewat "Lupa kata sandi?" di halaman ini terlebih dahulu.',
            ])->onlyInput('name', 'role');
        }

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
        $totalTanamanAktif = (int) BatchPlant::query()
            ->where('status', 'aktif')
            ->sum('jumlah_lubang');
        $sisaLubang = max(0, $totalKapasitas - $totalTanamanAktif);
        $totalSiklusPanen = BatchPlant::query()->where('status', 'panen')->count();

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

        // Pesanan yang sudah masuk dan perlu dikonfirmasi/dipersiapkan.
        $pendingOrders = Order::query()
            ->where('status', 'perlu_dipersiapkan')
            ->count();

        // Estimasi panen mengikuti Data Tanam: 30 hari setelah tanam ke meja.
        $siapPanenCount = (int) BatchPlant::query()
            ->where('status', 'aktif')
            ->whereDate('tanggal_tanam', '<=', now()->subDays(30)->toDateString())
            ->sum('jumlah_lubang');

        $nextHarvest = BatchPlant::with('meja')
            ->where('status', 'aktif')
            ->whereNotNull('tanggal_tanam')
            ->orderBy('tanggal_tanam')
            ->first();

        $totalItems = InventoryItem::count();
        $lowStockCount = InventoryItem::lowStock()->count();

        $nutrition = $this->nutritionOverview();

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
            'pendingOrders',
            'siapPanenCount',
            'nextHarvest',
            'totalItems',
            'lowStockCount',
            'nutrition'
        ));
    }

    /**
     * Ringkasan nutrisi untuk beranda (stok A/B dan status sesi hari ini).
     * Null bila migrasi modul nutrisi belum dijalankan.
     *
     * @return array<string, mixed>|null
     */
    private function nutritionOverview(): ?array
    {
        if (! Schema::hasTable('tandoons') || ! Schema::hasTable('nutrition_usages')) {
            return null;
        }

        $tandoons = Tandon::active()->orderBy('id')->get();

        // Belum di-seed: jangan tampilkan kartu kosong di beranda.
        if ($tandoons->isEmpty()) {
            return null;
        }

        $service = app(NutritionUsageService::class);

        $today = NutritionUsage::query()
            ->confirmed()
            ->whereDate('usage_date', now()->toDateString())
            ->get()
            ->keyBy(fn (NutritionUsage $usage) => $usage->tandon_id . ':' . $usage->session);

        return [
            'items' => $service->stockItems(),
            'tandoons' => $tandoons,
            'today' => $today,
            'logged' => $today->count(),
            'target' => $tandoons->count() * 2,
        ];
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah keluar dari sistem.');
    }
}