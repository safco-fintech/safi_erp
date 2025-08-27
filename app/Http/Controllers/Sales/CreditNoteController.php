<?php

namespace App\Http\Controllers\Sales;

use App\Http\Controllers\Controller;
use App\Models\Sales\CreditNote;
use App\Models\Sales\CreditNoteItem;
use App\Models\Sales\SalesInvoice;
use App\Models\Sales\SalesInvoiceItem;
use App\Models\Customer;
use App\Models\Inventory\Item as InventoryItem;
use App\Models\Branch;
use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Vinkla\Hashids\Facades\Hashids;


class CreditNoteController extends Controller
{
    /**
     * Display a listing of credit notes
     */
    public function index(Request $request)
    {
        $this->authorize('view credit notes');

        $user = Auth::user();
        $branchId = $user->branch_id;
        $companyId = $user->company_id;

        if ($request->ajax()) {
            $creditNotes = CreditNote::with(['customer', 'salesInvoice', 'createdBy', 'approvedBy'])
                ->whereHas('customer', function ($query) use ($user) {
                    $query->whereHas('branch', function ($q) use ($user) {
                        $q->where('company_id', $user->company_id);
                    });
                })
                ->when($user->branch_id, function ($query) use ($user) {
                    return $query->where('branch_id', $user->branch_id);
                });

            return \DataTables::of($creditNotes)
                ->addColumn('actions', function ($creditNote) {
                    $encodedId = \Vinkla\Hashids\Facades\Hashids::encode($creditNote->id);
                    $actions = '<div class="d-flex gap-2">';
                    $actions .= '<a href="' . route('sales.credit-notes.show', $encodedId) . '" class="btn btn-sm btn-outline-primary" title="View"><i class="bx bx-show"></i></a>';
                    
                    if ($creditNote->status === 'draft') {
                        $actions .= '<a href="' . route('sales.credit-notes.edit', $encodedId) . '" class="btn btn-sm btn-outline-warning" title="Edit"><i class="bx bx-edit"></i></a>';
                        $actions .= '<button type="button" class="btn btn-sm btn-outline-success" onclick="approveCreditNote(\'' . $encodedId . '\', \'' . e($creditNote->credit_note_number) . '\')" title="Approve"><i class="bx bx-check"></i></button>';
                        $actions .= '<button type="button" class="btn btn-sm btn-outline-danger" onclick="deleteCreditNote(\'' . $encodedId . '\', \'' . e($creditNote->credit_note_number) . '\')" title="Delete"><i class="bx bx-trash"></i></button>';
                    } elseif ($creditNote->status === 'issued') {
                        $actions .= '<button type="button" class="btn btn-sm btn-outline-info" onclick="applyCreditNote(\'' . $encodedId . '\', \'' . e($creditNote->credit_note_number) . '\', \'' . $creditNote->remaining_amount . '\')" title="Apply"><i class="bx bx-transfer"></i></button>';
                        $actions .= '<button type="button" class="btn btn-sm btn-outline-secondary" onclick="cancelCreditNote(\'' . $encodedId . '\', \'' . e($creditNote->credit_note_number) . '\')" title="Cancel"><i class="bx bx-x"></i></button>';
                    }
                    
                    $actions .= '</div>';
                    return $actions;
                })
                ->addColumn('status_badge', function ($creditNote) {
                    $colors = [
                        'draft' => 'secondary',
                        'issued' => 'primary',
                        'applied' => 'success',
                        'cancelled' => 'danger'
                    ];
                    $color = $colors[$creditNote->status] ?? 'secondary';
                    return '<span class="badge bg-' . $color . '">' . strtoupper($creditNote->status) . '</span>';
                })
                ->addColumn('type_badge', function ($creditNote) {
                    $colors = [
                        'return' => 'warning',
                        'discount' => 'info',
                        'correction' => 'secondary',
                        'other' => 'dark'
                    ];
                    $color = $colors[$creditNote->type] ?? 'secondary';
                    return '<span class="badge bg-' . $color . '">' . strtoupper($creditNote->type) . '</span>';
                })
                ->addColumn('formatted_date', function ($creditNote) {
                    return $creditNote->credit_note_date->format('M d, Y');
                })
                ->addColumn('formatted_total', function ($creditNote) {
                    return 'TZS ' . number_format($creditNote->total_amount, 2);
                })
                ->addColumn('formatted_applied', function ($creditNote) {
                    return 'TZS ' . number_format($creditNote->applied_amount, 2);
                })
                ->addColumn('formatted_remaining', function ($creditNote) {
                    return 'TZS ' . number_format($creditNote->remaining_amount, 2);
                })
                ->addColumn('customer_name', function ($creditNote) {
                    return $creditNote->customer->name ?? 'N/A';
                })
                ->addColumn('invoice_number', function ($creditNote) {
                    return $creditNote->salesInvoice->invoice_number ?? 'N/A';
                })
                ->addColumn('encoded_id', function ($creditNote) {
                    return \Vinkla\Hashids\Facades\Hashids::encode($creditNote->id);
                })
                ->rawColumns(['actions', 'status_badge', 'type_badge'])
                ->make(true);
        }

        // Get stats for the dashboard
        $creditNotes = CreditNote::with(['customer', 'salesInvoice', 'createdBy', 'approvedBy'])
            ->whereHas('customer', function ($query) use ($user) {
                $query->whereHas('branch', function ($q) use ($user) {
                    $q->where('company_id', $user->company_id);
                });
            })
            ->when($user->branch_id, function ($query) use ($user) {
                return $query->where('branch_id', $user->branch_id);
            });

        $stats = [
            'total_credit_notes' => $creditNotes->count(),
            'draft' => $creditNotes->where('status', 'draft')->count(),
            'issued' => $creditNotes->where('status', 'issued')->count(),
            'applied' => $creditNotes->where('status', 'applied')->count(),
            'cancelled' => $creditNotes->where('status', 'cancelled')->count(),
        ];

        return view('sales.credit-notes.index', compact('stats'));
    }

    /**
     * Show the form for creating a new credit note
     */
    public function create(Request $request)
    {
        $this->authorize('create credit notes');

        $user = Auth::user();
        $branchId = $user->branch_id;
        $companyId = $user->company_id;

        $customers = Customer::forBranch($branchId)->forCompany($companyId)->get();
        $invoices = collect();

        if ($request->filled('customer_id')) {
            $invoices = SalesInvoice::where('customer_id', $request->customer_id)
                ->whereIn('status', ['sent', 'paid'])
                ->get();
        }

        // Debug: Log the data being passed to view
        \Log::info('Credit Note Create Method Debug:', [
            'customers_count' => $customers->count(),
            'invoices_count' => $invoices->count(),
            'user_branch_id' => $branchId,
            'user_company_id' => $companyId
        ]);

        return view('sales.credit-notes.create', compact('customers', 'invoices'));
    }

    /**
     * Store a newly created credit note
     */
    public function store(Request $request)
    {
        $this->authorize('create credit notes');

        // Debug: Log the request data
        \Log::info('Credit Note Store Request Data:', $request->all());

        $request->validate([
            'sales_invoice_id' => 'required|exists:sales_invoices,id',
            'customer_id' => 'required|exists:customers,id',
            'credit_note_date' => 'required|date',
            'type' => 'required|in:return,discount,correction,other',
            'reason' => 'required|string|max:500',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.inventory_item_id' => 'nullable|exists:inventory_items,id',
            'items.*.item_name' => 'required|string|max:255',
            'items.*.item_code' => 'nullable|string|max:255',
            'items.*.description' => 'nullable|string',
            'items.*.unit_of_measure' => 'nullable|string|max:50',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.vat_type' => 'required|in:inclusive,exclusive,no_vat',
            'items.*.vat_rate' => 'nullable|numeric|min:0|max:100',
            'items.*.discount_type' => 'required|in:percentage,fixed,none',
            'items.*.discount_rate' => 'required|numeric|min:0',
            'items.*.notes' => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            $user = Auth::user();
            $invoice = SalesInvoice::findOrFail($request->sales_invoice_id);

            // Debug: Log user and invoice info
            \Log::info('Credit Note Creation Debug:', [
                'user_id' => $user->id,
                'user_branch_id' => $user->branch_id,
                'user_company_id' => $user->company_id,
                'invoice_id' => $invoice->id,
                'invoice_number' => $invoice->invoice_number
            ]);

            // Create credit note
            $creditNoteData = [
                'sales_invoice_id' => $request->sales_invoice_id,
                'customer_id' => $request->customer_id,
                'credit_note_date' => $request->credit_note_date,
                'type' => $request->type,
                'reason' => $request->reason,
                'notes' => $request->notes,
                'vat_rate' => 0, // Default to 0 since VAT is handled per item
                'vat_type' => 'no_vat', // Default to no_vat since VAT is handled per item
                'branch_id' => $user->branch_id,
                'company_id' => $user->company_id,
                'created_by' => $user->id,
                'status' => 'draft',
            ];

            // Debug: Log credit note data
            \Log::info('Credit Note Data:', $creditNoteData);

            try {
                $creditNote = CreditNote::create($creditNoteData);
                \Log::info('Credit Note created successfully with ID:', ['id' => $creditNote->id]);
            } catch (\Exception $e) {
                \Log::error('Credit Note creation failed:', ['error' => $e->getMessage()]);
                throw $e;
            }

            // Create credit note items
            foreach ($request->items as $index => $itemData) {
                // Debug: Log each item data
                \Log::info("Credit Note Item {$index} Data:", $itemData);

                $itemData = [
                    'credit_note_id' => $creditNote->id,
                    'inventory_item_id' => $itemData['inventory_item_id'] ?? null,
                    'item_name' => $itemData['item_name'],
                    'item_code' => $itemData['item_code'] ?? null,
                    'description' => $itemData['description'] ?? null,
                    'unit_of_measure' => $itemData['unit_of_measure'] ?? 'pcs',
                    'quantity' => $itemData['quantity'],
                    'unit_price' => $itemData['unit_price'],
                    'vat_type' => $itemData['vat_type'] ?? 'no_vat',
                    'vat_rate' => $itemData['vat_rate'] ?? 0,
                    'vat_amount' => 0, // Will be calculated
                    'discount_type' => $itemData['discount_type'] ?? 'none',
                    'discount_rate' => $itemData['discount_rate'] ?? 0,
                    'discount_amount' => 0, // Will be calculated
                    'line_total' => 0, // Will be calculated
                    'notes' => $itemData['notes'] ?? null,
                ];

                try {
                    $item = new CreditNoteItem($itemData);

                    // Calculate line total
                    $item->calculateLineTotal();
                    
                    // Update stock info if inventory item exists
                    if ($item->inventory_item_id) {
                        $item->updateStockInfo();
                    }

                    $creditNote->items()->save($item);
                    \Log::info("Credit Note Item {$index} created successfully");
                } catch (\Exception $e) {
                    \Log::error("Credit Note Item {$index} creation failed:", ['error' => $e->getMessage()]);
                    throw $e;
                }
            }

            // Update credit note totals
            $creditNote->updateTotals();

            DB::commit();

            return redirect()->route('sales.credit-notes.show', $creditNote->encoded_id)
                ->with('success', 'Credit note created successfully.');

        } catch (\Exception $e) {
            DB::rollBack();
            
            // Debug: Log the full error
            \Log::error('Credit Note Creation Error: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            
            return back()->withInput()->withErrors(['error' => 'Failed to create credit note: ' . $e->getMessage()]);
        }
    }

    /**
     * Display the specified credit note
     */
    public function show($encodedId)
    {
        $this->authorize('view credit notes');

        $creditNoteId = Hashids::decode($encodedId)[0] ?? null;
        if (!$creditNoteId) {
            abort(404);
        }

        $creditNote = CreditNote::with([
            'customer', 
            'salesInvoice', 
            'items.inventoryItem', 
            'createdBy', 
            'approvedBy',
            'glTransactions.chartAccount'
        ])->findOrFail($creditNoteId);

        return view('sales.credit-notes.show', compact('creditNote'));
    }

    /**
     * Show the form for editing the specified credit note
     */
    public function edit($encodedId)
    {
        $this->authorize('edit credit notes');

        $creditNoteId = Hashids::decode($encodedId)[0] ?? null;
        if (!$creditNoteId) {
            abort(404);
        }

        $creditNote = CreditNote::with(['items', 'customer', 'salesInvoice'])->findOrFail($creditNoteId);

        if ($creditNote->status !== 'draft') {
            return redirect()->route('sales.credit-notes.show', $creditNote->encoded_id)
                ->with('error', 'Only draft credit notes can be edited.');
        }

        $user = Auth::user();
        $customers = Customer::forBranch($user->branch_id)->forCompany($user->company_id)->get();

        return view('sales.credit-notes.edit', compact('creditNote', 'customers'));
    }

    /**
     * Update the specified credit note
     */
    public function update(Request $request, $encodedId)
    {
        $this->authorize('edit credit notes');

        $creditNoteId = Hashids::decode($encodedId)[0] ?? null;
        if (!$creditNoteId) {
            abort(404);
        }

        $creditNote = CreditNote::findOrFail($creditNoteId);

        if ($creditNote->status !== 'draft') {
            return response()->json(['success' => false, 'message' => 'Only draft credit notes can be edited.'], 422);
        }

        $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'credit_note_date' => 'required|date',
            'type' => 'required|in:return,discount,correction,other',
            'reason' => 'required|string|max:500',
            'notes' => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            // Update credit note basic information only
            $creditNote->update([
                'customer_id' => $request->customer_id,
                'credit_note_date' => $request->credit_note_date,
                'type' => $request->type,
                'reason' => $request->reason,
                'notes' => $request->notes,
                'updated_by' => Auth::id(),
            ]);

            DB::commit();

            return redirect()->route('sales.credit-notes.show', $creditNote->encoded_id)
                ->with('success', 'Credit note updated successfully.');

        } catch (\Exception $e) {
            DB::rollBack();
            
            // Debug: Log the full error
            \Log::error('Credit Note Update Error: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            
            return back()->withInput()->withErrors(['error' => 'Failed to update credit note: ' . $e->getMessage()]);
        }
    }

    /**
     * Remove the specified credit note
     */
    public function destroy($encodedId)
    {
        $this->authorize('delete credit notes');

        $creditNoteId = Hashids::decode($encodedId)[0] ?? null;
        if (!$creditNoteId) {
            return response()->json(['success' => false, 'message' => 'Invalid credit note ID.'], 404);
        }

        try {
            DB::beginTransaction();

            $creditNote = CreditNote::findOrFail($creditNoteId);

            if ($creditNote->status !== 'draft') {
                return response()->json(['success' => false, 'message' => 'Only draft credit notes can be deleted.'], 422);
            }

            // Delete GL transactions
            $creditNote->glTransactions()->delete();

            // Delete items
            $creditNote->items()->delete();

            // Delete credit note
            $creditNote->delete();

            DB::commit();

            return response()->json(['success' => true, 'message' => 'Credit note deleted successfully.']);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Failed to delete credit note: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Approve credit note
     */
    public function approve($encodedId)
    {
        $this->authorize('approve credit notes');

        $creditNoteId = Hashids::decode($encodedId)[0] ?? null;
        if (!$creditNoteId) {
            return response()->json(['success' => false, 'message' => 'Invalid credit note ID.'], 404);
        }

        try {
            DB::beginTransaction();

            $creditNote = CreditNote::findOrFail($creditNoteId);

            if ($creditNote->status !== 'draft') {
                return response()->json(['success' => false, 'message' => 'Only draft credit notes can be approved.'], 422);
            }

            // Approve credit note (this will create GL transactions and process inventory returns)
            $creditNote->approve();

            DB::commit();

            return response()->json(['success' => true, 'message' => 'Credit note approved successfully.']);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Failed to approve credit note: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Cancel credit note
     */
    public function cancel(Request $request, $encodedId)
    {
        $this->authorize('cancel credit notes');

        $creditNoteId = Hashids::decode($encodedId)[0] ?? null;
        if (!$creditNoteId) {
            return response()->json(['success' => false, 'message' => 'Invalid credit note ID.'], 404);
        }

        try {
            DB::beginTransaction();

            $creditNote = CreditNote::findOrFail($creditNoteId);

            if ($creditNote->status === 'applied') {
                return response()->json(['success' => false, 'message' => 'Cannot cancel an applied credit note.'], 422);
            }

            // Cancel credit note
            $creditNote->cancel($request->reason);

            DB::commit();

            return response()->json(['success' => true, 'message' => 'Credit note cancelled successfully.']);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Failed to cancel credit note: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Apply credit note
     */
    public function apply(Request $request, $encodedId)
    {
        $this->authorize('apply credit notes');

        $creditNoteId = Hashids::decode($encodedId)[0] ?? null;
        if (!$creditNoteId) {
            return response()->json(['success' => false, 'message' => 'Invalid credit note ID.'], 404);
        }

        $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'description' => 'nullable|string|max:500',
        ]);

        try {
            DB::beginTransaction();

            $creditNote = CreditNote::findOrFail($creditNoteId);

            if ($creditNote->status !== 'issued') {
                return response()->json(['success' => false, 'message' => 'Only issued credit notes can be applied.'], 422);
            }

            if ($request->amount > $creditNote->remaining_amount) {
                return response()->json(['success' => false, 'message' => 'Cannot apply more than remaining amount.'], 422);
            }

            // Apply credit note
            $creditNote->applyCreditNote($request->amount, $request->description);

            DB::commit();

            return response()->json(['success' => true, 'message' => 'Credit note applied successfully.']);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Failed to apply credit note: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Get invoices for a customer
     */
    public function getCustomerInvoices($customerId)
    {
        $this->authorize('create credit notes');

        $user = Auth::user();
        
        $invoices = SalesInvoice::where('customer_id', $customerId)
            ->where('branch_id', $user->branch_id)
            ->where('company_id', $user->company_id)
            ->where('status', '!=', 'cancelled')
            ->select('id', 'invoice_number', 'invoice_date', 'total_amount', 'status')
            ->orderBy('invoice_date', 'desc')
            ->get();
        
        return response()->json($invoices);
    }

    /**
     * Get invoice items for credit note creation
     */
    public function getInvoiceItems($invoiceId)
    {
        $this->authorize('create credit notes');

        $invoice = SalesInvoice::with(['items.inventoryItem'])->findOrFail($invoiceId);
        
        return response()->json($invoice->items->map(function ($item) {
            return [
                'id' => $item->id,
                'inventory_item_id' => $item->inventory_item_id,
                'item_name' => $item->item_name,
                'item_code' => $item->item_code,
                'description' => $item->description,
                'unit_of_measure' => $item->unit_of_measure,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
                'line_total' => $item->line_total,
                'vat_type' => $item->vat_type,
                'vat_rate' => $item->vat_rate,
                'vat_amount' => $item->vat_amount,
                'discount_type' => $item->discount_type,
                'discount_rate' => $item->discount_rate,
                'discount_amount' => $item->discount_amount,
                'available_stock' => $item->inventoryItem ? $item->inventoryItem->current_stock : 0,
            ];
        }));
    }

    /**
     * Get inventory item details
     */
    public function getInventoryItem($id)
    {
        $this->authorize('create credit notes');

        $item = InventoryItem::findOrFail($id);
        
        return response()->json([
            'id' => $item->id,
            'name' => $item->name,
            'code' => $item->code,
            'description' => $item->description,
            'unit_of_measure' => $item->unit_of_measure,
            'current_stock' => $item->current_stock,
            'average_cost' => $item->average_cost,
            'sales_price' => $item->sales_price,
        ]);
    }

    /**
     * Test debug method
     */
    public function testDebug(Request $request)
    {
        \Log::info('Test Debug Method Called');
        \Log::info('Request Data:', $request->all());
        
        // Test if we can create a simple credit note
        try {
            $user = Auth::user();
            
            $creditNote = CreditNote::create([
                'sales_invoice_id' => 1,
                'customer_id' => 1,
                'credit_note_date' => now(),
                'type' => 'return',
                'reason' => 'Test credit note',
                'vat_rate' => 0,
                'vat_type' => 'no_vat',
                'branch_id' => $user->branch_id,
                'company_id' => $user->company_id,
                'created_by' => $user->id,
                'status' => 'draft',
            ]);
            
            return response()->json([
                'success' => true,
                'message' => 'Test credit note created successfully',
                'credit_note_id' => $creditNote->id
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Test failed: ' . $e->getMessage()
            ], 500);
        }
    }
}
