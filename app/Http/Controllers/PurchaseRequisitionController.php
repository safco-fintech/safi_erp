<?php

namespace App\Http\Controllers;

use App\Models\PurchaseRequisition;
use App\Models\Supplier;
use App\Models\Department;
use App\Services\PurchaseApprovalService;
use App\Services\RFQService;
use App\Models\SystemSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class PurchaseRequisitionController extends Controller
{
    protected $approvalService;
    protected $rfqService;

    public function __construct()
    {
        $this->approvalService = new PurchaseApprovalService();
        $this->rfqService = new RFQService();
    }

    /**
     * Display a listing of purchase requisitions
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = PurchaseRequisition::with(['requester', 'department'])
                ->where('company_id', auth()->user()->company_id ?: 1)
                ->where('branch_id', auth()->user()->branch_id ?: 1);

            // Apply status filter if provided
            if ($request->has('status') && $request->status) {
                $query->where('status', $request->status);
            }

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('pr_number_formatted', function ($pr) {
                    return $pr->pr_number ?? 'PR-' . str_pad($pr->id, 6, '0', STR_PAD_LEFT);
                })
                ->addColumn('requester_name', function ($pr) {
                    return $pr->requester->name ?? 'N/A';
                })
                ->addColumn('department_name', function ($pr) {
                    return $pr->department->name ?? 'N/A';
                })
                ->addColumn('status_badge', function ($pr) {
                    return '<span class="' . $pr->getStatusBadgeClass() . '">' . $pr->getStatusLabel() . '</span>';
                })
                ->addColumn('priority_badge', function ($pr) {
                    return '<span class="' . $pr->getPriorityBadgeClass() . '">' . ucfirst($pr->priority) . '</span>';
                })
                ->addColumn('purchase_type_badge', function ($pr) {
                    try {
                        return '<span class="' . $pr->getPurchaseTypeBadgeClass() . '">' . $pr->getPurchaseTypeLabel() . '</span>';
                    } catch (\Exception $e) {
                        return '<span class="badge bg-secondary">Unknown</span>';
                    }
                })
                ->addColumn('formatted_total', function ($pr) {
                    return number_format($pr->total_amount, 2) . ' ' . $pr->currency;
                })
                ->addColumn('formatted_date', function ($pr) {
                    return $pr->created_at->format('d M Y');
                })
                ->addColumn('actions', function ($pr) {
                    $actions = '<div class="btn-group" role="group">';
                    $actions .= '<a href="' . route('purchases.requisitions.show', $pr->hash_id) . '" class="btn btn-sm btn-outline-primary" title="View Details"><i class="bx bx-show"></i></a>';
                    
                    if ($pr->canBeEdited()) {
                        $actions .= '<a href="' . route('purchases.requisitions.edit', $pr->hash_id) . '" class="btn btn-sm btn-outline-warning" title="Edit"><i class="bx bx-edit"></i></a>';
                    }
                    
                    if ($pr->status === 'fully_approved') {
                        if ($pr->purchase_type === 'rfq') {
                            $actions .= '<a href="' . route('purchases.requisitions.generate-rfq', $pr->hash_id) . '" class="btn btn-sm btn-outline-info" title="Generate RFQ"><i class="bx bx-envelope"></i></a>';
                        } elseif ($pr->purchase_type === 'tender') {
                            $actions .= '<a href="#" class="btn btn-sm btn-outline-info" title="Create Tender"><i class="bx bx-gavel"></i></a>';
                        } else {
                            $actions .= '<a href="#" class="btn btn-sm btn-outline-info" title="Create Purchase Order"><i class="bx bx-shopping-bag"></i></a>';
                        }
                    }
                    
                    $actions .= '</div>';
                    return $actions;
                })
                ->rawColumns(['status_badge', 'priority_badge', 'purchase_type_badge', 'actions'])
                ->make(true);
        }

        // Get statistics for dashboard
        $stats = [
            'total_requisitions' => PurchaseRequisition::where('company_id', auth()->user()->company_id ?: 1)
                ->where('branch_id', auth()->user()->branch_id ?: 1)
                ->count(),
            'draft_count' => PurchaseRequisition::where('company_id', auth()->user()->company_id ?: 1)
                ->where('branch_id', auth()->user()->branch_id ?: 1)
                ->where('status', 'draft')
                ->count(),
            'pending_approval_count' => PurchaseRequisition::where('company_id', auth()->user()->company_id ?: 1)
                ->where('branch_id', auth()->user()->branch_id ?: 1)
                ->where('status', 'pending_approval')
                ->count(),
            'fully_approved_count' => PurchaseRequisition::where('company_id', auth()->user()->company_id ?: 1)
                ->where('branch_id', auth()->user()->branch_id ?: 1)
                ->where('status', 'fully_approved')
                ->count(),
            'rejected_count' => PurchaseRequisition::where('company_id', auth()->user()->company_id ?: 1)
                ->where('branch_id', auth()->user()->branch_id ?: 1)
                ->where('status', 'rejected')
                ->count(),
        ];

        // Get status filter from request
        $statusFilter = $request->get('status');

        return view('purchases.requisitions.index', compact('stats', 'statusFilter'));
    }

    /**
     * Show the form for creating a new purchase requisition
     */
    public function create()
    {
        $departments = \App\Models\Department::where('branch_id', auth()->user()->branch_id ?: 1)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $items = \App\Models\Inventory\Item::where('branch_id', auth()->user()->branch_id ?: 1)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('purchases.requisitions.create', compact('departments', 'items'));
    }

    /**
     * Store a newly created purchase requisition
     */
    public function store(Request $request)
    {
        // Get purchase settings
        $settings = [
            'require_budget_validation' => SystemSetting::getValue('purchases_require_budget_validation', true),
            'require_cost_center' => SystemSetting::getValue('purchases_require_cost_center', true),
            'require_department' => SystemSetting::getValue('purchases_require_department', true),
            'auto_generate_numbers' => SystemSetting::getValue('purchases_auto_generate_numbers', true),
            'budget_threshold' => SystemSetting::getValue('purchases_budget_threshold', 1000000),
            'tender_threshold' => SystemSetting::getValue('purchases_tender_threshold', 5000000),
            'tender_enabled' => SystemSetting::getValue('purchases_tender_enabled', true),
            'rfq_enabled' => SystemSetting::getValue('purchases_rfq_enabled', true),
            'direct_purchase_threshold' => SystemSetting::getValue('purchases_direct_purchase_threshold', 100000), // Added for new logic
        ];

        // Build validation rules based on settings
        $validationRules = [
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'total_amount' => 'required|numeric|min:0',
            'currency' => 'required|string|max:3',
            'priority' => 'required|in:low,medium,high,urgent',
            'expected_delivery_date' => 'nullable|date|after:today',
            'items' => 'required|array|min:1',
            'items.*.item_name' => 'required|string|max:255',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.specifications' => 'nullable|string',
            'items.*.notes' => 'nullable|string',
        ];

        // Add conditional validation based on settings
        if ($settings['require_department']) {
            $validationRules['department_id'] = 'required|exists:departments,id';
        }
        
        if ($settings['require_cost_center']) {
            $validationRules['cost_center'] = 'required|string|max:100';
        }

        $validated = $request->validate($validationRules);

        try {
            DB::beginTransaction();

            // Budget validation
            if ($settings['require_budget_validation']) {
                $budgetAvailable = $this->checkBudgetAvailability(
                    $validated['cost_center'] ?? null, 
                    $validated['total_amount']
                );
                
                if (!$budgetAvailable) {
                    $errorMessage = 'Insufficient budget for this purchase. ';
                    if (SystemSetting::getValue('purchases_allow_budget_override', false)) {
                        $errorMessage .= 'Budget override is available for authorized users.';
                    }
                    return back()->withErrors(['budget' => $errorMessage])->withInput();
                }
            }

            // Determine purchase type based on amount and settings
            $purchaseType = $this->determinePurchaseType($validated['total_amount'], $settings);

            // Generate PR number
            $prNumber = $settings['auto_generate_numbers'] 
                ? PurchaseRequisition::generateNumber() 
                : ($request->pr_number ?? 'PR-' . time());

            // Create PR
            $pr = PurchaseRequisition::create([
                'pr_number' => $prNumber,
                'title' => $validated['title'],
                'description' => $validated['description'],
                'requester_id' => auth()->id(),
                'department_id' => $validated['department_id'] ?? null,
                'cost_center' => $validated['cost_center'] ?? null,
                'total_amount' => $validated['total_amount'],
                'currency' => $validated['currency'],
                'priority' => $validated['priority'],
                'expected_delivery_date' => $validated['expected_delivery_date'],
                'purchase_type' => $purchaseType,
                'company_id' => auth()->user()->company_id ?: 1,
                'branch_id' => auth()->user()->branch_id ?: 1,
                'status' => 'draft',
                'current_approval_level' => 0,
                'approval_history' => [],
            ]);

            // Create PR items
            foreach ($validated['items'] as $item) {
                $pr->items()->create([
                    'inventory_item_id' => $item['inventory_item_id'] ?? null,
                    'item_name' => $item['item_name'],
                    'item_code' => $item['item_code'] ?? null,
                    'unit_of_measure' => $item['unit_of_measure'] ?? 'pieces',
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'total_amount' => $item['quantity'] * $item['unit_price'],
                    'specifications' => $item['specifications'] ?? null,
                    'notes' => $item['notes'] ?? null,
                ]);
            }

            // Determine initial status based on settings and amount
            $initialStatus = $this->determineInitialStatus($pr, $settings);
            $pr->update(['status' => $initialStatus]);

            // Handle approval workflow if required
            if ($initialStatus === 'pending_approval') {
                $this->initiateApprovalWorkflow($pr);
            }

            // Log the creation
            if (SystemSetting::getValue('purchases_audit_trail_enabled', true)) {
                \Log::info("PR {$pr->pr_number} created by " . auth()->user()->name, [
                    'pr_id' => $pr->id,
                    'amount' => $pr->total_amount,
                    'purchase_type' => $purchaseType,
                    'status' => $initialStatus
                ]);
            }

            DB::commit();

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Purchase requisition created successfully!',
                    'redirect_url' => route('purchases.requisitions.show', $pr),
                    'pr_number' => $pr->pr_number,
                    'status' => $initialStatus,
                    'purchase_type' => $purchaseType
                ]);
            }

            return redirect()->route('purchases.requisitions.show', $pr)
                ->with('success', "Purchase requisition {$pr->pr_number} created successfully!");

        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Failed to create purchase requisition: ' . $e->getMessage());
            
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to create purchase requisition. Please try again.'
                ], 500);
            }

            return back()->withErrors(['error' => 'Failed to create purchase requisition. Please try again.'])->withInput();
        }
    }

    /**
     * Display the specified purchase requisition
     */
    public function show(PurchaseRequisition $pr)
    {
        $approvalStatus = $pr->getApprovalStatus();
        $canApprove = $pr->canUserApprove(auth()->user());
        $nextApprover = $pr->getNextApprover();

        return view('purchases.requisitions.show', compact('pr', 'approvalStatus', 'canApprove', 'nextApprover'));
    }

    /**
     * Show the form for editing the specified purchase requisition
     */
    public function edit(PurchaseRequisition $pr)
    {
        // Only allow editing if status is draft or if user is requester
        if (!$pr->canBeEdited()) {
            return back()->withErrors(['error' => 'Cannot edit purchase requisition in current status']);
        }

        $departments = Department::where('branch_id', auth()->user()->branch_id ?: 1)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $items = \App\Models\Inventory\Item::where('branch_id', auth()->user()->branch_id ?: 1)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('purchases.requisitions.edit', compact('pr', 'departments', 'items'));
    }

    /**
     * Update the specified purchase requisition
     */
    public function update(Request $request, PurchaseRequisition $pr)
    {
        // Only allow updating if status is draft or if user is requester
        if (!$pr->canBeEdited()) {
            return back()->withErrors(['error' => 'Cannot update purchase requisition in current status']);
        }

        // Get purchase settings
        $settings = [
            'require_cost_center' => SystemSetting::getValue('purchases_require_cost_center', true),
            'require_department' => SystemSetting::getValue('purchases_require_department', true),
        ];

        // Build validation rules based on settings
        $validationRules = [
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'total_amount' => 'required|numeric|min:0',
            'currency' => 'required|string|max:3',
            'priority' => 'required|in:low,medium,high,urgent',
            'expected_delivery_date' => 'nullable|date|after:today',
            'items' => 'required|array|min:1',
            'items.*.item_name' => 'required|string|max:255',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.specifications' => 'nullable|string',
            'items.*.notes' => 'nullable|string',
        ];

        // Add conditional validation based on settings
        if ($settings['require_department']) {
            $validationRules['department_id'] = 'required|exists:departments,id';
        }
        
        if ($settings['require_cost_center']) {
            $validationRules['cost_center'] = 'required|string|max:100';
        }

        $validated = $request->validate($validationRules);

        try {
            DB::beginTransaction();

            // Update PR
            $pr->update([
                'title' => $validated['title'],
                'description' => $validated['description'],
                'department_id' => $validated['department_id'] ?? null,
                'cost_center' => $validated['cost_center'] ?? null,
                'total_amount' => $validated['total_amount'],
                'currency' => $validated['currency'],
                'priority' => $validated['priority'],
                'expected_delivery_date' => $validated['expected_delivery_date'],
            ]);

            // Update PR items
            $pr->items()->delete(); // Remove existing items
            foreach ($validated['items'] as $item) {
                $pr->items()->create([
                    'inventory_item_id' => $item['inventory_item_id'] ?? null,
                    'item_name' => $item['item_name'],
                    'item_code' => $item['item_code'] ?? null,
                    'unit_of_measure' => $item['unit_of_measure'] ?? 'pieces',
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'total_amount' => $item['quantity'] * $item['unit_price'],
                    'specifications' => $item['specifications'] ?? null,
                    'notes' => $item['notes'] ?? null,
                ]);
            }

            DB::commit();

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Purchase requisition updated successfully!',
                    'redirect_url' => route('purchases.requisitions.show', $pr)
                ]);
            }

            return redirect()->route('purchases.requisitions.show', $pr)
                ->with('success', 'Purchase requisition updated successfully!');

        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Failed to update purchase requisition: ' . $e->getMessage());
            
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to update purchase requisition. Please try again.'
                ], 500);
            }

            return back()->withErrors(['error' => 'Failed to update purchase requisition. Please try again.'])->withInput();
        }
    }

    /**
     * Approve a purchase requisition
     */
    public function approve(Request $request, PurchaseRequisition $pr)
    {
        try {
            $result = $pr->processApproval(auth()->user(), $request->comments);

            if ($result === 'fully_approved') {
                return redirect()->route('purchases.requisitions.show', $pr)
                    ->with('success', 'Purchase requisition fully approved!');
            } else {
                return redirect()->route('purchases.requisitions.show', $pr)
                    ->with('success', 'Purchase requisition approved. Waiting for next level approval.');
            }

        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Reject a purchase requisition
     */
    public function reject(Request $request, PurchaseRequisition $pr)
    {
        $request->validate([
            'rejection_reason' => 'required|string|max:500'
        ]);

        $pr->update([
            'status' => PurchaseRequisition::STATUS_REJECTED,
            'rejection_reason' => $request->rejection_reason,
            'rejected_by' => auth()->id(),
            'rejected_at' => now(),
        ]);

        // TODO: Notify requester of rejection

        return redirect()->route('purchases.requisitions.show', $pr)
            ->with('success', 'Purchase requisition rejected.');
    }

    /**
     * Submit a draft PR for approval
     */
    public function submit(PurchaseRequisition $pr)
    {
        if ($pr->status !== PurchaseRequisition::STATUS_DRAFT) {
            return back()->withErrors(['error' => 'Only draft PRs can be submitted']);
        }

        if ($pr->requester_id !== auth()->id()) {
            return back()->withErrors(['error' => 'Only the requester can submit the PR']);
        }

        // Check if approval is required
        if ($this->approvalService->isApprovalRequired($pr->total_amount)) {
            $pr->update(['status' => PurchaseRequisition::STATUS_PENDING_APPROVAL]);
            
            // Notify first approver
            $nextApprover = $this->approvalService->getNextApprover($pr, 0);
            if ($nextApprover) {
                // TODO: Send notification
                \Log::info("PR {$pr->pr_number} submitted for approval to {$nextApprover->name}");
            }
        } else {
            $pr->update(['status' => PurchaseRequisition::STATUS_FULLY_APPROVED]);
        }

        return redirect()->route('purchases.requisitions.show', $pr)
            ->with('success', 'Purchase requisition submitted for approval!');
    }

    /**
     * Generate RFQs for approved PR
     */
    public function generateRFQs(Request $request, PurchaseRequisition $pr)
    {
        // Check if PR is fully approved
        if ($pr->status !== PurchaseRequisition::STATUS_FULLY_APPROVED) {
            return back()->withErrors(['error' => 'Purchase requisition must be fully approved before generating RFQs']);
        }

        try {
            $supplierIds = $request->input('supplier_ids');
            
            $rfqs = $this->rfqService->generateRFQsFromPR($pr, $supplierIds);

            return redirect()->route('purchases.requisitions.show', $pr)
                ->with('success', "RFQs generated and emails sent to " . count($rfqs) . " suppliers successfully!");

        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'Failed to generate RFQs: ' . $e->getMessage()]);
        }
    }

    /**
     * Show RFQ generation form
     */
    public function showRFQForm(PurchaseRequisition $pr)
    {
        // Check if PR is fully approved
        if ($pr->status !== PurchaseRequisition::STATUS_FULLY_APPROVED) {
            return back()->withErrors(['error' => 'Purchase requisition must be fully approved before generating RFQs']);
        }

        $suppliers = Supplier::active()->get();

        return view('purchases.requisitions.generate-rfq', compact('pr', 'suppliers'));
    }

    /**
     * Display pending approvals for the current user
     */
    public function pendingApprovals()
    {
        $pendingPRs = PurchaseRequisition::with(['requester', 'department'])
            ->where('status', PurchaseRequisition::STATUS_PENDING_APPROVAL)
            ->get()
            ->filter(function ($pr) {
                return $pr->canUserApprove(auth()->user());
            });

        return view('purchases.requisitions.pending-approvals', compact('pendingPRs'));
    }

    /**
     * Export purchase requisition as PDF
     */
    public function exportPDF(PurchaseRequisition $pr)
    {
        $approvalStatus = $pr->getApprovalStatus();
        
        $pdf = \PDF::loadView('purchases.requisitions.pdf', [
            'pr' => $pr,
            'approvalStatus' => $approvalStatus
        ]);
        
        return $pdf->download("PR-{$pr->pr_number}.pdf");
    }

    /**
     * Check budget availability
     */
    private function checkBudgetAvailability($budgetCenter, $amount)
    {
        // TODO: Implement budget checking logic
        // This would typically check against budget allocations
        return true; // Placeholder
    }

    /**
     * Determine purchase type based on amount and settings
     */
    private function determinePurchaseType($amount, $settings)
    {
        // Very small direct purchases (below minimum threshold)
        $directThreshold = $settings['direct_purchase_threshold'] ?? 100000; // 100,000 TZS
        
        if ($amount < $directThreshold) {
            return 'direct';
        }
        
        // Large purchases requiring tender
        if ($settings['tender_enabled'] && $amount >= $settings['tender_threshold']) {
            return 'tender';
        }
        
        // All other purchases go through RFQ (default)
        return 'rfq';
    }

    /**
     * Determine initial status based on settings and requirements
     */
    private function determineInitialStatus($pr, $settings)
    {
        // Check if approval is required
        if ($this->approvalService->isApprovalRequired($pr->total_amount)) {
            return 'pending_approval';
        }

        // After approval, determine next step based on purchase type
        return match($pr->purchase_type) {
            'tender' => 'pending_tender_creation',
            'rfq' => 'pending_rfq_creation',
            'direct' => 'approved', // Direct purchases can proceed to PO creation
            default => 'pending_rfq_creation' // Default to RFQ for safety
        };
    }

    /**
     * Initiate approval workflow
     */
    private function initiateApprovalWorkflow($pr)
    {
        $nextApprover = $this->approvalService->getNextApprover($pr, 0);
        
        if ($nextApprover) {
            // Send notification based on settings
            if (SystemSetting::getValue('purchases_email_notifications', true)) {
                // TODO: Send email notification
                \Log::info("Email notification sent to {$nextApprover->name} for PR {$pr->pr_number}");
            }

            if (SystemSetting::getValue('purchases_in_app_notifications', true)) {
                // TODO: Send in-app notification
                \Log::info("In-app notification sent to {$nextApprover->name} for PR {$pr->pr_number}");
            }
        }
    }
} 