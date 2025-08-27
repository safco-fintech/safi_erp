<?php

namespace App\Models\Sales;

use App\Models\Customer;
use App\Models\Inventory\Item as InventoryItem;
use App\Models\Inventory\Movement as InventoryMovement;
use App\Models\User;
use App\Models\Branch;
use App\Models\Company;
use App\Models\GlTransaction;
use App\Models\SystemSetting;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;
use Vinkla\Hashids\Facades\Hashids;

class CreditNote extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'credit_note_number',
        'sales_invoice_id',
        'customer_id',
        'credit_note_date',
        'status',
        'type',
        'subtotal',
        'vat_amount',
        'discount_amount',
        'total_amount',
        'applied_amount',
        'remaining_amount',
        'vat_rate',
        'vat_type',
        'reason',
        'notes',
        'terms_conditions',
        'branch_id',
        'company_id',
        'created_by',
        'updated_by',
        'approved_by',
        'approved_at',
    ];

    protected $casts = [
        'credit_note_date' => 'date',
        'subtotal' => 'decimal:2',
        'vat_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'applied_amount' => 'decimal:2',
        'remaining_amount' => 'decimal:2',
        'vat_rate' => 'decimal:2',
        'approved_at' => 'datetime',
    ];

    protected $dates = ['deleted_at'];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($creditNote) {
            if (empty($creditNote->credit_note_number)) {
                $creditNote->credit_note_number = self::generateCreditNoteNumber();
            }
        });
    }

    /**
     * Generate unique credit note number
     */
    public static function generateCreditNoteNumber(): string
    {
        $prefix = 'CN';
        $year = date('Y');
        $month = date('m');
        
        $lastCreditNote = self::where('credit_note_number', 'like', "{$prefix}{$year}{$month}%")
            ->orderBy('credit_note_number', 'desc')
            ->first();

        if ($lastCreditNote) {
            $lastNumber = (int) substr($lastCreditNote->credit_note_number, -4);
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }

        return $prefix . $year . $month . str_pad($newNumber, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Relationships
     */
    public function salesInvoice(): BelongsTo
    {
        return $this->belongsTo(SalesInvoice::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(CreditNoteItem::class);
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

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function glTransactions(): HasMany
    {
        return $this->hasMany(GlTransaction::class, 'transaction_id')
            ->where('transaction_type', 'credit_note');
    }

    /**
     * Accessors
     */
    public function getEncodedIdAttribute()
    {
        return Hashids::encode($this->id);
    }

    public function getStatusBadgeAttribute()
    {
        $badges = [
            'draft' => '<span class="badge bg-secondary">Draft</span>',
            'issued' => '<span class="badge bg-primary">Issued</span>',
            'applied' => '<span class="badge bg-success">Applied</span>',
            'cancelled' => '<span class="badge bg-danger">Cancelled</span>',
        ];

        return $badges[$this->status] ?? '<span class="badge bg-secondary">Unknown</span>';
    }

    public function getTypeBadgeAttribute()
    {
        $badges = [
            'return' => '<span class="badge bg-warning">Return</span>',
            'discount' => '<span class="badge bg-info">Discount</span>',
            'correction' => '<span class="badge bg-secondary">Correction</span>',
            'other' => '<span class="badge bg-dark">Other</span>',
        ];

        return $badges[$this->type] ?? '<span class="badge bg-secondary">Unknown</span>';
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

    public function scopeDraft($query)
    {
        return $query->where('status', 'draft');
    }

    public function scopeIssued($query)
    {
        return $query->where('status', 'issued');
    }

    public function scopeApplied($query)
    {
        return $query->where('status', 'applied');
    }

    public function scopeCancelled($query)
    {
        return $query->where('status', 'cancelled');
    }

    /**
     * Create double entry GL transactions for credit note
     */
    public function createDoubleEntryTransactions()
    {
        $user = auth()->user() ?? User::find($this->created_by);
        
        // Delete existing transactions for this credit note
        $this->glTransactions()->delete();

        $transactions = [];

        // 1. Credit Trade Receivables (Customer) - Reduce customer debt
        $transactions[] = [
            'chart_account_id' => $this->getCustomerReceivableAccountId(),
            'customer_id' => $this->customer_id,
            'amount' => $this->total_amount,
            'nature' => 'credit',
            'transaction_id' => $this->id,
            'transaction_type' => 'credit_note',
            'date' => $this->credit_note_date,
            'description' => "Credit Note #{$this->credit_note_number} - {$this->customer->name}",
            'branch_id' => $this->branch_id,
            'user_id' => $user->id,
        ];

        // 2. Debit Sales Returns/Allowances - Record the return
        $netCreditAmount = $this->subtotal - $this->discount_amount;
        $transactions[] = [
            'chart_account_id' => $this->getSalesReturnsAccountId(),
            'customer_id' => $this->customer_id,
            'amount' => $netCreditAmount,
            'nature' => 'debit',
            'transaction_id' => $this->id,
            'transaction_type' => 'credit_note',
            'date' => $this->credit_note_date,
            'description' => "Sales Returns - Credit Note #{$this->credit_note_number}",
            'branch_id' => $this->branch_id,
            'user_id' => $user->id,
        ];

        // 3. Debit VAT Account (if VAT amount > 0) - Reduce VAT liability
        if ($this->vat_amount > 0) {
            $transactions[] = [
                'chart_account_id' => $this->getVatAccountId(),
                'customer_id' => $this->customer_id,
                'amount' => $this->vat_amount,
                'nature' => 'debit',
                'transaction_id' => $this->id,
                'transaction_type' => 'credit_note',
                'date' => $this->credit_note_date,
                'description' => "VAT Reduction - Credit Note #{$this->credit_note_number}",
                'branch_id' => $this->branch_id,
                'user_id' => $user->id,
            ];
        }

        // 4. Debit Withholding Tax Account (if withholding tax amount > 0) - Reduce WHT liability
        $withholdingTaxAmount = $this->calculateWithholdingTaxAmount();
        if ($withholdingTaxAmount > 0) {
            $transactions[] = [
                'chart_account_id' => $this->getWithholdingTaxAccountId(),
                'customer_id' => $this->customer_id,
                'amount' => $withholdingTaxAmount,
                'nature' => 'debit',
                'transaction_id' => $this->id,
                'transaction_type' => 'credit_note',
                'date' => $this->credit_note_date,
                'description' => "Withholding Tax Reduction - Credit Note #{$this->credit_note_number}",
                'branch_id' => $this->branch_id,
                'user_id' => $user->id,
            ];
        }

        // 5. Credit Inventory (if items are returned) - Restore inventory
        $inventoryAmount = $this->calculateInventoryReturnAmount();
        if ($inventoryAmount > 0) {
            $transactions[] = [
                'chart_account_id' => $this->getInventoryAccountId(),
                'customer_id' => $this->customer_id,
                'amount' => $inventoryAmount,
                'nature' => 'credit',
                'transaction_id' => $this->id,
                'transaction_type' => 'credit_note',
                'date' => $this->credit_note_date,
                'description' => "Inventory Return - Credit Note #{$this->credit_note_number}",
                'branch_id' => $this->branch_id,
                'user_id' => $user->id,
            ];

            // 6. Debit Cost of Goods Sold - Reverse COGS
            $transactions[] = [
                'chart_account_id' => $this->getCostAccountId(),
                'customer_id' => $this->customer_id,
                'amount' => $inventoryAmount,
                'nature' => 'debit',
                'transaction_id' => $this->id,
                'transaction_type' => 'credit_note',
                'date' => $this->credit_note_date,
                'description' => "COGS Reversal - Credit Note #{$this->credit_note_number}",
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
     * Get account IDs with fallback logic: Settings -> Inventory Items -> Defaults
     */
    private function getCustomerReceivableAccountId()
    {
        // 1. Check system settings first
        $accountId = SystemSetting::where('key', 'credit_note_customer_receivable_account')->value('value');
        if ($accountId) {
            return (int) $accountId;
        }

        // 2. Check if customer has specific receivable account
        if ($this->customer && $this->customer->receivable_account_id) {
            return $this->customer->receivable_account_id;
        }

        // 3. Default to Trade Receivables (6)
        return 6;
    }

    private function getSalesReturnsAccountId()
    {
        // 1. Check system settings first
        $accountId = SystemSetting::where('key', 'credit_note_sales_returns_account')->value('value');
        if ($accountId) {
            return (int) $accountId;
        }

        // 2. Check inventory items for sales account
        $inventoryItem = $this->items->first();
        if ($inventoryItem && $inventoryItem->inventoryItem && $inventoryItem->inventoryItem->sales_account_id) {
            return $inventoryItem->inventoryItem->sales_account_id;
        }

        // 3. Default to Sales Revenue (53)
        return 53;
    }

    private function getVatAccountId()
    {
        // 1. Check system settings first
        $accountId = SystemSetting::where('key', 'credit_note_vat_account')->value('value');
        if ($accountId) {
            return (int) $accountId;
        }

        // 2. Check inventory items for VAT account
        $inventoryItem = $this->items->first();
        if ($inventoryItem && $inventoryItem->inventoryItem && $inventoryItem->inventoryItem->vat_account_id) {
            return $inventoryItem->inventoryItem->vat_account_id;
        }

        // 3. Default to VAT Account (36)
        return 36;
    }

    private function getInventoryAccountId()
    {
        // 1. Check system settings first
        $accountId = SystemSetting::where('key', 'credit_note_inventory_account')->value('value');
        if ($accountId) {
            return (int) $accountId;
        }

        // 2. Check inventory items for inventory account
        $inventoryItem = $this->items->first();
        if ($inventoryItem && $inventoryItem->inventoryItem && $inventoryItem->inventoryItem->inventory_account_id) {
            return $inventoryItem->inventoryItem->inventory_account_id;
        }

        // 3. Default to Merchandise Inventory (185)
        return 185;
    }

    private function getCostAccountId()
    {
        // 1. Check system settings first
        $accountId = SystemSetting::where('key', 'credit_note_cost_account')->value('value');
        if ($accountId) {
            return (int) $accountId;
        }

        // 2. Check inventory items for cost account
        $inventoryItem = $this->items->first();
        if ($inventoryItem && $inventoryItem->inventoryItem && $inventoryItem->inventoryItem->cost_account_id) {
            return $inventoryItem->inventoryItem->cost_account_id;
        }

        // 3. Default to Cost of Goods Sold (173)
        return 173;
    }

    private function getWithholdingTaxAccountId()
    {
        // 1. Check system settings first
        $accountId = SystemSetting::where('key', 'credit_note_withholding_tax_account')->value('value');
        if ($accountId) {
            return (int) $accountId;
        }

        // 2. Check inventory items for withholding tax account
        $inventoryItem = $this->items->first();
        if ($inventoryItem && $inventoryItem->inventoryItem && $inventoryItem->inventoryItem->withholding_tax_account_id) {
            return $inventoryItem->inventoryItem->withholding_tax_account_id;
        }

        // 3. Default to Withholding Tax Payable (37)
        return 37;
    }

    /**
     * Calculate withholding tax amount (if applicable)
     */
    private function calculateWithholdingTaxAmount()
    {
        // For now, return 0 as withholding tax is not implemented in credit note items
        // This can be extended when withholding tax is added to credit note items
        return 0;
    }

    /**
     * Calculate inventory return amount based on returned items
     */
    private function calculateInventoryReturnAmount()
    {
        $totalCost = 0;
        
        foreach ($this->items as $item) {
            if ($item->inventoryItem) {
                // Get the average cost of the item
                $averageCost = $item->inventoryItem->average_cost ?? 0;
                $totalCost += $item->quantity * $averageCost;
            }
        }
        
        return $totalCost;
    }



    /**
     * Update totals based on items
     */
    public function updateTotals()
    {
        $this->subtotal = $this->items()->sum('line_total');
        $this->vat_amount = $this->items()->sum('vat_amount');
        $this->discount_amount = $this->items()->sum('discount_amount');
        $this->total_amount = $this->subtotal + $this->vat_amount - $this->discount_amount;
        $this->remaining_amount = $this->total_amount - $this->applied_amount;
        $this->save();
    }

    /**
     * Apply credit note to customer account or future invoices
     */
    public function applyCreditNote($amount = null, $description = null)
    {
        $amount = $amount ?? $this->remaining_amount;
        $description = $description ?? "Credit Note #{$this->credit_note_number} applied";

        if ($amount > $this->remaining_amount) {
            throw new \Exception('Cannot apply more than remaining amount');
        }

        $user = auth()->user();

        // Create GL transaction for credit application
        $this->createCreditApplicationGlTransactions($amount, $description);

        // Update credit note
        $this->increment('applied_amount', $amount);
        $this->remaining_amount = $this->total_amount - $this->applied_amount;
        
        if ($this->remaining_amount <= 0) {
            $this->status = 'applied';
        } else {
            $this->status = 'issued';
        }
        
        $this->save();

        return $this;
    }

    /**
     * Create GL transactions for credit application
     */
    private function createCreditApplicationGlTransactions($amount, $description)
    {
        $user = auth()->user();

        $transactions = [];

        // 1. Debit Sales Returns/Allowances (or specific credit account)
        $transactions[] = [
            'chart_account_id' => $this->getSalesReturnsAccountId(),
            'customer_id' => $this->customer_id,
            'amount' => $amount,
            'nature' => 'debit',
            'transaction_id' => $this->id,
            'transaction_type' => 'credit_note_application',
            'date' => now(),
            'description' => $description,
            'branch_id' => $this->branch_id,
            'user_id' => $user->id,
        ];

        // 2. Credit Trade Receivables (Customer Account)
        $transactions[] = [
            'chart_account_id' => $this->getCustomerReceivableAccountId(),
            'customer_id' => $this->customer_id,
            'amount' => $amount,
            'nature' => 'credit',
            'transaction_id' => $this->id,
            'transaction_type' => 'credit_note_application',
            'date' => now(),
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
     * Process inventory returns for returned items
     */
    public function processInventoryReturns()
    {
        foreach ($this->items as $item) {
            if ($item->inventoryItem && $item->quantity > 0) {
                // Create inventory movement for return
                InventoryMovement::create([
                    'branch_id' => $this->branch_id,
                    'item_id' => $item->inventoryItem->id,
                    'user_id' => auth()->id(),
                    'movement_type' => 'inventory_in', // Return to inventory
                    'quantity' => $item->quantity,
                    'unit_cost' => $item->inventoryItem->average_cost ?? 0,
                    'total_cost' => $item->quantity * ($item->inventoryItem->average_cost ?? 0),
                    'balance_before' => $item->inventoryItem->current_stock,
                    'balance_after' => $item->inventoryItem->current_stock + $item->quantity,
                    'reference' => $this->id,
                    'reference_type' => 'credit_note',
                    'notes' => "Return from Credit Note #{$this->credit_note_number}",
                    'movement_date' => $this->credit_note_date,
                ]);

                // Update inventory item stock
                $item->inventoryItem->increment('current_stock', $item->quantity);
            }
        }
    }

    /**
     * Approve credit note
     */
    public function approve($approvedBy = null)
    {
        $user = $approvedBy ?? auth()->user();
        
        $this->update([
            'status' => 'issued',
            'approved_by' => $user->id,
            'approved_at' => now(),
        ]);

        // Create GL transactions
        $this->createDoubleEntryTransactions();

        // Process inventory returns if applicable
        if ($this->type === 'return') {
            $this->processInventoryReturns();
        }

        return $this;
    }

    /**
     * Cancel credit note
     */
    public function cancel($reason = null)
    {
        if ($this->status === 'applied') {
            throw new \Exception('Cannot cancel an applied credit note');
        }

        $this->update([
            'status' => 'cancelled',
            'notes' => $this->notes . "\nCancelled: " . ($reason ?? 'No reason provided'),
        ]);

        // Delete GL transactions
        $this->glTransactions()->delete();

        return $this;
    }
}
