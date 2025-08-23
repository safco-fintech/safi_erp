<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Inventory\Category;
use App\Models\Inventory\Item;
use App\Models\Inventory\Movement;
use App\Models\InventoryLocation;

class InventoryController extends Controller
{
    /**
     * Display the inventory management dashboard.
     *
     * @return \Illuminate\View\View
     */
    public function index()
    {
        // Get summary statistics for cards
        $categoriesCount = Category::forBranch(auth()->user()->branch_id)->count();
        $itemsCount = Item::forBranch(auth()->user()->branch_id)->count();
        $locationsCount = InventoryLocation::forBranch(auth()->user()->branch_id)->count();
        $movementsCount = Movement::whereHas('item', function ($query) {
            $query->forBranch(auth()->user()->branch_id);
        })->count();

        // Get adjustments count
        $adjustmentsCount = Movement::whereHas('item', function ($query) {
            $query->forBranch(auth()->user()->branch_id);
        })->whereIn('movement_type', ['adjustment_in', 'adjustment_out'])->count();

        // Get recent movements for quick overview
        $recentMovements = Movement::with(['item', 'user'])
            ->whereHas('item', function ($query) {
                $query->forBranch(auth()->user()->branch_id);
            })
            ->latest()
            ->limit(5)
            ->get();

        return view('inventory.index', compact(
            'categoriesCount',
            'itemsCount', 
            'locationsCount',
            'movementsCount',
            'adjustmentsCount',
            'recentMovements'
        ));
    }
}
