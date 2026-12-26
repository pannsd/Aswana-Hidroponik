<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreNutritionUsageRequest;
use App\Http\Requests\UpdateNutritionUsageRequest;
use App\Models\NutritionUsage;
use App\Models\Tandon;
use App\Services\NutritionUsageService;
use Illuminate\Http\Request;

class NutritionUsageController extends Controller
{
    public function __construct(private readonly NutritionUsageService $service)
    {
    }

    public function index(Request $request)
    {
        $tandoons = Tandon::active()->orderBy('id')->get();

        if ($tandoons->isEmpty()) {
            return redirect()
                ->route('dashboard')
                ->with('error', 'Data tandon belum tersedia. Jalankan seeder nutrisi terlebih dahulu.');
        }

        $days = (int) $request->query('hari', 7);

        if (! in_array($days, [7, 30, 90], true)) {
            $days = 7;
        }

        $tandonId = $request->integer('tandon') ?: null;
        $start = now()->subDays($days - 1)->startOfDay();
        $end = now()->endOfDay();

        $usages = NutritionUsage::query()
            ->with(['tandon', 'user', 'voidedBy'])
            ->when($tandonId, fn ($query) => $query->where('tandon_id', $tandonId))
            ->whereBetween('usage_date', [$start->toDateString(), $end->toDateString()])
            ->orderByDesc('usage_date')
            ->orderByDesc('id')
            ->get();

        $totals = $this->service->totalsBetween(
            $start->toDateString(),
            $end->toDateString(),
            $tandonId
        );

        $stock = $this->service->stockItems();

        $todayUsages = NutritionUsage::query()
            ->confirmed()
            ->whereDate('usage_date', now()->toDateString())
            ->get()
            ->keyBy(fn (NutritionUsage $usage) => $usage->tandon_id . ':' . $usage->session);

        return view('nutrition.index', compact(
            'usages',
            'totals',
            'stock',
            'tandoons',
            'todayUsages',
            'days',
            'tandonId'
        ));
    }

    public function create(Request $request)
    {
        $tandoons = Tandon::active()->orderBy('id')->get();

        if ($tandoons->isEmpty()) {
            return redirect()
                ->route('nutrition.index')
                ->with('error', 'Data tandon belum tersedia. Jalankan seeder nutrisi terlebih dahulu.');
        }

        $stock = $this->service->stockItems();

        $todayUsages = NutritionUsage::query()
            ->confirmed()
            ->whereDate('usage_date', now()->toDateString())
            ->get()
            ->keyBy(fn (NutritionUsage $usage) => $usage->tandon_id . ':' . $usage->session);

        $presetTandon = $tandoons->firstWhere('id', $request->integer('tandon'));
        $requestedSession = (string) $request->query('session', '');
        $lockedSession = in_array($requestedSession, ['pagi', 'sore'], true);

        return view('nutrition.create', [
            'tandoons' => $tandoons,
            'stock' => $stock,
            'todayUsages' => $todayUsages,
            'defaultSession' => $lockedSession
                ? $requestedSession
                : (now()->hour < 12 ? 'pagi' : 'sore'),
            'defaultDose' => NutritionUsageService::DEFAULT_DOSE,
            'selectedTandon' => $presetTandon?->id ?? $tandoons->first()->id,
            'lockedTandon' => $presetTandon !== null,
            'lockedSession' => $lockedSession,
        ]);
    }

    public function store(StoreNutritionUsageRequest $request)
    {
        $usage = $this->service->confirm($request->validated(), $request->user());
        $stock = $this->service->stockItems();

        return redirect()
            ->route('nutrition.index')
            ->with('success', sprintf(
                'Nutrisi %s %s tercatat: %s ml A + %s ml B. Sisa stok A %s ml, B %s ml.',
                $usage->tandon->name,
                $usage->sessionLabel,
                number_format($usage->dose_a, 0, ',', '.'),
                number_format($usage->dose_b, 0, ',', '.'),
                number_format((int) $stock['A']->stock, 0, ',', '.'),
                number_format((int) $stock['B']->stock, 0, ',', '.')
            ));
    }

    public function edit(NutritionUsage $usage)
    {
        if ($usage->is_void) {
            return redirect()
                ->route('nutrition.index')
                ->with('error', 'Catatan yang sudah dibatalkan tidak bisa diubah.');
        }

        $usage->load(['tandon', 'user']);
        $stock = $this->service->stockItems();

        return view('nutrition.edit', compact('usage', 'stock'));
    }

    public function update(UpdateNutritionUsageRequest $request, NutritionUsage $usage)
    {
        $this->service->revise($usage, $request->validated(), $request->user());

        return redirect()
            ->route('nutrition.index')
            ->with('success', 'Jumlah nutrisi diperbarui. Stok A dan B disesuaikan dengan selisihnya.');
    }

    public function void(Request $request, NutritionUsage $usage)
    {
        if ($usage->is_void) {
            return redirect()
                ->route('nutrition.index')
                ->with('error', 'Catatan ini sudah dibatalkan sebelumnya.');
        }

        $this->service->void($usage, $request->user());

        return redirect()
            ->route('nutrition.index')
            ->with('success', 'Catatan dibatalkan. Stok Nutrisi A dan B sudah dikembalikan.');
    }
}
