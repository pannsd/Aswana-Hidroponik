<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreNutritionUsageRequest;
use App\Http\Resources\NutritionUsageResource;
use App\Models\NutritionUsage;
use App\Models\Tandon;
use App\Services\NutritionUsageService;
use Illuminate\Http\Request;

class NutritionApiController extends Controller
{
    public function __construct(private readonly NutritionUsageService $service)
    {
    }

    /**
     * Daftar tandon + sisa stok A & B (dipakai aplikasi mobile).
     */
    public function tandoons()
    {
        $stock = $this->service->stockItems();

        return response()->json([
            'data' => [
                'tandoons' => Tandon::active()->orderBy('id')->get()->map(fn (Tandon $tandon) => [
                    'id' => $tandon->id,
                    'name' => $tandon->name,
                    'type' => $tandon->type,
                    'target_ppm' => $tandon->target_ppm,
                    'type_label' => $tandon->type_label,
                    'standard_note' => $tandon->standard_note,
                ])->values(),
                'stock' => [
                    'a' => [
                        'sku' => $stock['A']->sku,
                        'stock' => (int) $stock['A']->stock,
                        'unit' => $stock['A']->unit,
                        'min_stock' => (int) $stock['A']->min_stock,
                        'is_low' => $stock['A']->is_low,
                    ],
                    'b' => [
                        'sku' => $stock['B']->sku,
                        'stock' => (int) $stock['B']->stock,
                        'unit' => $stock['B']->unit,
                        'min_stock' => (int) $stock['B']->min_stock,
                        'is_low' => $stock['B']->is_low,
                    ],
                ],
                'default_dose' => NutritionUsageService::DEFAULT_DOSE,
            ],
        ]);
    }

    public function index(Request $request)
    {
        $days = (int) $request->query('hari', 7);
        $days = in_array($days, [7, 30, 90], true) ? $days : 7;

        $start = now()->subDays($days - 1)->startOfDay();
        $end = now()->endOfDay();

        $usages = NutritionUsage::query()
            ->with(['tandon', 'user'])
            ->when($request->integer('tandon'), fn ($query, $id) => $query->where('tandon_id', $id))
            ->whereBetween('usage_date', [$start->toDateString(), $end->toDateString()])
            ->orderByDesc('usage_date')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'data' => NutritionUsageResource::collection($usages),
            'totals' => $this->service->totalsBetween(
                $start->toDateString(),
                $end->toDateString(),
                $request->integer('tandon') ?: null
            ),
        ]);
    }

    public function store(StoreNutritionUsageRequest $request)
    {
        $usage = $this->service->confirm($request->validated(), $request->user());
        $usage->loadMissing(['tandon', 'user']);

        return (new NutritionUsageResource($usage))
            ->response()
            ->setStatusCode(201);
    }

    public function void(NutritionUsage $usage)
    {
        if (! $usage->is_void) {
            $this->service->void($usage, request()->user());
        }

        return new NutritionUsageResource($usage->loadMissing(['tandon', 'user']));
    }
}
