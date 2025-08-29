<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\PurchaseRequisition;
use App\Models\Supplier;
use App\Models\RequestForQuotation;

class PurchaseController extends Controller
{
    public function index()
    {
        try {
            $stats = [
                'total_requisitions' => PurchaseRequisition::count(),
                'pending_approvals' => PurchaseRequisition::where('status', 'pending_approval')->count(),
                'approved_requisitions' => PurchaseRequisition::where('status', 'approved')->count(),
                'fully_approved_count' => PurchaseRequisition::where('status', 'fully_approved')->count(),
                'total_suppliers' => Supplier::count(),
                'active_rfqs' => RequestForQuotation::where('status', 'sent')->count(),
                'active_tenders' => 0, // TODO: Add when tender model is created
                'active_pos' => 0, // TODO: Add when purchase order model is created
                'pending_invoices' => 0, // TODO: Add when purchase invoice model is created
                'cash_purchases' => 0, // TODO: Add when cash purchase model is created
                'pending_receipts' => 0, // TODO: Add when goods receipt model is created
                'pending_bills' => 0, // TODO: Add when bill model is created
            ];

            $recentRequisitions = PurchaseRequisition::with(['requester', 'department'])
                ->latest()
                ->take(5)
                ->get();

            $pendingApprovals = PurchaseRequisition::with(['requester', 'department'])
                ->where('status', 'pending_approval')
                ->latest()
                ->take(5)
                    ->get();
        } catch (\Exception $e) {
            // If tables don't exist or other database errors, provide default values
        $stats = [
                'total_requisitions' => 0,
                'pending_approvals' => 0,
                'approved_requisitions' => 0,
                'fully_approved_count' => 0,
                'total_suppliers' => 0,
                'active_rfqs' => 0,
                'active_tenders' => 0,
                'active_pos' => 0,
                'pending_invoices' => 0,
                'cash_purchases' => 0,
                'pending_receipts' => 0,
                'pending_bills' => 0,
            ];
            $recentRequisitions = collect();
            $pendingApprovals = collect();
        }

        return view('purchases.index', compact('stats', 'recentRequisitions', 'pendingApprovals'));
    }
}
