<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Bill;
use App\Models\Supplier;
use App\Models\Purchase\PurchaseQuotation;
use Illuminate\Support\Facades\Auth;

class PurchaseController extends Controller
{
    /**
     * Display a listing of purchases.
     */
    public function index()
    {
        $user = Auth::user();
        
        // Get bills (bill purchases)
        $bills = Bill::with(['supplier', 'user', 'branch'])
            ->whereHas('branch', function ($query) use ($user) {
                $query->where('company_id', $user->company_id);
            })
            ->when($user->branch_id, function ($query) use ($user) {
                return $query->where('branch_id', $user->branch_id);
            })
            ->orderBy('date', 'desc')
            ->get();

        // Get purchase quotations if the table exists
        $quotations = collect();
        try {
            if (class_exists('App\Models\Purchase\PurchaseQuotation')) {
                $quotations = PurchaseQuotation::with(['supplier', 'user', 'branch'])
                    ->whereHas('branch', function ($query) use ($user) {
                        $query->where('company_id', $user->company_id);
                    })
                    ->when($user->branch_id, function ($query) use ($user) {
                        return $query->where('branch_id', $user->branch_id);
                    })
                    ->orderBy('start_date', 'desc')
                    ->get();
            }
        } catch (\Exception $e) {
            // If there's an error (table doesn't exist, etc.), just use empty collection
            $quotations = collect();
        }

        // Calculate statistics
        $stats = [
            'total_bills' => $bills->count(),
            'paid_bills' => $bills->where('status', 'paid')->count(),
            'pending_bills' => $bills->where('status', 'pending')->count(),
            'overdue_bills' => $bills->where('status', 'overdue')->count(),
            'total_quotations' => $quotations->count(),
            'pending_quotations' => $quotations->where('status', 'pending')->count(),
            'approved_quotations' => $quotations->where('status', 'approved')->count(),
        ];

        return view('purchases.index', compact('bills', 'quotations', 'stats'));
    }
}
