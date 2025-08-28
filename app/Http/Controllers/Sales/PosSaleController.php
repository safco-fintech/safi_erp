<?php

namespace App\Http\Controllers\Sales;

use App\Http\Controllers\Controller;
use App\Models\Sales\PosSale;
use App\Models\Sales\PosSaleItem;
use App\Models\Inventory\Item as InventoryItem;
use App\Models\Customer;
use App\Models\Branch;
use App\Models\BankAccount;
use App\Models\Inventory\Movement;
use App\Models\Inventory\Item;
use App\Models\SystemSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Vinkla\Hashids\Facades\Hashids;

class PosSaleController extends Controller
{
    /**
     * Display POS interface
     */
    public function index()
    {
        $inventoryItems = InventoryItem::with(['category'])
            ->where('is_active', true)
            ->where('is_service', false) // Only physical items, not services
            ->where('current_stock', '>', 0)
            ->orderBy('name')
            ->get();

        // Create a virtual walk-in customer object (not saved to database)
        $walkInCustomer = (object) [
            'id' => 0, // Special ID for walk-in customer
            'name' => 'Walk-in Customer',
            'description' => 'Walk-in Sales Customer',
            'phone1' => 'N/A',
            'workAddress' => 'Walk-in Sales',
            'category' => 'retail',
        ];

        // Fetch bank accounts for payment method selection
        $bankAccounts = \App\Models\BankAccount::orderBy('name')->get();

        $defaultVatRate = SystemSetting::where('key', 'inventory_default_vat_rate')->value('value') ?? 18.00;
        $defaultVatType = SystemSetting::where('key', 'inventory_default_vat_type')->value('value') ?? 'inclusive';

        return view('sales.pos.index', compact('inventoryItems', 'walkInCustomer', 'bankAccounts', 'defaultVatRate', 'defaultVatType'));
    }

    /**
     * Get inventory item details for POS
     */
    public function getItemDetails(Request $request)
    {
        $itemId = $request->input('item_id');
        $item = InventoryItem::find($itemId);

        if (!$item) {
            return response()->json(['error' => 'Item not found'], 404);
        }

        return response()->json([
            'id' => $item->id,
            'name' => $item->name,
            'code' => $item->code,
            'description' => $item->description,
            'unit_of_measure' => $item->unit_of_measure,
            'unit_price' => $item->unit_price,
            'unit_price' => $item->unit_price, // For backward compatibility
            'current_stock' => $item->current_stock,
            'cost_price' => $item->cost_price,
            'vat_rate' => $item->vat_rate ?? 18.00,
            'vat_type' => $item->vat_type ?? 'inclusive',
        ]);
    }

    /**
     * Store a new POS sale
     */
    public function store(Request $request)
    {
        $request->validate([
            'customer_id' => 'required|integer',
            'payment_method' => 'required|in:bank',
            'bank_account_id' => 'required|exists:bank_accounts,id',
            'bank_amount' => 'required|numeric|min:0.01',
            'sale_date' => 'required|date',
            'currency' => 'nullable|string|max:3',
            'exchange_rate' => 'nullable|numeric|min:0.000001',
            'discount_type' => 'nullable|in:none,percentage,fixed',
            'discount_rate' => 'nullable|numeric|min:0',
            'items' => 'required|array|min:1',
            'items.*.inventory_item_id' => 'required|exists:inventory_items,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.vat_type' => 'required|in:inclusive,exclusive,no_vat',
            'items.*.vat_rate' => 'required|numeric|min:0',
            'withholding_tax_type' => 'nullable|in:percentage,fixed',
            'withholding_tax_rate' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        DB::beginTransaction();

        try {
            // Handle walk-in customer (customer_id = 0) - no database insertion
            $customerId = $request->customer_id;
            $customerName = null;
            
            if ($customerId == 0) {
                // For walk-in customers, set customer_id to null and use customer_name
                $customerId = null;
                $customerName = 'Walk-in Customer';
            }

            // Create POS sale
            $posSale = PosSale::create([
                'customer_id' => $customerId,
                'customer_name' => $customerName,
                'sale_date' => $request->sale_date,
                'terminal_id' => $request->terminal_id ?? 'POS-' . Auth::id(),
                'operator_id' => Auth::id(),
                'payment_method' => 'bank',
                'cash_amount' => 0,
                'card_amount' => 0,
                'mobile_money_amount' => 0,
                'bank_amount' => $request->bank_amount,
                'bank_account_id' => $request->bank_account_id,
                'currency' => $request->currency ?? 'TZS',
                'exchange_rate' => $request->exchange_rate ?? 1.000000,
                'vat_rate' => $request->vat_rate ?? 18.00,
                'vat_type' => $request->vat_type ?? 'inclusive',
                'discount_type' => $request->discount_type ?? 'none',
                'discount_rate' => $request->discount_rate ?? 0,
                'withholding_tax_type' => $request->withholding_tax_type ?? 'percentage',
                'withholding_tax_rate' => $request->withholding_tax_rate ?? 0,
                'notes' => $request->notes,
                'branch_id' => Auth::user()->branch_id,
                'company_id' => Auth::user()->company_id,
                'created_by' => Auth::id(),
            ]);

            // Create POS sale items
            foreach ($request->items as $itemData) {
                $inventoryItem = InventoryItem::find($itemData['inventory_item_id']);
                $requestedQuantity = $itemData['quantity'];
                $availableStock = $inventoryItem->current_stock;

                // Check stock availability
                if ($availableStock < $requestedQuantity) {
                    throw new \Exception("Insufficient stock for {$inventoryItem->name}. Available: {$availableStock}, Requested: {$requestedQuantity}");
                }

                // Create POS sale item
                $posSaleItem = PosSaleItem::create([
                    'pos_sale_id' => $posSale->id,
                    'inventory_item_id' => $inventoryItem->id,
                    'item_name' => $inventoryItem->name,
                    'quantity' => $requestedQuantity,
                    'unit_price' => $itemData['unit_price'],
                    'vat_type' => $itemData['vat_type'],
                    'vat_rate' => $itemData['vat_rate'],
                    'vat_amount' => 0, // Will be calculated
                    'discount_type' => 'none', // No item-level discount
                    'discount_rate' => 0,
                    'discount_amount' => 0,
                    'line_total' => 0, // Will be calculated
                ]);

                $posSaleItem->calculateLineTotal();
                $posSaleItem->save();
            }

            $posSale->updateTotals();
            // Create inventory movements for creation flow
            $posSale->updateInventory();
            $posSale->processPayment();
            $posSale->createDoubleEntryTransactions();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'POS sale completed successfully!',
                'pos_sale_id' => $posSale->id,
                'pos_number' => $posSale->pos_number,
                'redirect_url' => route('sales.pos.show', $posSale->encoded_id)
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to complete POS sale: ' . $e->getMessage()
            ], 422);
        }
    }

    /**
     * Display POS sale details
     */
    public function show($encodedId)
    {
        $posSaleId = Hashids::decode($encodedId)[0] ?? null;
        
        if (!$posSaleId) {
            return redirect()->route('sales.pos.index')
                ->with('error', 'Invalid POS sale ID');
        }

        $posSale = PosSale::with([
            'customer', 
            'items.inventoryItem', 
            'branch', 
            'company', 
            'createdBy', 
            'updatedBy',
            'operator',
            'glTransactions.chartAccount'
        ])->findOrFail($posSaleId);

        return view('sales.pos.show', compact('posSale'));
    }

    /**
     * Edit POS sale
     */
    public function edit($encodedId)
    {
        $posSaleId = Hashids::decode($encodedId)[0] ?? null;
        
        if (!$posSaleId) {
            return redirect()->route('sales.pos.index')
                ->with('error', 'Invalid POS sale ID');
        }

        $posSale = PosSale::with(['items.inventoryItem', 'customer', 'operator', 'branch'])
            ->findOrFail($posSaleId);

        // Check if sale can be edited (within time limit)
        if ($posSale->created_at->diffInHours(now()) > 24) {
            return redirect()->route('sales.pos.show', $encodedId)
                ->with('error', 'POS sales cannot be edited after 24 hours');
        }

        $inventoryItems = InventoryItem::where('branch_id', Auth::user()->branch_id)
            ->where('is_active', true)
            ->where('current_stock', '>', 0)
            ->orderBy('name')
            ->get();

        $bankAccounts = BankAccount::orderBy('name')->get();

        return view('sales.pos.edit', compact('posSale', 'inventoryItems', 'bankAccounts'));
    }

    /**
     * Update POS sale
     */
    public function update(Request $request, $encodedId)
    {
        $posSaleId = Hashids::decode($encodedId)[0] ?? null;
        
        if (!$posSaleId) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid POS sale ID'
            ], 404);
        }

        $posSale = PosSale::findOrFail($posSaleId);

        // Check if sale can be edited (within time limit)
        if ($posSale->created_at->diffInHours(now()) > 24) {
            return response()->json([
                'success' => false,
                'message' => 'POS sales cannot be edited after 24 hours'
            ], 422);
        }

        $request->validate([
            'sale_date' => 'required|date',
            'customer_id' => 'nullable|exists:customers,id',
            'customer_name' => 'nullable|string|max:255',
            'bank_account_id' => 'required|exists:bank_accounts,id',
            'bank_amount' => 'required|numeric|min:0',
            'discount_amount' => 'nullable|numeric|min:0',
            'discount_type' => 'required|in:percentage,fixed',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|exists:inventory_items,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.vat_rate' => 'nullable|numeric|min:0',
            'items.*.vat_type' => 'required|in:inclusive,exclusive,no_vat',
        ]);

        DB::beginTransaction();

        try {
            // Update POS sale
            $posSale->update([
                'sale_date' => $request->sale_date,
                'customer_id' => $request->customer_id,
                'customer_name' => $request->customer_name,
                'payment_method' => 'bank', // Always bank for POS sales
                'bank_account_id' => $request->bank_account_id,
                'bank_amount' => $request->bank_amount,
                'discount_amount' => $request->discount_amount ?? 0,
                'discount_type' => $request->discount_type,
                'notes' => $request->notes,
            ]);

            // Store original stock levels before any changes
            $originalStockLevels = [];
            
            // Reverse existing inventory movements (restore stock)
            $existingMovements = Movement::where('reference_type', 'pos_sale')
                ->where('reference_id', $posSale->id)
                ->get();

            foreach ($existingMovements as $movement) {
                $inventoryItem = Item::find($movement->item_id);
                if ($inventoryItem) {
                    // Store original stock level before restoration
                    if (!isset($originalStockLevels[$inventoryItem->id])) {
                        $originalStockLevels[$inventoryItem->id] = $inventoryItem->current_stock;
                    }
                    
                    // Restore the stock that was sold
                    $inventoryItem->current_stock += $movement->quantity;
                    $inventoryItem->save();
                }
            }

            // Delete existing inventory movements for this sale
            Movement::where('reference_type', 'pos_sale')
                ->where('reference_id', $posSale->id)
                ->delete();

            // Delete existing items
            $posSale->items()->delete();

            // Add new items
            foreach ($request->items as $itemData) {
                // Get inventory item details
                $inventoryItem = InventoryItem::find($itemData['item_id']);
                
                if (!$inventoryItem) {
                    throw new \Exception("Inventory item not found: " . $itemData['item_id']);
                }

                // Calculate line total before creating
                $quantity = $itemData['quantity'];
                $unitPrice = $itemData['unit_price'];
                $vatRate = $itemData['vat_rate'] ?? 0;
                $vatType = $itemData['vat_type'];
                
                $baseAmount = $quantity * $unitPrice;
                
                // Calculate VAT
                $vatAmount = 0;
                if ($vatType === 'inclusive') {
                    $vatAmount = $baseAmount * ($vatRate / (100 + $vatRate));
                } elseif ($vatType === 'exclusive') {
                    $vatAmount = $baseAmount * ($vatRate / 100);
                }
                
                // Calculate line total
                $lineTotal = 0;
                if ($vatType === 'inclusive') {
                    $lineTotal = $baseAmount;
                } else {
                    $lineTotal = $baseAmount + $vatAmount;
                }

                // Create POS sale item
                $posSaleItem = $posSale->items()->create([
                    'inventory_item_id' => $itemData['item_id'],
                    'item_name' => $inventoryItem->name,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'vat_rate' => $vatRate,
                    'vat_amount' => $vatAmount,
                    'vat_type' => $vatType,
                    'discount_type' => 'none',
                    'discount_rate' => 0,
                    'discount_amount' => 0,
                    'line_total' => $lineTotal,
                ]);
            }

            // Update inventory movements using model method
            $posSale->updateInventory();

            // Update totals
            $posSale->updateTotals();

            // Delete existing GL transactions
            $posSale->glTransactions()->delete();

            // Create new GL transactions
            $posSale->createDoubleEntryTransactions();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'POS sale updated successfully',
                'redirect_url' => route('sales.pos.show', $encodedId)
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to update POS sale: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Print POS receipt
     */
    public function printReceipt($encodedId)
    {
        $posSaleId = Hashids::decode($encodedId)[0] ?? null;
        
        if (!$posSaleId) {
            return redirect()->route('sales.pos.index')
                ->with('error', 'Invalid POS sale ID');
        }

        $posSale = PosSale::with([
            'customer', 
            'items.inventoryItem', 
            'branch', 
            'company', 
            'operator'
        ])->findOrFail($posSaleId);

        // Mark as printed
        $posSale->update(['receipt_printed' => true]);

        return view('sales.pos.receipt', compact('posSale'));
    }

    /**
     * Get POS sales list
     */
    public function list(Request $request)
    {
        // Check if this is a DataTable request
        if ($request->ajax()) {
            $query = PosSale::with(['customer', 'operator', 'branch', 'items'])
                ->where('branch_id', Auth::user()->branch_id);

            // Filter by date range
            if ($request->filled('start_date')) {
                $query->whereDate('sale_date', '>=', $request->start_date);
            }
            if ($request->filled('end_date')) {
                $query->whereDate('sale_date', '<=', $request->end_date);
            }

            // Filter by operator
            if ($request->filled('operator_id')) {
                $query->where('operator_id', $request->operator_id);
            }

            // Filter by payment method
            if ($request->filled('payment_method')) {
                $query->where('payment_method', $request->payment_method);
            }

            // Handle search
            if ($request->filled('search.value')) {
                $searchValue = $request->input('search.value');
                $query->where(function($q) use ($searchValue) {
                    $q->where('pos_number', 'like', "%{$searchValue}%")
                      ->orWhereHas('customer', function($customerQuery) use ($searchValue) {
                          $customerQuery->where('name', 'like', "%{$searchValue}%");
                      })
                      ->orWhere('customer_name', 'like', "%{$searchValue}%");
                });
            }

            // Handle ordering
            $orderColumn = $request->input('order.0.column', 2); // Default to date column
            $orderDir = $request->input('order.0.dir', 'desc');
            
            $columns = ['id', 'pos_number', 'sale_date', 'customer_name', 'items_count', 'total_amount', 'payment_method', 'operator_name', 'status'];
            $orderBy = $columns[$orderColumn] ?? 'sale_date';
            
            $query->orderBy($orderBy, $orderDir);

            // Get total count before pagination
            $totalRecords = $query->count();
            $filteredRecords = $totalRecords;

            // Pagination
            $start = $request->input('start', 0);
            $length = $request->input('length', 25);
            
            $posSales = $query->skip($start)->take($length)->get();

            $data = [];
            foreach ($posSales as $index => $posSale) {
                $data[] = [
                    'sale_number' => '<a href="' . route('sales.pos.show', $posSale->encoded_id) . '" class="text-primary fw-bold">' . $posSale->pos_number . '</a>',
                    'customer_name' => $posSale->customer ? $posSale->customer->name : ($posSale->customer_name ?: 'Walk-in Customer'),
                    'sale_date_formatted' => $posSale->sale_date ? $posSale->sale_date->format('M d, Y h:i A') : 'N/A',
                    'items_count' => $posSale->items->count() . ' items',
                    'total_amount_formatted' => 'TZS ' . number_format($posSale->total_amount, 2),
                    'payment_method_text' => '<span class="badge bg-' . ($posSale->payment_method == 'cash' ? 'success' : ($posSale->payment_method == 'card' ? 'info' : ($posSale->payment_method == 'bank' ? 'primary' : 'warning'))) . '">' . ucfirst(str_replace('_', ' ', $posSale->payment_method)) . '</span>',
                    'operator_name' => $posSale->operator ? $posSale->operator->name : 'N/A',
                    'actions' => '<div class="d-flex gap-1">' .
                        '<a href="' . route('sales.pos.show', $posSale->encoded_id) . '" class="btn btn-sm btn-outline-info" title="View"><i class="bx bx-show"></i></a>' .
                        '<a href="' . route('sales.pos.receipt', $posSale->encoded_id) . '" class="btn btn-sm btn-outline-secondary" title="Print Receipt" target="_blank"><i class="bx bx-printer"></i></a>' .
                        '<a href="' . route('sales.pos.edit', $posSale->encoded_id) . '" class="btn btn-sm btn-outline-warning" title="Edit"><i class="bx bx-edit"></i></a>' .
                        '<button type="button" class="btn btn-sm btn-outline-danger" onclick="deletePosSale(\'' . $posSale->encoded_id . '\')" title="Delete"><i class="bx bx-trash"></i></button>' .
                        '</div>'
                ];
            }

            return response()->json([
                'draw' => $request->input('draw'),
                'recordsTotal' => $totalRecords,
                'recordsFiltered' => $filteredRecords,
                'data' => $data
            ]);
        }

        // Regular view request
        $query = PosSale::with(['customer', 'operator', 'branch'])
            ->where('branch_id', Auth::user()->branch_id);

        // Filter by date range
        if ($request->filled('start_date')) {
            $query->whereDate('sale_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('sale_date', '<=', $request->end_date);
        }

        // Filter by operator
        if ($request->filled('operator_id')) {
            $query->where('operator_id', $request->operator_id);
        }

        // Filter by payment method
        if ($request->filled('payment_method')) {
            $query->where('payment_method', $request->payment_method);
        }

        $posSales = $query->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('sales.pos.list', compact('posSales'));
    }

    /**
     * Get POS sales statistics
     */
    public function statistics(Request $request)
    {
        $branchId = Auth::user()->branch_id;
        $date = $request->get('date', today());

        $stats = [
            'total_sales' => PosSale::where('branch_id', $branchId)
                ->whereDate('sale_date', $date)
                ->count(),
            'total_amount' => PosSale::where('branch_id', $branchId)
                ->whereDate('sale_date', $date)
                ->sum('total_amount'),
            'cash_amount' => PosSale::where('branch_id', $branchId)
                ->whereDate('sale_date', $date)
                ->sum('cash_amount'),
            'card_amount' => PosSale::where('branch_id', $branchId)
                ->whereDate('sale_date', $date)
                ->sum('card_amount'),
            'mobile_money_amount' => PosSale::where('branch_id', $branchId)
                ->whereDate('sale_date', $date)
                ->sum('mobile_money_amount'),
            'vat_amount' => PosSale::where('branch_id', $branchId)
                ->whereDate('sale_date', $date)
                ->sum('vat_amount'),
            'discount_amount' => PosSale::where('branch_id', $branchId)
                ->whereDate('sale_date', $date)
                ->sum('discount_amount'),
        ];

        return response()->json($stats);
    }

    /**
     * Void/Cancel POS sale
     */
    public function void($encodedId)
    {
        $posSaleId = Hashids::decode($encodedId)[0] ?? null;
        
        if (!$posSaleId) {
            return response()->json(['error' => 'Invalid POS sale ID'], 404);
        }

        $posSale = PosSale::findOrFail($posSaleId);

        // Check if sale can be voided (within time limit, not already voided, etc.)
        if ($posSale->created_at->diffInHours(now()) > 24) {
            return response()->json(['error' => 'Sale cannot be voided after 24 hours'], 422);
        }

        DB::beginTransaction();

        try {
            // Delete original inventory movements for this sale
            Movement::where('reference_type', 'pos_sale')
                ->where('reference_id', $posSale->id)
                ->delete();

            // Reverse inventory movements
            foreach ($posSale->items as $item) {
                $inventoryItem = $item->inventoryItem;
                $inventoryItem->increment('current_stock', $item->quantity);
                
                // Create reversal movement
                Movement::create([
                    'branch_id' => $posSale->branch_id,
                    'item_id' => $inventoryItem->id,
                    'user_id' => Auth::id(),
                    'movement_type' => 'adjustment_in',
                    'quantity' => $item->quantity,
                    'unit_cost' => $inventoryItem->average_cost ?? 0,
                    'total_cost' => $item->quantity * ($inventoryItem->average_cost ?? 0),
                    'balance_before' => $inventoryItem->current_stock - $item->quantity,
                    'balance_after' => $inventoryItem->current_stock,
                    'reference' => $posSale->pos_number,
                    'reference_type' => 'pos_sale_void',
                    'reference_id' => $posSale->id,
                    'reason' => 'POS sale voided',
                    'notes' => "Voided POS sale #{$posSale->pos_number}",
                    'movement_date' => now(),
                ]);
            }

            // Delete GL transactions
            $posSale->glTransactions()->delete();

            // Delete the POS sale
            $posSale->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'POS sale voided successfully!'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'error' => 'Failed to void POS sale: ' . $e->getMessage()
            ], 422);
        }
    }
}
