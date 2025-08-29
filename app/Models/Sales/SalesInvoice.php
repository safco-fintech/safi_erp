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
use App\Models\Payment;
use App\Models\Sales\CreditNote;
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
        'currency',
        'exchange_rate',
        'withholding_tax_amount',
        'withholding_tax_rate',
        'withholding_tax_type',
        'early_payment_discount_enabled',
        'early_payment_discount_type',
        'early_payment_discount_rate',
        'early_payment_days',
        'late_payment_fees_enabled',
        'late_payment_fees_type',
        'late_payment_fees_rate',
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
        'currency' => 'string',
        'exchange_rate' => 'decimal:6',
        'withholding_tax_amount' => 'decimal:2',
        'withholding_tax_rate' => 'decimal:2',
        'withholding_tax_type' => 'string',
        'payment_days' => 'integer',
        'early_payment_discount_enabled' => 'boolean',
        'early_payment_discount_type' => 'string',
        'early_payment_discount_rate' => 'decimal:2',
        'early_payment_days' => 'integer',
        'late_payment_fees_enabled' => 'boolean',
        'late_payment_fees_type' => 'string',
        'late_payment_fees_rate' => 'decimal:2',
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
        $userId = $user ? $user->id : 1; // Default to user ID 1 if no authenticated user
        
        // Delete existing transactions for this invoice
        $this->glTransactions()->delete();

        $transactions = [];

        // 1. Debit Accounts Receivable (Customer)
        $transactions[] = [
            'chart_account_id' => $this->getReceivableAccountId(),
            'customer_id' => $this->customer_id,
            'amount' => $this->total_amount,
            'nature' => 'debit',
            'transaction_id' => $this->id,
            'transaction_type' => 'sales_invoice',
            'date' => $this->invoice_date,
            'description' => "Invoice #{$this->invoice_number} - {$this->customer->name}",
            'branch_id' => $this->branch_id,
            'user_id' => $userId,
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
            'user_id' => $userId,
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
                'user_id' => $userId,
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
                'user_id' => $userId,
            ];
        }

        // 5. Handle Withholding Tax (if withholding tax > 0)
        if ($this->withholding_tax_amount > 0) {
            $isWithholdingReceivable = $this->getWithholdingTaxNature();
            $description = $isWithholdingReceivable ? "Withholding Tax Receivable from Invoice" : "Withholding Tax Payable";
            
            $transactions[] = [
                'chart_account_id' => $this->getWithholdingTaxAccountId(),
                'customer_id' => $this->customer_id,
                'amount' => $this->withholding_tax_amount,
                'nature' => $isWithholdingReceivable ? 'debit' : 'credit', // Receivable = debit, Payable = credit
                'transaction_id' => $this->id,
                'transaction_type' => 'sales_invoice',
                'date' => $this->invoice_date,
                'description' => "{$description} - Invoice #{$this->invoice_number}",
                'branch_id' => $this->branch_id,
                'user_id' => $userId,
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
                'user_id' => $userId,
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
                'user_id' => $userId,
            ];
        }

        // Create all transactions
        foreach ($transactions as $transaction) {
            GlTransaction::create($transaction);
        }
    }

    /**
     * Create GL transactions for early payment discount when payment is received
     */
    public function createEarlyPaymentDiscountTransactions($paymentAmount, $paymentDate)
    {
        if (!$this->early_payment_discount_enabled || !$this->isEarlyPaymentDiscountValid()) {
            return;
        }

        $earlyDiscount = $this->calculateEarlyPaymentDiscount();
        if ($earlyDiscount <= 0) {
            return;
        }

        // Only apply discount if payment is made within early payment period
        $earlyPaymentDate = $this->getEarlyPaymentDiscountExpiryDate();
        if ($paymentDate > $earlyPaymentDate) {
            return;
        }

        $user = auth()->user();
        $userId = $user ? $user->id : 1; // Default to user ID 1 if no authenticated user
        $transactions = [];

        // 1. Debit Early Payment Discount Expense
        $transactions[] = [
            'chart_account_id' => $this->getEarlyPaymentDiscountAccountId(),
            'customer_id' => $this->customer_id,
            'amount' => $earlyDiscount,
            'nature' => 'debit',
            'transaction_id' => $this->id,
            'transaction_type' => 'early_payment_discount',
            'date' => $paymentDate,
            'description' => "Early Payment Discount - Invoice #{$this->invoice_number}",
            'branch_id' => $this->branch_id,
            'user_id' => $userId,
        ];

        // 2. Credit Accounts Receivable (reduce the receivable)
        $transactions[] = [
            'chart_account_id' => $this->getReceivableAccountId(),
            'customer_id' => $this->customer_id,
            'amount' => $earlyDiscount,
            'nature' => 'credit',
            'transaction_id' => $this->id,
            'transaction_type' => 'early_payment_discount',
            'date' => $paymentDate,
            'description' => "Early Payment Discount Applied - Invoice #{$this->invoice_number}",
            'branch_id' => $this->branch_id,
            'user_id' => $userId,
        ];

        // Create all transactions
        foreach ($transactions as $transaction) {
            GlTransaction::create($transaction);
        }
    }

    /**
     * Create GL transactions for late payment fees
     */
    public function createLatePaymentFeesTransactions($feeAmount, $feeDate)
    {
        if (!$this->late_payment_fees_enabled || !$this->isOverdue()) {
            return;
        }

        if ($feeAmount <= 0) {
            return;
        }

        $user = auth()->user();
        $userId = $user ? $user->id : 1; // Default to user ID 1 if no authenticated user
        $transactions = [];

        // 1. Debit Accounts Receivable (increase the receivable)
        $transactions[] = [
            'chart_account_id' => $this->getReceivableAccountId(),
            'customer_id' => $this->customer_id,
            'amount' => $feeAmount,
            'nature' => 'debit',
            'transaction_id' => $this->id,
            'transaction_type' => 'late_payment_fees',
            'date' => $feeDate,
            'description' => "Late Payment Fees - Invoice #{$this->invoice_number}",
            'branch_id' => $this->branch_id,
            'user_id' => $userId,
        ];

        // 2. Credit Late Payment Fees Income
        $transactions[] = [
            'chart_account_id' => $this->getLatePaymentFeesAccountId(),
            'customer_id' => $this->customer_id,
            'amount' => $feeAmount,
            'nature' => 'credit',
            'transaction_id' => $this->id,
            'transaction_type' => 'late_payment_fees',
            'date' => $feeDate,
            'description' => "Late Payment Fees Income - Invoice #{$this->invoice_number}",
            'branch_id' => $this->branch_id,
            'user_id' => $userId,
        ];

        // Create all transactions
        foreach ($transactions as $transaction) {
            GlTransaction::create($transaction);
        }
    }

    /**
     * Apply late payment fees to overdue invoice
     * This method should be called periodically or when processing overdue invoices
     */
    public function applyLatePaymentFees()
    {
        if (!$this->late_payment_fees_enabled || !$this->isOverdue()) {
            return false;
        }

        $feeAmount = $this->calculateLatePaymentFees();
        if ($feeAmount <= 0) {
            return false;
        }

        // Check if late payment fees have already been applied for this period
        $existingFees = $this->glTransactions()
            ->where('transaction_type', 'late_payment_fees')
            ->where('date', '>=', now()->startOfMonth())
            ->sum('amount');

        if ($existingFees > 0) {
            return false; // Fees already applied for this period
        }

        // Create late payment fees GL transactions
        $this->createLatePaymentFeesTransactions($feeAmount, now());

        // Update invoice balance due
        $this->balance_due = $this->balance_due + $feeAmount;
        $this->save();

        return true;
    }

    /**
     * Get account IDs from inventory items or default settings
     */
    public function getSalesAccountId()
    {
        // Try to get from first item, otherwise use default
        $firstItem = $this->items()->with('inventoryItem')->first();
        if ($firstItem && $firstItem->inventoryItem && $firstItem->inventoryItem->sales_account_id) {
            return $firstItem->inventoryItem->sales_account_id;
        }

        // Use default from settings
        return \App\Models\SystemSetting::where('key', 'inventory_default_sales_account')->value('value') ?? 53; // Sales Revenue
    }

    // Get sales receivable account ID
     public function getReceivableAccountId()
    {
        // Try to get from customer, otherwise use default
        if ($this->customer && $this->customer->receivable_account_id) {
            return $this->customer->receivable_account_id;
        }

        // Use default from settings
        return \App\Models\SystemSetting::where('key', 'inventory_default_receivable_account')->value('value') ?? 6; // Trade Receivables
    }

    public function getVatAccountId()
    {
        $firstItem = $this->items()->with('inventoryItem')->first();
        if ($firstItem && $firstItem->inventoryItem && $firstItem->inventoryItem->vat_account_id) {
            return $firstItem->inventoryItem->vat_account_id;
        }

        return \App\Models\SystemSetting::where('key', 'inventory_default_vat_account')->value('value') ?? 36; // VAT Account
    }

    public function getWithholdingTaxAccountId()
    {
        $firstItem = $this->items()->with('inventoryItem')->first();
        if ($firstItem && $firstItem->inventoryItem && $firstItem->inventoryItem->withholding_tax_account_id) {
            return $firstItem->inventoryItem->withholding_tax_account_id;
        }

        return \App\Models\SystemSetting::where('key', 'inventory_default_withholding_tax_account')->value('value') ?? 37; // Withholding Tax Payable
    }

    public function getDiscountAccountId()
    {
        $firstItem = $this->items()->with('inventoryItem')->first();
        if ($firstItem && $firstItem->inventoryItem && $firstItem->inventoryItem->discount_account_id) {
            return $firstItem->inventoryItem->discount_account_id;
        }

        return \App\Models\SystemSetting::where('key', 'inventory_default_discount_account')->value('value') ?? 1;
    }

    public function getDiscountIncomeAccountId()
    {
        $firstItem = $this->items()->with('inventoryItem')->first();
        if ($firstItem && $firstItem->inventoryItem && $firstItem->inventoryItem->discount_income_account_id) {
            return $firstItem->inventoryItem->discount_income_account_id;
        }

        return \App\Models\SystemSetting::where('key', 'inventory_default_discount_income_account')->value('value') ?? 1;
    }

    public function getWithholdingTaxNature()
    {
        $firstItem = $this->items()->with('inventoryItem')->first();
        if ($firstItem && $firstItem->inventoryItem && isset($firstItem->inventoryItem->is_withholding_receivable)) {
            return $firstItem->inventoryItem->is_withholding_receivable;
        }

        return \App\Models\SystemSetting::where('key', 'inventory_default_is_withholding_receivable')->value('value') ?? false; // Default to payable (false)
    }

    public function getCostAccountId()
    {
        $firstItem = $this->items()->with('inventoryItem')->first();
        if ($firstItem && $firstItem->inventoryItem && $firstItem->inventoryItem->cost_account_id) {
            return $firstItem->inventoryItem->cost_account_id;
        }

        return \App\Models\SystemSetting::where('key', 'inventory_default_cost_account')->value('value') ?? 173; // Cost of Goods Sold
    }

    public function getInventoryAccountId()
    {
        $firstItem = $this->items()->with('inventoryItem')->first();
        if ($firstItem && $firstItem->inventoryItem && $firstItem->inventoryItem->inventory_account_id) {
            return $firstItem->inventoryItem->inventory_account_id;
        }

        return \App\Models\SystemSetting::where('key', 'inventory_default_inventory_account')->value('value') ?? 185; // Merchandise Inventory
    }

    public function getEarlyPaymentDiscountAccountId()
    {
        $firstItem = $this->items()->with('inventoryItem')->first();
        if ($firstItem && $firstItem->inventoryItem && $firstItem->inventoryItem->early_payment_discount_account_id) {
            return $firstItem->inventoryItem->early_payment_discount_account_id;
        }

        return \App\Models\SystemSetting::where('key', 'inventory_default_early_payment_discount_account')->value('value') ?? 1;
    }

    public function getLatePaymentFeesAccountId()
    {
        $firstItem = $this->items()->with('inventoryItem')->first();
        if ($firstItem && $firstItem->inventoryItem && $firstItem->inventoryItem->late_payment_fees_account_id) {
            return $firstItem->inventoryItem->late_payment_fees_account_id;
        }

        return \App\Models\SystemSetting::where('key', 'inventory_default_late_payment_fees_account')->value('value') ?? 1;
    }

    /**
     * Get FX Gain Account ID
     */
    public function getFxGainAccountId()
    {
        return \App\Models\SystemSetting::where('key', 'fx_gain_account_id')->value('value') ?? 51; // Foreign Exchange Gain (4103)
    }

    /**
     * Get FX Loss Account ID
     */
    public function getFxLossAccountId()
    {
        return \App\Models\SystemSetting::where('key', 'fx_loss_account_id')->value('value') ?? 168; // Foreign Exchange Loss (5303)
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
    public function recordPayment($amount, $paymentDate = null, $bankAccountId = null, $description = null, $cashDepositId = null, $paymentExchangeRate = null)
    {
        $user = auth()->user();
        $paymentDate = $paymentDate ?? now();
        $description = $description ?? "Payment for Invoice #{$this->invoice_number}";

        // Handle FX gain/loss if invoice is in foreign currency
        if ($this->currency !== 'TZS' && $paymentExchangeRate) {
            $this->handleForeignExchangeGainLoss($amount, $paymentExchangeRate, $paymentDate);
        }

        if ($cashDepositId) {
            // Cash Deposit Payment - Create Journal Entry
            return $this->recordCashDepositPayment($amount, $paymentDate, $description, $cashDepositId);
        } else {
            // Bank Payment - Create Receipt Entry
            return $this->recordBankPayment($amount, $paymentDate, $bankAccountId, $description);
        }
    }

    /**
     * Handle foreign exchange gain/loss on payment
     */
    private function handleForeignExchangeGainLoss($paymentAmount, $paymentExchangeRate, $paymentDate)
    {
        $user = auth()->user();
        $userId = $user ? $user->id : ($this->created_by ?? 1);

        // Calculate the difference between invoice rate and payment rate
        $invoiceAmountInTZS = $paymentAmount * $this->exchange_rate;
        $paymentAmountInTZS = $paymentAmount * $paymentExchangeRate;
        $fxDifference = $paymentAmountInTZS - $invoiceAmountInTZS;

        if (abs($fxDifference) > 0.01) { // Only create GL entry if difference is significant
            $transactions = [];

            if ($fxDifference > 0) {
                // FX Gain - Credit FX Gain Account
                $transactions[] = [
                    'chart_account_id' => $this->getFxGainAccountId(),
                    'customer_id' => $this->customer_id,
                    'amount' => $fxDifference,
                    'nature' => 'credit',
                    'transaction_id' => $this->id,
                    'transaction_type' => 'sales_invoice_fx_gain',
                    'date' => $paymentDate,
                    'description' => "FX Gain - Invoice #{$this->invoice_number} - Rate difference: {$this->exchange_rate} to {$paymentExchangeRate}",
                    'branch_id' => $this->branch_id,
                    'user_id' => $userId,
                ];
            } else {
                // FX Loss - Debit FX Loss Account
                $transactions[] = [
                    'chart_account_id' => $this->getFxLossAccountId(),
                    'customer_id' => $this->customer_id,
                    'amount' => abs($fxDifference),
                    'nature' => 'debit',
                    'transaction_id' => $this->id,
                    'transaction_type' => 'sales_invoice_fx_loss',
                    'date' => $paymentDate,
                    'description' => "FX Loss - Invoice #{$this->invoice_number} - Rate difference: {$this->exchange_rate} to {$paymentExchangeRate}",
                    'branch_id' => $this->branch_id,
                    'user_id' => $userId,
                ];
            }

            // Create GL transactions
            foreach ($transactions as $transaction) {
                \App\Models\GlTransaction::create($transaction);
            }
        }
    }

    /**
     * Record bank payment (Receipt + GL)
     */
    public function recordBankPayment($amount, $paymentDate, $bankAccountId, $description)
    {
        $user = auth()->user();
        $userId = $user ? $user->id : ($this->created_by ?? 1); // Fallback to created_by or default user ID

        // Create receipt record
        $receipt = Receipt::create([
            'reference' => $this->id,
            'reference_type' => 'sales_invoice',
            'reference_number' => $this->invoice_number,
            'amount' => $amount,
            'date' => $paymentDate,
            'description' => $description,
            'user_id' => $userId,
            'bank_account_id' => $bankAccountId,
            'payee_type' => 'customer',
            'payee_id' => $this->customer_id,
            'payee_name' => $this->customer->name,
            'branch_id' => $this->branch_id,
            'approved' => true,
            'approved_by' => $userId,
            'approved_at' => now(),
        ]);

        // Create receipt item
        \App\Models\ReceiptItem::create([
            'receipt_id' => $receipt->id,
            'chart_account_id' => $this->customer->receivable_account_id ?? 6, // Trade Receivables (ID 6)
            'amount' => $amount,
            'description' => $description,
        ]);

        // Create GL transactions for bank payment
        $this->createBankPaymentGlTransactions($receipt, $amount, $paymentDate, $description);

        // Create early payment discount GL transactions if applicable
        $this->createEarlyPaymentDiscountTransactions($amount, $paymentDate);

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
     * Record cash deposit payment (Payment + GL)
     */
    public function recordCashDepositPayment($amount, $paymentDate, $description, $cashDepositId)
    {
        $user = auth()->user();
        $userId = $user ? $user->id : ($this->created_by ?? 1); // Fallback to created_by or default user ID
        
        if ($cashDepositId) {
            // Specific cash deposit payment
            $cashDeposit = CashDeposit::findOrFail($cashDepositId);
            
            // Create payment record
            $payment = Payment::create([
                'customer_id' => $this->customer_id,
                'amount' => $amount,
                'date' => $paymentDate,
                'reference' => $this->invoice_number,
                'reference_type' => 'sales_invoice',
                'description' => $description,
                'branch_id' => $this->branch_id,
                'user_id' => $userId,
                'bank_account_id' => $cashDeposit->type->chart_account_id,
                'cash_deposit_id' => $cashDepositId,
            ]);
            
            // Reduce cash deposit balance
            $cashDeposit->decrement('amount', $amount);
        } else {
            // Customer balance payment (cash_deposit_id is null)
            $payment = Payment::create([
                'customer_id' => $this->customer_id,
                'amount' => $amount,
                'date' => $paymentDate,
                'reference' => $this->invoice_number,
                'reference_type' => 'sales_invoice',
                'description' => $description,
                'branch_id' => $this->branch_id,
                'user_id' => $userId,
                'bank_account_id' => 1, // Default Cash Account (Cash on Hand)
                'cash_deposit_id' => null,
            ]);
                }

        // Create GL transactions for cash deposit payment
        $this->createCashDepositPaymentGlTransactions($payment, $amount, $paymentDate, $description);

        // Create early payment discount GL transactions if applicable
        $this->createEarlyPaymentDiscountTransactions($amount, $paymentDate);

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

        return $payment;
    }

    /**
     * Create GL transactions for bank payment
     */
    public function createBankPaymentGlTransactions($receipt, $amount, $paymentDate, $description)
    {
        $user = auth()->user();
        $userId = $user ? $user->id : ($this->created_by ?? 1); // Fallback to created_by or default user ID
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
                'user_id' => $userId,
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
                'user_id' => $userId,
            ];
        }

        // 2. Credit Accounts Receivable
        $transactions[] = [
            'chart_account_id' => $this->customer->receivable_account_id ?? 6, // Trade Receivables (ID 6)
            'customer_id' => $this->customer_id,
            'amount' => $amount,
            'nature' => 'credit',
            'transaction_id' => $receipt->id,
            'transaction_type' => 'receipt',
            'date' => $paymentDate,
            'description' => $description,
            'branch_id' => $this->branch_id,
            'user_id' => $userId,
        ];

        // Create all transactions
        foreach ($transactions as $transaction) {
            GlTransaction::create($transaction);
        }
    }

    /**
     * Create GL transactions for bank payment (for payments)
     */
    private function createBankPaymentGlTransactionsForPayment($payment, $amount, $paymentDate, $description)
    {
        $user = auth()->user();
        $userId = $user ? $user->id : ($this->created_by ?? 1); // Fallback to created_by or default user ID
        $bankAccount = $payment->bankAccount;

        $transactions = [];

        // 1. Debit Bank Account (or Cash if no bank account)
        if ($bankAccount) {
            $transactions[] = [
                'chart_account_id' => $bankAccount->chart_account_id,
                'customer_id' => $this->customer_id,
                'amount' => $amount,
                'nature' => 'debit',
                'transaction_id' => $payment->id,
                'transaction_type' => 'payment',
                'date' => $paymentDate,
                'description' => $description,
                'branch_id' => $this->branch_id,
                'user_id' => $userId,
            ];
        } else {
            // Cash payment - use default cash account
            $cashAccountId = \App\Models\SystemSetting::where('key', 'inventory_default_cash_account')->value('value') ?? 1;
            $transactions[] = [
                'chart_account_id' => $cashAccountId,
                'customer_id' => $this->customer_id,
                'amount' => $amount,
                'nature' => 'debit',
                'transaction_id' => $payment->id,
                'transaction_type' => 'payment',
                'date' => $paymentDate,
                'description' => $description,
                'branch_id' => $this->branch_id,
                'user_id' => $userId,
            ];
        }

        // 2. Credit Accounts Receivable
        $transactions[] = [
            'chart_account_id' => $this->customer->receivable_account_id ?? 6, // Trade Receivables (ID 6)
            'customer_id' => $this->customer_id,
            'amount' => $amount,
            'nature' => 'credit',
            'transaction_id' => $payment->id,
            'transaction_type' => 'payment',
            'date' => $paymentDate,
            'description' => $description,
            'branch_id' => $this->branch_id,
            'user_id' => $userId,
        ];

        // Create all transactions
        foreach ($transactions as $transaction) {
            GlTransaction::create($transaction);
        }
    }

    /**
     * Create GL transactions for cash deposit payment
     */
    private function createCashDepositPaymentGlTransactions($payment, $amount, $paymentDate, $description)
    {
        $user = auth()->user();
        $userId = $user ? $user->id : ($this->created_by ?? 1); // Fallback to created_by or default user ID

        $transactions = [];

        // 1. Debit Cash Deposit Account or Customer Balance
        if ($payment->cash_deposit_id) {
            // Specific cash deposit
            $cashDeposit = $payment->cashDeposit;
            $debitAccountId = $cashDeposit->type->chart_account_id;
        } else {
            // Customer balance - find first available cash deposit account
            $firstDeposit = $this->customer->cashDeposits()
                ->where('amount', '>', 0)
                ->with('type')
                ->first();
            
            if ($firstDeposit) {
                $debitAccountId = $firstDeposit->type->chart_account_id;
            } else {
                // Fallback to default cash account
                $debitAccountId = \App\Models\SystemSetting::where('key', 'inventory_default_cash_account')->value('value') ?? 1;
            }
        }

        $transactions[] = [
            'chart_account_id' => $debitAccountId,
            'customer_id' => $this->customer_id,
            'amount' => $amount,
            'nature' => 'debit',
            'transaction_id' => $payment->id,
            'transaction_type' => 'payment',
            'date' => $paymentDate,
            'description' => $description,
            'branch_id' => $this->branch_id,
            'user_id' => $userId,
        ];

        // 2. Credit Accounts Receivable
        $transactions[] = [
            'chart_account_id' => $this->customer->receivable_account_id ?? 6, // Trade Receivables (ID 6)
            'customer_id' => $this->customer_id,
            'amount' => $amount,
            'nature' => 'credit',
            'transaction_id' => $payment->id,
            'transaction_type' => 'payment',
            'date' => $paymentDate,
            'description' => $description,
            'branch_id' => $this->branch_id,
            'user_id' => $userId,
        ];

        // Create all transactions
        foreach ($transactions as $transaction) {
            GlTransaction::create($transaction);
        }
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
     * Get all payments for this invoice
     */
    public function payments()
    {
        return $this->hasMany(Payment::class, 'reference', 'invoice_number')
            ->where('reference_type', 'sales_invoice');
    }

    public function creditNotes(): HasMany
    {
        return $this->hasMany(CreditNote::class);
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
                'user_id' => $userId,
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
                'user_id' => $userId,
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
            'user_id' => $userId,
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
                    'user_id' => $userId,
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
        
        return $this->due_date->diffInDays(now());
    }

    /**
     * Calculate early payment discount amount
     */
    public function calculateEarlyPaymentDiscount()
    {
        if (!$this->early_payment_discount_enabled || $this->balance_due <= 0) {
            return 0;
        }

        $earlyPaymentDate = $this->invoice_date->addDays($this->early_payment_days);
        
        // Check if current date is within early payment period
        if (now()->toDateString() <= $earlyPaymentDate->toDateString()) {
            if ($this->early_payment_discount_type === 'percentage') {
                return $this->balance_due * ($this->early_payment_discount_rate / 100);
            } else {
                return $this->early_payment_discount_rate;
            }
        }

        return 0;
    }

    /**
     * Calculate late payment fees
     */
    public function calculateLatePaymentFees()
    {
        if (!$this->late_payment_fees_enabled || $this->balance_due <= 0) {
            return 0;
        }

        if (!$this->isOverdue()) {
            return 0;
        }

        $overdueDays = $this->getOverdueDays();

        if ($this->late_payment_fees_type === 'monthly') {
            // Calculate monthly fees (30 days per month)
            $months = ceil($overdueDays / 30);
            return $this->balance_due * ($this->late_payment_fees_rate / 100) * $months;
        } else {
            // One-time charge
            return $this->balance_due * ($this->late_payment_fees_rate / 100);
        }
    }

    /**
     * Get the amount due with early payment discount applied
     */
    public function getAmountDueWithEarlyDiscount()
    {
        $earlyDiscount = $this->calculateEarlyPaymentDiscount();
        return max(0, $this->balance_due - $earlyDiscount);
    }

    /**
     * Get the amount due with late payment fees applied
     */
    public function getAmountDueWithLateFees()
    {
        $lateFees = $this->calculateLatePaymentFees();
        return $this->balance_due + $lateFees;
    }

    /**
     * Check if early payment discount is still valid
     */
    public function isEarlyPaymentDiscountValid()
    {
        if (!$this->early_payment_discount_enabled) {
            return false;
        }

        $earlyPaymentDate = $this->invoice_date->addDays($this->early_payment_days);
        return now()->toDateString() <= $earlyPaymentDate->toDateString();
    }

    /**
     * Get early payment discount expiry date
     */
    public function getEarlyPaymentDiscountExpiryDate()
    {
        if (!$this->early_payment_discount_enabled) {
            return null;
        }

        return $this->invoice_date->addDays($this->early_payment_days);
    }

    /**
     * Get early payment discount text
     */
    public function getEarlyPaymentDiscountText()
    {
        if (!$this->early_payment_discount_enabled) {
            return 'No early payment discount';
        }

        $type = $this->early_payment_discount_type === 'percentage' ? '%' : 'TSh';
        $rate = $this->early_payment_discount_rate;
        $days = $this->early_payment_days;

        return "{$rate}{$type} discount if paid within {$days} days";
    }

    /**
     * Get late payment fees text
     */
    public function getLatePaymentFeesText()
    {
        if (!$this->late_payment_fees_enabled) {
            return 'No late payment fees';
        }

        $type = $this->late_payment_fees_type === 'monthly' ? 'monthly' : 'one-time';
        $rate = $this->late_payment_fees_rate;

        return "{$rate}% {$type} fee for late payment";
    }
}
