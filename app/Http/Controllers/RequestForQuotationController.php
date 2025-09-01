<?php

namespace App\Http\Controllers;

use App\Models\RequestForQuotation;
use App\Models\Supplier;
use App\Models\PurchaseRequisition;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Yajra\DataTables\Facades\DataTables;

class RequestForQuotationController extends Controller
{
    /**
     * Display a listing of RFQs that have been sent to suppliers
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        
        if ($request->ajax()) {
            \Log::info('RFQ AJAX Request received', [
                'user_id' => $user->id,
                'company_id' => $user->company_id,
                'branch_id' => $user->branch_id,
                'request_data' => $request->all()
            ]);
            
            $query = RequestForQuotation::with(['supplier', 'purchaseRequisition', 'sentBy'])
                ->where('company_id', $user->company_id)
                ->when($user->branch_id, function ($query) use ($user) {
                    return $query->where('branch_id', $user->branch_id);
                })
                ->where('status', '!=', RequestForQuotation::STATUS_DRAFT) // Exclude drafts
                ->whereNotNull('sent_at'); // Only show sent RFQs

            // Apply status filter if provided
            if ($request->has('status') && $request->status) {
                $query->where('status', $request->status);
            }

            // Apply supplier filter if provided
            if ($request->has('supplier_id') && $request->supplier_id) {
                $query->where('supplier_id', $request->supplier_id);
            }

            return datatables()->of($query)
                ->addColumn('rfq_number', function ($rfq) {
                    return '<a href="' . route('purchases.rfq.show', $rfq) . '" class="text-primary fw-bold">' . $rfq->rfq_number . '</a>';
                })
                ->addColumn('supplier_name', function ($rfq) {
                    return $rfq->supplier->name ?? 'N/A';
                })
                ->addColumn('pr_number', function ($rfq) {
                    return $rfq->purchaseRequisition->pr_number ?? 'N/A';
                })
                ->addColumn('title', function ($rfq) {
                    return $rfq->title;
                })
                ->addColumn('total_value', function ($rfq) {
                    return number_format($rfq->total_estimated_value, 2) . ' ' . $rfq->currency;
                })
                ->addColumn('status_badge', function ($rfq) {
                    return '<span class="' . $rfq->getStatusBadgeClass() . '">' . ucfirst($rfq->status) . '</span>';
                })
                ->addColumn('sent_date', function ($rfq) {
                    return $rfq->sent_at ? $rfq->sent_at->format('M d, Y') : 'N/A';
                })
                ->addColumn('deadline', function ($rfq) {
                    return $rfq->submission_deadline ? $rfq->submission_deadline->format('M d, Y') : 'N/A';
                })
                ->addColumn('responses_count', function ($rfq) {
                    $count = $rfq->responses()->count();
                    return '<span class="badge bg-info">' . $count . '</span>';
                })
                ->addColumn('actions', function ($rfq) {
                    $actions = '<div class="btn-group" role="group">';
                    $actions .= '<a href="' . route('purchases.rfq.show', $rfq) . '" class="btn btn-sm btn-outline-primary" title="View"><i class="bx bx-show"></i></a>';
                    
                    if ($rfq->status === RequestForQuotation::STATUS_SENT) {
                        $actions .= '<a href="' . route('purchases.rfq.responses', $rfq) . '" class="btn btn-sm btn-outline-info" title="View Responses"><i class="bx bx-message-square-detail"></i></a>';
                    }
                    
                    if ($rfq->status === RequestForQuotation::STATUS_RESPONDED) {
                        $actions .= '<a href="' . route('purchases.rfq.evaluate', $rfq) . '" class="btn btn-sm btn-outline-success" title="Evaluate Responses"><i class="bx bx-check-circle"></i></a>';
                    }
                    
                    $actions .= '</div>';
                    return $actions;
                })
                ->rawColumns(['rfq_number', 'status_badge', 'responses_count', 'actions'])
                ->make(true);
                
            \Log::info('RFQ DataTables response generated', [
                'total_records' => $query->count(),
                'response_type' => 'DataTables'
            ]);
        }

        // Get statistics
        $stats = [
            'total_sent' => RequestForQuotation::where('company_id', $user->company_id)
                ->when($user->branch_id, function ($query) use ($user) {
                    return $query->where('branch_id', $user->branch_id);
                })
                ->where('status', '!=', RequestForQuotation::STATUS_DRAFT)
                ->whereNotNull('sent_at')
                ->count(),
            'sent_count' => RequestForQuotation::where('company_id', $user->company_id)
                ->when($user->branch_id, function ($query) use ($user) {
                    return $query->where('branch_id', $user->branch_id);
                })
                ->where('status', RequestForQuotation::STATUS_SENT)
                ->whereNotNull('sent_at')
                ->count(),
            'responded_count' => RequestForQuotation::where('company_id', $user->company_id)
                ->when($user->branch_id, function ($query) use ($user) {
                    return $query->where('branch_id', $user->branch_id);
                })
                ->where('status', RequestForQuotation::STATUS_RESPONDED)
                ->whereNotNull('sent_at')
                ->count(),
            'awarded_count' => RequestForQuotation::where('company_id', $user->company_id)
                ->when($user->branch_id, function ($query) use ($user) {
                    return $query->where('branch_id', $user->branch_id);
                })
                ->where('status', RequestForQuotation::STATUS_AWARDED)
                ->whereNotNull('sent_at')
                ->count(),
        ];

        // Get suppliers for filter
        $suppliers = Supplier::where('company_id', $user->company_id)
            ->when($user->branch_id, function ($query) use ($user) {
                return $query->where('branch_id', $user->branch_id);
            })
            ->get();

        // Get status filter from request
        $statusFilter = $request->get('status');
        $supplierFilter = $request->get('supplier_id');

        return view('rfq.index', compact('stats', 'suppliers', 'statusFilter', 'supplierFilter'));
    }

    /**
     * Display the specified RFQ
     */
    public function show(RequestForQuotation $rfq)
    {
        $this->authorize('view', $rfq);

        $rfq->load(['supplier', 'purchaseRequisition', 'sentBy', 'items', 'responses.supplier']);

        return view('rfq.show', compact('rfq'));
    }

    /**
     * Show RFQ responses
     */
    public function responses(RequestForQuotation $rfq)
    {
        $this->authorize('view', $rfq);

        $rfq->load(['supplier', 'purchaseRequisition', 'responses.supplier', 'responses.items']);

        return view('rfq.responses', compact('rfq'));
    }

    /**
     * Show RFQ evaluation page
     */
    public function evaluate(RequestForQuotation $rfq)
    {
        $this->authorize('view', $rfq);

        $rfq->load(['supplier', 'purchaseRequisition', 'responses.supplier', 'responses.items']);

        return view('rfq.evaluate', compact('rfq'));
    }

    /**
     * Award RFQ to a supplier
     */
    public function award(Request $request, RequestForQuotation $rfq)
    {
        $this->authorize('update', $rfq);

        $request->validate([
            'supplier_quotation_id' => 'required|exists:supplier_quotations,id'
        ]);

        try {
            $rfq->update([
                'status' => RequestForQuotation::STATUS_AWARDED
            ]);

            // Update the winning quotation
            $winningQuotation = $rfq->responses()->find($request->supplier_quotation_id);
            if ($winningQuotation) {
                $winningQuotation->update(['status' => 'awarded']);
            }

            return redirect()->route('purchases.rfq.show', $rfq)
                ->with('success', 'RFQ has been awarded successfully!');

        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'Failed to award RFQ: ' . $e->getMessage()]);
        }
    }

    /**
     * Close RFQ
     */
    public function close(RequestForQuotation $rfq)
    {
        $this->authorize('update', $rfq);

        try {
            $rfq->update(['status' => RequestForQuotation::STATUS_CLOSED]);

            return redirect()->route('purchases.rfq.show', $rfq)
                ->with('success', 'RFQ has been closed successfully!');

        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'Failed to close RFQ: ' . $e->getMessage()]);
        }
    }

    /**
     * Cancel RFQ
     */
    public function cancel(RequestForQuotation $rfq)
    {
        $this->authorize('update', $rfq);

        try {
            $rfq->update(['status' => RequestForQuotation::STATUS_CANCELLED]);

            return redirect()->route('purchases.rfq.show', $rfq)
                ->with('success', 'RFQ has been cancelled successfully!');

        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'Failed to cancel RFQ: ' . $e->getMessage()]);
        }
    }
} 