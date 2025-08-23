<?php

namespace App\Models\Sales;

use App\Models\Customer;
use App\Models\Inventory\Item as InventoryItem;
use App\Models\Inventory\Movement as InventoryMovement;
use App\Models\User;
use App\Models\Branch;
use App\Models\CashDeposit;
use App\Models\Company;
use App\Models\GlTransaction;
use App\Models\Journal;
use App\Models\JournalItem;
use App\Models\Receipt;
use App\Models\ReceiptItem;
use App\Models\SystemSetting;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;
use Vinkla\Hashids\Facades\Hashids;

class SalesInvoice extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'invoice_number',
        'sales_order_id',
        'customer_id',
        'invoice_date',
        'due_date',
        'status',
        'payment_terms',
        'payment_days',
        'subtotal',
        'vat_amount',
        'discount_amount',
        'total_amount',
        'paid_amount',
        'balance_due',
        'withholding_tax_amount',
        'withholding_tax_rate',
        'withholding_tax_type',
        'notes',
        'terms_conditions',
        'branch_id',
        'company_id',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'invoice_date' => 'date',
        'due_date' => 'date',
        'subtotal' => 'decimal:2',
        'vat_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'balance_due' => 'decimal:2',
        'withholding_tax_amount' => 'decimal:2',
        'withholding_tax_rate' => 'decimal:2',
        'withholding_tax_type' => 'string',
        'payment_days' => 'integer',
    ];

    protected $dates = ['deleted_at'];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($salesInvoice) {
            if (empty($salesInvoice->invoice_number)) {
                $salesInvoice->invoice_number = self::generateInvoiceNumber();
            }
        });
    }

    /**
     * Generate unique invoice number
     */
    public static function generateInvoiceNumber(): string
    {
        $prefix = 'INV';
        $year = date('Y');
        $month = date('m');
        
        $lastInvoice = self::where('invoice_number', 'like', "{$prefix}{$year}{$month}%")
            ->orderBy('invoice_number', 'desc')
            ->first();

        if ($lastInvoice) {
            $lastNumber = (int) substr($lastInvoice->invoice_number, -4);
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }

        return $prefix . $year . $month . str_pad($newNumber, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Relationships
     */
    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SalesInvoiceItem::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function glTransactions(): HasMany
    {
        return $this->hasMany(GlTransaction::class, 'transaction_id')
            ->where('transaction_type', 'sales_invoice');
    }

    /**
     * Scopes
     */
    public function scopeForBranch($query, $branchId)
    {
        return $query->where('branch_id', $branchId);
    }

    public function scopeForCompany($query, $companyId)
    {
        return $query->where('company_id', $companyId);
    }

    public function scopeByStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    public function scopeOverdue($query)
    {
        return $query->where('due_date', '<', now()->toDateString())
            ->where('status', '!=', 'paid');
    }

    /**
     * Accessors
     */
    public function getStatusBadgeAttribute()
    {
        $badges = [
            'draft' => 'bg-secondary',
            'sent' => 'bg-info',
            'paid' => 'bg-success',
            'overdue' => 'bg-danger',
            'cancelled' => 'bg-dark',
        ];

        $color = $badges[$this->status] ?? 'bg-secondary';
        return '<span class="badge ' . $color . '">' . ucfirst($this->status) . '</span>';
    }

    public function getPaymentTermsTextAttribute()
    {
        $terms = [
            'immediate' => 'Immediate',
            'net_15' => 'Net 15',
            'net_30' => 'Net 30',
            'net_45' => 'Net 45',
            'net_60' => 'Net 60',
            'custom' => 'Custom',
        ];

        return $terms[$this->payment_terms] ?? 'Net 30';
    }

    public function getIsOverdueAttribute()
    {
        return $this->due_date < now()->toDateString() && $this->status !== 'paid';
    }

    public function getIsFullyPaidAttribute()
    {
        return $this->paid_amount >= $this->total_amount;
    }

    public function getEncodedIdAttribute()
    {
        return Hashids::encode($this->id);
    }

    /**
     * Double Entry Accounting Methods
     */
    public function createDoubleEntryTransactions()
    {
        $user = auth()->user();
        
        // Delete existing transactions for this invoice
        $this->glTransactions()->delete();

        $transactions = [];

        // 1. Debit Accounts Receivable (Customer)
        $transactions[] = [
            'chart_account_id' => $this->customer->receivable_account_id ?? 1, // Default to account 1 if not set
            'customer_id' => $this->customer_id,
            'amount' => $this->total_amount,
            'nature' => 'debit',
            'transaction_id' => $this->id,
            'transaction_type' => 'sales_invoice',
            'date' => $this->invoice_date,
            'description' => "Invoice #{$this->invoice_number} - {$this->customer->name}",
            'branch_id' => $this->branch_id,
            'user_id' => $user->id,
        ];

        // 2. Credit Sales Revenue (net of discounts)
        $netSalesAmount = $this->subtotal - $this->discount_amount;
        $transactions[] = [
            'chart_account_id' => $this->getSalesAccountId(),
            'customer_id' => $this->customer_id,
            'amount' => $netSalesAmount,
            'nature' => 'credit',
            'transaction_id' => $this->id,
            'transaction_type' => 'sales_invoice',
            'date' => $this->invoice_date,
            'description' => "Sales Revenue - Invoice #{$this->invoice_number}",
            'branch_id' => $this->branch_id,
            'user_id' => $user->id,
        ];

        // 3. Credit VAT Payable (if VAT amount > 0)
        if ($this->vat_amount > 0) {
            $transactions[] = [
                'chart_account_id' => $this->getVatAccountId(),
                'customer_id' => $this->customer_id,
                'amount' => $this->vat_amount,
                'nature' => 'credit',
                'transaction_id' => $this->id,
                'transaction_type' => 'sales_invoice',
                'date' => $this->invoice_date,
                'description' => "VAT Payable - Invoice #{$this->invoice_number}",
                'branch_id' => $this->branch_id,
                'user_id' => $user->id,
            ];
        }

        // 4. Credit Discount Income (if discount amount > 0)
        if ($this->discount_amount > 0) {
            $transactions[] = [
                'chart_account_id' => $this->getDiscountIncomeAccountId(),
                'customer_id' => $this->customer_id,
                'amount' => $this->discount_amount,
                'nature' => 'credit',
                'transaction_id' => $this->id,
                'transaction_type' => 'sales_invoice',
                'date' => $this->invoice_date,
                'description' => "Sales Discount - Invoice #{$this->invoice_number}",
                'branch_id' => $this->branch_id,
                'user_id' => $user->id,
            ];
        }

        // 5. Handle Withholding Tax (if withholding tax > 0)
        if ($this->withholding_tax_amount > 0) {
            $isWithholdingReceivable = $this->getWithholdingTaxNature();
            $description = $isWithholdingReceivable ? "Withholding Tax Receivable" : "Withholding Tax Payable";
            
            $transactions[] = [
                'chart_account_id' => $this->getWithholdingTaxAccountId(),
                'customer_id' => $this->customer_id,
                'amount' => $this->withholding_tax_amount,
                'nature' => $isWithholdingReceivable ? 'credit' : 'debit',
                'transaction_id' => $this->id,
                'transaction_type' => 'sales_invoice',
                'date' => $this->invoice_date,
                'description' => "{$description} - Invoice #{$this->invoice_number}",
                'branch_id' => $this->branch_id,
                'user_id' => $user->id,
            ];
        }

        // 6. Debit Cost of Goods Sold
        $cogsAmount = $this->calculateCostOfGoodsSold();
        if ($cogsAmount > 0) {
            $transactions[] = [
                'chart_account_id' => $this->getCostAccountId(),
                'customer_id' => $this->customer_id,
                'amount' => $cogsAmount,
                'nature' => 'debit',
                'transaction_id' => $this->id,
                'transaction_type' => 'sales_invoice',
                'date' => $this->invoice_date,
                'description' => "Cost of Goods Sold - Invoice #{$this->invoice_number}",
                'branch_id' => $this->branch_id,
                'user_id' => $user->id,
            ];

            // 7. Credit Inventory
            $transactions[] = [
                'chart_account_id' => $this->getInventoryAccountId(),
                'customer_id' => $this->customer_id,
                'amount' => $cogsAmount,
                'nature' => 'credit',
                'transaction_id' => $this->id,
                'transaction_type' => 'sales_invoice',
                'date' => $this->invoice_date,
                'description' => "Inventory Reduction - Invoice #{$this->invoice_number}",
                'branch_id' => $this->branch_id,
                'user_id' => $user->id,
            ];
        }

        // Create all transactions
        foreach ($transactions as $transaction) {
            GlTransaction::create($transaction);
        }
    }

    /**
     * Get account IDs from inventory items or default settings
     */
    private function getSalesAccountId()
    {
        // Try to get from first item, otherwise use default
        $firstItem = $this->items()->with('inventoryItem')->first();
        if ($firstItem && $firstItem->inventoryItem && $firstItem->inventoryItem->sales_account_id) {
            return $firstItem->inventoryItem->sales_account_id;
        }

        // Use default from settings
        return \App\Models\SystemSetting::where('key', 'inventory_default_sales_account')->value('value') ?? 1;
    }

    private function getVatAccountId()
    {
        $firstItem = $this->items()->with('inventoryItem')->first();
        if ($firstItem && $firstItem->inventoryItem && $firstItem->inventoryItem->vat_account_id) {
            return $firstItem->inventoryItem->vat_account_id;
        }

        return \App\Models\SystemSetting::where('key', 'inventory_default_vat_account')->value('value') ?? 1;
    }

    private function getWithholdingTaxAccountId()
    {
        $firstItem = $this->items()->with('inventoryItem')->first();
        if ($firstItem && $firstItem->inventoryItem && $firstItem->inventoryItem->withholding_tax_account_id) {
            return $firstItem->inventoryItem->withholding_tax_account_id;
        }

        return \App\Models\SystemSetting::where('key', 'inventory_default_withholding_tax_account')->value('value') ?? 1;
    }

    private function getDiscountAccountId()
    {
        $firstItem = $this->items()->with('inventoryItem')->first();
        if ($firstItem && $firstItem->inventoryItem && $firstItem->inventoryItem->discount_account_id) {
            return $firstItem->inventoryItem->discount_account_id;
        }

        return \App\Models\SystemSetting::where('key', 'inventory_default_discount_account')->value('value') ?? 1;
    }

    private function getDiscountIncomeAccountId()
    {
        $firstItem = $this->items()->with('inventoryItem')->first();
        if ($firstItem && $firstItem->inventoryItem && $firstItem->inventoryItem->discount_income_account_id) {
            return $firstItem->inventoryItem->discount_income_account_id;
        }

        return \App\Models\SystemSetting::where('key', 'inventory_default_discount_income_account')->value('value') ?? 1;
    }

    private function getWithholdingTaxNature()
    {
        $firstItem = $this->items()->with('inventoryItem')->first();
        if ($firstItem && $firstItem->inventoryItem && isset($firstItem->inventoryItem->is_withholding_receivable)) {
            return $firstItem->inventoryItem->is_withholding_receivable;
        }

        return \App\Models\SystemSetting::where('key', 'inventory_default_is_withholding_receivable')->value('value') ?? false;
    }

    private function getCostAccountId()
    {
        $firstItem = $this->items()->with('inventoryItem')->first();
        if ($firstItem && $firstItem->inventoryItem && $firstItem->inventoryItem->cost_account_id) {
            return $firstItem->inventoryItem->cost_account_id;
        }

        return \App\Models\SystemSetting::where('key', 'inventory_default_cost_account')->value('value') ?? 1;
    }

    private function getInventoryAccountId()
    {
        $firstItem = $this->items()->with('inventoryItem')->first();
        if ($firstItem && $firstItem->inventoryItem && $firstItem->inventoryItem->inventory_account_id) {
            return $firstItem->inventoryItem->inventory_account_id;
        }

        return \App\Models\SystemSetting::where('key', 'inventory_default_inventory_account')->value('value') ?? 1;
    }

    /**
     * Calculate total cost of goods sold
     */
    private function calculateCostOfGoodsSold()
    {
        // Get actual cost from inventory movements for this invoice
        $movements = InventoryMovement::where('reference', 'Sales Invoice: ' . $this->invoice_number)
            ->where('movement_type', 'sold')
            ->get();
        
        return $movements->sum('total_cost');
    }

    /**
     * Update invoice totals
     */
    public function updateTotals()
    {
        $this->subtotal = $this->items()->sum('line_total');
        $this->vat_amount = $this->items()->sum('vat_amount');
        $this->discount_amount = $this->items()->sum('discount_amount');
        
        // Calculate withholding tax amount
        if ($this->withholding_tax_type === 'fixed') {
            $this->withholding_tax_amount = $this->withholding_tax_rate;
        } else {
            $this->withholding_tax_amount = $this->subtotal * ($this->withholding_tax_rate / 100);
        }
        
        $this->total_amount = $this->subtotal + $this->vat_amount - $this->withholding_tax_amount;
        $this->balance_due = $this->total_amount - $this->paid_amount;
        $this->save();
    }

    /**
     * Record payment for this invoice
     */
    public function recordPayment($amount, $paymentDate = null, $bankAccountId = null, $description = null, $cashDepositId = null)
    {
        $user = auth()->user();
        $paymentDate = $paymentDate ?? now();
        $description = $description ?? "Payment for Invoice #{$this->invoice_number}";

        if ($cashDepositId) {
            // Cash Deposit Payment - Create Journal Entry
            return $this->recordCashDepositPayment($amount, $paymentDate, $description, $cashDepositId);
        } else {
            // Bank Payment - Create Receipt Entry
            return $this->recordBankPayment($amount, $paymentDate, $bankAccountId, $description);
        }
    }

    /**
     * Record bank payment (Receipt + GL)
     */
    private function recordBankPayment($amount, $paymentDate, $bankAccountId, $description)
    {
        $user = auth()->user();

        // Create receipt record
        $receipt = Receipt::create([
            'reference' => $this->id,
            'reference_type' => 'sales_invoice',
            'reference_number' => $this->invoice_number,
            'amount' => $amount,
            'date' => $paymentDate,
            'description' => $description,
            'user_id' => $user->id,
            'bank_account_id' => $bankAccountId,
            'payee_type' => 'customer',
            'payee_id' => $this->customer_id,
            'payee_name' => $this->customer->name,
            'branch_id' => $this->branch_id,
            'approved' => true,
            'approved_by' => $user->id,
            'approved_at' => now(),
        ]);

        // Create receipt item
        \App\Models\ReceiptItem::create([
            'receipt_id' => $receipt->id,
            'chart_account_id' => $this->customer->receivable_account_id ?? 1,
            'amount' => $amount,
            'description' => $description,
        ]);

        // Create GL transactions for bank payment
        $this->createBankPaymentGlTransactions($receipt, $amount, $paymentDate, $description);

        // Update invoice paid amount
        $this->increment('paid_amount', $amount);
        $this->balance_due = $this->total_amount - $this->paid_amount;
        
        // Update status if fully paid
        if ($this->paid_amount >= $this->total_amount) {
            $this->status = 'paid';
        } else {
            $this->status = 'sent';
        }
        
        $this->save();

        return $receipt;
    }

    /**
     * Record cash deposit payment (Journal + GL)
     */
    private function recordCashDepositPayment($amount, $paymentDate, $description, $cashDepositId)
    {
        $user = auth()->user();
        $cashDeposit = CashDeposit::findOrFail($cashDepositId);

        // Create journal entry
        $journal = Journal::create([
            'reference' => $this->id,
            'reference_type' => 'sales_invoice',
            'date' => $paymentDate,
            'description' => $description,
            'user_id' => $user->id,
            'customer_id' => $this->customer_id,
            'branch_id' => $this->branch_id,
        ]);

        // Create journal items
        \App\Models\JournalItem::create([
            'journal_id' => $journal->id,
            'chart_account_id' => $cashDeposit->type->chart_account_id,
            'amount' => $amount,
            'nature' => 'debit',
            'description' => $description,
        ]);

        \App\Models\JournalItem::create([
            'journal_id' => $journal->id,
            'chart_account_id' => $this->customer->receivable_account_id ?? 1,
            'amount' => $amount,
            'nature' => 'credit',
            'description' => $description,
        ]);

        // Create GL transactions for cash deposit payment
        $this->createCashDepositPaymentGlTransactions($journal, $amount, $paymentDate, $description, $cashDeposit);

        // Update invoice paid amount
        $this->increment('paid_amount', $amount);
        $this->balance_due = $this->total_amount - $this->paid_amount;
        
        // Update status if fully paid
        if ($this->paid_amount >= $this->total_amount) {
            $this->status = 'paid';
        } else {
            $this->status = 'sent';
        }
        
        $this->save();

        return $journal;
    }

    /**
     * Create GL transactions for bank payment
     */
    private function createBankPaymentGlTransactions($receipt, $amount, $paymentDate, $description)
    {
        $user = auth()->user();
        $bankAccount = $receipt->bankAccount;

        $transactions = [];

        // 1. Debit Bank Account (or Cash if no bank account)
        if ($bankAccount) {
            $transactions[] = [
                'chart_account_id' => $bankAccount->chart_account_id,
                'customer_id' => $this->customer_id,
                'amount' => $amount,
                'nature' => 'debit',
                'transaction_id' => $receipt->id,
                'transaction_type' => 'receipt',
                'date' => $paymentDate,
                'description' => $description,
                'branch_id' => $this->branch_id,
                'user_id' => $user->id,
            ];
        } else {
            // Cash payment - use default cash account
            $cashAccountId = \App\Models\SystemSetting::where('key', 'inventory_default_cash_account')->value('value') ?? 1;
            $transactions[] = [
                'chart_account_id' => $cashAccountId,
                'customer_id' => $this->customer_id,
                'amount' => $amount,
                'nature' => 'debit',
                'transaction_id' => $receipt->id,
                'transaction_type' => 'receipt',
                'date' => $paymentDate,
                'description' => $description,
                'branch_id' => $this->branch_id,
                'user_id' => $user->id,
            ];
        }

        // 2. Credit Accounts Receivable
        $transactions[] = [
            'chart_account_id' => $this->customer->receivable_account_id ?? 1,
            'customer_id' => $this->customer_id,
            'amount' => $amount,
            'nature' => 'credit',
            'transaction_id' => $receipt->id,
            'transaction_type' => 'receipt',
            'date' => $paymentDate,
            'description' => $description,
            'branch_id' => $this->branch_id,
            'user_id' => $user->id,
        ];

        // Create all transactions
        foreach ($transactions as $transaction) {
            GlTransaction::create($transaction);
        }
    }

    /**
     * Create GL transactions for cash deposit payment
     */
    private function createCashDepositPaymentGlTransactions($journal, $amount, $paymentDate, $description, $cashDeposit)
    {
        $user = auth()->user();

        $transactions = [];

        // 1. Debit Cash Deposit Account
        $transactions[] = [
            'chart_account_id' => $cashDeposit->type->chart_account_id,
            'customer_id' => $this->customer_id,
            'amount' => $amount,
            'nature' => 'debit',
            'transaction_id' => $journal->id,
            'transaction_type' => 'journal',
            'date' => $paymentDate,
            'description' => $description,
            'branch_id' => $this->branch_id,
            'user_id' => $user->id,
        ];

        // 2. Credit Accounts Receivable
        $transactions[] = [
            'chart_account_id' => $this->customer->receivable_account_id ?? 1,
            'customer_id' => $this->customer_id,
            'amount' => $amount,
            'nature' => 'credit',
            'transaction_id' => $journal->id,
            'transaction_type' => 'journal',
            'date' => $paymentDate,
            'description' => $description,
            'branch_id' => $this->branch_id,
            'user_id' => $user->id,
        ];

        // Create all transactions
        foreach ($transactions as $transaction) {
            GlTransaction::create($transaction);
        }

        // Reduce cash deposit balance
        $cashDeposit->decrement('amount', $amount);
    }

    /**
     * Get all receipts for this invoice
     */
    public function receipts()
    {
        return $this->hasMany(Receipt::class, 'reference')
            ->where('reference_type', 'sales_invoice');
    }

    /**
     * Reverse a payment (for corrections or refunds)
     */
    public function reversePayment($receiptId, $reason = null)
    {
        $receipt = Receipt::findOrFail($receiptId);
        
        if ($receipt->reference != $this->id || $receipt->reference_type != 'sales_invoice') {
            throw new \Exception('Receipt does not belong to this invoice');
        }

        $user = auth()->user();
        $description = $reason ?? "Reversal of payment for Invoice #{$this->invoice_number}";

        // Create reversal GL transactions
        $this->createReversalGlTransactions($receipt, $description);

        // Update invoice paid amount
        $this->decrement('paid_amount', $receipt->amount);
        $this->balance_due = $this->total_amount - $this->paid_amount;
        
        // Update status
        if ($this->paid_amount <= 0) {
            $this->status = 'sent';
        } else {
            $this->status = 'sent'; // Partial payment
        }
        
        $this->save();

        // Mark receipt as reversed
        $receipt->update([
            'approved' => false,
            'description' => $receipt->description . ' (REVERSED: ' . $reason . ')'
        ]);

        return $receipt;
    }

    /**
     * Create reversal GL transactions
     */
    private function createReversalGlTransactions($receipt, $description)
    {
        $user = auth()->user();
        $bankAccount = $receipt->bankAccount;

        $transactions = [];

        // 1. Credit Bank Account (or Cash if no bank account) - Reverse the debit
        if ($bankAccount) {
            $transactions[] = [
                'chart_account_id' => $bankAccount->chart_account_id,
                'customer_id' => $this->customer_id,
                'amount' => $receipt->amount,
                'nature' => 'credit',
                'transaction_id' => $receipt->id,
                'transaction_type' => 'receipt_reversal',
                'date' => now(),
                'description' => $description,
                'branch_id' => $this->branch_id,
                'user_id' => $user->id,
            ];
        } else {
            // Use cash account if no bank account specified
            $cashAccountId = SystemSetting::where('key', 'inventory_default_cash_account')->value('value') ?? 1;
            $transactions[] = [
                'chart_account_id' => $cashAccountId,
                'customer_id' => $this->customer_id,
                'amount' => $receipt->amount,
                'nature' => 'credit',
                'transaction_id' => $receipt->id,
                'transaction_type' => 'receipt_reversal',
                'date' => now(),
                'description' => $description,
                'branch_id' => $this->branch_id,
                'user_id' => $user->id,
            ];
        }

        // 2. Debit Accounts Receivable - Reverse the credit
        $transactions[] = [
            'chart_account_id' => $this->customer->receivable_account_id ?? 1,
            'customer_id' => $this->customer_id,
            'amount' => $receipt->amount,
            'nature' => 'debit',
            'transaction_id' => $receipt->id,
            'transaction_type' => 'receipt_reversal',
            'date' => now(),
            'description' => $description,
            'branch_id' => $this->branch_id,
            'user_id' => $user->id,
        ];

        // 3. Handle Cash Deposit (if applicable) - Reverse the credit
        if ($receipt->cash_deposit_id) {
            $cashDeposit = CashDeposit::find($receipt->cash_deposit_id);
            if ($cashDeposit) {
                $transactions[] = [
                    'chart_account_id' => $cashDeposit->chart_account_id,
                    'customer_id' => $this->customer_id,
                    'amount' => $receipt->amount,
                    'nature' => 'debit',
                    'transaction_id' => $receipt->id,
                    'transaction_type' => 'receipt_reversal',
                    'date' => now(),
                    'description' => $description,
                    'branch_id' => $this->branch_id,
                    'user_id' => $user->id,
                ];
            }
        }

        // Create all transactions
        foreach ($transactions as $transaction) {
            GlTransaction::create($transaction);
        }
    }

    /**
     * Get payment history for this invoice
     */
    public function getPaymentHistory()
    {
        return $this->receipts()
            ->with(['user', 'bankAccount'])
            ->orderBy('date', 'desc')
            ->get();
    }

    /**
     * Check if invoice is overdue
     */
    public function isOverdue()
    {
        return $this->due_date < now()->toDateString() && $this->status !== 'paid';
    }

    /**
     * Get overdue days
     */
    public function getOverdueDays()
    {
        if (!$this->isOverdue()) {
            return 0;
        }
        
        return now()->diffInDays($this->due_date);
    }
}
