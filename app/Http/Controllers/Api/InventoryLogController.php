<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\InventoryLogResource;
use App\Models\InventoryLog;
use Illuminate\Http\Request;

class InventoryLogController extends Controller
{
    public function index(Request $request)
    {
        $query = InventoryLog::with(['item', 'user'])->latest();

        if ($request->filled('item_id')) {
            $query->where('inventory_item_id', $request->item_id);
        }

        if (in_array($request->type, ['in', 'out'])) {
            $query->where('type', $request->type);
        }

        return InventoryLogResource::collection($query->paginate(15));
    }
}
