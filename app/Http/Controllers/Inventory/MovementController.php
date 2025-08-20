<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Models\Inventory\Movement;
use App\Models\Inventory\Item;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Yajra\DataTables\Facades\DataTables;

class MovementController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request)
    {
        if (!auth()->user()->hasPermissionTo('view inventory movements')) {
            abort(403, 'Unauthorized access.');
        }
        
        if ($request->ajax()) {
            $movements = Movement::with(['item', 'user'])
                ->whereHas('item', function($query) {
                    $query->where('branch_id', Auth::user()->branch_id);
                })
                ->select('inventory_movements.*');

            return DataTables::of($movements)
                ->addColumn('item_name', function ($movement) {
                    return '<div>
                                <span class="fw-bold">' . $movement->item->name . '</span><br>
                                <small class="text-muted">' . $movement->item->code . '</small>
                            </div>';
                })
                ->addColumn('movement_type_badge', function ($movement) {
                    $badgeClass = match($movement->movement_type) {
                        'in' => 'bg-success',
                        'out' => 'bg-danger',
                        'adjustment' => 'bg-warning',
                        default => 'bg-secondary',
                    };
                    
                    $badgeText = match($movement->movement_type) {
                        'in' => 'Stock In',
                        'out' => 'Stock Out',
                        'adjustment' => 'Adjustment',
                        default => ucfirst($movement->movement_type),
                    };
                    
                    return '<span class="badge ' . $badgeClass . '">' . $badgeText . '</span>';
                })
                ->addColumn('quantity_formatted', function ($movement) {
                    return '<span class="fw-bold">' . number_format($movement->quantity, 2) . '</span><br>
                            <small class="text-muted">' . $movement->item->unit_of_measure . '</small>';
                })
                ->addColumn('unit_cost_formatted', function ($movement) {
                    return number_format($movement->unit_cost, 2);
                })
                ->addColumn('total_cost_formatted', function ($movement) {
                    return '<span class="fw-bold">' . number_format($movement->total_cost, 2) . '</span>';
                })
                ->addColumn('balance_after_formatted', function ($movement) {
                    return '<span class="fw-bold">' . number_format($movement->balance_after, 2) . '</span>';
                })
                ->addColumn('user_name', function ($movement) {
                    return $movement->user->name ?? 'N/A';
                })
                ->addColumn('actions', function ($movement) {
                    $actions = '<div class="d-flex gap-1">';
                    
                    // Check permissions directly
                    if (auth()->user()->hasPermissionTo('view inventory movements')) {
                        // View button
                        $actions .= '<a href="' . route('inventory.movements.show', $movement) . '" class="btn btn-sm btn-outline-info" title="View">
                                    <i class="bx bx-show"></i>
                                    </a>';
                    }
                    
                    if (auth()->user()->hasPermissionTo('manage inventory movements')) {
                        // Edit button
                        $actions .= '<a href="' . route('inventory.movements.edit', $movement) . '" class="btn btn-sm btn-outline-primary" title="Edit">
                                    <i class="bx bx-edit"></i>
                                    </a>';
                        
                        // Delete button
                        $actions .= '<form method="POST" action="' . route('inventory.movements.destroy', $movement) . '" class="d-inline">
                                    ' . csrf_field() . method_field('DELETE') . '
                                    <button type="submit" class="btn btn-sm btn-outline-danger delete-movement" data-reference="' . ($movement->reference ?? 'REF-' . $movement->id) . '" title="Delete">
                                        <i class="bx bx-trash"></i>
                                    </button>
                                    </form>';
                    }
                    
                    $actions .= '</div>';
                    return $actions;
                })
                ->editColumn('movement_date', function ($movement) {
                    return $movement->movement_date->format('M d, Y');
                })
                ->editColumn('reference', function ($movement) {
                    return $movement->reference 
                        ? '<span class="badge bg-light text-dark">' . $movement->reference . '</span>'
                        : '<span class="text-muted">N/A</span>';
                })
                ->rawColumns(['item_name', 'movement_type_badge', 'quantity_formatted', 'total_cost_formatted', 'balance_after_formatted', 'actions', 'reference'])
                ->make(true);
        }

        return view('inventory.movements.index');
    }

    public function create()
    {
        if (!auth()->user()->hasPermissionTo('manage inventory movements')) {
            abort(403, 'Unauthorized access.');
        }
        
        $items = Item::where('branch_id', Auth::user()->branch_id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('inventory.movements.create', compact('items'));
    }

    public function store(Request $request)
    {
        if (!auth()->user()->hasPermissionTo('manage inventory movements')) {
            abort(403, 'Unauthorized access.');
        }
        $request->validate([
            'item_id' => 'required|exists:inventory_items,id',
            'movement_type' => 'required|in:in,out,adjustment',
            'quantity' => 'required|numeric|min:0.01',
            'unit_cost' => 'nullable|numeric|min:0',
            'reference' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'movement_date' => 'required|date',
        ]);

        $item = Item::findOrFail($request->item_id);
        
        // Verify item belongs to user's branch
        if ($item->branch_id !== Auth::user()->branch_id) {
            abort(403, 'Unauthorized');
        }

        DB::transaction(function () use ($request, $item) {
            // Create movement record
            $movement = Movement::create([
                'item_id' => $request->item_id,
                'user_id' => Auth::id(),
                'movement_type' => $request->movement_type,
                'quantity' => $request->quantity,
                'unit_cost' => $request->unit_cost ?? $item->cost_price,
                'total_cost' => ($request->unit_cost ?? $item->cost_price) * $request->quantity,
                'reference' => $request->reference,
                'notes' => $request->notes,
                'movement_date' => $request->movement_date,
                'balance_before' => $item->current_stock,
            ]);

            // Update item stock based on movement type
            $newStock = $item->current_stock;
            
            switch ($request->movement_type) {
                case 'in':
                    $newStock += $request->quantity;
                    break;
                case 'out':
                    $newStock -= $request->quantity;
                    break;
                case 'adjustment':
                    $newStock = $request->quantity; // Set to exact quantity
                    break;
            }

            // Ensure stock doesn't go negative
            if ($newStock < 0) {
                throw new \Exception('Insufficient stock. Available: ' . $item->current_stock);
            }

            $item->update(['current_stock' => $newStock]);
            
            // Update balance after in movement record
            $movement->update(['balance_after' => $newStock]);
        });

        return redirect()->route('inventory.movements.index')
            ->with('success', 'Stock movement recorded successfully.');
    }

    public function show(Movement $movement)
    {
        if (!auth()->user()->hasPermissionTo('view inventory movements') || 
            $movement->item->branch_id !== Auth::user()->branch_id) {
            abort(403, 'Unauthorized access.');
        }
        
        $movement->load(['item', 'user']);

        return view('inventory.movements.show', compact('movement'));
    }

    public function edit(Movement $movement)
    {
        if (!auth()->user()->hasPermissionTo('manage inventory movements') || 
            $movement->item->branch_id !== Auth::user()->branch_id) {
            abort(403, 'Unauthorized access.');
        }
        
        $items = Item::where('branch_id', Auth::user()->branch_id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('inventory.movements.edit', compact('movement', 'items'));
    }

    public function update(Request $request, Movement $movement)
    {
        if (!auth()->user()->hasPermissionTo('manage inventory movements') || 
            $movement->item->branch_id !== Auth::user()->branch_id) {
            abort(403, 'Unauthorized access.');
        }
        
        $request->validate([
            'reference' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'movement_date' => 'required|date',
        ]);

        // Only allow updating reference, notes, and date - not quantities or amounts
        $movement->update([
            'reference' => $request->reference,
            'notes' => $request->notes,
            'movement_date' => $request->movement_date,
        ]);

        return redirect()->route('inventory.movements.index')
            ->with('success', 'Movement updated successfully.');
    }

    public function destroy(Movement $movement)
    {
        if (!auth()->user()->hasPermissionTo('manage inventory movements') || 
            $movement->item->branch_id !== Auth::user()->branch_id) {
            abort(403, 'Unauthorized access.');
        }
        
        DB::transaction(function () use ($movement) {
            $item = $movement->item;
            
            // Reverse the stock movement
            $newStock = $item->current_stock;
            
            switch ($movement->movement_type) {
                case 'in':
                    $newStock -= $movement->quantity;
                    break;
                case 'out':
                    $newStock += $movement->quantity;
                    break;
                case 'adjustment':
                    // For adjustments, revert to balance before
                    $newStock = $movement->balance_before;
                    break;
            }

            // Ensure stock doesn't go negative
            if ($newStock < 0) {
                throw new \Exception('Cannot delete movement. Would result in negative stock.');
            }

            $item->update(['current_stock' => $newStock]);
            $movement->delete();
        });

        return redirect()->route('inventory.movements.index')
            ->with('success', 'Movement deleted successfully.');
    }
}
