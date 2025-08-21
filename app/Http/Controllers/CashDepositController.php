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

class CashDepositController extends Controller
{
    public function index()
    {
        $cashDeposits = CashDeposit::with(['customer', 'type'])
            ->where('branch_id', Auth::user()->branch_id)
            ->where('company_id', Auth::user()->company_id)
            ->paginate(10);

        return view('cash_deposits.index', compact('cashDeposits'));
    }

    public function create()
    {
        $customers = Customer::where('branch_id', Auth::user()->branch_id)
            ->where('company_id', Auth::user()->company_id)
            ->get();

        $types = CashDepositAccount::where('is_active', true)->get();

        return view('cash_deposits.create', compact('customers', 'types'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'type_id' => 'required|exists:cash_deposit_types,id',
        ]);

        $data = $request->only(['customer_id', 'type_id', 'amount']);
        $user = Auth::user();
        $data['amount'] = 0;
        $data['branch_id'] = $user->branch_id;
        $data['company_id'] = $user->company_id;

        CashDeposit::create($data);

        return redirect()->route('cash_deposits.index')->with('success', 'Cash Collateral created successfully.');
    }


    /////////////////////////////SHOW CASH COLLATERAL TRANACTIONS ///////////////////
    public function show($encodedId)
    {
        $id = Hashids::decode($encodedId)[0] ?? null;

        if (!$id) {
            abort(404, 'Invalid Cash Collateral ID.');
        }

        $cashDeposit = CashDeposit::with(['customer', 'type'])->findOrFail($id);

        $this->authorizeUserAccess($cashDeposit);

        //////////////////// GET DEPOSIT TRANSACTION FOR CASH COLLATERAL OF CUSTOMER(RECIEPTS)////////////////////////////////////////////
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

        // ////////GET WITHDRAWAL TRANSACTION FOR CASH COLLATERAL OF CUSTOMER(PAYMENTS) ////////////////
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

    public function edit(CashDeposit $cashDeposit)
    {
        $this->authorizeUserAccess($cashDeposit);

        $customers = Customer::where('branch_id', Auth::user()->branch_id)
            ->where('company_id', Auth::user()->company_id)
            ->get();

        $types = CashDepositAccount::where('is_active', true)->get();

        return view('cash_deposits.edit', compact('cashDeposit', 'customers', 'types'));
    }

    public function update(Request $request, CashDeposit $cashDeposit)
    {
        $this->authorizeUserAccess($cashDeposit);

        $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'type_id' => 'required|exists:cash_deposit_types,id',
        ]);

        $data = $request->only(['customer_id', 'type_id', 'amount']);
        $user = Auth::user();
        $data['amount'] = 0;
        $data['branch_id'] = $user->branch_id;
        $data['company_id'] = $user->company_id;

        $cashDeposit->update($data);

        return redirect()->route('cash_deposits.index')->with('success', 'Cash Collateral updated successfully.');
    }

    public function destroy(CashDeposit $cashDeposit)
    {
        $this->authorizeUserAccess($cashDeposit);

        $cashDeposit->delete();

        return redirect()->route('cash_deposits.index')->with('success', 'Cash Collateral deleted successfully.');
    }

    // Optional helper method to ensure users can only access their branch/company records
    protected function authorizeUserAccess(CashDeposit $cashDeposit)
    {
        $user = Auth::user();

        if ($cashDeposit->branch_id !== $user->branch_id || $cashDeposit->company_id !== $user->company_id) {
            abort(403, 'Unauthorized access.');
        }
    }

    //////////////DEPOSIT FOR CASH COLLATERAL OF CUSTOMER/////////
    /**
     * Show the deposit form for cash deposit
     */
    public function deposit(Request $request, $encodedId)
    {
        $id = Hashids::decode($encodedId)[0] ?? null;

        if (!$id) {
            abort(404, 'Invalid Cash Collateral ID.');
        }

        $deposit = CashDeposit::with('customer')->findOrFail($id);
        $customer = $deposit->customer;
        $bankAccounts = BankAccount::all();

        return view('cash_deposits.deposit', compact('bankAccounts', 'customer', 'deposit'));
    }

    protected function sendSms($phone, $message)
    {
        SmsHelper::send($phone, $message);
    }

    /**
     * PROCESS CASH COLLATERAL FOR DEPOSIT OF CUSTOMER
     */
    public function depositStore(Request $request)
    {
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

                // Credit: Cash Collateral Account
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
            return redirect()->back()
                ->withErrors(['error' => 'Failed to process deposit: ' . $th->getMessage()])
                ->withInput();
        }
    }

    /////////////WITHDRAWAL FOR CASH COLLATERAL OF CUSTOMER////////////
    /**
     * Show the withdrawal form for cash deposit
     */
    public function withdraw(Request $request, $encodedId)
    {
        $id = Hashids::decode($encodedId)[0] ?? null;

        if (!$id) {
            abort(404, 'Invalid Cash Collateral ID.');
        }
        $deposit = CashDeposit::with('customer')->findOrFail($id);
        $customer = $deposit->customer;
        $bankAccounts = BankAccount::all();

        return view('cash_deposits.withdraw', compact('bankAccounts', 'customer', 'deposit'));
    }

    /**
     * PROCESS CASH COLLATERAL WITHDRAWAL FOR CUSTOMER
     */
    public function withdrawStore(Request $request)
    {
        $request->validate([
            'deposit_id' => 'required|string', // Still encoded, decode later
            'bank_account_id' => 'required|exists:bank_accounts,id',
            'withdrawal_date' => 'required|date',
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
                $notes =  "Being withdraw for {$deposit->type->name}, paid to {$deposit->customer->name}, TSHS.{$request->amount}";

                // Check if withdrawal amount is available
                if ($deposit->amount < $request->amount) {
                    throw new \Exception('Insufficient deposit amount for withdrawal.');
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

                // Debit: Cash Collateral Account (liability reduced)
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
     * DELETE FUNCTION FOR CASH COLLATERAL OF CUSTOMER DEPOSIT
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
     * DELETE FUNCTION FOR CASH COLLATERAL OF CASTOMER WITHDRAWAL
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
     * SHOW EDIT FORM FOR DEPOSIT OF CASH COLLATERAL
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
     * UPDATE DEPOSIT FOR CASH COLLATERAL OF CUSTOMER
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

                $notes = "Being deposit for {$deposit->type->name}, paid by {$deposit->customer->name}, TSHS {$request->amount}";
                // Update receipt
                $receipt->update([
                    'amount' => $newAmount,
                    'date' => $request->date,
                    'description' => $notes,
                    'bank_account_id' => $request->bank_account_id,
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
                GlTransaction::create([
                    'chart_account_id' => $request->bank_account_id,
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
     * SHOW EDIT FORM FOR CASH COLLATERAL WITHDRAWAL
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
     * UPDATE a WITHDRAWAL FOR CUSTOMER CASH COLLATERAL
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

                $notes =  "Being withdraw for {$deposit->type->name}, paid to {$deposit->customer->name}, TSHS.{$request->amount}";

                // Update payment
                $payment->update([
                    'amount' => $newAmount,
                    'date' => $request->date,
                    'description' => $notes,
                    'bank_account_id' => $request->bank_account_id,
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
                    'chart_account_id' => $request->bank_account_id,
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
}
