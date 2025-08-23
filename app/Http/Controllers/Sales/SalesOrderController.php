<?php

namespace App\Http\Controllers\Sales;

use App\Http\Controllers\Controller;
use App\Models\Sales\SalesOrder;
use App\Models\Sales\SalesOrderItem;
use App\Models\Sales\SalesProforma;
use App\Models\Customer;
use App\Models\Inventory\Item as InventoryItem;
use App\Models\Inventory\Movement as InventoryMovement;
use App\Services\InventoryCostService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\Facades\DataTables;
use Vinkla\Hashids\Facades\Hashids;

class SalesOrderController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        
        if ($request->ajax()) {
            $orders = SalesOrder::with(['customer', 'createdBy'])
                ->whereHas('customer', function ($query) use ($user) {
                    $query->whereHas('branch', function ($q) use ($user) {
                        $q->where('company_id', $user->company_id);
                    });
                })
                ->when($user->branch_id, function ($query) use ($user) {
                    return $query->where('branch_id', $user->branch_id);
                });

            return DataTables::of($orders)
                ->addColumn('actions', function ($order) {
                    $actions = '<div class="d-flex gap-2">';
                    $actions .= '<a href="' . route('sales.orders.show', Hashids::encode($order->id)) . '" class="btn btn-sm btn-outline-primary" title="View"><i class="bx bx-show"></i></a>';
                    
                    if ($order->status === 'draft') {
                        $actions .= '<a href="' . route('sales.orders.edit', Hashids::encode($order->id)) . '" class="btn btn-sm btn-outline-warning" title="Edit"><i class="bx bx-edit"></i></a>';
                        $actions .= '<button type="button" class="btn btn-sm btn-outline-danger" onclick="deleteOrder(\'' . Hashids::encode($order->id) . '\', \'' . addslashes($order->order_number) . '\')" title="Move to Trash"><i class="bx bx-trash"></i></button>';
                    }
                    
                    if ($order->status === 'pending_approval') {
                        $actions .= '<button type="button" class="btn btn-sm btn-outline-success" onclick="approveOrder(\'' . Hashids::encode($order->id) . '\')" title="Approve"><i class="bx bx-check"></i></button>';
                    }
                    
                    $actions .= '</div>';
                    return $actions;
                })
                ->addColumn('status_badge', function ($order) {
                    return $order->status_badge;
                })
                ->addColumn('formatted_date', function ($order) {
                    return $order->order_date->format('M d, Y');
                })
                ->addColumn('formatted_delivery_date', function ($order) {
                    return $order->expected_delivery_date->format('M d, Y');
                })
                ->addColumn('formatted_total', function ($order) {
                    return 'TZS ' . number_format($order->total_amount, 2);
                })
                ->addColumn('customer_name', function ($order) {
                    return $order->customer->name ?? 'N/A';
                })
                ->addColumn('credit_status', function ($order) {
                    if ($order->credit_check_passed) {
                        return '<span class="badge bg-success">Passed</span>';
                    } else {
                        return '<span class="badge bg-danger">Failed</span>';
                    }
                })
                ->addColumn('inventory_status', function ($order) {
                    if ($order->inventory_check_passed) {
                        return '<span class="badge bg-success">Available</span>';
                    } else {
                        return '<span class="badge bg-danger">Unavailable</span>';
                    }
                })
                ->rawColumns(['actions', 'status_badge', 'credit_status', 'inventory_status'])
                ->make(true);
        }

        // Get stats for the dashboard
        $orders = SalesOrder::with(['customer', 'createdBy'])
            ->whereHas('customer', function ($query) use ($user) {
                $query->whereHas('branch', function ($q) use ($user) {
                    $q->where('company_id', $user->company_id);
                });
            })
            ->when($user->branch_id, function ($query) use ($user) {
                return $query->where('branch_id', $user->branch_id);
            });

        $stats = [
            'total' => $orders->count(),
            'draft' => $orders->where('status', 'draft')->count(),
            'pending_approval' => $orders->where('status', 'pending_approval')->count(),
            'approved' => $orders->where('status', 'approved')->count(),
            'in_production' => $orders->where('status', 'in_production')->count(),
            'ready_for_delivery' => $orders->where('status', 'ready_for_delivery')->count(),
            'delivered' => $orders->where('status', 'delivered')->count(),
        ];

        return view('sales.orders.index', compact('stats'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        $user = Auth::user();
        
        // Check if creating from proforma
        $proformaId = $request->get('proforma_id');
        $proforma = null;
        
        if ($proformaId) {
            $decodedProformaId = Hashids::decode($proformaId)[0] ?? null;
            if (!$decodedProformaId) {
                abort(404);
            }
            
            $proforma = SalesProforma::with(['customer', 'items.inventoryItem'])
                ->whereHas('customer', function ($query) use ($user) {
                    $query->whereHas('branch', function ($q) use ($user) {
                        $q->where('company_id', $user->company_id);
                    });
                })
                ->when($user->branch_id, function ($query) use ($user) {
                    return $query->where('branch_id', $user->branch_id);
                })
                ->where('status', 'accepted')
                ->findOrFail($decodedProformaId);
        }

        $customers = Customer::whereHas('branch', function ($query) use ($user) {
            $query->where('company_id', $user->company_id);
        })
        ->when($user->branch_id, function ($query) use ($user) {
            return $query->where('branch_id', $user->branch_id);
        })
        ->orderBy('name')
        ->get();

        $inventoryItems = InventoryItem::whereHas('branch', function ($query) use ($user) {
            $query->where('company_id', $user->company_id);
        })
        ->when($user->branch_id, function ($query) use ($user) {
            return $query->where('branch_id', $user->branch_id);
        })
        ->where('is_active', true)
        ->orderBy('name')
        ->get();

        return view('sales.orders.create', compact('customers', 'inventoryItems', 'proforma'))->with('items', $inventoryItems);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'customer_id' => 'required|exists:customers,id',
            'order_date' => 'required|date',
            'expected_delivery_date' => 'required|date|after:order_date',
            'payment_terms' => 'required|in:immediate,net_15,net_30,net_45,net_60,custom',
            'payment_days' => 'nullable|integer|min:0',
            'items' => 'required|array|min:1',
            'items.*.inventory_item_id' => 'required|exists:inventory_items,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.vat_rate' => 'nullable|numeric|min:0|max:100',
            'items.*.discount_rate' => 'nullable|numeric|min:0',
            'subtotal' => 'required|numeric|min:0',
            'vat_amount' => 'required|numeric|min:0',
            'discount_amount' => 'required|numeric|min:0',
            'total_amount' => 'required|numeric|min:0',
            'notes' => 'nullable|string|max:1000',
            'terms_conditions' => 'nullable|string|max:2000',
            'proforma_id' => 'nullable|exists:sales_proformas,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            DB::beginTransaction();

            $user = Auth::user();
            
            $order = SalesOrder::create([
                'proforma_id' => $request->proforma_id,
                'customer_id' => $request->customer_id,
                'order_date' => $request->order_date,
                'expected_delivery_date' => $request->expected_delivery_date,
                'status' => 'draft',
                'payment_terms' => $request->payment_terms,
                'payment_days' => $request->payment_days ?? 0,
                'subtotal' => $request->subtotal,
                'vat_type' => $request->vat_type ?? 'no_vat',
                'vat_rate' => $request->vat_rate ?? 0,
                'vat_amount' => $request->vat_amount,
                'tax_amount' => $request->vat_amount, // Same as VAT for now
                'discount_type' => $request->discount_type ?? 'percentage',
                'discount_rate' => $request->discount_rate ?? 0,
                'discount_amount' => $request->discount_amount,
                'total_amount' => $request->total_amount,
                'notes' => $request->notes,
                'terms_conditions' => $request->terms_conditions,
                'branch_id' => $user->branch_id,
                'company_id' => $user->company_id,
                'created_by' => $user->id,
            ]);

            // Create order items
            foreach ($request->items as $itemData) {
                $inventoryItem = InventoryItem::find($itemData['inventory_item_id']);
                
                SalesOrderItem::create([
                    'sales_order_id' => $order->id,
                    'inventory_item_id' => $itemData['inventory_item_id'],
                    'item_name' => $inventoryItem->name,
                    'item_code' => $inventoryItem->code,
                    'quantity' => $itemData['quantity'],
                    'unit_price' => $itemData['unit_price'],
                    'unit_of_measure' => $inventoryItem->unit_of_measure,
                    'vat_type' => $itemData['vat_type'] ?? 'no_vat',
                    'vat_rate' => $itemData['vat_rate'] ?? 0,
                    'vat_amount' => $itemData['vat_amount'] ?? 0,
                    'discount_type' => $itemData['discount_type'] ?? 'percentage',
                    'discount_rate' => $itemData['discount_rate'] ?? 0,
                    'discount_amount' => $itemData['discount_amount'] ?? 0,
                    'line_total' => $itemData['line_total'],
                ]);
            }

            // Perform credit and inventory checks
            $order->performCreditCheck();
            $order->performInventoryCheck();
            $order->save();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Sales order created successfully',
                'order_id' => $order->id,
                'redirect_url' => route('sales.orders.show', Hashids::encode($order->id))
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error creating sales order: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $user = Auth::user();
        
        $decodedId = Hashids::decode($id)[0] ?? null;
        if (!$decodedId) {
            abort(404);
        }
        
        $order = SalesOrder::with(['customer', 'items.inventoryItem', 'createdBy', 'approvedBy', 'proforma'])
            ->whereHas('customer', function ($query) use ($user) {
                $query->whereHas('branch', function ($q) use ($user) {
                    $q->where('company_id', $user->company_id);
                });
            })
            ->when($user->branch_id, function ($query) use ($user) {
                return $query->where('branch_id', $user->branch_id);
            })
            ->findOrFail($decodedId);

        return view('sales.orders.show', compact('order'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $user = Auth::user();
        
        $decodedId = Hashids::decode($id)[0] ?? null;
        if (!$decodedId) {
            abort(404);
        }
        
        $order = SalesOrder::with(['customer', 'items.inventoryItem', 'createdBy'])
            ->whereHas('customer', function ($query) use ($user) {
                $query->whereHas('branch', function ($q) use ($user) {
                    $q->where('company_id', $user->company_id);
                });
            })
            ->when($user->branch_id, function ($query) use ($user) {
                return $query->where('branch_id', $user->branch_id);
            })
            ->findOrFail($decodedId);

        // Only allow editing if status is draft
        if ($order->status !== 'draft') {
            return redirect()->route('sales.orders.show', Hashids::encode($order->id))
                ->with('error', 'Only draft orders can be edited.');
        }

        $customers = Customer::whereHas('branch', function ($query) use ($user) {
            $query->where('company_id', $user->company_id);
        })
        ->when($user->branch_id, function ($query) use ($user) {
            return $query->where('branch_id', $user->branch_id);
        })
        ->orderBy('name')
        ->get();

        $inventoryItems = InventoryItem::whereHas('branch', function ($query) use ($user) {
            $query->where('company_id', $user->company_id);
        })
        ->when($user->branch_id, function ($query) use ($user) {
            return $query->where('branch_id', $user->branch_id);
        })
        ->where('is_active', true)
        ->orderBy('name')
        ->get();

        return view('sales.orders.edit', compact('order', 'customers', 'inventoryItems'))->with('items', $inventoryItems);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $user = Auth::user();
        
        $decodedId = Hashids::decode($id)[0] ?? null;
        if (!$decodedId) {
            abort(404);
        }
        
        $order = SalesOrder::whereHas('customer', function ($query) use ($user) {
            $query->whereHas('branch', function ($q) use ($user) {
                $q->where('company_id', $user->company_id);
            });
        })
        ->when($user->branch_id, function ($query) use ($user) {
            return $query->where('branch_id', $user->branch_id);
        })
        ->findOrFail($decodedId);

        // Only allow updating if status is draft
        if ($order->status !== 'draft') {
            return response()->json([
                'success' => false,
                'message' => 'Only draft orders can be updated.'
            ], 422);
        }

        $validator = Validator::make($request->all(), [
            'customer_id' => 'required|exists:customers,id',
            'order_date' => 'required|date',
            'expected_delivery_date' => 'required|date|after:order_date',
            'payment_terms' => 'required|in:immediate,net_15,net_30,net_45,net_60,custom',
            'payment_days' => 'nullable|integer|min:0',
            'items' => 'required|array|min:1',
            'items.*.inventory_item_id' => 'required|exists:inventory_items,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.vat_rate' => 'nullable|numeric|min:0|max:100',
            'items.*.discount_rate' => 'nullable|numeric|min:0',
            'subtotal' => 'required|numeric|min:0',
            'vat_amount' => 'required|numeric|min:0',
            'discount_amount' => 'required|numeric|min:0',
            'total_amount' => 'required|numeric|min:0',
            'notes' => 'nullable|string|max:1000',
            'terms_conditions' => 'nullable|string|max:2000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            DB::beginTransaction();

            // Update order
            $order->update([
                'customer_id' => $request->customer_id,
                'order_date' => $request->order_date,
                'expected_delivery_date' => $request->expected_delivery_date,
                'payment_terms' => $request->payment_terms,
                'payment_days' => $request->payment_days ?? 0,
                'subtotal' => $request->subtotal,
                'vat_type' => $request->vat_type ?? 'no_vat',
                'vat_rate' => $request->vat_rate ?? 0,
                'vat_amount' => $request->vat_amount,
                'tax_amount' => $request->vat_amount,
                'discount_type' => $request->discount_type ?? 'percentage',
                'discount_rate' => $request->discount_rate ?? 0,
                'discount_amount' => $request->discount_amount,
                'total_amount' => $request->total_amount,
                'notes' => $request->notes,
                'terms_conditions' => $request->terms_conditions,
                'updated_by' => $user->id,
            ]);

            // Delete existing items
            $order->items()->delete();

            // Create new order items
            foreach ($request->items as $itemData) {
                $inventoryItem = InventoryItem::find($itemData['inventory_item_id']);
                
                SalesOrderItem::create([
                    'sales_order_id' => $order->id,
                    'inventory_item_id' => $itemData['inventory_item_id'],
                    'item_name' => $inventoryItem->name,
                    'item_code' => $inventoryItem->code,
                    'quantity' => $itemData['quantity'],
                    'unit_price' => $itemData['unit_price'],
                    'unit_of_measure' => $inventoryItem->unit_of_measure,
                    'vat_type' => $itemData['vat_type'] ?? 'no_vat',
                    'vat_rate' => $itemData['vat_rate'] ?? 0,
                    'vat_amount' => $itemData['vat_amount'] ?? 0,
                    'discount_type' => $itemData['discount_type'] ?? 'percentage',
                    'discount_rate' => $itemData['discount_rate'] ?? 0,
                    'discount_amount' => $itemData['discount_amount'] ?? 0,
                    'line_total' => $itemData['line_total'],
                ]);
            }

            // Re-perform credit and inventory checks
            $order->performCreditCheck();
            $order->performInventoryCheck();
            $order->save();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Sales order updated successfully',
                'redirect_url' => route('sales.orders.show', Hashids::encode($order->id))
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error updating sales order: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $user = Auth::user();
        
        $decodedId = Hashids::decode($id)[0] ?? null;
        if (!$decodedId) {
            abort(404);
        }
        
        $order = SalesOrder::whereHas('customer', function ($query) use ($user) {
            $query->whereHas('branch', function ($q) use ($user) {
                $q->where('company_id', $user->company_id);
            });
        })
        ->when($user->branch_id, function ($query) use ($user) {
            return $query->where('branch_id', $user->branch_id);
        })
        ->findOrFail($decodedId);

        // Only allow deletion if status is draft
        if ($order->status !== 'draft') {
            return response()->json([
                'success' => false,
                'message' => 'Only draft orders can be deleted.'
            ], 422);
        }

        try {
            DB::beginTransaction();
            
            // Soft delete order items first
            $order->items()->delete();
            
            // Soft delete order
            $order->delete();
            
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Sales order moved to trash successfully'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error deleting sales order: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get item details for AJAX request
     */
    public function getItemDetails($id)
    {
        $user = Auth::user();
        
        $item = InventoryItem::whereHas('branch', function ($query) use ($user) {
            $query->where('company_id', $user->company_id);
        })
        ->when($user->branch_id, function ($query) use ($user) {
            return $query->where('branch_id', $user->branch_id);
        })
        ->findOrFail($id);

        return response()->json([
            'success' => true,
            'item' => [
                'id' => $item->id,
                'name' => $item->name,
                'code' => $item->code,
                'unit_price' => $item->unit_price,
                'unit_of_measure' => $item->unit_of_measure,
                'current_stock' => $item->current_stock,
                'reserved_stock' => $item->reserved_stock ?? 0,
                'available_stock' => ($item->current_stock ?? 0) - ($item->reserved_stock ?? 0),
                'description' => $item->description,
            ]
        ]);
    }

    /**
     * Convert order to invoice
     */
    public function convertToInvoice($id)
    {
        $user = Auth::user();
        
        $decodedId = Hashids::decode($id)[0] ?? null;
        if (!$decodedId) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid order ID'
            ], 404);
        }
        
        $order = SalesOrder::with(['customer', 'items.inventoryItem'])
            ->whereHas('customer', function ($query) use ($user) {
                $query->whereHas('branch', function ($q) use ($user) {
                    $q->where('company_id', $user->company_id);
                });
            })
            ->when($user->branch_id, function ($query) use ($user) {
                return $query->where('branch_id', $user->branch_id);
            })
            ->findOrFail($decodedId);

        if ($order->status !== 'approved') {
            return response()->json([
                'success' => false,
                'message' => 'Only approved orders can be converted to invoice'
            ], 422);
        }

        try {
            DB::beginTransaction();

            // Create invoice
            $invoice = \App\Models\Sales\SalesInvoice::create([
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
                
                $invoiceItem = \App\Models\Sales\SalesInvoiceItem::create([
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
            ], 500);
        }
    }

    /**
     * Convert order to delivery
     */
    public function convertToDelivery($id)
    {
        $user = Auth::user();
        
        $decodedId = Hashids::decode($id)[0] ?? null;
        if (!$decodedId) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid order ID'
            ], 404);
        }
        
        $order = SalesOrder::with(['customer', 'items.inventoryItem'])
            ->whereHas('customer', function ($query) use ($user) {
                $query->whereHas('branch', function ($q) use ($user) {
                    $q->where('company_id', $user->company_id);
                });
            })
            ->when($user->branch_id, function ($query) use ($user) {
                return $query->where('branch_id', $user->branch_id);
            })
            ->findOrFail($decodedId);

        if ($order->status !== 'approved') {
            return response()->json([
                'success' => false,
                'message' => 'Only approved orders can be converted to delivery'
            ], 422);
        }

        try {
            DB::beginTransaction();
            
            // TODO: Implement actual delivery creation logic
            // For now, just return success with a placeholder URL
            
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Order converted to delivery successfully',
                'delivery_url' => route('sales.deliveries.show', Hashids::encode(1)) // Placeholder
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error converting order to delivery: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Convert order to cash sale
     */
    public function convertToCash($id)
    {
        $user = Auth::user();
        
        $decodedId = Hashids::decode($id)[0] ?? null;
        if (!$decodedId) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid order ID'
            ], 404);
        }
        
        $order = SalesOrder::with(['customer', 'items.inventoryItem'])
            ->whereHas('customer', function ($query) use ($user) {
                $query->whereHas('branch', function ($q) use ($user) {
                    $q->where('company_id', $user->company_id);
                });
            })
            ->when($user->branch_id, function ($query) use ($user) {
                return $query->where('branch_id', $user->branch_id);
            })
            ->findOrFail($decodedId);

        if ($order->status !== 'approved') {
            return response()->json([
                'success' => false,
                'message' => 'Only approved orders can be converted to cash sale'
            ], 422);
        }

        try {
            DB::beginTransaction();
            
            // TODO: Implement actual cash sale creation logic
            // For now, just return success with a placeholder URL
            
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Order converted to cash sale successfully',
                'cash_sale_url' => route('sales.cash-sales.show', Hashids::encode(1)) // Placeholder
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error converting order to cash sale: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update order status
     */
    public function updateStatus(Request $request, $id)
    {
        $user = Auth::user();
        
        $decodedId = Hashids::decode($id)[0] ?? null;
        if (!$decodedId) {
            abort(404);
        }
        
        $order = SalesOrder::with(['customer', 'items.inventoryItem', 'createdBy', 'approvedBy', 'proforma'])
            ->whereHas('customer', function ($query) use ($user) {
            $query->whereHas('branch', function ($q) use ($user) {
                $q->where('company_id', $user->company_id);
            });
        })
        ->when($user->branch_id, function ($query) use ($user) {
            return $query->where('branch_id', $user->branch_id);
        })
        ->findOrFail($decodedId);

        $validator = Validator::make($request->all(), [
            'status' => 'required|in:draft,pending_approval,approved,in_production,ready_for_delivery,delivered,cancelled,on_hold'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid status'
            ], 422);
        }

        try {
            DB::beginTransaction();

            $oldStatus = $order->status;
            $newStatus = $request->status;

            // Handle status-specific logic
            if ($newStatus === 'pending_approval') {
                // Perform credit and inventory checks before allowing approval request
                $order->performCreditCheck();
                $order->performInventoryCheck();
                
                if (!$order->credit_check_passed || !$order->inventory_check_passed) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Cannot submit for approval: Credit or inventory check failed'
                    ], 422);
                }
            }

            if ($newStatus === 'approved' && $oldStatus === 'pending_approval') {
                // Approve the order
                if (!$order->approve($user->id)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Cannot approve order: Credit or inventory check failed'
                    ], 422);
                }
                
                // Reserve inventory
                $order->reserveInventory();
            }

            if ($newStatus === 'cancelled' && $oldStatus === 'approved') {
                // Release reserved inventory
                $order->releaseInventory();
            }

            if ($oldStatus !== 'approved' && $newStatus === 'approved') {
                $order->update([
                    'approved_by' => $user->id,
                    'approved_at' => now(),
                ]);
            }

            $order->update(['status' => $newStatus]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Order status updated successfully'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error updating order status: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Convert proforma to order
     */
    public function convertFromProforma($proformaId)
    {
        $user = Auth::user();
        
        $decodedProformaId = Hashids::decode($proformaId)[0] ?? null;
        if (!$decodedProformaId) {
            abort(404);
        }
        
        $proforma = SalesProforma::with(['customer', 'items.inventoryItem'])
            ->whereHas('customer', function ($query) use ($user) {
                $query->whereHas('branch', function ($q) use ($user) {
                    $q->where('company_id', $user->company_id);
                });
            })
            ->when($user->branch_id, function ($query) use ($user) {
                return $query->where('branch_id', $user->branch_id);
            })
            ->where('status', 'accepted')
                            ->findOrFail($decodedProformaId);

        return response()->json([
            'success' => true,
            'proforma' => [
                'id' => $proforma->id,
                'proforma_number' => $proforma->proforma_number,
                'customer_id' => $proforma->customer_id,
                'customer_name' => $proforma->customer->name,
                'proforma_date' => $proforma->proforma_date->format('Y-m-d'),
                'valid_until' => $proforma->valid_until->format('Y-m-d'),
                'subtotal' => $proforma->subtotal,
                'vat_amount' => $proforma->vat_amount,
                'discount_amount' => $proforma->discount_amount,
                'total_amount' => $proforma->total_amount,
                'notes' => $proforma->notes,
                'terms_conditions' => $proforma->terms_conditions,
                'items' => $proforma->items->map(function ($item) {
                    return [
                        'inventory_item_id' => $item->inventory_item_id,
                        'item_name' => $item->item_name,
                        'item_code' => $item->item_code,
                        'quantity' => $item->quantity,
                        'unit_price' => $item->unit_price,
                        'unit_of_measure' => $item->inventoryItem->unit_of_measure,
                        'vat_type' => $item->vat_type,
                        'vat_rate' => $item->vat_rate,
                        'vat_amount' => $item->vat_amount,
                        'discount_type' => $item->discount_type,
                        'discount_rate' => $item->discount_rate,
                        'discount_amount' => $item->discount_amount,
                        'line_total' => $item->line_total,
                    ];
                })
            ]
        ]);
    }
}
