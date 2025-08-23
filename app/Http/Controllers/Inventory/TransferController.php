<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Models\Inventory\Item;
use App\Models\Inventory\Movement;
use App\Models\Branch;
use App\Models\InventoryLocation;
use App\Services\InventoryCostService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class TransferController extends Controller
{
    public function index(Request $request)
    {
        if (!auth()->user()->hasPermissionTo('view inventory movements') && !auth()->user()->hasPermissionTo('view inventory adjustments')) {
            abort(403, 'Unauthorized access.');
        }
        
        if ($request->ajax()) {
            $transfers = Movement::with(['item', 'user'])
                ->whereHas('item', function($query) {
                    $query->where('branch_id', Auth::user()->branch_id);
                })
                ->whereIn('movement_type', ['transfer_in', 'transfer_out'])
                ->select('inventory_movements.*');

            return DataTables::of($transfers)
                ->addColumn('item_name', function ($transfer) {
                    return '<div>
                                <span class="fw-bold">' . $transfer->item->name . '</span><br>
                                <small class="text-muted">' . $transfer->item->code . '</small>
                            </div>';
                })
                ->addColumn('transfer_type_badge', function ($transfer) {
                    $badgeClass = $transfer->movement_type === 'transfer_in' ? 'bg-success' : 'bg-info';
                    $badgeText = $transfer->movement_type === 'transfer_in' ? 'Transfer In' : 'Transfer Out';
                    
                    return '<span class="badge ' . $badgeClass . '">' . $badgeText . '</span>';
                })
                ->addColumn('quantity_formatted', function ($transfer) {
                    return '<span class="fw-bold">' . number_format($transfer->quantity, 2) . '</span><br>
                            <small class="text-muted">' . $transfer->item->unit_of_measure . '</small>';
                })
                ->addColumn('unit_cost_formatted', function ($transfer) {
                    return number_format($transfer->unit_cost, 2);
                })
                ->addColumn('total_cost_formatted', function ($transfer) {
                    return '<span class="fw-bold">' . number_format($transfer->total_cost, 2) . '</span>';
                })
                ->addColumn('balance_after_formatted', function ($transfer) {
                    return '<span class="fw-bold">' . number_format($transfer->balance_after, 2) . '</span>';
                })
                ->addColumn('user_name', function ($transfer) {
                    return $transfer->user->name ?? 'N/A';
                })
                ->addColumn('actions', function ($transfer) {
                    $actions = '<div class="d-flex gap-1">';
                    
                    if (auth()->user()->hasPermissionTo('view inventory movements') || auth()->user()->hasPermissionTo('view inventory adjustments')) {
                        $actions .= '<a href="' . route('inventory.transfers.show', $transfer->hash_id) . '" class="btn btn-sm btn-outline-info" title="View">
                                    <i class="bx bx-show"></i>
                                    </a>';
                    }
                    
                    if (auth()->user()->hasPermissionTo('manage inventory movements') || auth()->user()->hasPermissionTo('edit inventory adjustments')) {
                        $actions .= '<a href="' . route('inventory.transfers.edit', $transfer->hash_id) . '" class="btn btn-sm btn-outline-primary" title="Edit">
                                    <i class="bx bx-edit"></i>
                                    </a>';
                    }
                    
                    if (auth()->user()->hasPermissionTo('manage inventory movements') || auth()->user()->hasPermissionTo('delete inventory adjustments')) {
                        $actions .= '<button type="button" class="btn btn-sm btn-outline-danger delete-transfer" 
                                    data-url="' . route('inventory.transfers.destroy', $transfer->hash_id) . '" 
                                    data-reference="' . ($transfer->reference ?? 'N/A') . '" 
                                    title="Delete">
                                        <i class="bx bx-trash"></i>
                                    </button>';
                    }
                    
                    $actions .= '</div>';
                    return $actions;
                })
                ->editColumn('movement_date', function ($transfer) {
                    return $transfer->movement_date->format('M d, Y');
                })
                ->editColumn('reference', function ($transfer) {
                    return $transfer->reference 
                        ? '<span class="badge bg-light text-dark">' . $transfer->reference . '</span>'
                        : '<span class="text-muted">N/A</span>';
                })
                ->rawColumns(['item_name', 'transfer_type_badge', 'quantity_formatted', 'total_cost_formatted', 'balance_after_formatted', 'actions', 'reference'])
                ->make(true);
        }

        // Get transfer statistics
        $transfersQuery = Movement::whereHas('item', function($query) {
            $query->where('branch_id', Auth::user()->branch_id);
        })->whereIn('movement_type', ['transfer_in', 'transfer_out']);

        $statistics = [
            'total_transfers' => $transfersQuery->count(),
            'transfers_in' => $transfersQuery->where('movement_type', 'transfer_in')->count(),
            'transfers_out' => $transfersQuery->where('movement_type', 'transfer_out')->count(),
        ];

        return view('inventory.transfers.index', compact('statistics'));
    }

    public function create(Request $request)
    {
        if (!auth()->user()->hasPermissionTo('manage inventory movements') && !auth()->user()->hasPermissionTo('create inventory adjustments')) {
            abort(403, 'Unauthorized access.');
        }
        
        // Get items from current branch
        $items = Item::where('branch_id', Auth::user()->branch_id)
            ->where('is_active', true)
            ->where('track_stock', true)
            ->where('current_stock', '>', 0)
            ->orderBy('name')
            ->get();

        // Get all branches (including current user's branch for internal transfers)
        $branches = Branch::where('status', 'active')
            ->orderBy('name')
            ->get();

        return view('inventory.transfers.create', compact('items', 'branches'));
    }

    public function store(Request $request)
    {
        if (!auth()->user()->hasPermissionTo('manage inventory movements') && !auth()->user()->hasPermissionTo('create inventory adjustments')) {
            abort(403, 'Unauthorized access.');
        }
        
        $request->validate([
            'destination_branch_id' => 'required|exists:branches,id',
            'destination_location_id' => 'required|exists:inventory_locations,id',
            'transfer_date' => 'required|date',
            'reference' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|exists:inventory_items,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
        ]);

        // Validate that destination location belongs to destination branch
        $destinationLocation = InventoryLocation::find($request->destination_location_id);
        if (!$destinationLocation || $destinationLocation->branch_id != $request->destination_branch_id) {
            return back()->withErrors(['destination_location_id' => 'Selected location does not belong to the selected branch.'])->withInput();
        }

        DB::transaction(function () use ($request) {
            $costService = new InventoryCostService();
            
            foreach ($request->items as $itemData) {
                $item = Item::findOrFail($itemData['item_id']);
                
                // Verify item belongs to user's branch
                if ($item->branch_id !== Auth::user()->branch_id) {
                    abort(403, 'Unauthorized access to item: ' . $item->name);
                }

                // Prevent transfers to the same location
                if ($item->location_id == $request->destination_location_id) {
                    throw new \Exception('Cannot transfer to the same location. Please select a different destination location.');
                }

                // Check if item has sufficient stock
                if ($item->current_stock < $itemData['quantity']) {
                    throw new \Exception('Insufficient stock for ' . $item->name . '. Available: ' . $item->current_stock);
                }

                // Get actual cost using FIFO/Weighted Average
                $costInfo = $costService->removeInventory(
                    $item->id,
                    $itemData['quantity'],
                    'transfer_out',
                    $request->reference,
                    $request->transfer_date
                );

                // Calculate new stock
                $newStock = $item->current_stock - $itemData['quantity'];

                // Create transfer out movement
                Movement::create([
                    'item_id' => $item->id,
                    'user_id' => Auth::id(),
                    'movement_type' => 'transfer_out',
                    'quantity' => $itemData['quantity'],
                    'unit_cost' => $costInfo['average_unit_cost'],
                    'total_cost' => $costInfo['total_cost'],
                    'reference' => $request->reference,
                    'notes' => 'Transfer to ' . Branch::find($request->destination_branch_id)->name . ' (' . InventoryLocation::find($request->destination_location_id)->name . ')' . 
                              ($request->destination_branch_id == Auth::user()->branch_id ? ' (Internal Transfer)' : '') . ' - ' . ($request->notes ?? ''),
                    'movement_date' => $request->transfer_date,
                    'balance_before' => $item->current_stock,
                    'balance_after' => $newStock,
                ]);

                // Update source item stock
                $item->update(['current_stock' => $newStock]);

                // Check if destination branch and location has this item
                $destinationItem = Item::where('branch_id', $request->destination_branch_id)
                    ->where('location_id', $request->destination_location_id)
                    ->where('code', $item->code)
                    ->first();

                if ($destinationItem) {
                    // Item exists in destination branch - update stock
                    $destinationNewStock = $destinationItem->current_stock + $itemData['quantity'];
                    
                    // Add to cost layers for destination item
                    $costService->addInventory(
                        $destinationItem->id,
                        $itemData['quantity'],
                        $costInfo['average_unit_cost'],
                        'transfer_in',
                        $request->reference,
                        $request->transfer_date
                    );

                    // Create transfer in movement
                    Movement::create([
                        'item_id' => $destinationItem->id,
                        'user_id' => Auth::id(),
                        'movement_type' => 'transfer_in',
                        'quantity' => $itemData['quantity'],
                        'unit_cost' => $costInfo['average_unit_cost'],
                        'total_cost' => $costInfo['total_cost'],
                        'reference' => $request->reference,
                        'notes' => 'Transfer from ' . Auth::user()->branch->name . ' (' . $item->location->name . ')' . 
                                  ($request->destination_branch_id == Auth::user()->branch_id ? ' (Internal Transfer)' : '') . ' - ' . ($request->notes ?? ''),
                        'movement_date' => $request->transfer_date,
                        'balance_before' => $destinationItem->current_stock,
                        'balance_after' => $destinationNewStock,
                    ]);

                    // Update destination item stock
                    $destinationItem->update(['current_stock' => $destinationNewStock]);
                } else {
                    // Item doesn't exist in destination branch/location - create it with a unique code
                    $newItem = $item->replicate();
                    $newItem->branch_id = $request->destination_branch_id;
                    $newItem->location_id = $request->destination_location_id;
                    $newItem->current_stock = $itemData['quantity'];
                    
                    // Generate unique code for the new item
                    $baseCode = $item->code;
                    $counter = 1;
                    $newCode = $baseCode;
                    
                    while (Item::where('code', $newCode)->exists()) {
                        $newCode = $baseCode . '-' . $counter;
                        $counter++;
                    }
                    
                    $newItem->code = $newCode;
                    $newItem->save();

                    // Add to cost layers for new item
                    $costService->addInventory(
                        $newItem->id,
                        $itemData['quantity'],
                        $costInfo['average_unit_cost'],
                        'transfer_in',
                        $request->reference,
                        $request->transfer_date
                    );

                    // Create transfer in movement
                    Movement::create([
                        'item_id' => $newItem->id,
                        'user_id' => Auth::id(),
                        'movement_type' => 'transfer_in',
                        'quantity' => $itemData['quantity'],
                        'unit_cost' => $costInfo['average_unit_cost'],
                        'total_cost' => $costInfo['total_cost'],
                        'reference' => $request->reference,
                        'notes' => 'Transfer from ' . Auth::user()->branch->name . ' (' . $item->location->name . ')' . 
                                  ($request->destination_branch_id == Auth::user()->branch_id ? ' (Internal Transfer)' : '') . ' - ' . ($request->notes ?? ''),
                        'movement_date' => $request->transfer_date,
                        'balance_before' => 0,
                        'balance_after' => $itemData['quantity'],
                    ]);
                }
            }
        });

        return redirect()->route('inventory.transfers.index')
            ->with('success', count($request->items) . ' item(s) transferred successfully.');
    }

    public function edit(Movement $transfer)
    {
        if ((!auth()->user()->hasPermissionTo('manage inventory movements') && !auth()->user()->hasPermissionTo('edit inventory adjustments')) || 
            $transfer->item->branch_id !== Auth::user()->branch_id) {
            abort(403, 'Unauthorized access.');
        }

        // Only edit transfer movements
        if (!in_array($transfer->movement_type, ['transfer_in', 'transfer_out'])) {
            abort(404, 'Transfer not found.');
        }

        // Get items from current branch
        $items = Item::where('branch_id', Auth::user()->branch_id)
            ->where('is_active', true)
            ->where('track_stock', true)
            ->orderBy('name')
            ->get();

        // Get all branches (including current user's branch for internal transfers)
        $branches = Branch::where('status', 'active')
            ->orderBy('name')
            ->get();

        // Get transfer items - find all movements with same reference and date
        $transferItems = Movement::where('reference', $transfer->reference)
            ->where('movement_date', $transfer->movement_date)
            ->whereIn('movement_type', ['transfer_in', 'transfer_out'])
            ->whereHas('item', function($query) {
                $query->where('branch_id', Auth::user()->branch_id);
            })
            ->with('item')
            ->get();

        // Get destination info from the corresponding transfer
        $destinationBranch = null;
        $destinationLocation = null;
        
        if ($transfer->movement_type === 'transfer_out') {
            // This is a transfer out, find the corresponding transfer in
            $correspondingTransfer = Movement::where('reference', $transfer->reference)
                ->where('movement_type', 'transfer_in')
                ->where('movement_date', $transfer->movement_date)
                ->where('id', '!=', $transfer->id)
                ->with('item.branch', 'item.location')
                ->first();
                
            if ($correspondingTransfer) {
                $destinationBranch = $correspondingTransfer->item->branch;
                $destinationLocation = $correspondingTransfer->item->location;
            }
        } else {
            // This is a transfer in, the destination is the current transfer
            $destinationBranch = $transfer->item->branch;
            $destinationLocation = $transfer->item->location;
        }

        return view('inventory.transfers.edit', compact('transfer', 'items', 'branches', 'transferItems', 'destinationBranch', 'destinationLocation'));
    }

    public function update(Request $request, Movement $transfer)
    {
        if ((!auth()->user()->hasPermissionTo('manage inventory movements') && !auth()->user()->hasPermissionTo('edit inventory adjustments')) || 
            $transfer->item->branch_id !== Auth::user()->branch_id) {
            abort(403, 'Unauthorized access.');
        }

        // Only update transfer movements
        if (!in_array($transfer->movement_type, ['transfer_in', 'transfer_out'])) {
            abort(404, 'Transfer not found.');
        }

        $request->validate([
            'destination_branch_id' => 'required|exists:branches,id',
            'destination_location_id' => 'required|exists:inventory_locations,id',
            'transfer_date' => 'required|date',
            'reference' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|exists:inventory_items,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
        ]);

        // Validate that destination location belongs to destination branch
        $destinationLocation = InventoryLocation::find($request->destination_location_id);
        if (!$destinationLocation || $destinationLocation->branch_id != $request->destination_branch_id) {
            return back()->withErrors(['destination_location_id' => 'Selected location does not belong to the selected branch.'])->withInput();
        }

        // Find the corresponding transfer movement (in/out pair)
        $correspondingTransfer = null;
        if ($transfer->movement_type === 'transfer_out') {
            // Find the corresponding transfer_in
            $correspondingTransfer = Movement::where('reference', $transfer->reference)
                ->where('movement_type', 'transfer_in')
                ->where('movement_date', $transfer->movement_date)
                ->where('id', '!=', $transfer->id)
                ->first();
        } else {
            // Find the corresponding transfer_out
            $correspondingTransfer = Movement::where('reference', $transfer->reference)
                ->where('movement_type', 'transfer_out')
                ->where('movement_date', $transfer->movement_date)
                ->where('id', '!=', $transfer->id)
                ->first();
        }

        DB::transaction(function () use ($request, $transfer, $correspondingTransfer) {
            $costService = new InventoryCostService();
            
            // First, reverse the original transfer
            $originalItem = $transfer->item;
            
            if ($transfer->movement_type === 'transfer_out') {
                // Add back the quantity to source item
                $originalItem->increment('current_stock', $transfer->quantity);
            } else {
                // Remove the quantity from destination item
                $originalItem->decrement('current_stock', $transfer->quantity);
            }

            // Delete the original transfer movement
            $transfer->delete();

            // Delete corresponding transfer if exists
            if ($correspondingTransfer) {
                $correspondingItem = $correspondingTransfer->item;
                
                if ($correspondingTransfer->movement_type === 'transfer_out') {
                    $correspondingItem->increment('current_stock', $correspondingTransfer->quantity);
                } else {
                    $correspondingItem->decrement('current_stock', $correspondingTransfer->quantity);
                }
                
                $correspondingTransfer->delete();
            }

            // Now create the new transfer with updated details
            foreach ($request->items as $itemData) {
                $item = Item::findOrFail($itemData['item_id']);
                
                // Verify item belongs to user's branch
                if ($item->branch_id !== Auth::user()->branch_id) {
                    abort(403, 'Unauthorized access to item: ' . $item->name);
                }

                // Prevent transfers to the same location
                if ($item->location_id == $request->destination_location_id) {
                    throw new \Exception('Cannot transfer to the same location. Please select a different destination location.');
                }

                // Check if item has sufficient stock
                if ($item->current_stock < $itemData['quantity']) {
                    throw new \Exception('Insufficient stock for ' . $item->name . '. Available: ' . $item->current_stock);
                }

                // Get actual cost using FIFO/Weighted Average
                $costInfo = $costService->removeInventory(
                    $item->id,
                    $itemData['quantity'],
                    'transfer_out',
                    $request->reference,
                    $request->transfer_date
                );

                // Calculate new stock
                $newStock = $item->current_stock - $itemData['quantity'];

                // Create transfer out movement
                Movement::create([
                    'item_id' => $item->id,
                    'user_id' => Auth::id(),
                    'movement_type' => 'transfer_out',
                    'quantity' => $itemData['quantity'],
                    'unit_cost' => $costInfo['average_unit_cost'],
                    'total_cost' => $costInfo['total_cost'],
                    'reference' => $request->reference,
                    'notes' => 'Transfer to ' . Branch::find($request->destination_branch_id)->name . ' (' . InventoryLocation::find($request->destination_location_id)->name . ')' . 
                              ($request->destination_branch_id == Auth::user()->branch_id ? ' (Internal Transfer)' : '') . ' - ' . ($request->notes ?? ''),
                    'movement_date' => $request->transfer_date,
                    'balance_before' => $item->current_stock,
                    'balance_after' => $newStock,
                ]);

                // Update source item stock
                $item->update(['current_stock' => $newStock]);

                // Check if destination branch and location has this item
                $destinationItem = Item::where('branch_id', $request->destination_branch_id)
                    ->where('location_id', $request->destination_location_id)
                    ->where('code', $item->code)
                    ->first();

                if ($destinationItem) {
                    // Item exists in destination branch/location - update stock
                    $destinationNewStock = $destinationItem->current_stock + $itemData['quantity'];
                    
                    // Add to cost layers for destination item
                    $costService->addInventory(
                        $destinationItem->id,
                        $itemData['quantity'],
                        $costInfo['average_unit_cost'],
                        'transfer_in',
                        $request->reference,
                        $request->transfer_date
                    );

                    // Create transfer in movement
                    Movement::create([
                        'item_id' => $destinationItem->id,
                        'user_id' => Auth::id(),
                        'movement_type' => 'transfer_in',
                        'quantity' => $itemData['quantity'],
                        'unit_cost' => $costInfo['average_unit_cost'],
                        'total_cost' => $costInfo['total_cost'],
                        'reference' => $request->reference,
                        'notes' => 'Transfer from ' . Auth::user()->branch->name . ' (' . $item->location->name . ')' . 
                                  ($request->destination_branch_id == Auth::user()->branch_id ? ' (Internal Transfer)' : '') . ' - ' . ($request->notes ?? ''),
                        'movement_date' => $request->transfer_date,
                        'balance_before' => $destinationItem->current_stock,
                        'balance_after' => $destinationNewStock,
                    ]);

                    // Update destination item stock
                    $destinationItem->update(['current_stock' => $destinationNewStock]);
                } else {
                    // Item doesn't exist in destination branch/location - create it with a unique code
                    $newItem = $item->replicate();
                    $newItem->branch_id = $request->destination_branch_id;
                    $newItem->location_id = $request->destination_location_id;
                    $newItem->current_stock = $itemData['quantity'];
                    
                    // Generate unique code for the new item
                    $baseCode = $item->code;
                    $counter = 1;
                    $newCode = $baseCode;
                    
                    while (Item::where('code', $newCode)->exists()) {
                        $newCode = $baseCode . '-' . $counter;
                        $counter++;
                    }
                    
                    $newItem->code = $newCode;
                    $newItem->save();

                    // Add to cost layers for new item
                    $costService->addInventory(
                        $newItem->id,
                        $itemData['quantity'],
                        $costInfo['average_unit_cost'],
                        'transfer_in',
                        $request->reference,
                        $request->transfer_date
                    );

                    // Create transfer in movement
                    Movement::create([
                        'item_id' => $newItem->id,
                        'user_id' => Auth::id(),
                        'movement_type' => 'transfer_in',
                        'quantity' => $itemData['quantity'],
                        'unit_cost' => $costInfo['average_unit_cost'],
                        'total_cost' => $costInfo['total_cost'],
                        'reference' => $request->reference,
                        'notes' => 'Transfer from ' . Auth::user()->branch->name . ' (' . $item->location->name . ')' . 
                                  ($request->destination_branch_id == Auth::user()->branch_id ? ' (Internal Transfer)' : '') . ' - ' . ($request->notes ?? ''),
                        'movement_date' => $request->transfer_date,
                        'balance_before' => 0,
                        'balance_after' => $itemData['quantity'],
                    ]);
                }
            }
        });

        return redirect()->route('inventory.transfers.index')
            ->with('success', 'Transfer updated successfully.');
    }

    public function destroy(Movement $transfer)
    {
        if ((!auth()->user()->hasPermissionTo('manage inventory movements') && !auth()->user()->hasPermissionTo('delete inventory adjustments')) || 
            $transfer->item->branch_id !== Auth::user()->branch_id) {
            abort(403, 'Unauthorized access.');
        }

        // Only delete transfer movements
        if (!in_array($transfer->movement_type, ['transfer_in', 'transfer_out'])) {
            abort(404, 'Transfer not found.');
        }

        // Find the corresponding transfer movement (in/out pair)
        $correspondingTransfer = null;
        if ($transfer->movement_type === 'transfer_out') {
            // Find the corresponding transfer_in
            $correspondingTransfer = Movement::where('reference', $transfer->reference)
                ->where('movement_type', 'transfer_in')
                ->where('movement_date', $transfer->movement_date)
                ->where('id', '!=', $transfer->id)
                ->first();
        } else {
            // Find the corresponding transfer_out
            $correspondingTransfer = Movement::where('reference', $transfer->reference)
                ->where('movement_type', 'transfer_out')
                ->where('movement_date', $transfer->movement_date)
                ->where('id', '!=', $transfer->id)
                ->first();
        }

        DB::transaction(function () use ($transfer, $correspondingTransfer) {
            // Reverse stock changes
            $item = $transfer->item;
            
            if ($transfer->movement_type === 'transfer_out') {
                // Add back the quantity to source item
                $item->increment('current_stock', $transfer->quantity);
            } else {
                // Remove the quantity from destination item
                $item->decrement('current_stock', $transfer->quantity);
            }

            // Delete the transfer movement
            $transfer->delete();

            // Delete corresponding transfer if exists
            if ($correspondingTransfer) {
                $correspondingItem = $correspondingTransfer->item;
                
                if ($correspondingTransfer->movement_type === 'transfer_out') {
                    $correspondingItem->increment('current_stock', $correspondingTransfer->quantity);
                } else {
                    $correspondingItem->decrement('current_stock', $correspondingTransfer->quantity);
                }
                
                $correspondingTransfer->delete();
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Transfer deleted successfully.'
        ]);
    }

    public function show(Movement $transfer)
    {
        if ((!auth()->user()->hasPermissionTo('view inventory movements') && !auth()->user()->hasPermissionTo('view inventory adjustments')) || 
            $transfer->item->branch_id !== Auth::user()->branch_id) {
            abort(403, 'Unauthorized access.');
        }

        // Only show transfer movements
        if (!in_array($transfer->movement_type, ['transfer_in', 'transfer_out'])) {
            abort(404, 'Transfer not found.');
        }

        return view('inventory.transfers.show', compact('transfer'));
    }
}
