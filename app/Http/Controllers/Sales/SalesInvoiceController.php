<?php

namespace App\Http\Controllers\Sales;

use App\Http\Controllers\Controller;
use App\Models\Sales\SalesInvoice;
use App\Models\Sales\SalesInvoiceItem;
use App\Models\Sales\SalesOrder;
use App\Models\Customer;
use App\Models\Inventory\Item as InventoryItem;
use App\Models\Inventory\Movement as InventoryMovement;
use App\Services\InventoryCostService;
use App\Models\ChartAccount;
use App\Models\GlTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Vinkla\Hashids\Facades\Hashids;

class SalesInvoiceController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        // Temporarily commenting out permission middleware for testing
        // $this->middleware('permission:view sales invoices', ['only' => ['index', 'show']]);
        // $this->middleware('permission:create sales invoices', ['only' => ['create', 'store']]);
        // $this->middleware('permission:edit sales invoices', ['only' => ['edit', 'update']]);
        // $this->middleware('permission:delete sales invoices', ['only' => ['destroy']]);
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        // Temporarily commenting out permission check for testing
        // if (!auth()->user()->can('view sales invoices')) {
        //     abort(403, 'Unauthorized action.');
        // }
        
        // Debug: Log user info
        \Log::info('User accessing invoices:', [
            'user_id' => auth()->id(),
            'user_name' => auth()->user()->name,
            'branch_id' => auth()->user()->branch_id,
            'permissions' => auth()->user()->getAllPermissions()->pluck('name')->toArray()
        ]);
        if ($request->ajax()) {
            $invoices = SalesInvoice::with(['customer', 'branch', 'createdBy'])
                ->forBranch(auth()->user()->branch_id)
                ->select(['id', 'invoice_number', 'customer_id', 'invoice_date', 'due_date', 'status', 'total_amount', 'paid_amount', 'balance_due', 'branch_id', 'created_by', 'created_at']);

            return datatables($invoices)
                ->addColumn('customer_name', function ($invoice) {
                    return $invoice->customer->name;
                })
                ->addColumn('branch_name', function ($invoice) {
                    return $invoice->branch->name;
                })
                ->addColumn('created_by_name', function ($invoice) {
                    return $invoice->createdBy->name;
                })
                ->addColumn('status_badge', function ($invoice) {
                    return $invoice->status_badge;
                })
                ->addColumn('formatted_total', function ($invoice) {
                    return number_format($invoice->total_amount, 2);
                })
                ->addColumn('formatted_balance', function ($invoice) {
                    return number_format($invoice->balance_due, 2);
                })
                ->addColumn('formatted_date', function ($invoice) {
                    return $invoice->invoice_date->format('d M Y');
                })
                ->addColumn('actions', function ($invoice) {
                    $encodedId = Hashids::encode($invoice->id);
                    return '
                        <div class="btn-group" role="group">
                            <a href="' . route('sales.invoices.show', $encodedId) . '" class="btn btn-sm btn-info" title="View">
                                <i class="bx bx-show"></i>
                            </a>
                            <a href="' . route('sales.invoices.edit', $encodedId) . '" class="btn btn-sm btn-primary" title="Edit">
                                <i class="bx bx-edit"></i>
                            </a>
                            <button type="button" class="btn btn-sm btn-danger" onclick="deleteInvoice(\'' . $encodedId . '\')" title="Delete">
                                <i class="bx bx-trash"></i>
                            </button>
                        </div>';
                })
                ->editColumn('created_at', function ($invoice) {
                    return $invoice->created_at->format('d M Y');
                })
                ->rawColumns(['status_badge', 'actions'])
                ->make(true);
        }

        $totalInvoices = SalesInvoice::forBranch(auth()->user()->branch_id)->count();
        $totalAmount = SalesInvoice::forBranch(auth()->user()->branch_id)->sum('total_amount');
        $totalPaid = SalesInvoice::forBranch(auth()->user()->branch_id)->sum('paid_amount');
        $totalOutstanding = SalesInvoice::forBranch(auth()->user()->branch_id)->sum('balance_due');

        return view('sales.invoices.index', compact('totalInvoices', 'totalAmount', 'totalPaid', 'totalOutstanding'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        // Temporarily commenting out permission check for testing
        // if (!auth()->user()->can('create sales invoices')) {
        //     abort(403, 'Unauthorized action.');
        // }
        $customers = Customer::forBranch(auth()->user()->branch_id)->active()->get();
        $inventoryItems = InventoryItem::forBranch(auth()->user()->branch_id)->active()->get();
        $salesOrders = SalesOrder::forBranch(auth()->user()->branch_id)->approved()->get();
        
        // Pre-select customer if provided
        $selectedCustomer = null;
        if ($request->has('customer_id')) {
            $customerId = Hashids::decode($request->customer_id)[0] ?? null;
            if ($customerId) {
                $selectedCustomer = Customer::find($customerId);
            }
        }

        return view('sales.invoices.create', compact('customers', 'inventoryItems', 'salesOrders', 'selectedCustomer'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // Temporarily commenting out permission check for testing
        // if (!auth()->user()->can('create sales invoices')) {
        //     abort(403, 'Unauthorized action.');
        // }
        // Debug: Log the request data
        \Log::info('Sales Invoice Store Request Data:', $request->all());
        
        $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'sales_order_id' => 'nullable|exists:sales_orders,id',
            'invoice_date' => 'required|date',
            'due_date' => 'required|date|after_or_equal:invoice_date',
            'payment_terms' => 'required|in:immediate,net_15,net_30,net_45,net_60,custom',
            'payment_days' => 'required|integer|min:0',
            'withholding_tax_enabled' => 'nullable|boolean',
            'withholding_tax_rate' => 'nullable|numeric|min:0|max:100',
            'withholding_tax_type' => 'nullable|in:percentage,fixed',
            'notes' => 'nullable|string',
            'terms_conditions' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.inventory_item_id' => 'required|exists:inventory_items,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.vat_type' => 'required|in:inclusive,exclusive,no_vat',
            'items.*.vat_rate' => 'required|numeric|min:0|max:100',
            'items.*.discount_type' => 'nullable|in:percentage,fixed',
            'items.*.discount_rate' => 'nullable|numeric|min:0',
            'items.*.notes' => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            // Create invoice
            $invoice = SalesInvoice::create([
                'customer_id' => $request->customer_id,
                'sales_order_id' => $request->sales_order_id,
                'invoice_date' => $request->invoice_date,
                'due_date' => $request->due_date,
                'status' => 'draft',
                'payment_terms' => $request->payment_terms,
                'payment_days' => $request->payment_days,
                'withholding_tax_rate' => $request->withholding_tax_enabled ? ($request->withholding_tax_rate ?? 5) : 0,
                'withholding_tax_type' => $request->withholding_tax_enabled ? ($request->withholding_tax_type ?? 'percentage') : 'percentage',
                'notes' => $request->notes,
                'terms_conditions' => $request->terms_conditions,
                'branch_id' => auth()->user()->branch_id,
                'company_id' => auth()->user()->company_id,
                'created_by' => auth()->id(),
            ]);

            // Create invoice items
            foreach ($request->items as $itemData) {
                $inventoryItem = InventoryItem::find($itemData['inventory_item_id']);
                
                // Calculate line total before creating the item
                $quantity = $itemData['quantity'];
                $unitPrice = $itemData['unit_price'];
                $vatType = $itemData['vat_type'];
                $vatRate = $itemData['vat_rate'];
                $discountType = $itemData['discount_type'] ?? null;
                $discountRate = $itemData['discount_rate'] ?? 0;
                
                // Calculate subtotal
                $subtotal = $quantity * $unitPrice;
                
                // Apply discount
                $discountAmount = 0;
                if ($discountType === 'percentage' && $discountRate > 0) {
                    $discountAmount = $subtotal * ($discountRate / 100);
                } elseif ($discountType === 'fixed') {
                    $discountAmount = $discountRate;
                }
                
                $discountedSubtotal = $subtotal - $discountAmount;
                
                // Calculate VAT and line total
                $vatAmount = 0;
                $lineTotal = 0;
                
                if ($vatType === 'no_vat') {
                    $lineTotal = $discountedSubtotal;
                } elseif ($vatType === 'exclusive') {
                    $vatAmount = $discountedSubtotal * ($vatRate / 100);
                    $lineTotal = $discountedSubtotal + $vatAmount;
                } else {
                    // VAT inclusive
                    $vatAmount = $discountedSubtotal * ($vatRate / (100 + $vatRate));
                    $lineTotal = $discountedSubtotal;
                }
                
                $invoiceItem = SalesInvoiceItem::create([
                    'sales_invoice_id' => $invoice->id,
                    'inventory_item_id' => $itemData['inventory_item_id'],
                    'item_name' => $inventoryItem->name,
                    'item_code' => $inventoryItem->code,
                    'description' => $inventoryItem->description,
                    'unit_of_measure' => $inventoryItem->unit_of_measure,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                    'vat_type' => $vatType,
                    'vat_rate' => $vatRate,
                    'vat_amount' => $vatAmount,
                    'discount_type' => $discountType,
                    'discount_rate' => $discountRate,
                    'discount_amount' => $discountAmount,
                    'notes' => $itemData['notes'] ?? null,
                ]);

                // Check stock availability
                $invoiceItem->checkStockAvailability();
                $invoiceItem->save();

                // Create inventory movement for stock out
                if ($inventoryItem->track_stock) {
                    $costService = new InventoryCostService();
                    $balanceBefore = $inventoryItem->current_stock;
                    $balanceAfter = $balanceBefore - $quantity;
                    
                    // Get actual cost using FIFO/Weighted Average
                    $costInfo = $costService->removeInventory(
                        $inventoryItem->id,
                        $quantity,
                        'sale',
                        'Sales Invoice: ' . $invoice->invoice_number,
                        $invoice->invoice_date
                    );
                    
                    InventoryMovement::create([
                        'item_id' => $inventoryItem->id,
                        'user_id' => auth()->id(),
                        'movement_type' => 'sold',
                        'quantity' => $quantity,
                        'unit_cost' => $costInfo['average_unit_cost'],
                        'total_cost' => $costInfo['total_cost'],
                        'balance_before' => $balanceBefore,
                        'balance_after' => $balanceAfter,
                        'reference' => 'Sales Invoice: ' . $invoice->invoice_number,
                        'notes' => 'Stock sold via sales invoice',
                        'movement_date' => $invoice->invoice_date,
                    ]);

                    // Update item's current stock
                    $inventoryItem->update([
                        'current_stock' => $balanceAfter
                    ]);
                }
            }

            // Update invoice totals
            $invoice->updateTotals();

            // Create double-entry transactions
            $invoice->createDoubleEntryTransactions();

            DB::commit();

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Sales invoice created successfully!',
                    'redirect_url' => route('sales.invoices.show', $invoice->encoded_id)
                ]);
            }

            return redirect()->route('sales.invoices.show', $invoice->encoded_id)
                ->with('success', 'Sales invoice created successfully!');

        } catch (\Exception $e) {
            DB::rollBack();
            
            \Log::error('Sales Invoice Creation Error: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to create sales invoice: ' . $e->getMessage()
                ], 422);
            }

            return redirect()->back()
                ->with('error', 'Failed to create sales invoice: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($encodedId)
    {
        // Temporarily commenting out permission check for testing
        // if (!auth()->user()->can('view sales invoices')) {
        //     abort(403, 'Unauthorized action.');
        // }
        $invoiceId = Hashids::decode($encodedId)[0] ?? null;
        
        if (!$invoiceId) {
            return redirect()->route('sales.invoices.index')
                ->with('error', 'Invalid invoice ID');
        }

        $invoice = SalesInvoice::with([
            'customer', 
            'items.inventoryItem', 
            'branch', 
            'company', 
            'createdBy', 
            'updatedBy',
            'glTransactions.chartAccount'
        ])->findOrFail($invoiceId);

        return view('sales.invoices.show', compact('invoice'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($encodedId)
    {
        // Temporarily commenting out permission check for testing
        // if (!auth()->user()->can('edit sales invoices')) {
        //     abort(403, 'Unauthorized action.');
        // }
        
        // Debug: Log user info
        \Log::info('User editing invoice:', [
            'user_id' => auth()->id(),
            'user_name' => auth()->user()->name,
            'branch_id' => auth()->user()->branch_id,
            'encoded_id' => $encodedId,
            'permissions' => auth()->user()->getAllPermissions()->pluck('name')->toArray()
        ]);
        $invoiceId = Hashids::decode($encodedId)[0] ?? null;
        
        if (!$invoiceId) {
            return redirect()->route('sales.invoices.index')
                ->with('error', 'Invalid invoice ID');
        }

        $invoice = SalesInvoice::with(['items.inventoryItem'])->findOrFail($invoiceId);
        $customers = Customer::forBranch(auth()->user()->branch_id)->active()->get();
        $inventoryItems = InventoryItem::forBranch(auth()->user()->branch_id)->active()->get();
        $salesOrders = SalesOrder::forBranch(auth()->user()->branch_id)->approved()->get();

        return view('sales.invoices.edit', compact('invoice', 'customers', 'inventoryItems', 'salesOrders'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $encodedId)
    {
        // Temporarily commenting out permission check for testing
        // if (!auth()->user()->can('edit sales invoices')) {
        //     abort(403, 'Unauthorized action.');
        // }
        $invoiceId = Hashids::decode($encodedId)[0] ?? null;
        
        if (!$invoiceId) {
            return redirect()->route('sales.invoices.index')
                ->with('error', 'Invalid invoice ID');
        }

        $invoice = SalesInvoice::findOrFail($invoiceId);

        $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'sales_order_id' => 'nullable|exists:sales_orders,id',
            'invoice_date' => 'required|date',
            'due_date' => 'required|date|after_or_equal:invoice_date',
            'payment_terms' => 'required|in:immediate,net_15,net_30,net_45,net_60,custom',
            'payment_days' => 'required|integer|min:0',
            'withholding_tax_enabled' => 'nullable|boolean',
            'withholding_tax_rate' => 'nullable|numeric|min:0|max:100',
            'withholding_tax_type' => 'nullable|in:percentage,fixed',
            'notes' => 'nullable|string',
            'terms_conditions' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.inventory_item_id' => 'required|exists:inventory_items,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.vat_type' => 'required|in:inclusive,exclusive,no_vat',
            'items.*.vat_rate' => 'required|numeric|min:0|max:100',
            'items.*.discount_type' => 'nullable|in:percentage,fixed',
            'items.*.discount_rate' => 'nullable|numeric|min:0',
            'items.*.notes' => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            // Update invoice
            $invoice->update([
                'customer_id' => $request->customer_id,
                'sales_order_id' => $request->sales_order_id,
                'invoice_date' => $request->invoice_date,
                'due_date' => $request->due_date,
                'payment_terms' => $request->payment_terms,
                'payment_days' => $request->payment_days,
                'withholding_tax_rate' => $request->withholding_tax_enabled ? ($request->withholding_tax_rate ?? 5) : 0,
                'withholding_tax_type' => $request->withholding_tax_enabled ? ($request->withholding_tax_type ?? 'percentage') : 'percentage',
                'notes' => $request->notes,
                'terms_conditions' => $request->terms_conditions,
                'updated_by' => auth()->id(),
            ]);

            // Delete existing items
            $invoice->items()->delete();

            // Create new invoice items
            foreach ($request->items as $itemData) {
                $inventoryItem = InventoryItem::find($itemData['inventory_item_id']);
                
                // Calculate line total before creating the item
                $quantity = $itemData['quantity'];
                $unitPrice = $itemData['unit_price'];
                $vatType = $itemData['vat_type'];
                $vatRate = $itemData['vat_rate'];
                $discountType = $itemData['discount_type'] ?? null;
                $discountRate = $itemData['discount_rate'] ?? 0;
                
                // Calculate subtotal
                $subtotal = $quantity * $unitPrice;
                
                // Apply discount
                $discountAmount = 0;
                if ($discountType === 'percentage' && $discountRate > 0) {
                    $discountAmount = $subtotal * ($discountRate / 100);
                } elseif ($discountType === 'fixed') {
                    $discountAmount = $discountRate;
                }
                
                $discountedSubtotal = $subtotal - $discountAmount;
                
                // Calculate VAT and line total
                $vatAmount = 0;
                $lineTotal = 0;
                
                if ($vatType === 'no_vat') {
                    $lineTotal = $discountedSubtotal;
                } elseif ($vatType === 'exclusive') {
                    $vatAmount = $discountedSubtotal * ($vatRate / 100);
                    $lineTotal = $discountedSubtotal + $vatAmount;
                } else {
                    // VAT inclusive
                    $vatAmount = $discountedSubtotal * ($vatRate / (100 + $vatRate));
                    $lineTotal = $discountedSubtotal;
                }
                
                $invoiceItem = SalesInvoiceItem::create([
                    'sales_invoice_id' => $invoice->id,
                    'inventory_item_id' => $itemData['inventory_item_id'],
                    'item_name' => $inventoryItem->name,
                    'item_code' => $inventoryItem->code,
                    'description' => $inventoryItem->description,
                    'unit_of_measure' => $inventoryItem->unit_of_measure,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                    'vat_type' => $vatType,
                    'vat_rate' => $vatRate,
                    'vat_amount' => $vatAmount,
                    'discount_type' => $discountType,
                    'discount_rate' => $discountRate,
                    'discount_amount' => $discountAmount,
                    'notes' => $itemData['notes'] ?? null,
                ]);

                // Check stock availability
                $invoiceItem->checkStockAvailability();
                $invoiceItem->save();

                // Create inventory movement for stock out
                if ($inventoryItem->track_stock) {
                    $balanceBefore = $inventoryItem->current_stock;
                    $balanceAfter = $balanceBefore - $quantity;
                    
                    InventoryMovement::create([
                        'item_id' => $inventoryItem->id,
                        'user_id' => auth()->id(),
                        'movement_type' => 'out',
                        'quantity' => $quantity,
                        'unit_cost' => $inventoryItem->cost_price,
                        'total_cost' => $quantity * $inventoryItem->cost_price,
                        'balance_before' => $balanceBefore,
                        'balance_after' => $balanceAfter,
                        'reference' => 'Sales Invoice: ' . $invoice->invoice_number,
                        'notes' => 'Stock sold via sales invoice update',
                        'movement_date' => $invoice->invoice_date,
                    ]);

                    // Update item's current stock
                    $inventoryItem->update([
                        'current_stock' => $balanceAfter
                    ]);
                }
            }

            // Update invoice totals
            $invoice->updateTotals();

            // Update double-entry transactions
            $invoice->createDoubleEntryTransactions();

            DB::commit();

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Sales invoice updated successfully!',
                    'redirect_url' => route('sales.invoices.show', $invoice->encoded_id)
                ]);
            }

            return redirect()->route('sales.invoices.show', $invoice->encoded_id)
                ->with('success', 'Sales invoice updated successfully!');

        } catch (\Exception $e) {
            DB::rollBack();
            
            \Log::error('Sales Invoice Update Error: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to update sales invoice: ' . $e->getMessage()
                ], 422);
            }

            return redirect()->back()
                ->with('error', 'Failed to update sales invoice: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($encodedId)
    {
        // Temporarily commenting out permission check for testing
        // if (!auth()->user()->can('delete sales invoices')) {
        //     abort(403, 'Unauthorized action.');
        // }
        $invoiceId = Hashids::decode($encodedId)[0] ?? null;
        
        if (!$invoiceId) {
            return response()->json(['success' => false, 'message' => 'Invalid invoice ID']);
        }

        try {
            DB::beginTransaction();

            $invoice = SalesInvoice::findOrFail($invoiceId);

            // Delete GL transactions
            $invoice->glTransactions()->delete();

            // Delete invoice items
            $invoice->items()->delete();

            // Delete invoice
            $invoice->delete();

            DB::commit();

            return response()->json(['success' => true, 'message' => 'Sales invoice deleted successfully']);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Failed to delete sales invoice: ' . $e->getMessage()]);
        }
    }

    /**
     * Convert sales order to invoice
     */
    public function convertFromOrder($orderId)
    {
        try {
            $order = SalesOrder::with(['items.inventoryItem', 'customer'])->findOrFail($orderId);
            
            if ($order->status !== 'approved') {
                return response()->json([
                    'success' => false,
                    'message' => 'Only approved orders can be converted to invoices'
                ]);
            }

            DB::beginTransaction();

            // Create invoice
            $invoice = SalesInvoice::create([
                'sales_order_id' => $order->id,
                'customer_id' => $order->customer_id,
                'invoice_date' => now()->toDateString(),
                'due_date' => now()->addDays($order->payment_days)->toDateString(),
                'status' => 'draft',
                'payment_terms' => $order->payment_terms,
                'payment_days' => $order->payment_days,
                'vat_rate' => $order->vat_rate,
                'vat_type' => $order->vat_type,
                'notes' => $order->notes,
                'terms_conditions' => $order->terms_conditions,
                'branch_id' => $order->branch_id,
                'company_id' => $order->company_id,
                'created_by' => auth()->id(),
            ]);

            // Create invoice items from order items
            foreach ($order->items as $orderItem) {
                // Calculate line total before creating the item
                $quantity = $orderItem->quantity;
                $unitPrice = $orderItem->unit_price;
                $vatType = $orderItem->vat_type;
                $vatRate = $orderItem->vat_rate;
                $discountType = $orderItem->discount_type;
                $discountRate = $orderItem->discount_rate ?? 0;
                
                // Calculate subtotal
                $subtotal = $quantity * $unitPrice;
                
                // Apply discount
                $discountAmount = 0;
                if ($discountType === 'percentage' && $discountRate > 0) {
                    $discountAmount = $subtotal * ($discountRate / 100);
                } elseif ($discountType === 'fixed') {
                    $discountAmount = $discountRate;
                }
                
                $discountedSubtotal = $subtotal - $discountAmount;
                
                // Calculate VAT and line total
                $vatAmount = 0;
                $lineTotal = 0;
                
                if ($vatType === 'no_vat') {
                    $lineTotal = $discountedSubtotal;
                } elseif ($vatType === 'exclusive') {
                    $vatAmount = $discountedSubtotal * ($vatRate / 100);
                    $lineTotal = $discountedSubtotal + $vatAmount;
                } else {
                    // VAT inclusive
                    $vatAmount = $discountedSubtotal * ($vatRate / (100 + $vatRate));
                    $lineTotal = $discountedSubtotal;
                }
                
                $invoiceItem = SalesInvoiceItem::create([
                    'sales_invoice_id' => $invoice->id,
                    'inventory_item_id' => $orderItem->inventory_item_id,
                    'item_name' => $orderItem->item_name,
                    'item_code' => $orderItem->item_code,
                    'description' => $orderItem->description,
                    'unit_of_measure' => $orderItem->unit_of_measure,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                    'vat_type' => $vatType,
                    'vat_rate' => $vatRate,
                    'vat_amount' => $vatAmount,
                    'discount_type' => $discountType,
                    'discount_rate' => $discountRate,
                    'discount_amount' => $discountAmount,
                    'notes' => $orderItem->notes,
                ]);

                // Check stock availability
                $invoiceItem->checkStockAvailability();
                $invoiceItem->save();

                // Create inventory movement for stock out
                $inventoryItem = InventoryItem::find($orderItem->inventory_item_id);
                if ($inventoryItem && $inventoryItem->track_stock) {
                    $balanceBefore = $inventoryItem->current_stock;
                    $balanceAfter = $balanceBefore - $quantity;
                    
                    InventoryMovement::create([
                        'item_id' => $inventoryItem->id,
                        'user_id' => auth()->id(),
                        'movement_type' => 'out',
                        'quantity' => $quantity,
                        'unit_cost' => $inventoryItem->cost_price,
                        'total_cost' => $quantity * $inventoryItem->cost_price,
                        'balance_before' => $balanceBefore,
                        'balance_after' => $balanceAfter,
                        'reference' => 'Sales Invoice: ' . $invoice->invoice_number,
                        'notes' => 'Stock out due to order conversion to invoice',
                        'movement_date' => $invoice->invoice_date,
                    ]);

                    // Update item's current stock
                    $inventoryItem->update([
                        'current_stock' => $balanceAfter
                    ]);
                }
            }

            // Update invoice totals
            $invoice->updateTotals();

            // Create double-entry transactions
            $invoice->createDoubleEntryTransactions();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Order converted to invoice successfully',
                'invoice_id' => $invoice->encoded_id,
                'redirect_url' => route('sales.invoices.show', $invoice->encoded_id)
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to convert order to invoice: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Get inventory item details for AJAX
     */
    public function getInventoryItem($itemId)
    {
        $item = InventoryItem::findOrFail($itemId);
        
        return response()->json([
            'success' => true,
            'item' => [
                'id' => $item->id,
                'name' => $item->name,
                'code' => $item->code,
                'description' => $item->description,
                'unit_of_measure' => $item->unit_of_measure,
                'selling_price' => $item->selling_price,
                'cost_price' => $item->cost_price,
                'available_stock' => $item->available_stock,
                'vat_rate' => $item->vat_rate ?? 18.00,
                'vat_type' => $item->vat_type ?? 'inclusive',
            ]
        ]);
    }

    /**
     * Record payment for invoice
     */
    public function recordPayment(Request $request, $encodedId)
    {
        if (!auth()->user()->can('edit sales invoices')) {
            abort(403, 'Unauthorized action.');
        }
        $invoiceId = Hashids::decode($encodedId)[0] ?? null;
        
        if (!$invoiceId) {
            return redirect()->route('sales.invoices.index')
                ->with('error', 'Invalid invoice ID');
        }

        $invoice = SalesInvoice::findOrFail($invoiceId);

        $request->validate([
            'amount' => 'required|numeric|min:0.01|max:' . $invoice->balance_due,
            'payment_date' => 'required|date',
            'payment_method' => 'required|in:bank,cash_deposit',
            'account_id' => 'required|string',
            'description' => 'nullable|string|max:500',
        ]);

        try {
            DB::beginTransaction();

            // Parse account_id to determine payment type and account
            $accountId = $request->account_id;
            $bankAccountId = null;
            $cashDepositId = null;

            if (strpos($accountId, 'bank_') === 0) {
                $bankAccountId = substr($accountId, 5); // Remove 'bank_' prefix
            } elseif (strpos($accountId, 'deposit_') === 0) {
                $cashDepositId = substr($accountId, 8); // Remove 'deposit_' prefix
            }

            $receipt = $invoice->recordPayment(
                $request->amount,
                $request->payment_date,
                $bankAccountId,
                $request->description,
                $cashDepositId
            );

            DB::commit();

            return redirect()->route('sales.invoices.show', $invoice->encoded_id)
                ->with('success', 'Payment recorded successfully!');

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Failed to record payment: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Show payment form
     */
    public function showPaymentForm($encodedId)
    {
        // Temporarily commenting out permission check for testing
        // if (!auth()->user()->can('edit sales invoices')) {
        //     abort(403, 'Unauthorized action.');
        // }
        $invoiceId = Hashids::decode($encodedId)[0] ?? null;
        
        if (!$invoiceId) {
            return redirect()->route('sales.invoices.index')
                ->with('error', 'Invalid invoice ID');
        }

        $invoice = SalesInvoice::with(['customer.collaterals.type'])->findOrFail($invoiceId);
        $bankAccounts = \App\Models\BankAccount::orderBy('name')->get();

        return view('sales.invoices.payment', compact('invoice', 'bankAccounts'));
    }

    /**
     * Reverse payment
     */
    public function reversePayment(Request $request, $encodedId)
    {
        // Temporarily commenting out permission check for testing
        // if (!auth()->user()->can('edit sales invoices')) {
        //     abort(403, 'Unauthorized action.');
        // }
        $invoiceId = Hashids::decode($encodedId)[0] ?? null;
        
        if (!$invoiceId) {
            return redirect()->route('sales.invoices.index')
                ->with('error', 'Invalid invoice ID');
        }

        $invoice = SalesInvoice::findOrFail($invoiceId);

        $request->validate([
            'receipt_id' => 'required|exists:receipts,id',
            'reason' => 'required|string|max:500',
        ]);

        try {
            DB::beginTransaction();

            $invoice->reversePayment($request->receipt_id, $request->reason);

            DB::commit();

            return redirect()->route('sales.invoices.show', $invoice->encoded_id)
                ->with('success', 'Payment reversed successfully!');

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Failed to reverse payment: ' . $e->getMessage());
        }
    }
}
