<?php

namespace App\Http\Controllers\Sales;

use App\Http\Controllers\Controller;
use App\Models\Sales\Delivery;
use App\Models\Sales\DeliveryItem;
use App\Models\Sales\SalesOrder;
use App\Models\Customer;
use App\Models\Inventory\Item as InventoryItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\Facades\DataTables;
use Vinkla\Hashids\Facades\Hashids;

class DeliveryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        if ($request->ajax()) {
            $deliveries = Delivery::with(['customer', 'salesOrder', 'createdBy'])
                ->whereHas('customer', function ($query) use ($user) {
                    $query->whereHas('branch', function ($q) use ($user) {
                        $q->where('company_id', $user->company_id);
                    });
                })
                ->when($user->branch_id, function ($query) use ($user) {
                    return $query->where('branch_id', $user->branch_id);
                });

            return DataTables::of($deliveries)
                ->addColumn('actions', function ($delivery) {
                    $actions = '<div class="d-flex gap-2">';
                    $actions .= '<a href="' . route('sales.deliveries.show', Hashids::encode($delivery->id)) . '" class="btn btn-sm btn-outline-primary" title="View"><i class="bx bx-show"></i></a>';
                    
                    if ($delivery->status === 'draft') {
                        $actions .= '<a href="' . route('sales.deliveries.edit', Hashids::encode($delivery->id)) . '" class="btn btn-sm btn-outline-warning" title="Edit"><i class="bx bx-edit"></i></a>';
                        $actions .= '<button type="button" class="btn btn-sm btn-outline-danger" onclick="deleteDelivery(' . Hashids::encode($delivery->id) . ', \'' . $delivery->delivery_number . '\')" title="Delete"><i class="bx bx-trash"></i></button>';
                    }
                    
                    if ($delivery->status === 'draft') {
                        $actions .= '<button type="button" class="btn btn-sm btn-outline-info" onclick="startPicking(' . Hashids::encode($delivery->id) . ')" title="Start Picking"><i class="bx bx-package"></i></button>';
                    }
                    
                    if ($delivery->status === 'picking') {
                        $actions .= '<button type="button" class="btn btn-sm btn-outline-warning" onclick="completePicking(' . Hashids::encode($delivery->id) . ')" title="Complete Picking"><i class="bx bx-check"></i></button>';
                    }
                    
                    if ($delivery->status === 'packed') {
                        $actions .= '<button type="button" class="btn btn-sm btn-outline-primary" onclick="startDelivery(' . Hashids::encode($delivery->id) . ')" title="Start Delivery"><i class="bx bx-truck"></i></button>';
                    }
                    
                    if ($delivery->status === 'in_transit') {
                        $actions .= '<button type="button" class="btn btn-sm btn-outline-success" onclick="completeDelivery(' . Hashids::encode($delivery->id) . ')" title="Complete Delivery"><i class="bx bx-check-circle"></i></button>';
                    }
                    
                    $actions .= '</div>';
                    return $actions;
                })
                ->addColumn('status_badge', function ($delivery) {
                    return $delivery->status_badge;
                })
                ->addColumn('formatted_date', function ($delivery) {
                    return $delivery->delivery_date->format('M d, Y');
                })
                ->addColumn('customer_name', function ($delivery) {
                    return $delivery->customer->name ?? 'N/A';
                })
                ->addColumn('order_number', function ($delivery) {
                    return $delivery->salesOrder ? $delivery->salesOrder->order_number : 'N/A';
                })
                ->addColumn('delivery_type_text', function ($delivery) {
                    return $delivery->delivery_type_text;
                })
                ->addColumn('progress', function ($delivery) {
                    return '<div class="progress" style="height: 20px;">
                                <div class="progress-bar" role="progressbar" style="width: ' . $delivery->progress_percentage . '%" 
                                     aria-valuenow="' . $delivery->progress_percentage . '" aria-valuemin="0" aria-valuemax="100">
                                    ' . $delivery->progress_percentage . '%
                                </div>
                            </div>';
                })
                ->rawColumns(['actions', 'status_badge', 'progress'])
                ->make(true);
        }

        // Get stats for the dashboard
        $deliveries = Delivery::with(['customer', 'createdBy'])
            ->whereHas('customer', function ($query) use ($user) {
                $query->whereHas('branch', function ($q) use ($user) {
                    $q->where('company_id', $user->company_id);
                });
            })
            ->when($user->branch_id, function ($query) use ($user) {
                return $query->where('branch_id', $user->branch_id);
            });

        $stats = [
            'total' => $deliveries->count(),
            'draft' => $deliveries->where('status', 'draft')->count(),
            'picking' => $deliveries->where('status', 'picking')->count(),
            'packed' => $deliveries->where('status', 'packed')->count(),
            'in_transit' => $deliveries->where('status', 'in_transit')->count(),
            'delivered' => $deliveries->where('status', 'delivered')->count(),
            'cancelled' => $deliveries->where('status', 'cancelled')->count(),
        ];

        return view('sales.deliveries.index', compact('stats'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        $user = Auth::user();
        
        // Check if creating from sales order
        $orderId = $request->get('order_id');
        $order = null;
        
        if ($orderId) {
            $decodedOrderId = Hashids::decode($orderId)[0] ?? null;
            if (!$decodedOrderId) {
                abort(404);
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
                ->where('status', 'approved')
                ->findOrFail($decodedOrderId);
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

        return view('sales.deliveries.create', compact('order', 'customers', 'inventoryItems'))->with('items', $inventoryItems);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $user = Auth::user();

        $validator = Validator::make($request->all(), [
            'customer_id' => 'required|exists:customers,id',
            'sales_order_id' => 'nullable|exists:sales_orders,id',
            'delivery_date' => 'required|date',
            'delivery_time' => 'nullable|date_format:H:i',
            'delivery_type' => 'required|in:pickup,delivery,shipping',
            'delivery_address' => 'nullable|string|max:500',
            'contact_person' => 'nullable|string|max:100',
            'contact_phone' => 'nullable|string|max:20',
            'vehicle_number' => 'nullable|string|max:20',
            'driver_name' => 'nullable|string|max:100',
            'driver_phone' => 'nullable|string|max:20',
            'delivery_instructions' => 'nullable|string|max:1000',
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.inventory_item_id' => 'required|exists:inventory_items,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_weight' => 'nullable|numeric|min:0',
            'items.*.location' => 'nullable|string|max:100',
            'items.*.batch_number' => 'nullable|string|max:50',
            'items.*.expiry_date' => 'nullable|date',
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

            // Create delivery
            $delivery = Delivery::create([
                'customer_id' => $request->customer_id,
                'sales_order_id' => $request->sales_order_id,
                'delivery_date' => $request->delivery_date,
                'delivery_time' => $request->delivery_time,
                'delivery_type' => $request->delivery_type,
                'delivery_address' => $request->delivery_address,
                'contact_person' => $request->contact_person,
                'contact_phone' => $request->contact_phone,
                'vehicle_number' => $request->vehicle_number,
                'driver_name' => $request->driver_name,
                'driver_phone' => $request->driver_phone,
                'delivery_instructions' => $request->delivery_instructions,
                'notes' => $request->notes,
                'branch_id' => $user->branch_id,
                'company_id' => $user->company_id,
                'created_by' => $user->id,
            ]);

            // Create delivery items
            $totalQuantity = 0;
            $totalWeight = 0;

            foreach ($request->items as $itemData) {
                $inventoryItem = InventoryItem::find($itemData['inventory_item_id']);
                
                $deliveryItem = DeliveryItem::create([
                    'delivery_id' => $delivery->id,
                    'inventory_item_id' => $itemData['inventory_item_id'],
                    'sales_order_item_id' => $itemData['sales_order_item_id'] ?? null,
                    'item_name' => $inventoryItem->name,
                    'item_code' => $inventoryItem->code,
                    'quantity' => $itemData['quantity'],
                    'unit_of_measure' => $inventoryItem->unit_of_measure,
                    'unit_weight' => $itemData['unit_weight'] ?? 0,
                    'location' => $itemData['location'] ?? null,
                    'batch_number' => $itemData['batch_number'] ?? null,
                    'expiry_date' => $itemData['expiry_date'] ?? null,
                ]);

                $totalQuantity += $itemData['quantity'];
                $totalWeight += ($itemData['quantity'] * ($itemData['unit_weight'] ?? 0));
            }

            // Update delivery totals
            $delivery->update([
                'total_quantity' => $totalQuantity,
                'total_weight' => $totalWeight,
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Delivery created successfully',
                'redirect_url' => route('sales.deliveries.show', Hashids::encode($delivery->id))
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error creating delivery: ' . $e->getMessage()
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
        
        $delivery = Delivery::with(['customer', 'items.inventoryItem', 'createdBy', 'pickedBy', 'packedBy', 'deliveredBy', 'receivedBy', 'salesOrder'])
            ->whereHas('customer', function ($query) use ($user) {
                $query->whereHas('branch', function ($q) use ($user) {
                    $q->where('company_id', $user->company_id);
                });
            })
            ->when($user->branch_id, function ($query) use ($user) {
                return $query->where('branch_id', $user->branch_id);
            })
            ->findOrFail($decodedId);

        return view('sales.deliveries.show', compact('delivery'));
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
        
        $delivery = Delivery::with(['customer', 'items.inventoryItem', 'createdBy'])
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
        if ($delivery->status !== 'draft') {
            return redirect()->route('sales.deliveries.show', Hashids::encode($delivery->id))
                ->with('error', 'Only draft deliveries can be edited.');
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

        return view('sales.deliveries.edit', compact('delivery', 'customers', 'inventoryItems'))->with('items', $inventoryItems);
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
        
        $delivery = Delivery::whereHas('customer', function ($query) use ($user) {
            $query->whereHas('branch', function ($q) use ($user) {
                $q->where('company_id', $user->company_id);
            });
        })
        ->when($user->branch_id, function ($query) use ($user) {
            return $query->where('branch_id', $user->branch_id);
        })
        ->findOrFail($decodedId);

        // Only allow updating if status is draft
        if ($delivery->status !== 'draft') {
            return response()->json([
                'success' => false,
                'message' => 'Only draft deliveries can be updated.'
            ], 422);
        }

        $validator = Validator::make($request->all(), [
            'customer_id' => 'required|exists:customers,id',
            'delivery_date' => 'required|date',
            'delivery_time' => 'nullable|date_format:H:i',
            'delivery_type' => 'required|in:pickup,delivery,shipping',
            'delivery_address' => 'nullable|string|max:500',
            'contact_person' => 'nullable|string|max:100',
            'contact_phone' => 'nullable|string|max:20',
            'vehicle_number' => 'nullable|string|max:20',
            'driver_name' => 'nullable|string|max:100',
            'driver_phone' => 'nullable|string|max:20',
            'delivery_instructions' => 'nullable|string|max:1000',
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.inventory_item_id' => 'required|exists:inventory_items,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_weight' => 'nullable|numeric|min:0',
            'items.*.location' => 'nullable|string|max:100',
            'items.*.batch_number' => 'nullable|string|max:50',
            'items.*.expiry_date' => 'nullable|date',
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

            // Update delivery
            $delivery->update([
                'customer_id' => $request->customer_id,
                'delivery_date' => $request->delivery_date,
                'delivery_time' => $request->delivery_time,
                'delivery_type' => $request->delivery_type,
                'delivery_address' => $request->delivery_address,
                'contact_person' => $request->contact_person,
                'contact_phone' => $request->contact_phone,
                'vehicle_number' => $request->vehicle_number,
                'driver_name' => $request->driver_name,
                'driver_phone' => $request->driver_phone,
                'delivery_instructions' => $request->delivery_instructions,
                'notes' => $request->notes,
                'updated_by' => $user->id,
            ]);

            // Delete existing items
            $delivery->items()->delete();

            // Create new delivery items
            $totalQuantity = 0;
            $totalWeight = 0;

            foreach ($request->items as $itemData) {
                $inventoryItem = InventoryItem::find($itemData['inventory_item_id']);
                
                $deliveryItem = DeliveryItem::create([
                    'delivery_id' => $delivery->id,
                    'inventory_item_id' => $itemData['inventory_item_id'],
                    'sales_order_item_id' => $itemData['sales_order_item_id'] ?? null,
                    'item_name' => $inventoryItem->name,
                    'item_code' => $inventoryItem->code,
                    'quantity' => $itemData['quantity'],
                    'unit_of_measure' => $inventoryItem->unit_of_measure,
                    'unit_weight' => $itemData['unit_weight'] ?? 0,
                    'location' => $itemData['location'] ?? null,
                    'batch_number' => $itemData['batch_number'] ?? null,
                    'expiry_date' => $itemData['expiry_date'] ?? null,
                ]);

                $totalQuantity += $itemData['quantity'];
                $totalWeight += ($itemData['quantity'] * ($itemData['unit_weight'] ?? 0));
            }

            // Update delivery totals
            $delivery->update([
                'total_quantity' => $totalQuantity,
                'total_weight' => $totalWeight,
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Delivery updated successfully',
                'redirect_url' => route('sales.deliveries.show', Hashids::encode($delivery->id))
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error updating delivery: ' . $e->getMessage()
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
        
        $delivery = Delivery::whereHas('customer', function ($query) use ($user) {
            $query->whereHas('branch', function ($q) use ($user) {
                $q->where('company_id', $user->company_id);
            });
        })
        ->when($user->branch_id, function ($query) use ($user) {
            return $query->where('branch_id', $user->branch_id);
        })
        ->findOrFail($decodedId);

        // Only allow deletion if status is draft
        if ($delivery->status !== 'draft') {
            return response()->json([
                'success' => false,
                'message' => 'Only draft deliveries can be deleted.'
            ], 422);
        }

        try {
            DB::beginTransaction();
            
            // Delete delivery items first
            $delivery->items()->delete();
            
            // Delete delivery
            $delivery->delete();
            
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Delivery deleted successfully'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error deleting delivery: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Start picking process
     */
    public function startPicking($id)
    {
        $user = Auth::user();
        
        $decodedId = Hashids::decode($id)[0] ?? null;
        if (!$decodedId) {
            abort(404);
        }
        
        $delivery = Delivery::with(['customer', 'items.inventoryItem', 'createdBy', 'pickedBy', 'packedBy', 'deliveredBy', 'receivedBy', 'salesOrder'])
            ->whereHas('customer', function ($query) use ($user) {
                $query->whereHas('branch', function ($q) use ($user) {
                    $q->where('company_id', $user->company_id);
                });
            })
            ->when($user->branch_id, function ($query) use ($user) {
                return $query->where('branch_id', $user->branch_id);
            })
            ->findOrFail($decodedId);

        if (!$delivery->canStartPicking()) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot start picking for this delivery.'
            ], 422);
        }

        if ($delivery->startPicking($user->id)) {
            return response()->json([
                'success' => true,
                'message' => 'Picking started successfully'
            ]);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Failed to start picking.'
            ], 422);
        }
    }

    /**
     * Complete picking process
     */
    public function completePicking($id)
    {
        $user = Auth::user();
        
        $decodedId = Hashids::decode($id)[0] ?? null;
        if (!$decodedId) {
            abort(404);
        }
        
        $delivery = Delivery::with(['customer', 'items.inventoryItem', 'createdBy', 'pickedBy', 'packedBy', 'deliveredBy', 'receivedBy', 'salesOrder'])
            ->whereHas('customer', function ($query) use ($user) {
                $query->whereHas('branch', function ($q) use ($user) {
                    $q->where('company_id', $user->company_id);
                });
            })
            ->when($user->branch_id, function ($query) use ($user) {
                return $query->where('branch_id', $user->branch_id);
            })
            ->findOrFail($decodedId);

        if (!$delivery->canCompletePicking()) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot complete picking for this delivery.'
            ], 422);
        }

        if ($delivery->completePicking($user->id)) {
            return response()->json([
                'success' => true,
                'message' => 'Picking completed successfully'
            ]);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Failed to complete picking.'
            ], 422);
        }
    }

    /**
     * Start delivery process
     */
    public function startDelivery($id)
    {
        $user = Auth::user();
        
        $decodedId = Hashids::decode($id)[0] ?? null;
        if (!$decodedId) {
            abort(404);
        }
        
        $delivery = Delivery::with(['customer', 'items.inventoryItem', 'createdBy', 'pickedBy', 'packedBy', 'deliveredBy', 'receivedBy', 'salesOrder'])
            ->whereHas('customer', function ($query) use ($user) {
                $query->whereHas('branch', function ($q) use ($user) {
                    $q->where('company_id', $user->company_id);
                });
            })
            ->when($user->branch_id, function ($query) use ($user) {
                return $query->where('branch_id', $user->branch_id);
            })
            ->findOrFail($decodedId);

        if (!$delivery->canStartDelivery()) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot start delivery for this delivery.'
            ], 422);
        }

        if ($delivery->startDelivery($user->id)) {
            return response()->json([
                'success' => true,
                'message' => 'Delivery started successfully'
            ]);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Failed to start delivery.'
            ], 422);
        }
    }

    /**
     * Complete delivery process
     */
    public function completeDelivery(Request $request, $id)
    {
        $user = Auth::user();
        
        $decodedId = Hashids::decode($id)[0] ?? null;
        if (!$decodedId) {
            abort(404);
        }
        
        $delivery = Delivery::with(['customer', 'items.inventoryItem', 'createdBy', 'pickedBy', 'packedBy', 'deliveredBy', 'receivedBy', 'salesOrder'])
            ->whereHas('customer', function ($query) use ($user) {
                $query->whereHas('branch', function ($q) use ($user) {
                    $q->where('company_id', $user->company_id);
                });
            })
            ->when($user->branch_id, function ($query) use ($user) {
                return $query->where('branch_id', $user->branch_id);
            })
            ->findOrFail($decodedId);

        if (!$delivery->canCompleteDelivery()) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot complete delivery for this delivery.'
            ], 422);
        }

        $receivedByName = $request->input('received_by_name');

        if ($delivery->completeDelivery($user->id, $receivedByName)) {
            return response()->json([
                'success' => true,
                'message' => 'Delivery completed successfully'
            ]);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Failed to complete delivery.'
            ], 422);
        }
    }

    /**
     * Generate delivery note
     */
    public function generateDeliveryNote($id)
    {
        $user = Auth::user();
        
        $decodedId = Hashids::decode($id)[0] ?? null;
        if (!$decodedId) {
            abort(404);
        }
        
        $delivery = Delivery::with(['customer', 'items.inventoryItem', 'createdBy', 'pickedBy', 'packedBy', 'deliveredBy', 'receivedBy', 'salesOrder'])
            ->whereHas('customer', function ($query) use ($user) {
                $query->whereHas('branch', function ($q) use ($user) {
                    $q->where('company_id', $user->company_id);
                });
            })
            ->when($user->branch_id, function ($query) use ($user) {
                return $query->where('branch_id', $user->branch_id);
            })
            ->findOrFail($decodedId);

        $deliveryNote = $delivery->generateDeliveryNote();

        return response()->json([
            'success' => true,
            'delivery_note' => $deliveryNote
        ]);
    }

    /**
     * Convert from sales order
     */
    public function convertFromOrder($orderId)
    {
        $user = Auth::user();
        
        $decodedOrderId = Hashids::decode($orderId)[0] ?? null;
        if (!$decodedOrderId) {
            abort(404);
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
            ->where('status', 'approved')
            ->findOrFail($decodedOrderId);

        return response()->json([
            'success' => true,
            'order' => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'customer_id' => $order->customer_id,
                'customer_name' => $order->customer->name,
                'order_date' => $order->order_date->format('Y-m-d'),
                'expected_delivery_date' => $order->expected_delivery_date->format('Y-m-d'),
                'items' => $order->items->map(function ($item) {
                    return [
                        'inventory_item_id' => $item->inventory_item_id,
                        'sales_order_item_id' => $item->id,
                        'item_name' => $item->item_name,
                        'item_code' => $item->item_code,
                        'quantity' => $item->quantity,
                        'unit_of_measure' => $item->inventoryItem->unit_of_measure,
                        'unit_weight' => $item->inventoryItem->unit_weight ?? 0,
                    ];
                })
            ]
        ]);
    }
}
