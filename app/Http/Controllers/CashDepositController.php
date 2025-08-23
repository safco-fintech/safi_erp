<?php

namespace App\Http\Controllers;

use App\Models\CashDeposit;
use App\Models\Customer;
use App\Models\CashDepositAccount;
use App\Models\BankAccount;
use App\Models\Receipt;
use App\Models\ReceiptItem;
use App\Models\Payment;
use App\Models\PaymentItem;
use App\Models\GlTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Vinkla\Hashids\Facades\Hashids;
use App\Helpers\SmsHelper;
use App\Models\SystemSetting;

class CashDepositController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            try {
                // Handle request for getting first deposit for a specific customer
                if ($request->has('get_first_deposit') && $request->customer_id) {
                    $firstDeposit = CashDeposit::where('customer_id', $request->customer_id)
                        ->where('branch_id', Auth::user()->branch_id)
                        ->where('company_id', Auth::user()->company_id)
                        ->first();
                    
                    if ($firstDeposit) {
                        return response()->json([
                            'data' => [[
                                'hash_id' => $firstDeposit->hash_id,
                                'customer_id' => $firstDeposit->customer_id
                            ]]
                        ]);
                    } else {
                        return response()->json(['data' => []]);
                    }
                }

                // Handle request for getting encoded customer ID
                if ($request->has('get_encoded_id') && $request->customer_id) {
                    return response()->json([
                        'encoded_id' => Hashids::encode($request->customer_id)
                    ]);
                }

                // Group cash deposits by customer and calculate total balance
                $customerDeposits = CashDeposit::select(
                    'cash_deposits.customer_id',
                    'customers.name as customer_name',
                    'customers.phone as customer_phone',
                    DB::raw('SUM(cash_deposits.amount) as total_balance'),
                    DB::raw('COUNT(cash_deposits.id) as deposit_count'),
                    DB::raw('MAX(cash_deposits.created_at) as last_updated')
                )
                ->join('customers', 'cash_deposits.customer_id', '=', 'customers.id')
                ->where('cash_deposits.branch_id', Auth::user()->branch_id)
                ->where('cash_deposits.company_id', Auth::user()->company_id)
                ->groupBy('cash_deposits.customer_id', 'customers.name', 'customers.phone')
                ->having('total_balance', '>', 0);

                return datatables()->of($customerDeposits)
                ->addColumn('customer_id', function ($customerDeposit) {
                    return $customerDeposit->customer_id;
                })
                ->addColumn('actions', function ($customerDeposit) {
                    $actions = '';
                    $encodedCustomerId = Hashids::encode($customerDeposit->customer_id);
                    
                    // View Transactions button
                    if (auth()->user()->can('view cash deposit details')) {
                        $actions .= '<a href="' . route('cash_deposits.customer_transactions', $encodedCustomerId) . '" class="btn btn-sm btn-outline-info me-1" title="View Transactions">View Transactions</a>';
                    }
                    
                    // Deposit button
                    if (auth()->user()->can('deposit cash deposit')) {
                        // Get customer's most recent deposit type
                        $lastDeposit = CashDeposit::where('customer_id', $customerDeposit->customer_id)
                            ->where('branch_id', Auth::user()->branch_id)
                            ->where('company_id', Auth::user()->company_id)
                            ->orderBy('created_at', 'desc')
                            ->first();
                        
                        $typeParam = '';
                        if ($lastDeposit) {
                            $typeParam = '&type_id=' . Hashids::encode($lastDeposit->type_id);
                        }
                        
                        $actions .= '<a href="' . route('cash_deposits.create') . '?customer_id=' . Hashids::encode($customerDeposit->customer_id) . $typeParam . '" class="btn btn-sm btn-primary me-1" title="Deposit">Deposit</a>';
                    }
                    
                    // Withdraw button
                    if (auth()->user()->can('withdraw cash deposit')) {
                        $actions .= '<button type="button" class="btn btn-sm btn-success me-1 withdraw-btn" data-customer-id="' . $customerDeposit->customer_id . '" data-customer-name="' . $customerDeposit->customer_name . '" title="Withdraw">Withdraw</button>';
                    }
                    
                    return $actions;
                })
                ->addColumn('formatted_balance', function ($customerDeposit) {
                    return number_format($customerDeposit->total_balance, 2);
                })
                ->addColumn('formatted_date', function ($customerDeposit) {
                    return \Carbon\Carbon::parse($customerDeposit->last_updated)->format('Y-m-d');
                })
                ->addColumn('customer_info', function ($customerDeposit) {
                    $info = '<strong>' . $customerDeposit->customer_name . '</strong>';
                    if ($customerDeposit->customer_phone) {
                        $info .= '<br><small class="text-muted">' . $customerDeposit->customer_phone . '</small>';
                    }
                    return $info;
                })
                ->rawColumns(['actions', 'customer_info'])
                ->make(true);
            } catch (\Exception $e) {
                return response()->json([
                    'error' => 'Database error: ' . $e->getMessage()
                ], 500);
            }
        }

        return view('cash_deposits.index');
    }

    public function create(Request $request)
    {
        // Check if user has permission to create cash deposits
        if (!auth()->user()->can('create cash deposit')) {
            abort(403, 'You do not have permission to create cash deposits.');
        }

        $customers = Customer::where('branch_id', Auth::user()->branch_id)
            ->where('company_id', Auth::user()->company_id)
            ->get();

        $types = CashDepositAccount::where('is_active', true)->get();
        $bankAccounts = BankAccount::all();

        // Get the customer_id from the request if provided
        $selectedCustomerId = $request->get('customer_id');
        $selectedTypeId = $request->get('type_id');
        
        // Decode customer hash ID if provided
        if ($selectedCustomerId) {
            $decoded = Hashids::decode($selectedCustomerId);
            if (!empty($decoded)) {
                $selectedCustomerId = $decoded[0];
            }
        }
        
        // Decode type hash ID if provided
        if ($selectedTypeId) {
            $decoded = Hashids::decode($selectedTypeId);
            if (!empty($decoded)) {
                $selectedTypeId = $decoded[0];
            }
        }
        
        // If customer is selected but no type specified, get their most recent type
        if ($selectedCustomerId && !$selectedTypeId) {
            // Get the customer's most recently used deposit type
            $lastDeposit = CashDeposit::where('customer_id', $selectedCustomerId)
                ->where('branch_id', Auth::user()->branch_id)
                ->where('company_id', Auth::user()->company_id)
                ->orderBy('created_at', 'desc')
                ->first();
            
            if ($lastDeposit) {
                $selectedTypeId = $lastDeposit->type_id;
            } else {
                // If no previous deposits, select the first active type
                $firstType = CashDepositAccount::where('is_active', true)->first();
                if ($firstType) {
                    $selectedTypeId = $firstType->id;
                }
            }
        }

        return view('cash_deposits.create', compact('customers', 'types', 'bankAccounts', 'selectedCustomerId', 'selectedTypeId'));
    }

    public function store(Request $request)
    {
        // Check if user has permission to create cash deposits
        if (!auth()->user()->can('create cash deposit')) {
            abort(403, 'You do not have permission to create cash deposits.');
        }

        // Log the incoming request data
        \Log::info('Cash deposit store request data:', $request->all());

        $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'type_id' => 'required|exists:cash_deposit_accounts,id',
            'bank_account_id' => 'required|exists:bank_accounts,id',
            'deposit_date' => 'required|date',
            'amount' => 'required|numeric|min:0.01',
            'notes' => 'nullable|string|max:500',
        ]);

        try {
            return DB::transaction(function () use ($request) {
                $user = Auth::user();
                
                // Create the cash deposit first
                $cashDeposit = CashDeposit::create([
                    'customer_id' => $request->customer_id,
                    'type_id' => $request->type_id,
                    'amount' => $request->amount,
                    'branch_id' => $user->branch_id,
                    'company_id' => $user->company_id,
                ]);

                // Load the cash deposit with relationships
                $cashDeposit->load(['customer', 'type']);
                $bankAccount = BankAccount::findOrFail($request->bank_account_id);
                
                $notes = $request->notes ?: "Being deposit for {$cashDeposit->type->name}, paid by {$cashDeposit->customer->name}, TSHS {$request->amount}";

                // Create receipt
                $receipt = Receipt::create([
                    'reference' => $cashDeposit->id,
                    'reference_type' => 'Deposit',
                    'reference_number' => null,
                    'amount' => $request->amount,
                    'date' => $request->deposit_date,
                    'description' => $notes,
                    'user_id' => $user->id,
                    'bank_account_id' => $bankAccount->id,
                    'customer_id' => $cashDeposit->customer_id,
                    'branch_id' => $user->branch_id,
                    'approved' => true,
                    'approved_by' => $user->id,
                    'approved_at' => now(),
                ]);

                // Create receipt item
                ReceiptItem::create([
                    'receipt_id' => $receipt->id,
                    'chart_account_id' => $cashDeposit->type->chart_account_id,
                    'amount' => $request->amount,
                    'description' => $notes,
                ]);

                // GL Transactions

                // Debit: Bank Account
                GlTransaction::create([
                    'chart_account_id' => $bankAccount->chart_account_id,
                    'customer_id' => $cashDeposit->customer_id,
                    'amount' => $request->amount,
                    'nature' => 'debit',
                    'transaction_id' => $receipt->id,
                    'transaction_type' => 'receipt',
                    'date' => $request->deposit_date,
                    'description' => $notes,
                    'branch_id' => $user->branch_id,
                    'user_id' => $user->id,
                ]);

                // Credit: Cash Deposit Account
                GlTransaction::create([
                    'chart_account_id' => $cashDeposit->type->chart_account_id,
                    'customer_id' => $cashDeposit->customer_id,
                    'amount' => $request->amount,
                    'nature' => 'credit',
                    'transaction_id' => $receipt->id,
                    'transaction_type' => 'receipt',
                    'date' => $request->deposit_date,
                    'description' => $notes,
                    'branch_id' => $user->branch_id,
                    'user_id' => $user->id,
                ]);

                // Send SMS to customer after successful deposit
                if ($cashDeposit->customer && $cashDeposit->customer->phone1) {
                    $smsMessage = "Cash deposit created successfully. Amount: TSHS" . number_format($request->amount, 2);
                    $this->sendSms($cashDeposit->customer->phone1, $smsMessage);
                }

                \Log::info('Cash deposit created successfully with ID:', ['id' => $cashDeposit->id]);

                if ($request->ajax()) {
                    return response()->json([
                        'success' => true,
                        'message' => 'Cash Deposit created successfully. Amount: TSHS' . number_format($request->amount, 2),
                        'id' => $cashDeposit->id
                    ]);
                }

                return redirect()->route('cash_deposits.index')
                    ->with('success', 'Cash Deposit created successfully. Amount: TSHS' . number_format($request->amount, 2));
            });
        } catch (\Exception $e) {
            \Log::error('Error creating cash deposit:', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'request_data' => $request->all()
            ]);
            
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to create cash deposit: ' . $e->getMessage()
                ], 500);
            }
            
            return redirect()->back()
                ->withErrors(['error' => 'Failed to create cash deposit: ' . $e->getMessage()])
                ->withInput();
        } catch (\Illuminate\Validation\ValidationException $e) {
            \Log::error('Validation error creating cash deposit:', [
                'errors' => $e->errors(),
                'request_data' => $request->all()
            ]);
            
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $e->errors()
                ], 422);
            }
            
            return redirect()->back()
                ->withErrors($e->errors())
                ->withInput();
        }
    }

    /////////////////////////////SHOW CASH DEPOSIT TRANACTIONS ///////////////////
    public function show(CashDeposit $CashDeposit)
    {
        $cashDeposit = $CashDeposit->load(['customer', 'type']);

        $this->authorizeUserAccess($cashDeposit);

        //////////////////// GET DEPOSIT TRANSACTION FOR CASH DEPOSIT OF CUSTOMER(RECIEPTS)////////////////////////////////////////////
        $deposits = Receipt::where('reference', $cashDeposit->id)
            ->where('reference_type', 'Deposit')
            ->with(['bankAccount', 'user'])
            ->get()
            ->map(function ($receipt) {
                return [
                    'id' => $receipt->id,
                    'date' => $receipt->date,
                    'description' => $receipt->description,
                    'amount' => $receipt->amount,
                    'type' => 'Deposit',
                    'transaction_type' => 'receipt',
                    'bank_account' => $receipt->bankAccount->name ?? 'N/A',
                    'user' => $receipt->user->name ?? 'N/A',
                    'created_at' => $receipt->created_at,
                ];
            });

        // ////////GET WITHDRAWAL TRANSACTION FOR CASH DEPOSIT OF CUSTOMER(PAYMENTS) ////////////////
        $withdrawals = Payment::where('reference', $cashDeposit->id)
            ->where('reference_type', 'Withdrawal')
            ->with(['bankAccount', 'user'])
            ->get()
            ->map(function ($payment) {
                return [
                    'id' => $payment->id,
                    'date' => $payment->date,
                    'description' => $payment->description,
                    'amount' => $payment->amount,
                    'type' => 'Withdrawal',
                    'transaction_type' => 'payment',
                    'bank_account' => $payment->bankAccount->name ?? 'N/A',
                    'user' => $payment->user->name ?? 'N/A',
                    'created_at' => $payment->created_at,
                ];
            });

        // Combine and sort by date
        $transactions = $deposits->concat($withdrawals)->sortByDesc('date');

        // Calculate running balance
        $balance = 0;
        $transactions = $transactions->map(function ($transaction) use (&$balance) {
            if ($transaction['type'] === 'Deposit') {
                $balance += $transaction['amount'];
            } else {
                $balance -= $transaction['amount'];
            }
            $transaction['balance'] = $balance;
            return $transaction;
        });

        return view('cash_deposits.show', compact('cashDeposit', 'transactions'));
    }

    /**
     * Show all transactions for a specific customer
     */
    public function customerTransactions($encodedCustomerId)
    {
        $customerId = Hashids::decode($encodedCustomerId)[0] ?? null;

        if (!$customerId) {
            abort(404, 'Invalid Customer ID.');
        }

        $customer = Customer::findOrFail($customerId);
        
        // Check if user has access to this customer's branch
        if ($customer->branch_id != Auth::user()->branch_id || $customer->company_id != Auth::user()->company_id) {
            abort(403, 'You do not have access to this customer.');
        }

        // Get all cash deposits for this customer
        $cashDeposits = CashDeposit::where('customer_id', $customerId)
            ->where('branch_id', Auth::user()->branch_id)
            ->where('company_id', Auth::user()->company_id)
            ->with('type')
            ->get();

        // Get all deposit transactions (receipts)
        $deposits = Receipt::whereIn('reference', $cashDeposits->pluck('id'))
            ->where('reference_type', 'Deposit')
            ->with(['bankAccount', 'user'])
            ->get()
            ->map(function ($receipt) use ($cashDeposits) {
                $cashDeposit = $cashDeposits->where('id', $receipt->reference)->first();
                return [
                    'id' => $receipt->id,
                    'hash_id' => Hashids::encode($receipt->id),
                    'date' => $receipt->date,
                    'description' => $receipt->description,
                    'amount' => $receipt->amount,
                    'type' => 'Deposit',
                    'transaction_type' => 'receipt',
                    'bank_account' => $receipt->bankAccount->name ?? 'N/A',
                    'user' => $receipt->user->name ?? 'N/A',
                    'created_at' => $receipt->created_at,
                    'deposit_type' => $cashDeposit ? $cashDeposit->type->name : 'N/A',
                ];
            });

        // Get all withdrawal transactions (payments)
        $withdrawals = Payment::whereIn('reference', $cashDeposits->pluck('id'))
            ->where('reference_type', 'Withdrawal')
            ->with(['bankAccount', 'user'])
            ->get()
            ->map(function ($payment) use ($cashDeposits) {
                $cashDeposit = $cashDeposits->where('id', $payment->reference)->first();
                return [
                    'id' => $payment->id,
                    'hash_id' => Hashids::encode($payment->id),
                    'date' => $payment->date,
                    'description' => $payment->description,
                    'amount' => $payment->amount,
                    'type' => 'Withdrawal',
                    'transaction_type' => 'payment',
                    'bank_account' => $payment->bankAccount->name ?? 'N/A',
                    'user' => $payment->user->name ?? 'N/A',
                    'created_at' => $payment->created_at,
                    'deposit_type' => $cashDeposit ? $cashDeposit->type->name : 'N/A',
                ];
            });

        // Combine and sort by date
        $transactions = $deposits->concat($withdrawals)->sortByDesc('date');

        // Calculate running balance
        $balance = 0;
        $transactions = $transactions->map(function ($transaction) use (&$balance) {
            if ($transaction['type'] === 'Deposit') {
                $balance += $transaction['amount'];
            } else {
                $balance -= $transaction['amount'];
            }
            $transaction['balance'] = $balance;
            return $transaction;
        });

        // Calculate total balance
        $totalBalance = $cashDeposits->sum('amount');

        // Get the customer's most used deposit type for the "New Deposit" button
        $mostUsedTypeId = null;
        if ($cashDeposits->count() > 0) {
            $typeUsage = $cashDeposits->groupBy('type_id')->map->count();
            $mostUsedTypeId = $typeUsage->sortDesc()->keys()->first();
        }

        return view('cash_deposits.customer_transactions', compact('customer', 'transactions', 'totalBalance', 'cashDeposits', 'mostUsedTypeId'));
    }

    /**
     * DataTable for customer transactions
     */
    public function customerTransactionsDataTable($encodedCustomerId)
    {
        $customerId = Hashids::decode($encodedCustomerId)[0] ?? null;

        if (!$customerId) {
            abort(404, 'Invalid Customer ID.');
        }

        $customer = Customer::findOrFail($customerId);
        
        // Check if user has access to this customer's branch
        if ($customer->branch_id != Auth::user()->branch_id || $customer->company_id != Auth::user()->company_id) {
            abort(403, 'You do not have access to this customer.');
        }

        // Get all cash deposits for this customer
        $cashDeposits = CashDeposit::where('customer_id', $customerId)
            ->where('branch_id', Auth::user()->branch_id)
            ->where('company_id', Auth::user()->company_id)
            ->with('type')
            ->get();

        // Get all deposit transactions (receipts)
        $deposits = Receipt::whereIn('reference', $cashDeposits->pluck('id'))
            ->where('reference_type', 'Deposit')
            ->with(['bankAccount', 'user'])
            ->get();

        // Get all withdrawal transactions (payments)
        $withdrawals = Payment::whereIn('reference', $cashDeposits->pluck('id'))
            ->where('reference_type', 'Withdrawal')
            ->with(['bankAccount', 'user'])
            ->get();

        // Combine and sort by date
        $transactions = $deposits->concat($withdrawals)->sortByDesc('date');

        return datatables()->of($transactions)
            ->addColumn('transaction_type', function ($transaction) {
                return $transaction instanceof Receipt ? 'receipt' : 'payment';
            })
            ->addColumn('type', function ($transaction) {
                return $transaction instanceof Receipt ? 'Deposit' : 'Withdrawal';
            })
            ->addColumn('type_badge', function ($transaction) {
                if ($transaction instanceof Receipt) {
                    return '<span class="badge bg-success">Deposit</span>';
                } else {
                    return '<span class="badge bg-danger">Withdrawal</span>';
                }
            })
            ->addColumn('formatted_date', function ($transaction) {
                return $transaction->date->format('M d, Y');
            })
            ->addColumn('formatted_amount', function ($transaction) {
                $formattedAmount = number_format($transaction->amount, 2);
                if ($transaction instanceof Receipt) {
                    return '<span class="text-success">+' . $formattedAmount . '</span>';
                } else {
                    return '<span class="text-danger">-' . $formattedAmount . '</span>';
                }
            })
            ->addColumn('deposit_type', function ($transaction) use ($cashDeposits) {
                $cashDeposit = $cashDeposits->where('id', $transaction->reference)->first();
                return $cashDeposit ? $cashDeposit->type->name : 'N/A';
            })
            ->addColumn('bank_account', function ($transaction) {
                return $transaction->bankAccount->name ?? 'N/A';
            })
            ->addColumn('user_name', function ($transaction) {
                return $transaction->user->name ?? 'N/A';
            })
            ->addColumn('hash_id', function ($transaction) {
                return Hashids::encode($transaction->id);
            })
            ->addColumn('actions', function ($transaction) {
                $actions = '';
                $hashId = Hashids::encode($transaction->id);
                
                // Edit button for receipts (deposits)
                if ($transaction instanceof Receipt && auth()->user()->can('edit cash deposit')) {
                    $actions .= '<a href="' . route('receipts.edit', $hashId) . '" class="btn btn-sm btn-outline-warning me-1" title="Edit">Edit</a>';
                }
                
                // Edit button for payments (withdrawals)
                if ($transaction instanceof Payment && auth()->user()->can('edit cash deposit')) {
                    $actions .= '<a href="' . route('payments.edit', $hashId) . '" class="btn btn-sm btn-outline-warning me-1" title="Edit">Edit</a>';
                }
                
                // Delete button for receipts
                if ($transaction instanceof Receipt && auth()->user()->can('delete cash deposit')) {
                    $actions .= '<form action="' . route('receipts.destroy', $hashId) . '" method="POST" class="d-inline delete-form">';
                    $actions .= csrf_field() . method_field('DELETE');
                    $actions .= '<button type="submit" class="btn btn-sm btn-outline-danger" title="Delete" data-name="Deposit Transaction">Delete</button>';
                    $actions .= '</form>';
                }
                
                // Delete button for payments
                if ($transaction instanceof Payment && auth()->user()->can('delete cash deposit')) {
                    $actions .= '<form action="' . route('payments.destroy', $hashId) . '" method="POST" class="d-inline delete-form">';
                    $actions .= csrf_field() . method_field('DELETE');
                    $actions .= '<button type="submit" class="btn btn-sm btn-outline-danger" title="Delete" data-name="Withdrawal Transaction">Delete</button>';
                    $actions .= '</form>';
                }
                
                return $actions ?: '<span class="text-muted">No actions</span>';
            })
            ->rawColumns(['type_badge', 'formatted_amount', 'actions'])
            ->make(true);
    }

    public function edit(CashDeposit $CashDeposit)
    {
        $this->authorizeUserAccess($CashDeposit);

        $customers = Customer::where('branch_id', Auth::user()->branch_id)
            ->where('company_id', Auth::user()->company_id)
            ->get();

        $types = CashDepositAccount::where('is_active', true)->get();

        return view('cash_deposits.edit', [
            'cashDeposit' => $CashDeposit,
            'customers' => $customers,
            'types' => $types
        ]);
    }

    public function update(Request $request, CashDeposit $CashDeposit)
    {
        $this->authorizeUserAccess($CashDeposit);

        $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'type_id' => 'required|exists:cash_deposit_accounts,id',
        ]);

        try {
            return DB::transaction(function () use ($request, $CashDeposit) {
                $user = Auth::user();

                // Update cash deposit
                $data = $request->only(['customer_id', 'type_id']);
                $data['branch_id'] = $user->branch_id;
                $data['company_id'] = $user->company_id;

                $CashDeposit->update($data);

                // Get updated cash deposit with relationships
                $CashDeposit->refresh();
                $CashDeposit->load(['customer', 'type']);

                return redirect()->route('cash_deposits.index')->with('success', 'Cash Deposit updated successfully.');
            });
        } catch (\Exception $e) {
            return redirect()->back()
                ->withErrors(['error' => 'Failed to update cash deposit: ' . $e->getMessage()])
                ->withInput();
        }
    }

    public function destroy(CashDeposit $CashDeposit)
    {
        try {
            $this->authorizeUserAccess($CashDeposit);

            return DB::transaction(function () use ($CashDeposit) {
                // Delete related receipts first
                $receipts = Receipt::where('reference', $CashDeposit->id)
                    ->where('reference_type', 'Deposit')
                    ->get();
                
                foreach ($receipts as $receipt) {
                    // Delete GL transactions for this receipt
                    GlTransaction::where('transaction_id', $receipt->id)
                        ->where('transaction_type', 'receipt')
                        ->delete();
                    
                    // Delete receipt items
                    ReceiptItem::where('receipt_id', $receipt->id)->delete();
                    
                    // Delete the receipt
                    $receipt->delete();
                }

                // Delete related payments
                $payments = Payment::where('reference', $CashDeposit->id)
                    ->where('reference_type', 'Withdrawal')
                    ->get();
                
                foreach ($payments as $payment) {
                    // Delete GL transactions for this payment
                    GlTransaction::where('transaction_id', $payment->id)
                        ->where('transaction_type', 'payment')
                        ->delete();
                    
                    // Delete payment items
                    PaymentItem::where('payment_id', $payment->id)->delete();
                    
                    // Delete the payment
                    $payment->delete();
                }

                // Finally delete the cash deposit
                $CashDeposit->delete();

                if (request()->ajax()) {
                    return response()->json([
                        'success' => true,
                        'message' => 'Cash Deposit deleted successfully.'
                    ]);
                }

                return redirect()->route('cash_deposits.index')->with('success', 'Cash Deposit deleted successfully.');
            });
        } catch (\Exception $e) {
            if (request()->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to delete cash deposit: ' . $e->getMessage()
                ], 500);
            }

            return redirect()->back()->with('error', 'Failed to delete cash deposit: ' . $e->getMessage());
        }
    }

    // Optional helper method to ensure users can only access their branch/company records
    protected function authorizeUserAccess(CashDeposit $CashDeposit)
    {
        $user = Auth::user();

        // Check if user has the required permissions
        if (!$user->can('delete cash deposit')) {
            abort(403, 'You do not have permission to perform this action.');
        }

        // Check if the cash deposit belongs to the user's branch and company
        if ($CashDeposit->branch_id !== $user->branch_id || $CashDeposit->company_id !== $user->company_id) {
            abort(403, 'Unauthorized access. This record does not belong to your branch or company. Cash Deposit: Branch=' . $CashDeposit->branch_id . ', Company=' . $CashDeposit->company_id . ' | User: Branch=' . $user->branch_id . ', Company=' . $user->company_id);
        }
    }

    //////////////DEPOSIT FOR CASH DEPOSIT OF CUSTOMER/////////
    /**
     * Show the deposit form for cash deposit
     */
    public function deposit(Request $request, $encodedId)
    {
        // Check if user has permission to deposit cash deposits
        if (!auth()->user()->can('deposit cash deposit')) {
            abort(403, 'You do not have permission to deposit cash deposits.');
        }

        $id = Hashids::decode($encodedId)[0] ?? null;

        if (!$id) {
            abort(404, 'Invalid Cash Deposit ID.');
        }

        $deposit = CashDeposit::with('customer')->findOrFail($id);
        
        // Check if user has access to this deposit
        $this->authorizeUserAccess($deposit);
        
        $customer = $deposit->customer;
        $bankAccounts = BankAccount::all();

        \Log::info('Deposit page accessed:', [
            'encoded_id' => $encodedId,
            'decoded_id' => $id,
            'deposit_id' => $deposit->id,
            'customer_name' => $customer->name
        ]);

        return view('cash_deposits.deposit', compact('bankAccounts', 'customer', 'deposit'));
    }

    protected function sendSms($phone, $message)
    {
        SmsHelper::send($phone, $message);
    }

    /**
     * PROCESS CASH DEPOSIT FOR DEPOSIT OF CUSTOMER
     */
    public function depositStore(Request $request)
    {
        // Check if user has permission to deposit cash deposits
        if (!auth()->user()->can('deposit cash deposit')) {
            abort(403, 'You do not have permission to deposit cash deposits.');
        }

        \Log::info('Deposit store request data:', $request->all());

        $request->validate([
            'deposit_id' => 'required|string', // Still encoded, decode later
            'bank_account_id' => 'required|exists:bank_accounts,id',
            'deposit_date' => 'required|date',
            'amount' => 'required|numeric|min:0.01',
            'notes' => 'nullable|string|max:500',
        ]);

        try {
            return DB::transaction(function () use ($request) {
                // Decode Hashid
                $depositId = Hashids::decode($request->deposit_id)[0] ?? null;

                if (!$depositId) {
                    throw new \Exception('Invalid deposit ID.');
                }

                $user = Auth::user();
                $deposit = CashDeposit::with(['customer', 'type'])->findOrFail($depositId);
                $bankAccount = BankAccount::findOrFail($request->bank_account_id);
                $notes = "Being deposit for {$deposit->type->name}, paid by {$deposit->customer->name}, TSHS {$request->amount}";

                // Create receipt
                $receipt = Receipt::create([
                    'reference' => $depositId,
                    'reference_type' => 'Deposit',
                    'reference_number' => null,
                    'amount' => $request->amount,
                    'date' => $request->deposit_date,
                    'description' => $notes,
                    'user_id' => $user->id,
                    'bank_account_id' => $bankAccount->id,
                    'customer_id' => $deposit->customer_id,
                    'branch_id' => $user->branch_id,
                    'approved' => true,
                    'approved_by' => $user->id,
                    'approved_at' => now(),
                ]);

                // Create receipt item
                ReceiptItem::create([
                    'receipt_id' => $receipt->id,
                    'chart_account_id' => $deposit->type->chart_account_id,
                    'amount' => $request->amount,
                    'description' => $notes,
                ]);

                // GL Transactions

                // Debit: Bank Account
                GlTransaction::create([
                    'chart_account_id' => $bankAccount->chart_account_id,
                    'customer_id' => $deposit->customer_id,
                    'amount' => $request->amount,
                    'nature' => 'debit',
                    'transaction_id' => $receipt->id,
                    'transaction_type' => 'receipt',
                    'date' => $request->deposit_date,
                    'description' => $notes,
                    'branch_id' => $user->branch_id,
                    'user_id' => $user->id,
                ]);

                // Credit: Cash Deposit Account
                GlTransaction::create([
                    'chart_account_id' => $deposit->type->chart_account_id,
                    'customer_id' => $deposit->customer_id,
                    'amount' => $request->amount,
                    'nature' => 'credit',
                    'transaction_id' => $receipt->id,
                    'transaction_type' => 'receipt',
                    'date' => $request->deposit_date,
                    'description' => $notes,
                    'branch_id' => $user->branch_id,
                    'user_id' => $user->id,
                ]);

                // Update deposit amount
                $deposit->increment('amount', $request->amount);

                // Send SMS to customer after successful deposit
                if ($deposit->customer && $deposit->customer->phone1) {
                    $smsMessage = "Cash deposit deposit processed successfully. Amount: TSHS" . number_format($request->amount, 2);
                    $this->sendSms($deposit->customer->phone1, $smsMessage);
                }

                return redirect()->route('customers.show', Hashids::encode($deposit->customer_id))
                    ->with('success', 'Cash deposit deposit processed successfully. Amount: TSHS' . number_format($request->amount, 2));
            });
        } catch (\Throwable $th) {
            \Log::error('Error processing deposit:', [
                'error' => $th->getMessage(),
                'trace' => $th->getTraceAsString(),
                'request_data' => $request->all()
            ]);
            
            return redirect()->back()
                ->withErrors(['error' => 'Failed to process deposit: ' . $th->getMessage()])
                ->withInput();
        } catch (\Illuminate\Validation\ValidationException $e) {
            \Log::error('Validation error processing deposit:', [
                'errors' => $e->errors(),
                'request_data' => $request->all()
            ]);
            
            return redirect()->back()
                ->withErrors($e->errors())
                ->withInput();
        }
    }

    /////////////WITHDRAWAL FOR CASH DEPOSIT OF CUSTOMER////////////
    /**
     * Show the withdrawal form for cash deposit
     */
    public function withdraw(Request $request, $encodedId)
    {
        $id = Hashids::decode($encodedId)[0] ?? null;

        if (!$id) {
            abort(404, 'Invalid Cash Deposit ID.');
        }
        
        // Check if this is a customer ID (from customer transactions page) or deposit ID
        $customer = Customer::find($id);
        
        if ($customer) {
            // This is a customer ID - get total balance from all deposits
            $cashDeposits = CashDeposit::where('customer_id', $id)
                ->where('branch_id', Auth::user()->branch_id)
                ->where('company_id', Auth::user()->company_id)
                ->get();
            
            $totalBalance = $cashDeposits->sum('amount');
            $bankAccounts = BankAccount::all();
            
            return view('cash_deposits.withdraw', compact('bankAccounts', 'customer', 'totalBalance', 'cashDeposits'));
        } else {
            // This is a deposit ID - use existing logic
            $deposit = CashDeposit::with('customer')->findOrFail($id);
            $customer = $deposit->customer;
            $bankAccounts = BankAccount::all();

            return view('cash_deposits.withdraw', compact('bankAccounts', 'customer', 'deposit'));
        }
    }

    /**
     * PROCESS CASH DEPOSIT WITHDRAWAL FOR CUSTOMER
     */
    public function withdrawStore(Request $request)
    {
        $request->validate([
            'withdrawal_type' => 'required|in:single_deposit,total_balance',
            'bank_account_id' => 'required|exists:bank_accounts,id',
            'withdrawal_date' => 'required|date',
            'amount' => 'required|numeric|min:0.01',
            'notes' => 'nullable|string|max:500',
        ]);

        // Additional validation based on withdrawal type
        if ($request->withdrawal_type === 'single_deposit') {
            $request->validate([
                'deposit_id' => 'required|string',
            ]);
        } else {
            $request->validate([
                'customer_id' => 'required|string',
            ]);
        }

        try {
            return DB::transaction(function () use ($request) {
                $user = Auth::user();
                $bankAccount = BankAccount::findOrFail($request->bank_account_id);

                if ($request->withdrawal_type === 'single_deposit') {
                    // Single deposit withdrawal
                    $depositId = Hashids::decode($request->deposit_id)[0] ?? null;

                    if (!$depositId) {
                        throw new \Exception('Invalid deposit ID.');
                    }

                    $deposit = CashDeposit::with(['customer', 'type'])->findOrFail($depositId);
                    $customer = $deposit->customer;
                    $notes = "Being withdraw for {$deposit->type->name}, paid to {$customer->name}, TSHS.{$request->amount}";

                    // Check if withdrawal amount is available
                    if ($deposit->amount < $request->amount) {
                        throw new \Exception('Insufficient deposit amount for withdrawal.');
                    }

                    // Process single deposit withdrawal
                    $this->processSingleDepositWithdrawal($deposit, $request, $user, $bankAccount, $notes);

                } else {
                    // Total balance withdrawal
                    $customerId = Hashids::decode($request->customer_id)[0] ?? null;

                    if (!$customerId) {
                        throw new \Exception('Invalid customer ID.');
                    }

                    $customer = Customer::findOrFail($customerId);
                    
                    // Get all deposits for this customer
                    $cashDeposits = CashDeposit::where('customer_id', $customerId)
                        ->where('branch_id', $user->branch_id)
                        ->where('company_id', $user->company_id)
                        ->with('type')
                        ->get();

                    $totalBalance = $cashDeposits->sum('amount');

                    // Check if withdrawal amount is available
                    if ($totalBalance < $request->amount) {
                        throw new \Exception('Insufficient total balance for withdrawal.');
                    }

                    $notes = "Being withdraw from total balance, paid to {$customer->name}, TSHS.{$request->amount}";

                    // Process total balance withdrawal
                    $this->processTotalBalanceWithdrawal($cashDeposits, $request, $user, $bankAccount, $notes);
                }

                // Create payment
                $payment = Payment::create([
                    'reference' => $depositId,
                    'reference_type' => 'Withdrawal',
                    'reference_number' => null,
                    'amount' => $request->amount,
                    'date' => $request->withdrawal_date,
                    'description' => $notes,
                    'user_id' => $user->id,
                    'bank_account_id' => $bankAccount->id,
                    'customer_id' => $deposit->customer_id,
                    'branch_id' => $user->branch_id,
                    'approved' => true,
                    'approved_by' => $user->id,
                    'approved_at' => now(),
                ]);

                // Create payment item
                PaymentItem::create([
                    'payment_id' => $payment->id,
                    'chart_account_id' => $deposit->type->chart_account_id,
                    'amount' => $request->amount,
                    'description' => $notes,
                ]);

                // GL Transactions

                // Credit: Bank Account (money paid out)
                GlTransaction::create([
                    'chart_account_id' => $bankAccount->chart_account_id,
                    'customer_id' => $deposit->customer_id,
                    'amount' => $request->amount,
                    'nature' => 'credit',
                    'transaction_id' => $payment->id,
                    'transaction_type' => 'payment',
                    'date' => $request->withdrawal_date,
                    'description' => $notes,
                    'branch_id' => $user->branch_id,
                    'user_id' => $user->id,
                ]);

                // Debit: Cash Deposit Account (liability reduced)
                GlTransaction::create([
                    'chart_account_id' => $deposit->type->chart_account_id,
                    'customer_id' => $deposit->customer_id,
                    'amount' => $request->amount,
                    'nature' => 'debit',
                    'transaction_id' => $payment->id,
                    'transaction_type' => 'payment',
                    'date' => $request->withdrawal_date,
                    'description' => $notes,
                    'branch_id' => $user->branch_id,
                    'user_id' => $user->id,
                ]);

                // Update deposit amount
                $deposit->decrement('amount', $request->amount);

                // Send SMS to customer after successful withdrawal
                if ($deposit->customer && $deposit->customer->phone1) {
                    $smsMessage = "Cash deposit withdrawal processed successfully. Amount: TSHS" . number_format($request->amount, 2);
                    $this->sendSms($deposit->customer->phone1, $smsMessage);
                }

                return redirect()->route('customers.show', Hashids::encode($deposit->customer_id))
                    ->with('success', 'Cash deposit withdrawal processed successfully. Amount: TSHS' . number_format($request->amount, 2));
            });
        } catch (\Throwable $th) {
            return redirect()->back()
                ->withErrors(['error' => 'Failed to process withdrawal: ' . $th->getMessage()])
                ->withInput();
        }
    }

    /**
     * DELETE FUNCTION FOR CASH DEPOSIT OF CUSTOMER DEPOSIT
     */
    public function deleteReceipt($encodedId)
    {
        try {
            return DB::transaction(function () use ($encodedId) {
                // Decode the encoded receipt ID
                $decodedId = Hashids::decode($encodedId)[0] ?? null;

                if (!$decodedId) {
                    throw new \Exception('Invalid receipt ID.');
                }

                // Find the receipt
                $receipt = Receipt::with(['glTransactions', 'receiptItems'])->findOrFail($decodedId);

                // Check if this receipt is related to a cash deposit
                $deposit = CashDeposit::find($receipt->reference);

                if (!$deposit) {
                    throw new \Exception('Receipt not found or not related to cash deposit.');
                }

                // Authorize access
                $this->authorizeUserAccess($deposit);

                // Delete GL transactions
                $receipt->glTransactions()->delete();

                // Delete receipt items
                $receipt->receiptItems()->delete();

                // Subtract the receipt amount from deposit
                $deposit->decrement('amount', $receipt->amount);

                // Delete the receipt
                $receipt->delete();

                return response()->json([
                    'success' => true,
                    'message' => 'Receipt deleted successfully.',
                ]);
            });
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete receipt: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * DELETE FUNCTION FOR CASH DEPOSIT OF CUSTOMER WITHDRAWAL
     */
    public function deletePayment($encodedId)
    {
        try {
            return DB::transaction(function () use ($encodedId) {
                // Decode the encoded payment ID
                $decodedId = Hashids::decode($encodedId)[0] ?? null;

                if (!$decodedId) {
                    throw new \Exception('Invalid payment ID.');
                }

                // Find the payment
                $payment = Payment::with(['glTransactions', 'paymentItems'])->findOrFail($decodedId);

                // Get the related cash deposit
                $deposit = CashDeposit::find($payment->reference);

                if (!$deposit) {
                    throw new \Exception('Payment not found or not related to cash deposit.');
                }

                // Authorize access
                $this->authorizeUserAccess($deposit);

                // Delete GL transactions
                $payment->glTransactions()->delete();

                // Delete payment items
                $payment->paymentItems()->delete();

                // Add back the payment amount to the deposit
                $deposit->increment('amount', $payment->amount);

                // Delete the payment
                $payment->delete();

                return response()->json([
                    'success' => true,
                    'message' => 'Payment deleted successfully.',
                ]);
            });
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete payment: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * SHOW EDIT FORM FOR DEPOSIT OF CASH DEPOSIT
     */
    public function editReceipt($encodedId)
    {
        try {
            // Decode the Hashids-encoded receipt ID
            $decodedId = Hashids::decode($encodedId)[0] ?? null;

            if (!$decodedId) {
                abort(404, 'Invalid receipt ID.');
            }

            // Find the receipt
            $receipt = Receipt::with(['bankAccount', 'customer'])->findOrFail($decodedId);

            // Check if this receipt is related to a cash deposit
            $deposit = CashDeposit::find($receipt->reference);

            if (!$deposit) {
                abort(404, 'Receipt not related to any cash deposit.');
            }

            // Check authorization
            $this->authorizeUserAccess($deposit);

            $bankAccounts = BankAccount::all();

            return view('cash_deposits.edit_receipt', compact('receipt', 'deposit', 'bankAccounts'));
        } catch (\Throwable $e) {
            abort(404, 'Receipt not found or invalid.');
        }
    }

    /**
     * UPDATE DEPOSIT FOR CASH DEPOSIT OF CUSTOMER
     */
    public function updateReceipt(Request $request, $encodedId)
    {
        try {
            return DB::transaction(function () use ($request, $encodedId) {
                $decodedId = Hashids::decode($encodedId)[0] ?? null;

                if (!$decodedId) {
                    throw new \Exception('Invalid receipt ID.');
                }

                $receipt = Receipt::with('receiptItems', 'glTransactions')->findOrFail($decodedId);

                // Check if this receipt is related to a cash deposit
                $deposit = CashDeposit::with('type','customer')->find($receipt->reference);
                if (!$deposit) {
                    throw new \Exception('Receipt not found or not related to cash deposit.');
                }

                // Check authorization
                $this->authorizeUserAccess($deposit);

                $request->validate([
                    'amount' => 'required|numeric|min:0.01',
                    'date' => 'required|date',
                    'description' => 'nullable|string|max:500',
                    'bank_account_id' => 'required|exists:bank_accounts,id',
                ]);

                $oldAmount = $receipt->amount;
                $newAmount = $request->amount;

                // Get the bank account to access its chart_account_id
                $bankAccount = BankAccount::findOrFail($request->bank_account_id);

                $notes = "Being deposit for {$deposit->type->name}, paid by {$deposit->customer->name}, TSHS {$request->amount}";
                // Update receipt
                $receipt->update([
                    'amount' => $newAmount,
                    'date' => $request->date,
                    'description' => $notes,
                    'bank_account_id' => $bankAccount->id,
                ]);

                // Update receipt items
                $receipt->receiptItems()->update([
                    'amount' => $newAmount,
                    'description' => $notes,
                ]);

                // Remove old GL transactions
                $receipt->glTransactions()->delete();

                $user = Auth::user();

                // Create new GL transactions
                // Debit: Bank Account
                GlTransaction::create([
                    'chart_account_id' => $bankAccount->chart_account_id,
                    'customer_id' => $receipt->customer_id,
                    'amount' => $newAmount,
                    'nature' => 'debit',
                    'transaction_id' => $receipt->id,
                    'transaction_type' => 'receipt',
                    'date' => $request->date,
                    'description' => $notes,
                    'branch_id' => $user->branch_id,
                    'user_id' => $user->id,
                ]);

                // Credit: Cash Deposit Account
                GlTransaction::create([
                    'chart_account_id' => $deposit->type->chart_account_id,
                    'customer_id' => $receipt->customer_id,
                    'amount' => $newAmount,
                    'nature' => 'credit',
                    'transaction_id' => $receipt->id,
                    'transaction_type' => 'receipt',
                    'date' => $request->date,
                    'description' => $notes,
                    'branch_id' => $user->branch_id,
                    'user_id' => $user->id,
                ]);

                // Adjust the deposit amount
                $deposit->decrement('amount', $oldAmount);
                $deposit->increment('amount', $newAmount);

                return redirect()->route('cash_deposits.show', Hashids::encode($deposit->id))
                    ->with('success', 'Receipt updated successfully.');
            });
        } catch (\Exception $e) {
            return redirect()->back()
                ->withErrors(['error' => 'Failed to update receipt: ' . $e->getMessage()])
                ->withInput();
        }
    }

    /**
     * SHOW EDIT FORM FOR CASH DEPOSIT WITHDRAWAL
     */
    public function editPayment($encodedId)
    {
        try {
            $decodedId = Hashids::decode($encodedId)[0] ?? null;

            if (!$decodedId) {
                abort(404, 'Invalid payment ID.');
            }

            $payment = Payment::with(['bankAccount', 'customer'])->findOrFail($decodedId);

            // Check if this payment is related to a cash deposit
            $deposit = CashDeposit::find($payment->reference);

            if (!$deposit) {
                abort(404, 'Payment not related to any cash deposit.');
            }

            // Check authorization
            $this->authorizeUserAccess($deposit);

            $bankAccounts = BankAccount::all();

            return view('cash_deposits.edit_payment', compact('payment', 'deposit', 'bankAccounts'));
        } catch (\Throwable $e) {
            abort(404, 'Payment not found or invalid.');
        }
    }

    /**
     * UPDATE a WITHDRAWAL FOR CUSTOMER CASH DEPOSIT
     */
    public function updatePayment(Request $request, $encodedId)
    {
        try {
            return DB::transaction(function () use ($request, $encodedId) {
                // Decode encoded ID
                $decodedId = Hashids::decode($encodedId)[0] ?? null;
                if (!$decodedId) {
                    throw new \Exception('Invalid payment ID.');
                }

                // Load payment and related data
                $payment = Payment::with(['paymentItems', 'glTransactions'])->findOrFail($decodedId);

                // Find related deposit
                $deposit = CashDeposit::with('type','customer')->find($payment->reference);
                if (!$deposit) {
                    throw new \Exception('Payment not related to cash deposit.');
                }

                // Check authorization
                $this->authorizeUserAccess($deposit);

                // Validate request
                $request->validate([
                    'amount' => 'required|numeric|min:0.01',
                    'date' => 'required|date',
                    'description' => 'nullable|string|max:500',
                    'bank_account_id' => 'required|exists:bank_accounts,id',
                ]);

                $oldAmount = $payment->amount;
                $newAmount = $request->amount;

                // Get the bank account to access its chart_account_id
                $bankAccount = BankAccount::findOrFail($request->bank_account_id);

                $notes =  "Being withdraw for {$deposit->type->name}, paid to {$deposit->customer->name}, TSHS.{$request->amount}";

                // Update payment
                $payment->update([
                    'amount' => $newAmount,
                    'date' => $request->date,
                    'description' => $notes,
                    'bank_account_id' => $bankAccount->id,
                ]);

                // Update payment items
                $payment->paymentItems()->update([
                    'amount' => $newAmount,
                    'description' => $notes,
                ]);

                // Delete old GL transactions
                $payment->glTransactions()->delete();

                $user = Auth::user();

                // Create new GL transactions
                // Credit bank account
                GlTransaction::create([
                    'chart_account_id' => $bankAccount->chart_account_id,
                    'customer_id' => $payment->customer_id,
                    'amount' => $newAmount,
                    'nature' => 'credit',
                    'transaction_id' => $payment->id,
                    'transaction_type' => 'payment',
                    'date' => $request->date,
                    'description' => $notes,
                    'branch_id' => $user->branch_id,
                    'user_id' => $user->id,
                ]);

                // Debit deposit account
                GlTransaction::create([
                    'chart_account_id' => $deposit->type->chart_account_id,
                    'customer_id' => $payment->customer_id,
                    'amount' => $newAmount,
                    'nature' => 'debit',
                    'transaction_id' => $payment->id,
                    'transaction_type' => 'payment',
                    'date' => $request->date,
                    'description' => $notes,
                    'branch_id' => $user->branch_id,
                    'user_id' => $user->id,
                ]);

                // Adjust deposit balance
                $deposit->increment('amount', $oldAmount);
                $deposit->decrement('amount', $newAmount);

                return redirect()->route('cash_deposits.show', Hashids::encode($deposit->id))
                    ->with('success', 'Payment updated successfully.');
            });
        } catch (\Exception $e) {
            return redirect()->back()
                ->withErrors(['error' => 'Failed to update payment: ' . $e->getMessage()])
                ->withInput();
        }
    }

    /**
     * Create GL transactions for cash deposit
     */
    private function createCashDepositGlTransactions($cashDeposit)
    {
        $user = Auth::user();
        $description = "Cash deposit for {$cashDeposit->type->name}, customer: {$cashDeposit->customer->name}";

        // Debit: Cash Deposit Account
        GlTransaction::create([
            'chart_account_id' => $cashDeposit->type->chart_account_id,
            'customer_id' => $cashDeposit->customer_id,
            'amount' => $cashDeposit->amount,
            'nature' => 'debit',
            'transaction_id' => $cashDeposit->id,
            'transaction_type' => 'cash_deposit',
            'date' => now(),
            'description' => $description,
            'branch_id' => $cashDeposit->branch_id,
            'user_id' => $user->id,
        ]);

        // Credit: Opening Balance Equity (or appropriate liability account)
        $openingBalanceAccountId = SystemSetting::where('key', 'inventory_default_opening_balance_account')->value('value') ?? 1;
        GlTransaction::create([
            'chart_account_id' => $openingBalanceAccountId,
            'customer_id' => $cashDeposit->customer_id,
            'amount' => $cashDeposit->amount,
            'nature' => 'credit',
            'transaction_id' => $cashDeposit->id,
            'transaction_type' => 'cash_deposit',
            'date' => now(),
            'description' => $description,
            'branch_id' => $cashDeposit->branch_id,
            'user_id' => $user->id,
        ]);
    }

    /**
     * Reverse GL transactions for cash deposit
     */
    private function reverseCashDepositGlTransactions($cashDeposit, $oldAmount, $oldTypeId, $oldCustomerId)
    {
        $user = Auth::user();
        $description = "Reversal of cash deposit for customer ID: {$oldCustomerId}";

        // Get the old cash deposit account
        $oldCashDepositAccount = CashDepositAccount::find($oldTypeId);
        $openingBalanceAccountId = SystemSetting::where('key', 'inventory_default_opening_balance_account')->value('value') ?? 1;

        // Credit: Cash Deposit Account (reverse the debit)
        GlTransaction::create([
            'chart_account_id' => $oldCashDepositAccount->chart_account_id,
            'customer_id' => $oldCustomerId,
            'amount' => $oldAmount,
            'nature' => 'credit',
            'transaction_id' => $cashDeposit->id,
            'transaction_type' => 'cash_deposit_reversal',
            'date' => now(),
            'description' => $description,
            'branch_id' => $cashDeposit->branch_id,
            'user_id' => $user->id,
        ]);

        // Debit: Opening Balance Equity (reverse the credit)
        GlTransaction::create([
            'chart_account_id' => $openingBalanceAccountId,
            'customer_id' => $oldCustomerId,
            'amount' => $oldAmount,
            'nature' => 'debit',
            'transaction_id' => $cashDeposit->id,
            'transaction_type' => 'cash_deposit_reversal',
            'date' => now(),
            'description' => $description,
            'branch_id' => $cashDeposit->branch_id,
            'user_id' => $user->id,
        ]);
    }

    /**
     * Process single deposit withdrawal
     */
    private function processSingleDepositWithdrawal($deposit, $request, $user, $bankAccount, $notes)
    {
        // Create payment
        $payment = Payment::create([
            'reference' => $deposit->id,
            'reference_type' => 'Withdrawal',
            'reference_number' => null,
            'amount' => $request->amount,
            'date' => $request->withdrawal_date,
            'description' => $notes,
            'user_id' => $user->id,
            'bank_account_id' => $bankAccount->id,
            'customer_id' => $deposit->customer_id,
            'branch_id' => $user->branch_id,
            'approved' => true,
            'approved_by' => $user->id,
            'approved_at' => now(),
        ]);

        // Create payment item
        PaymentItem::create([
            'payment_id' => $payment->id,
            'chart_account_id' => $deposit->type->chart_account_id,
            'amount' => $request->amount,
            'description' => $notes,
        ]);

        // GL Transactions

        // Credit: Bank Account (money paid out)
        GlTransaction::create([
            'chart_account_id' => $bankAccount->chart_account_id,
            'customer_id' => $deposit->customer_id,
            'amount' => $request->amount,
            'nature' => 'credit',
            'transaction_id' => $payment->id,
            'transaction_type' => 'payment',
            'date' => $request->withdrawal_date,
            'description' => $notes,
            'branch_id' => $user->branch_id,
            'user_id' => $user->id,
        ]);

        // Debit: Cash Deposit Account (liability reduced)
        GlTransaction::create([
            'chart_account_id' => $deposit->type->chart_account_id,
            'customer_id' => $deposit->customer_id,
            'amount' => $request->amount,
            'nature' => 'debit',
            'transaction_id' => $payment->id,
            'transaction_type' => 'payment',
            'date' => $request->withdrawal_date,
            'description' => $notes,
            'branch_id' => $user->branch_id,
            'user_id' => $user->id,
        ]);

        // Update deposit amount
        $deposit->decrement('amount', $request->amount);

        // Send SMS to customer after successful withdrawal
        if ($deposit->customer && $deposit->customer->phone1) {
            $smsMessage = "Cash deposit withdrawal processed successfully. Amount: TSHS" . number_format($request->amount, 2);
            $this->sendSms($deposit->customer->phone1, $smsMessage);
        }

        return redirect()->route('cash_deposits.customer_transactions', Hashids::encode($deposit->customer_id))
            ->with('success', 'Withdrawal processed successfully.');
    }

    /**
     * Process total balance withdrawal
     */
    private function processTotalBalanceWithdrawal($cashDeposits, $request, $user, $bankAccount, $notes)
    {
        $remainingAmount = $request->amount;
        $customer = $cashDeposits->first()->customer;

        // Create a single payment for the total withdrawal
        $payment = Payment::create([
            'reference' => $cashDeposits->first()->id, // Use first deposit as reference
            'reference_type' => 'Withdrawal',
            'reference_number' => null,
            'amount' => $request->amount,
            'date' => $request->withdrawal_date,
            'description' => $notes,
            'user_id' => $user->id,
            'bank_account_id' => $bankAccount->id,
            'customer_id' => $customer->id,
            'branch_id' => $user->branch_id,
            'approved' => true,
            'approved_by' => $user->id,
            'approved_at' => now(),
        ]);

        // Process each deposit to deduct the withdrawal amount
        foreach ($cashDeposits as $deposit) {
            if ($remainingAmount <= 0) break;

            $deductAmount = min($remainingAmount, $deposit->amount);
            
            // Create payment item for this deposit
            PaymentItem::create([
                'payment_id' => $payment->id,
                'chart_account_id' => $deposit->type->chart_account_id,
                'amount' => $deductAmount,
                'description' => $notes . " (from {$deposit->type->name})",
            ]);

            // GL Transactions for this deposit

            // Credit: Bank Account (money paid out) - only once for the total
            if ($deposit === $cashDeposits->first()) {
                GlTransaction::create([
                    'chart_account_id' => $bankAccount->chart_account_id,
                    'customer_id' => $customer->id,
                    'amount' => $request->amount,
                    'nature' => 'credit',
                    'transaction_id' => $payment->id,
                    'transaction_type' => 'payment',
                    'date' => $request->withdrawal_date,
                    'description' => $notes,
                    'branch_id' => $user->branch_id,
                    'user_id' => $user->id,
                ]);
            }

            // Debit: Cash Deposit Account (liability reduced)
            GlTransaction::create([
                'chart_account_id' => $deposit->type->chart_account_id,
                'customer_id' => $customer->id,
                'amount' => $deductAmount,
                'nature' => 'debit',
                'transaction_id' => $payment->id,
                'transaction_type' => 'payment',
                'date' => $request->withdrawal_date,
                'description' => $notes . " (from {$deposit->type->name})",
                'branch_id' => $user->branch_id,
                'user_id' => $user->id,
            ]);

            // Update deposit amount
            $deposit->decrement('amount', $deductAmount);
            $remainingAmount -= $deductAmount;
        }

        // Send SMS to customer after successful withdrawal
        if ($customer && $customer->phone1) {
            $smsMessage = "Cash deposit withdrawal processed successfully. Amount: TSHS" . number_format($request->amount, 2);
            $this->sendSms($customer->phone1, $smsMessage);
        }

        return redirect()->route('cash_deposits.customer_transactions', Hashids::encode($customer->id))
            ->with('success', 'Withdrawal processed successfully.');
    }
}
