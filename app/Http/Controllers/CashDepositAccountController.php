<?php

namespace App\Http\Controllers;

use App\Models\CashDepositAccount;
use Illuminate\Http\Request;
use App\Models\ChartAccount;

class CashDepositAccountController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $cashDepositAccounts = CashDepositAccount::with('chartAccount')->latest()->paginate(10);

        return view('cash_deposit_accounts.index', compact('cashDepositAccounts'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        // Only chart accounts where class is liabilities (fix: use relationship chain)
        $chartAccounts = ChartAccount::whereHas('accountClassGroup.accountClass', function($q) {
            $q->where('name', 'Liabilities');
        })->get();
        return view('cash_deposit_accounts.create', compact('chartAccounts'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|unique:cash_deposit_accounts,name',
            'chart_account_id' => 'nullable|exists:chart_accounts,id',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        CashDepositAccount::create($validated);

        return redirect()->route('cash_deposit_accounts.index')
                         ->with('success', 'Cash Collateral Type created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(CashDepositAccount $cashDepositAccount)
    {
        $cashDepositAccount->load('chartAccount'); // eager load relationship

        return view('cash_deposit_accounts.show', [
            'cashDepositAccount' => $cashDepositAccount
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(CashDepositAccount $cashDepositAccount)
    {
        // Only chart accounts where class is liabilities (fix: use relationship chain)
        $chartAccounts = ChartAccount::whereHas('accountClassGroup.accountClass', function($q) {
            $q->where('name', 'Liabilities');
        })->get();
        return view('cash_deposit_accounts.edit', compact('cashDepositAccount', 'chartAccounts'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, CashDepositAccount $cashDepositAccount)
    {
        $validated = $request->validate([
            'name' => 'required|unique:cash_deposit_accounts,name,' . $cashDepositAccount->id,
            'chart_account_id' => 'nullable|exists:chart_accounts,id',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        $cashDepositAccount->update($validated);

        return redirect()->route('cash_deposit_accounts.index')
                         ->with('success', 'Cash Collateral Type updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(CashDepositAccount $cashDepositAccount)
    {
        $cashDepositAccount->delete();

        return redirect()->route('cash_deposit_accounts.index')
                         ->with('success', 'Cash Collateral Type deleted successfully.');
    }
}
