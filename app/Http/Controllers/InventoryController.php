<?php

namespace App\Http\Controllers;

use App\Livewire\InventoryMovements;
use App\Models\InventoryItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        if (! $request->user()->cachedOrganisation()) {
            return redirect()->route('organisation.edit');
        }

        $resource = $request->route('resource');
        if (isset(InventoryItem::CATEGORIES[$resource])) {
            return view('inventory', ['title' => InventoryItem::CATEGORIES[$resource], 'component' => 'inventory-items', 'parameters' => ['category' => $resource]]);
        }
        if (isset(InventoryMovements::TYPES[$resource])) {
            return view('inventory', ['title' => InventoryMovements::TYPES[$resource], 'component' => 'inventory-movements', 'parameters' => ['type' => $resource]]);
        }
        abort_unless($resource === 'tracking', 404);

        return view('inventory', ['title' => 'Asset Tracking', 'component' => 'inventory-assignments', 'parameters' => []]);
    }
}
