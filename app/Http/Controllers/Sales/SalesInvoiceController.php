<?php

namespace App\Http\Controllers\Sales;

use App\Http\Controllers\Controller;
use App\Models\Sales\SalesInvoice;
use App\Models\Sales\SalesInvoiceItem;
use App\Models\Sales\SalesOrder;
use App\Models\Customer;
use App\Models\Inventory\Item as InventoryItem;
use App\Models\Inventory\Movement as InventoryMovement;
use App\Models\SystemSetting;
use App\Models\Payment;
use App\Services\InventoryCostService;
use App\Mail\SalesInvoiceMail;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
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
        $inventoryItems = InventoryItem::forBranch(auth()->user()->branch_id)->active()->orderBy('name')->get();
        
        // Get only unconverted sales orders (those without existing invoices and not already converted)
        $salesOrders = SalesOrder::forBranch(auth()->user()->branch_id)
            ->approved()
            ->whereDoesntHave('invoice')
            ->where('status', '!=', 'converted_to_invoice')
            ->with(['customer', 'items.inventoryItem'])
            ->orderBy('order_date', 'desc')
            ->get();
        
        // Pre-select customer if provided
        $selectedCustomer = null;
        if ($request->has('customer_id')) {
            $customerId = Hashids::decode($request->customer_id)[0] ?? null;
            if ($customerId) {
                $selectedCustomer = Customer::find($customerId);
            }
        }

        return view('sales.invoices.create', compact('customers', 'inventoryItems', 'salesOrders', 'selectedCustomer'))->with('items', $inventoryItems);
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
            'currency' => 'nullable|string|max:3',
            'exchange_rate' => 'nullable|numeric|min:0.000001',
            'withholding_tax_enabled' => 'nullable|boolean',
            'withholding_tax_rate' => 'nullable|numeric|min:0|max:100',
            'withholding_tax_type' => 'nullable|in:percentage,fixed',
            'early_payment_discount_enabled' => 'nullable|boolean',
            'early_payment_discount_type' => 'nullable|in:percentage,fixed',
            'early_payment_discount_rate' => 'nullable|numeric|min:0|max:100',
            'early_payment_days' => 'nullable|integer|min:0',
            'late_payment_fees_enabled' => 'nullable|boolean',
            'late_payment_fees_type' => 'nullable|in:monthly,one_time',
            'late_payment_fees_rate' => 'nullable|numeric|min:0|max:100',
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

        // Custom validation for stock availability
        $validator = \Validator::make($request->all(), []);
        
        foreach ($request->items as $index => $itemData) {
            $inventoryItem = InventoryItem::find($itemData['inventory_item_id']);
            if ($inventoryItem && $itemData['quantity'] > $inventoryItem->current_stock) {
                $validator->errors()->add("items.{$index}.quantity", 
                    "Insufficient stock for {$inventoryItem->name}. Available: {$inventoryItem->current_stock}, Requested: {$itemData['quantity']}");
            }
        }
        
        if ($validator->errors()->count() > 0) {
            return response()->json([
                'success' => false,
                'message' => 'Stock validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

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
                'currency' => $request->currency ?? 'TZS',
                'exchange_rate' => $request->exchange_rate ?? 1.000000,
                'withholding_tax_rate' => $request->withholding_tax_enabled ? ($request->withholding_tax_rate ?? 5) : 0,
                'withholding_tax_type' => $request->withholding_tax_enabled ? ($request->withholding_tax_type ?? 'percentage') : 'percentage',
                'early_payment_discount_enabled' => $request->early_payment_discount_enabled ?? false,
                'early_payment_discount_type' => $request->early_payment_discount_type ?? 'percentage',
                'early_payment_discount_rate' => $request->early_payment_discount_rate ?? 0,
                'early_payment_days' => $request->early_payment_days ?? 0,
                'late_payment_fees_enabled' => $request->late_payment_fees_enabled ?? false,
                'late_payment_fees_type' => $request->late_payment_fees_type ?? 'monthly',
                'late_payment_fees_rate' => $request->late_payment_fees_rate ?? 0,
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
                        'branch_id' => $invoice->branch_id,
                        'movement_type' => 'sold',
                        'quantity' => $quantity,
                        'unit_price' => $costInfo['average_unit_cost'],
                        'unit_cost' => $costInfo['average_unit_cost'],
                        'total_cost' => $costInfo['total_cost'],
                        'balance_before' => $balanceBefore,
                        'balance_after' => $balanceAfter,
                        'reference' => 'Sales Invoice: ' . $invoice->invoice_number,
                        'reference_type' => 'sales_invoice',
                        'reference_id' => $invoice->id,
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

            // Update sales order status if invoice was created from an order
            if ($request->sales_order_id) {
                $salesOrder = SalesOrder::find($request->sales_order_id);
                if ($salesOrder) {
                    $salesOrder->update([
                        'status' => 'converted_to_invoice',
                        'updated_by' => auth()->id()
                    ]);
                }
            }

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
        $inventoryItems = InventoryItem::forBranch(auth()->user()->branch_id)->active()->orderBy('name')->get();
        $salesOrders = SalesOrder::forBranch(auth()->user()->branch_id)->approved()->get();

        return view('sales.invoices.edit', compact('invoice', 'customers', 'inventoryItems', 'salesOrders'))->with('items', $inventoryItems);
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

        // Custom validation for stock availability
        $validator = \Validator::make($request->all(), []);
        
        foreach ($request->items as $index => $itemData) {
            $inventoryItem = InventoryItem::find($itemData['inventory_item_id']);
            if ($inventoryItem && $itemData['quantity'] > $inventoryItem->current_stock) {
                $validator->errors()->add("items.{$index}.quantity", 
                    "Insufficient stock for {$inventoryItem->name}. Available: {$inventoryItem->current_stock}, Requested: {$itemData['quantity']}");
            }
        }
        
        if ($validator->errors()->count() > 0) {
            return response()->json([
                'success' => false,
                'message' => 'Stock validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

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
                'early_payment_discount_enabled' => $request->early_payment_discount_enabled ?? false,
                'early_payment_discount_type' => $request->early_payment_discount_type ?? 'percentage',
                'early_payment_discount_rate' => $request->early_payment_discount_rate ?? 0,
                'early_payment_days' => $request->early_payment_days ?? 0,
                'late_payment_fees_enabled' => $request->late_payment_fees_enabled ?? false,
                'late_payment_fees_type' => $request->late_payment_fees_type ?? 'monthly',
                'late_payment_fees_rate' => $request->late_payment_fees_rate ?? 0,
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
                        'branch_id' => $invoice->branch_id,
                        'movement_type' => 'sold',
                        'quantity' => $quantity,
                        'unit_price' => $inventoryItem->cost_price,
                        'unit_cost' => $inventoryItem->cost_price,
                        'total_cost' => $quantity * $inventoryItem->cost_price,
                        'balance_before' => $balanceBefore,
                        'balance_after' => $balanceAfter,
                        'reference' => 'Sales Invoice: ' . $invoice->invoice_number,
                        'reference_type' => 'sales_invoice',
                        'reference_id' => $invoice->id,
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

            $invoice = SalesInvoice::with(['receipts'])->findOrFail($invoiceId);

            // Check if invoice has paid status
            if ($invoice->status === 'paid') {
                return response()->json([
                    'success' => false, 
                    'message' => 'Cannot delete a paid invoice. Please reverse all payments first before deleting the invoice. You can reverse payments from the invoice details page.'
                ], 422);
            }

            // Check if invoice has any payments (even if status is not 'paid')
            if ($invoice->receipts()->count() > 0) {
                return response()->json([
                    'success' => false, 
                    'message' => 'Cannot delete an invoice that has payments. Please reverse all payments first before deleting the invoice. You can reverse payments from the invoice details page.'
                ], 422);
            }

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
                        'branch_id' => $invoice->branch_id,
                        'movement_type' => 'sold',
                        'quantity' => $quantity,
                        'unit_price' => $inventoryItem->cost_price,
                        'unit_cost' => $inventoryItem->cost_price,
                        'total_cost' => $quantity * $inventoryItem->cost_price,
                        'balance_before' => $balanceBefore,
                        'balance_after' => $balanceAfter,
                        'reference' => 'Sales Invoice: ' . $invoice->invoice_number,
                        'reference_type' => 'sales_invoice',
                        'reference_id' => $invoice->id,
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
                'unit_price' => $item->unit_price,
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
            'bank_account_id' => 'nullable|required_if:payment_method,bank|exists:bank_accounts,id',
            'cash_deposit_id' => 'nullable|in:customer_balance',
            'payment_exchange_rate' => 'nullable|numeric|min:0.000001',
            'description' => 'nullable|string|max:500',
        ]);

        try {
            DB::beginTransaction();

            if ($request->payment_method === 'cash_deposit') {
                // Cash Deposit Payment - Save in Payment table
                $cashDepositId = ($request->cash_deposit_id === 'customer_balance') ? null : $request->cash_deposit_id;
                
                $payment = $invoice->recordPayment(
                    $request->amount,
                    $request->payment_date,
                    null,
                    $request->description,
                    $cashDepositId,
                    $request->payment_exchange_rate
                );
                
                $result = $payment;
            } else {
                // Bank Payment - Save in Receipt table
                $receipt = $invoice->recordPayment(
                    $request->amount,
                    $request->payment_date,
                    $request->bank_account_id,
                    $request->description,
                    null,
                    $request->payment_exchange_rate
                );
                
                $result = $receipt;
            }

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
     * Get customer cash deposits for payment
     */
    public function getCustomerCashDeposits($customerId)
    {
        $customerId = Hashids::decode($customerId)[0] ?? null;
        
        if (!$customerId) {
            return response()->json(['error' => 'Invalid customer ID'], 422);
        }

        $customer = Customer::findOrFail($customerId);
        
        // Get customer's complete account balance including deposits, receipts, and payments
        $accountBalance = $customer->complete_account_balance;
        
        $data = [
            [
                'id' => 'customer_balance',
                'balance_text' => "Account: {$customer->name} (Customer ID: {$customer->customerNo}) - Balance: " . number_format($accountBalance, 2) . " TSh"
            ]
        ];
        
        return response()->json(['data' => $data]);
    }

    /**
     * Apply late payment fees to a specific invoice
     */
    public function applyLatePaymentFees($encodedId)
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

        if (!$invoice->late_payment_fees_enabled) {
            return redirect()->route('sales.invoices.show', $invoice->encoded_id)
                ->with('error', 'Late payment fees are not enabled for this invoice');
        }

        if (!$invoice->isOverdue()) {
            return redirect()->route('sales.invoices.show', $invoice->encoded_id)
                ->with('error', 'This invoice is not overdue');
        }

        try {
            DB::beginTransaction();

            $applied = $invoice->applyLatePaymentFees();
            
            if ($applied) {
                $feeAmount = $invoice->calculateLatePaymentFees();
                DB::commit();
                
                return redirect()->route('sales.invoices.show', $invoice->encoded_id)
                    ->with('success', "Late payment fees of TZS " . number_format($feeAmount, 2) . " have been applied successfully!");
            } else {
                DB::rollBack();
                return redirect()->route('sales.invoices.show', $invoice->encoded_id)
                    ->with('error', 'Late payment fees have already been applied for this period or no fees are due');
            }

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->route('sales.invoices.show', $invoice->encoded_id)
                ->with('error', 'Failed to apply late payment fees: ' . $e->getMessage());
        }
    }

    /**
     * Show payment edit form
     */
    public function editPayment($paymentId)
    {
        $paymentId = Hashids::decode($paymentId)[0] ?? null;
        
        if (!$paymentId) {
            return redirect()->route('sales.invoices.index')
                ->with('error', 'Invalid payment ID');
        }

        $payment = Payment::with(['customer', 'bankAccount', 'cashDeposit.type'])->findOrFail($paymentId);
        
        // Check if this is an invoice payment
        if ($payment->reference_type !== 'sales_invoice') {
            return redirect()->route('sales.invoices.index')
                ->with('error', 'Invalid payment type');
        }

        $invoice = SalesInvoice::where('invoice_number', $payment->reference)->first();
        if (!$invoice) {
            return redirect()->route('sales.invoices.index')
                ->with('error', 'Invoice not found');
        }

        $bankAccounts = \App\Models\BankAccount::orderBy('name')->get();

        return view('sales.invoices.edit-payment', compact('payment', 'invoice', 'bankAccounts'));
    }

    /**
     * Update payment
     */
    public function updatePayment(Request $request, $paymentId)
    {
        $paymentId = Hashids::decode($paymentId)[0] ?? null;
        
        if (!$paymentId) {
            return redirect()->route('sales.invoices.index')
                ->with('error', 'Invalid payment ID');
        }

        $payment = Payment::findOrFail($paymentId);
        
        // Check if this is an invoice payment
        if ($payment->reference_type !== 'sales_invoice') {
            return redirect()->route('sales.invoices.index')
                ->with('error', 'Invalid payment type');
        }

        $invoice = SalesInvoice::where('invoice_number', $payment->reference)->first();
        if (!$invoice) {
            return redirect()->route('sales.invoices.index')
                ->with('error', 'Invoice not found');
        }

        $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'payment_date' => 'required|date',
            'payment_method' => 'required|in:bank,cash_deposit',
            'bank_account_id' => 'nullable|required_if:payment_method,bank|exists:bank_accounts,id',
            'cash_deposit_id' => 'nullable|in:customer_balance',
            'description' => 'nullable|string|max:500',
        ]);

        try {
            DB::beginTransaction();

            // Calculate the difference in amount
            $amountDifference = $request->amount - $payment->amount;

            // Handle cash_deposit_id for customer_balance case
            $cashDepositId = ($request->cash_deposit_id === 'customer_balance') ? null : $request->cash_deposit_id;

            // Update payment record
            $payment->update([
                'amount' => $request->amount,
                'date' => $request->payment_date,
                'bank_account_id' => $request->bank_account_id,
                'cash_deposit_id' => $cashDepositId,
                'description' => $request->description,
            ]);

            // Update invoice paid amount
            $invoice->increment('paid_amount', $amountDifference);
            $invoice->balance_due = $invoice->total_amount - $invoice->paid_amount;
            
            // Update status if fully paid
            if ($invoice->paid_amount >= $invoice->total_amount) {
                $invoice->status = 'paid';
            } else {
                $invoice->status = 'sent';
            }
            $invoice->save();

            // Update GL transactions (delete old ones and create new ones)
            $payment->glTransactions()->delete();
            
            if ($request->payment_method === 'cash_deposit') {
                $invoice->createCashDepositPaymentGlTransactions($payment, $request->amount, $request->payment_date, $request->description);
            } else {
                $invoice->createBankPaymentGlTransactionsForPayment($payment, $request->amount, $request->payment_date, $request->description);
            }

            DB::commit();

            return redirect()->route('sales.invoices.show', $invoice->encoded_id)
                ->with('success', 'Payment updated successfully!');

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Failed to update payment: ' . $e->getMessage())
                ->withInput();
        }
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

    /**
     * Delete individual payment (receipt)
     */
    public function deletePayment(Request $request, $encodedId)
    {
        // Temporarily commenting out permission check for testing
        // if (!auth()->user()->can('edit sales invoices')) {
        //     abort(403, 'Unauthorized action.');
        // }
        $invoiceId = Hashids::decode($encodedId)[0] ?? null;
        
        if (!$invoiceId) {
            return response()->json(['success' => false, 'message' => 'Invalid invoice ID']);
        }

        $invoice = SalesInvoice::findOrFail($invoiceId);

        $request->validate([
            'receipt_id' => 'required|exists:receipts,id',
        ]);

        try {
            DB::beginTransaction();

            $receipt = \App\Models\Receipt::findOrFail($request->receipt_id);
            
            // Verify the receipt belongs to this invoice
            if ($receipt->reference != $invoice->id || $receipt->reference_type != 'sales_invoice') {
                throw new \Exception('Receipt does not belong to this invoice');
            }

            // Reverse the payment first (this updates invoice amounts and status)
            $invoice->reversePayment($receipt->id, 'Payment deleted');

            // Delete the receipt
            $receipt->delete();

            DB::commit();

            return response()->json([
                'success' => true, 
                'message' => 'Payment deleted successfully'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false, 
                'message' => 'Failed to delete payment: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Delete invoice payment
     */
    public function deleteInvoicePayment(Request $request, $encodedId)
    {
        $paymentId = Hashids::decode($encodedId)[0] ?? null;
        
        if (!$paymentId) {
            return response()->json([
                'success' => false, 
                'message' => 'Invalid payment ID'
            ], 422);
        }

        try {
            DB::beginTransaction();

            $payment = Payment::findOrFail($paymentId);
            
            // Verify this is an invoice payment
            if ($payment->reference_type !== 'sales_invoice') {
                throw new \Exception('Invalid payment type');
            }

            // Get the invoice
            $invoice = SalesInvoice::where('invoice_number', $payment->reference)->first();
            if (!$invoice) {
                throw new \Exception('Invoice not found');
            }

            // Delete GL transactions for this payment
            $payment->glTransactions()->delete();

            // Update invoice paid amount
            $invoice->decrement('paid_amount', $payment->amount);
            $invoice->balance_due = $invoice->total_amount - $invoice->paid_amount;
            
            // Update status if needed
            if ($invoice->paid_amount <= 0) {
                $invoice->status = 'sent';
            } else {
                $invoice->status = 'sent'; // Partial payment
            }
            $invoice->save();

            // Delete the payment
            $payment->delete();

            DB::commit();

            return response()->json([
                'success' => true, 
                'message' => 'Payment deleted successfully'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false, 
                'message' => 'Failed to delete payment: ' . $e->getMessage()
            ], 422);
        }
    }

    /**
     * Send invoice email to customer
     */
    public function sendEmail(Request $request, $encodedId): JsonResponse
    {
        try {
            $invoiceId = Hashids::decode($encodedId);
            if (empty($invoiceId)) {
                return response()->json(['success' => false, 'message' => 'Invalid invoice ID'], 400);
            }

            $invoice = SalesInvoice::with(['customer', 'items'])->find($invoiceId[0]);
            if (!$invoice) {
                return response()->json(['success' => false, 'message' => 'Invoice not found'], 404);
            }

            // Validate request
            $validator = Validator::make($request->all(), [
                'subject' => 'nullable|string|max:255',
                'message' => 'nullable|string',
                'email' => 'nullable|email',
            ]);

            if ($validator->fails()) {
                return response()->json(['success' => false, 'message' => 'Validation failed', 'errors' => $validator->errors()], 422);
            }

            // Use provided email or customer email
            $email = $request->email ?? $invoice->customer->email;
            if (!$email) {
                return response()->json(['success' => false, 'message' => 'No email address available for customer'], 400);
            }

            // Send email
            Mail::to($email)->send(new SalesInvoiceMail(
                $invoice,
                $request->subject,
                $request->message
            ));

            // Update invoice status to sent if it was draft
            if ($invoice->status === 'draft') {
                $invoice->update(['status' => 'sent']);
            }

            return response()->json([
                'success' => true,
                'message' => 'Invoice email sent successfully to ' . $email
            ]);

        } catch (\Exception $e) {
            Log::error('Error sending invoice email: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to send email: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Show the form for editing a receipt
     */
    public function editReceipt($receiptId)
    {
        $receipt = \App\Models\Receipt::with(['user', 'bankAccount'])->findOrFail($receiptId);
        
        // Check if this is an invoice receipt
        if ($receipt->reference_type !== 'sales_invoice') {
            return redirect()->route('sales.invoices.index')
                ->with('error', 'Invalid receipt type');
        }

        $invoice = SalesInvoice::where('id', $receipt->reference)->first();
        if (!$invoice) {
            return redirect()->route('sales.invoices.index')
                ->with('error', 'Invoice not found');
        }

        $bankAccounts = \App\Models\BankAccount::orderBy('name')->get();

        return view('sales.invoices.edit-receipt', compact('receipt', 'invoice', 'bankAccounts'));
    }

    /**
     * Update receipt
     */
    public function updateReceipt(Request $request, $receiptId)
    {
        $receipt = \App\Models\Receipt::findOrFail($receiptId);
        
        // Check if this is an invoice receipt
        if ($receipt->reference_type !== 'sales_invoice') {
            return redirect()->route('sales.invoices.index')
                ->with('error', 'Invalid receipt type');
        }

        $invoice = SalesInvoice::where('id', $receipt->reference)->first();
        if (!$invoice) {
            return redirect()->route('sales.invoices.index')
                ->with('error', 'Invoice not found');
        }

        $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'payment_date' => 'required|date',
            'bank_account_id' => 'required|exists:bank_accounts,id',
            'description' => 'nullable|string|max:500',
        ]);

        try {
            DB::beginTransaction();

            // Calculate the difference in amount
            $amountDifference = $request->amount - $receipt->amount;

            // Update receipt record
            $receipt->update([
                'amount' => $request->amount,
                'date' => $request->payment_date,
                'bank_account_id' => $request->bank_account_id,
                'description' => $request->description,
            ]);

            // Update invoice paid amount
            $invoice->increment('paid_amount', $amountDifference);
            $invoice->balance_due = $invoice->total_amount - $invoice->paid_amount;
            
            // Update status if fully paid
            if ($invoice->paid_amount >= $invoice->total_amount) {
                $invoice->status = 'paid';
            } else {
                $invoice->status = 'sent';
            }
            $invoice->save();

            // Update GL transactions (delete old ones and create new ones)
            $receipt->glTransactions()->delete();
            $invoice->createBankPaymentGlTransactions($receipt, $request->amount, $request->payment_date, $request->description);

            DB::commit();

            return redirect()->route('sales.invoices.show', $invoice->encoded_id)
                ->with('success', 'Receipt updated successfully');

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Failed to update receipt: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Get sales order details for invoice creation
     */
    public function getSalesOrderDetails($orderId)
    {
        try {
            $order = SalesOrder::with(['customer', 'items.inventoryItem'])
                ->whereDoesntHave('invoice')
                ->where('status', '!=', 'converted_to_invoice')
                ->findOrFail($orderId);
            
            return response()->json([
                'success' => true,
                'order' => [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                    'customer' => [
                        'id' => $order->customer->id,
                        'name' => $order->customer->name,
                        'email' => $order->customer->email,
                        'phone' => $order->customer->phone,
                    ],
                    'payment_terms' => $order->payment_terms,
                    'payment_days' => $order->payment_days,
                    'notes' => $order->notes,
                    'terms_conditions' => $order->terms_conditions,
                    'items' => $order->items->map(function ($item) {
                        return [
                            'inventory_item_id' => $item->inventory_item_id,
                            'item_name' => $item->item_name,
                            'item_code' => $item->item_code,
                            'quantity' => $item->quantity,
                            'unit_price' => $item->unit_price,
                            'vat_type' => $item->vat_type,
                            'vat_rate' => $item->vat_rate,
                            'vat_amount' => $item->vat_amount,
                            'discount_type' => $item->discount_type,
                            'discount_rate' => $item->discount_rate,
                            'discount_amount' => $item->discount_amount,
                            'line_total' => $item->line_total,
                            'notes' => $item->notes,
                        ];
                    }),
                    'subtotal' => $order->subtotal,
                    'vat_amount' => $order->vat_amount,
                    'tax_amount' => $order->tax_amount,
                    'discount_amount' => $order->discount_amount,
                    'total_amount' => $order->total_amount,
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error fetching sales order details: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Export invoice as PDF
     */
    public function exportPdf($encodedId)
    {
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

        try {
            $pdf = \PDF::loadView('sales.invoices.pdf', compact('invoice'));
            return $pdf->stream("Invoice-{$invoice->invoice_number}.pdf");
        } catch (\Exception $e) {
            \Log::error('PDF generation error: ' . $e->getMessage());
            return redirect()->route('sales.invoices.show', $invoice->encoded_id)
                ->with('error', 'Failed to generate PDF: ' . $e->getMessage());
        }
    }
}
