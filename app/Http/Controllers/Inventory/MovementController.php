<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Models\Inventory\Movement;
use App\Models\Inventory\Item;
use App\Models\GlTransaction;
use App\Models\SystemSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Yajra\DataTables\Facades\DataTables;
use App\Services\InventoryCostService;

class MovementController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request)
    {
        if (!auth()->user()->hasPermissionTo('view inventory movements') && !auth()->user()->hasPermissionTo('view inventory adjustments')) {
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
                    $typeClasses = [
                        'inventory_in' => 'bg-primary',
                        'transfer_in' => 'bg-success',
                        'transfer_out' => 'bg-info',
                        'sold' => 'bg-danger',
                        'purchased' => 'bg-success',
                        'adjustment_in' => 'bg-warning',
                        'adjustment_out' => 'bg-secondary'
                    ];
                    $typeLabels = [
                        'inventory_in' => 'Inventory In',
                        'transfer_in' => 'Transfer In',
                        'transfer_out' => 'Transfer Out',
                        'sold' => 'Sold',
                        'purchased' => 'Purchased',
                        'adjustment_in' => 'Adjustment In',
                        'adjustment_out' => 'Adjustment Out'
                    ];
                    
                    $badgeClass = $typeClasses[$movement->movement_type] ?? 'bg-secondary';
                    $badgeText = $typeLabels[$movement->movement_type] ?? ucfirst($movement->movement_type);
                    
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
                        $actions .= '<a href="' . route('inventory.movements.show', $movement->hash_id) . '" class="btn btn-sm btn-outline-info" title="View">
                                    <i class="bx bx-show"></i>
                                    </a>';
                    }
                    
                    // Only show edit/delete buttons for movements that are not 'sold' or 'purchased'
                    if (auth()->user()->hasPermissionTo('manage inventory movements') && !in_array($movement->movement_type, ['sold', 'purchased'])) {
                        // Edit button
                        $actions .= '<a href="' . route('inventory.movements.edit', $movement->hash_id) . '" class="btn btn-sm btn-outline-primary" title="Edit">
                                    <i class="bx bx-edit"></i>
                                    </a>';
                        
                        // Delete button
                        $actions .= '<form method="POST" action="' . route('inventory.movements.destroy', $movement->hash_id) . '" class="d-inline">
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
                    return $movement->movement_date ? $movement->movement_date->format('M d, Y') : 'N/A';
                })
                ->editColumn('reference', function ($movement) {
                    return $movement->reference 
                        ? '<span class="badge bg-light text-dark">' . $movement->reference . '</span>'
                        : '<span class="text-muted">N/A</span>';
                })
                ->rawColumns(['item_name', 'movement_type_badge', 'quantity_formatted', 'total_cost_formatted', 'balance_after_formatted', 'actions', 'reference'])
                ->make(true);
        }

        // Get movement statistics for the dashboard
        $movementsQuery = Movement::whereHas('item', function($query) {
            $query->where('branch_id', Auth::user()->branch_id);
        });

        $statistics = [
            'total_movements' => $movementsQuery->count(),
            'stock_in' => $movementsQuery->whereIn('movement_type', ['inventory_in', 'transfer_in', 'purchased', 'adjustment_in'])->count(),
            'stock_out' => $movementsQuery->whereIn('movement_type', ['transfer_out', 'sold', 'adjustment_out'])->count(),
            'adjustments' => $movementsQuery->whereIn('movement_type', ['adjustment_in', 'adjustment_out'])->count(),
        ];

        return view('inventory.movements.index', compact('statistics'));
    }

    public function create(Request $request)
    {
        if (!auth()->user()->hasPermissionTo('manage inventory movements') && !auth()->user()->hasPermissionTo('create inventory adjustments')) {
            abort(403, 'Unauthorized access.');
        }
        
        $items = Item::where('branch_id', Auth::user()->branch_id)
            ->where('is_active', true)
            ->where('has_opening_balance', true)
            ->orderBy('name')
            ->get();

        // Get the movement type from query parameter (for quick actions)
        $defaultMovementType = $request->get('defaultMovementType', '');

        return view('inventory.movements.create', compact('items', 'defaultMovementType'));
    }

    public function store(Request $request)
    {
        if (!auth()->user()->hasPermissionTo('manage inventory movements') && !auth()->user()->hasPermissionTo('create inventory adjustments')) {
            abort(403, 'Unauthorized access.');
        }
        
        $request->validate([
            'movement_type' => 'required|in:adjustment_in,adjustment_out',
            'reference' => 'nullable|string|max:255',
            'reason' => 'required|string|max:500',
            'notes' => 'nullable|string',
            'movement_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|exists:inventory_items,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_cost' => 'required|numeric|min:0',
        ]);

        DB::transaction(function () use ($request) {
            $costService = new InventoryCostService();
            $movements = [];
            
            foreach ($request->items as $itemData) {
                $item = Item::findOrFail($itemData['item_id']);
                
                // Verify item belongs to user's branch
                if ($item->branch_id !== Auth::user()->branch_id) {
                    abort(403, 'Unauthorized access to item: ' . $item->name);
                }

                // Calculate total cost
                $totalCost = $itemData['quantity'] * $itemData['unit_cost'];

                // Calculate new stock based on movement type
                $newStock = $item->current_stock;
                
                switch ($request->movement_type) {
                    case 'adjustment_in':
                        $newStock += $itemData['quantity']; // Add adjustment quantity
                        // Add to cost layers
                        $costService->addInventory(
                            $item->id,
                            $itemData['quantity'],
                            $itemData['unit_cost'],
                            'adjustment_in',
                            $request->reference,
                            $request->movement_date
                        );
                        break;
                    case 'adjustment_out':
                        $newStock -= $itemData['quantity']; // Subtract adjustment quantity
                        // Remove from cost layers and get actual cost
                        $costInfo = $costService->removeInventory(
                            $item->id,
                            $itemData['quantity'],
                            'adjustment_out',
                            $request->reference,
                            $request->movement_date
                        );
                        // Use actual cost from FIFO/Weighted Average for GL transactions
                        $totalCost = $costInfo['total_cost'];
                        break;
                }

                // Ensure stock doesn't go negative
                if ($newStock < 0) {
                    throw new \Exception('Insufficient stock for ' . $item->name . '. Available: ' . $item->current_stock);
                }

                // Create movement record with balance_after already calculated
                $movement = Movement::create([
                    'item_id' => $itemData['item_id'],
                    'user_id' => Auth::id(),
                    'movement_type' => $request->movement_type,
                    'quantity' => $itemData['quantity'],
                    'unit_cost' => $totalCost / $itemData['quantity'], // Use calculated cost
                    'total_cost' => $totalCost,
                    'reference' => $request->reference,
                    'reason' => $request->reason,
                    'notes' => $request->notes,
                    'movement_date' => $request->movement_date,
                    'balance_before' => $item->current_stock,
                    'balance_after' => $newStock,
                ]);

                // Update item stock
                $item->update(['current_stock' => $newStock]);

                // Create double entry transactions for adjustments
                $this->createAdjustmentTransactions($movement, $item);
                
                $movements[] = $movement;
            }
        });

        return redirect()->route('inventory.movements.index')
            ->with('success', count($request->items) . ' stock movement(s) recorded successfully.');
    }

    public function show(Movement $movement)
    {
        if ((!auth()->user()->hasPermissionTo('view inventory movements') && !auth()->user()->hasPermissionTo('view inventory adjustments')) || 
            $movement->item->branch_id !== Auth::user()->branch_id) {
            abort(403, 'Unauthorized access.');
        }
        
        $movement->load(['item', 'user']);

        return view('inventory.movements.show', compact('movement'));
    }

        public function edit(Movement $movement)
    {
        if ((!auth()->user()->hasPermissionTo('manage inventory movements') && !auth()->user()->hasPermissionTo('edit inventory adjustments')) ||
            $movement->item->branch_id !== Auth::user()->branch_id) {
            abort(403, 'Unauthorized access.');
        }
        
        $items = Item::where('branch_id', Auth::user()->branch_id)
            ->where('is_active', true)
            ->where('has_opening_balance', true)
            ->orderBy('name')
            ->get();

        return view('inventory.movements.edit', compact('movement', 'items'));
    }

        public function update(Request $request, Movement $movement)
    {
        if ((!auth()->user()->hasPermissionTo('manage inventory movements') && !auth()->user()->hasPermissionTo('edit inventory adjustments')) ||
            $movement->item->branch_id !== Auth::user()->branch_id) {
            abort(403, 'Unauthorized access.');
        }
        
        $request->validate([
            'reference' => 'nullable|string|max:255',
            'reason' => 'required|string|max:500',
            'notes' => 'nullable|string',
            'movement_date' => 'required|date',
        ]);

        // Only allow updating reference, reason, notes, and date - not quantities or amounts
        $movement->update([
            'reference' => $request->reference,
            'reason' => $request->reason,
            'notes' => $request->notes,
            'movement_date' => $request->movement_date,
        ]);

        return redirect()->route('inventory.movements.index')
            ->with('success', 'Movement updated successfully.');
    }

        public function destroy(Movement $movement)
    {
        if ((!auth()->user()->hasPermissionTo('manage inventory movements') && !auth()->user()->hasPermissionTo('delete inventory adjustments')) ||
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

    /**
     * Create double entry transactions for inventory adjustments
     */
    private function createAdjustmentTransactions($movement, $item)
    {
        // Get default accounts from system settings
        $costAccountId = SystemSetting::where('key', 'inventory_default_cost_account')->value('value');
        $openingBalanceAccountId = SystemSetting::where('key', 'inventory_default_opening_balance_account')->value('value');

        if (!$costAccountId || !$openingBalanceAccountId) {
            throw new \Exception('Default cost account or opening balance account not configured in inventory settings.');
        }

        // Generate unique transaction ID
        $transactionId = 'ADJ_' . $item->id . '_' . time();

        // Calculate total value
        $totalValue = $movement->quantity * $movement->unit_cost;

        if ($movement->movement_type === 'adjustment_in') {
            // Adjustment IN: Debit Inventory, Credit Opening Balance
            // Debit: Inventory Account (Asset increases)
            GlTransaction::create([
                'chart_account_id' => $costAccountId,
                'amount' => $totalValue,
                'nature' => 'debit',
                'transaction_id' => $transactionId,
                'transaction_type' => 'inventory_adjustment',
                'date' => $movement->movement_date,
                'description' => "Inventory adjustment IN: {$item->name} - {$movement->reason}",
                'branch_id' => Auth::user()->branch_id,
                'user_id' => Auth::id(),
            ]);

            // Credit: Opening Balance Account (Equity decreases)
            GlTransaction::create([
                'chart_account_id' => $openingBalanceAccountId,
                'amount' => $totalValue,
                'nature' => 'credit',
                'transaction_id' => $transactionId,
                'transaction_type' => 'inventory_adjustment',
                'date' => $movement->movement_date,
                'description' => "Inventory adjustment IN: {$item->name} - {$movement->reason}",
                'branch_id' => Auth::user()->branch_id,
                'user_id' => Auth::id(),
            ]);

        } elseif ($movement->movement_type === 'adjustment_out') {
            // Adjustment OUT: Debit Opening Balance, Credit Inventory
            // Debit: Opening Balance Account (Equity increases)
            GlTransaction::create([
                'chart_account_id' => $openingBalanceAccountId,
                'amount' => $totalValue,
                'nature' => 'debit',
                'transaction_id' => $transactionId,
                'transaction_type' => 'inventory_adjustment',
                'date' => $movement->movement_date,
                'description' => "Inventory adjustment OUT: {$item->name} - {$movement->reason}",
                'branch_id' => Auth::user()->branch_id,
                'user_id' => Auth::id(),
            ]);

            // Credit: Inventory Account (Asset decreases)
            GlTransaction::create([
                'chart_account_id' => $costAccountId,
                'amount' => $totalValue,
                'nature' => 'credit',
                'transaction_id' => $transactionId,
                'transaction_type' => 'inventory_adjustment',
                'date' => $movement->movement_date,
                'description' => "Inventory adjustment OUT: {$item->name} - {$movement->reason}",
                'branch_id' => Auth::user()->branch_id,
                'user_id' => Auth::id(),
            ]);
        }
    }
}
