<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\InventoryItemResource;
use App\Models\InventoryItem;
use Illuminate\Http\Request;

class InventoryItemController extends Controller
{
    public function index(Request $request)
    {
        $query = InventoryItem::query()->orderBy('name');

        if ($request->boolean('low_stock')) {
            $query->lowStock();
        }

        return InventoryItemResource::collection($query->paginate(15));
    }

    public function show($id)
    {
        return new InventoryItemResource(InventoryItem::findOrFail($id));
    }
}
