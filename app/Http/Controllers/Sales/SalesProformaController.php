<?php

namespace App\Http\Controllers\Sales;

use App\Http\Controllers\Controller;
use App\Models\Sales\SalesProforma;
use App\Models\Sales\SalesProformaItem;
use App\Models\Customer;
use App\Models\Inventory\Item as InventoryItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\Facades\DataTables;
use Vinkla\Hashids\Facades\Hashids;

class SalesProformaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        
        if ($request->ajax()) {
            $proformas = SalesProforma::with(['customer', 'createdBy'])
                ->whereHas('customer', function ($query) use ($user) {
                    $query->whereHas('branch', function ($q) use ($user) {
                        $q->where('company_id', $user->company_id);
                    });
                })
                ->when($user->branch_id, function ($query) use ($user) {
                    return $query->where('branch_id', $user->branch_id);
                });

            return DataTables::of($proformas)
                ->addColumn('actions', function ($proforma) {
                    $actions = '<div class="d-flex gap-2">';
                    $actions .= '<a href="' . route('sales.proformas.show', Hashids::encode($proforma->id)) . '" class="btn btn-sm btn-outline-primary" title="View"><i class="bx bx-show"></i></a>';
                    
                    if ($proforma->status === 'draft') {
                        $actions .= '<a href="' . route('sales.proformas.edit', Hashids::encode($proforma->id)) . '" class="btn btn-sm btn-outline-warning" title="Edit"><i class="bx bx-edit"></i></a>';
                        $actions .= '<button type="button" class="btn btn-sm btn-outline-danger" onclick="deleteProforma(' . Hashids::encode($proforma->id) . ', \'' . $proforma->proforma_number . '\')" title="Delete"><i class="bx bx-trash"></i></button>';
                    }
                    
                    $actions .= '</div>';
                    return $actions;
                })
                ->addColumn('status_badge', function ($proforma) {
                    $colors = [
                        'draft' => 'secondary',
                        'sent' => 'info',
                        'accepted' => 'success',
                        'rejected' => 'danger',
                        'expired' => 'warning'
                    ];
                    $color = $colors[$proforma->status] ?? 'secondary';
                    return '<span class="badge bg-' . $color . '">' . strtoupper($proforma->status) . '</span>';
                })
                ->addColumn('formatted_date', function ($proforma) {
                    return $proforma->proforma_date->format('M d, Y');
                })
                ->addColumn('formatted_valid_until', function ($proforma) {
                    return $proforma->valid_until->format('M d, Y');
                })
                ->addColumn('formatted_total', function ($proforma) {
                    return 'TZS ' . number_format($proforma->total_amount, 2);
                })
                ->addColumn('customer_name', function ($proforma) {
                    return $proforma->customer->name ?? 'N/A';
                })
                ->rawColumns(['actions', 'status_badge'])
                ->make(true);
        }

        // Get stats for the dashboard
        $proformas = SalesProforma::with(['customer', 'createdBy'])
            ->whereHas('customer', function ($query) use ($user) {
                $query->whereHas('branch', function ($q) use ($user) {
                    $q->where('company_id', $user->company_id);
                });
            })
            ->when($user->branch_id, function ($query) use ($user) {
                return $query->where('branch_id', $user->branch_id);
            });

        $stats = [
            'total' => $proformas->count(),
            'draft' => $proformas->where('status', 'draft')->count(),
            'sent' => $proformas->where('status', 'sent')->count(),
            'accepted' => $proformas->where('status', 'accepted')->count(),
            'rejected' => $proformas->where('status', 'rejected')->count(),
            'expired' => $proformas->where('status', 'expired')->count(),
        ];

        return view('sales.proformas.index', compact('stats'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $user = Auth::user();
        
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

        return view('sales.proformas.create', compact('customers', 'inventoryItems'))->with('items', $inventoryItems);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'customer_id' => 'required|exists:customers,id',
            'proforma_date' => 'required|date',
            'valid_until' => 'required|date|after:proforma_date',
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

            $user = Auth::user();
            
            $proforma = SalesProforma::create([
                'customer_id' => $request->customer_id,
                'proforma_date' => $request->proforma_date,
                'valid_until' => $request->valid_until,
                'status' => 'draft',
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

            // Create proforma items
            foreach ($request->items as $itemData) {
                $inventoryItem = InventoryItem::find($itemData['inventory_item_id']);
                
                SalesProformaItem::create([
                    'sales_proforma_id' => $proforma->id,
                    'inventory_item_id' => $itemData['inventory_item_id'],
                    'item_name' => $inventoryItem->name,
                    'item_code' => $inventoryItem->code,
                    'quantity' => $itemData['quantity'],
                    'unit_price' => $itemData['unit_price'],
                    'vat_type' => $itemData['vat_type'] ?? 'no_vat',
                    'vat_rate' => $itemData['vat_rate'] ?? 0,
                    'vat_amount' => $itemData['vat_amount'] ?? 0,
                    'discount_type' => $itemData['discount_type'] ?? 'percentage',
                    'discount_rate' => $itemData['discount_rate'] ?? 0,
                    'discount_amount' => $itemData['discount_amount'] ?? 0,
                    'line_total' => $itemData['line_total'],
                ]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Proforma created successfully',
                'proforma_id' => $proforma->id,
                'redirect_url' => route('sales.proformas.show', $proforma->id)
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error creating proforma: ' . $e->getMessage()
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
        
        $proforma = SalesProforma::with(['customer', 'items.inventoryItem', 'createdBy'])
            ->whereHas('customer', function ($query) use ($user) {
                $query->whereHas('branch', function ($q) use ($user) {
                    $q->where('company_id', $user->company_id);
                });
            })
            ->when($user->branch_id, function ($query) use ($user) {
                return $query->where('branch_id', $user->branch_id);
            })
            ->findOrFail($decodedId);

        return view('sales.proformas.show', compact('proforma'));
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
        
        $proforma = SalesProforma::with(['customer', 'items.inventoryItem', 'createdBy'])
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
        if ($proforma->status !== 'draft') {
            return redirect()->route('sales.proformas.show', $proforma->id)
                ->with('error', 'Only draft proformas can be edited.');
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

        return view('sales.proformas.edit', compact('proforma', 'customers', 'inventoryItems'));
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
        
        $proforma = SalesProforma::whereHas('customer', function ($query) use ($user) {
            $query->whereHas('branch', function ($q) use ($user) {
                $q->where('company_id', $user->company_id);
            });
        })
        ->when($user->branch_id, function ($query) use ($user) {
            return $query->where('branch_id', $user->branch_id);
        })
        ->findOrFail($id);

        // Only allow updating if status is draft
        if ($proforma->status !== 'draft') {
            return response()->json([
                'success' => false,
                'message' => 'Only draft proformas can be updated.'
            ], 422);
        }

        $validator = Validator::make($request->all(), [
            'customer_id' => 'required|exists:customers,id',
            'proforma_date' => 'required|date',
            'valid_until' => 'required|date|after:proforma_date',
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

            // Update proforma
            $proforma->update([
                'customer_id' => $request->customer_id,
                'proforma_date' => $request->proforma_date,
                'valid_until' => $request->valid_until,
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
            ]);

            // Delete existing items
            $proforma->items()->delete();

            // Create new proforma items
            foreach ($request->items as $itemData) {
                $inventoryItem = InventoryItem::find($itemData['inventory_item_id']);
                
                SalesProformaItem::create([
                    'sales_proforma_id' => $proforma->id,
                    'inventory_item_id' => $itemData['inventory_item_id'],
                    'item_name' => $inventoryItem->name,
                    'item_code' => $inventoryItem->code,
                    'quantity' => $itemData['quantity'],
                    'unit_price' => $itemData['unit_price'],
                    'vat_type' => $itemData['vat_type'] ?? 'no_vat',
                    'vat_rate' => $itemData['vat_rate'] ?? 0,
                    'vat_amount' => $itemData['vat_amount'] ?? 0,
                    'discount_type' => $itemData['discount_type'] ?? 'percentage',
                    'discount_rate' => $itemData['discount_rate'] ?? 0,
                    'discount_amount' => $itemData['discount_amount'] ?? 0,
                    'line_total' => $itemData['line_total'],
                ]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Proforma updated successfully',
                'redirect_url' => route('sales.proformas.show', $proforma->id)
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error updating proforma: ' . $e->getMessage()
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
        
        $proforma = SalesProforma::whereHas('customer', function ($query) use ($user) {
            $query->whereHas('branch', function ($q) use ($user) {
                $q->where('company_id', $user->company_id);
            });
        })
        ->when($user->branch_id, function ($query) use ($user) {
            return $query->where('branch_id', $user->branch_id);
        })
        ->findOrFail($id);

        // Only allow deletion if status is draft
        if ($proforma->status !== 'draft') {
            return response()->json([
                'success' => false,
                'message' => 'Only draft proformas can be deleted.'
            ], 422);
        }

        try {
            DB::beginTransaction();
            
            // Delete proforma items first
            $proforma->items()->delete();
            
            // Delete proforma
            $proforma->delete();
            
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Proforma deleted successfully'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error deleting proforma: ' . $e->getMessage()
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
                'description' => $item->description,
            ]
        ]);
    }

    /**
     * Update proforma status
     */
    public function updateStatus(Request $request, $id)
    {
        $user = Auth::user();
        
        $decodedId = Hashids::decode($id)[0] ?? null;
        if (!$decodedId) {
            abort(404);
        }
        
        $proforma = SalesProforma::whereHas('customer', function ($query) use ($user) {
            $query->whereHas('branch', function ($q) use ($user) {
                $q->where('company_id', $user->company_id);
            });
        })
        ->when($user->branch_id, function ($query) use ($user) {
            return $query->where('branch_id', $user->branch_id);
        })
        ->findOrFail($id);

        $validator = Validator::make($request->all(), [
            'status' => 'required|in:draft,sent,accepted,rejected,expired'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid status'
            ], 422);
        }

        $proforma->update(['status' => $request->status]);

        return response()->json([
            'success' => true,
            'message' => 'Proforma status updated successfully'
        ]);
    }
}
