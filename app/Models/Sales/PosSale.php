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

class PosSale extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'pos_number',
        'customer_id',
        'customer_name',
        'sale_date',
        'terminal_id',
        'operator_id',
        'payment_method',
        'cash_amount',
        'card_amount',
        'mobile_money_amount',
        'bank_amount',
        'bank_account_id',
        'subtotal',
        'vat_amount',
        'discount_amount',
        'total_amount',
        'currency',
        'exchange_rate',
        'vat_rate',
        'vat_type',
        'withholding_tax_amount',
        'withholding_tax_rate',
        'withholding_tax_type',
        'receipt_printed',
        'notes',
        'branch_id',
        'company_id',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'sale_date' => 'datetime',
        'cash_amount' => 'decimal:2',
        'card_amount' => 'decimal:2',
        'mobile_money_amount' => 'decimal:2',
        'bank_amount' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'vat_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'currency' => 'string',
        'exchange_rate' => 'decimal:6',
        'vat_rate' => 'decimal:2',
        'withholding_tax_amount' => 'decimal:2',
        'withholding_tax_rate' => 'decimal:2',
        'receipt_printed' => 'boolean',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($posSale) {
            if (empty($posSale->pos_number)) {
                $posSale->pos_number = self::generatePosNumber();
            }
        });
    }

    /**
     * Generate unique POS number
     */
    public static function generatePosNumber(): string
    {
        $prefix = 'POS';
        $year = date('Y');
        $month = date('m');
        $day = date('d');
        
        $lastSale = self::withTrashed()
            ->where('pos_number', 'like', "{$prefix}{$year}{$month}{$day}%")
            ->orderBy('pos_number', 'desc')
            ->first();

        if ($lastSale) {
            $lastNumber = (int) substr($lastSale->pos_number, -4);
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }

        return $prefix . $year . $month . $day . str_pad($newNumber, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Relationships
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PosSaleItem::class);
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'operator_id');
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
            ->where('transaction_type', 'pos_sale');
    }

    /**
     * Scopes
     */
    public function scopeForBranch(Builder $query, $branchId): Builder
    {
        return $query->where('branch_id', $branchId);
    }

    public function scopeForCompany(Builder $query, $companyId): Builder
    {
        return $query->where('company_id', $companyId);
    }

    public function scopeForTerminal(Builder $query, $terminalId): Builder
    {
        return $query->where('terminal_id', $terminalId);
    }

    public function scopeForOperator(Builder $query, $operatorId): Builder
    {
        return $query->where('operator_id', $operatorId);
    }

    public function scopeToday(Builder $query): Builder
    {
        return $query->whereDate('sale_date', today());
    }

    /**
     * Accessors
     */
    public function getEncodedIdAttribute(): string
    {
        return Hashids::encode($this->id);
    }

    public function getTotalPaymentAttribute(): float
    {
        return $this->cash_amount + $this->card_amount + $this->mobile_money_amount;
    }

    public function getChangeAmountAttribute(): float
    {
        return $this->total_payment - $this->total_amount;
    }

    public function getPaymentMethodTextAttribute(): string
    {
        $methods = [];
        if ($this->cash_amount > 0) $methods[] = 'Cash';
        if ($this->card_amount > 0) $methods[] = 'Card';
        if ($this->mobile_money_amount > 0) $methods[] = 'Mobile Money';
        
        return implode(', ', $methods);
    }

    public function getVatTypeTextAttribute(): string
    {
        return ucfirst($this->vat_type);
    }

    public function getWithholdingTaxTypeTextAttribute(): string
    {
        return ucfirst($this->withholding_tax_type);
    }

    /**
     * Update totals based on items
     */
    public function updateTotals()
    {
        $subtotal = 0;
        $vatAmount = 0;
        
        foreach ($this->items as $item) {
            $item->calculateLineTotal();
            $subtotal += $item->quantity * $item->unit_price;
            $vatAmount += $item->vat_amount;
        }
        
        $this->subtotal = $subtotal;
        $this->vat_amount = $vatAmount;
        
        // Calculate cart-level discount
        if ($this->discount_type === 'percentage') {
            $this->discount_amount = $subtotal * ($this->discount_rate / 100);
        } elseif ($this->discount_type === 'fixed') {
            $this->discount_amount = $this->discount_rate;
        } else {
            $this->discount_amount = 0;
        }
        
        // Calculate withholding tax
        if ($this->withholding_tax_type === 'percentage') {
            $this->withholding_tax_amount = $subtotal * ($this->withholding_tax_rate / 100);
        } elseif ($this->withholding_tax_type === 'fixed') {
            $this->withholding_tax_amount = $this->withholding_tax_rate;
        } else {
            $this->withholding_tax_amount = 0;
        }
        
        $this->total_amount = $subtotal + $vatAmount - $this->discount_amount - $this->withholding_tax_amount;
        
        $this->save();
    }

    /**
     * Create double entry transactions for POS sale
     */
    public function createDoubleEntryTransactions()
    {
        $user = auth()->user();
        $userId = $user ? $user->id : ($this->created_by ?? 1); // Fallback to created_by or default user ID
        $this->glTransactions()->delete(); // Delete existing transactions
        $transactions = [];

        // Determine the debit account based on payment method
        $debitAccountId = null;
        if ($this->payment_method === 'bank') {
            // Use the specific bank account from the sale
            $debitAccountId = $this->bank_account_id;
        } elseif ($this->payment_method === 'card') {
            $debitAccountId = SystemSetting::where('key', 'inventory_default_bank_account')->value('value') ?? 3;
        } elseif ($this->payment_method === 'mobile_money') {
            $debitAccountId = SystemSetting::where('key', 'inventory_default_mobile_money_account')->value('value') ?? 1;
        } else {
            $debitAccountId = SystemSetting::where('key', 'inventory_default_cash_account')->value('value') ?? 1;
        }

        // 1. Debit Cash/Bank/Mobile Money Account (full amount received)
        $transactions[] = [
            'chart_account_id' => $debitAccountId,
            'customer_id' => $this->customer_id, // This can be null for walk-in customers
            'amount' => $this->subtotal + $this->vat_amount - $this->withholding_tax_amount,
            'nature' => 'debit',
            'transaction_id' => $this->id,
            'transaction_type' => 'pos_sale',
            'date' => $this->sale_date,
            'description' => "POS sale #{$this->pos_number} - " . ($this->customer_name ?? 'Walk-in Customer'),
            'branch_id' => $this->branch_id,
            'user_id' => $userId,
        ];

        // 2. Credit Sales Revenue (full amount)
        $transactions[] = [
            'chart_account_id' => $this->getSalesAccountId(),
            'customer_id' => $this->customer_id, // This can be null for walk-in customers
            'amount' => $this->subtotal,
            'nature' => 'credit',
            'transaction_id' => $this->id,
            'transaction_type' => 'pos_sale',
            'date' => $this->sale_date,
            'description' => "Sales Revenue - POS sale #{$this->pos_number}",
            'branch_id' => $this->branch_id,
            'user_id' => $userId,
        ];

        // 3. Debit Sales Discount (if discount exists)
        if ($this->discount_amount > 0) {
            $transactions[] = [
                'chart_account_id' => $this->getDiscountAccountId(),
                'customer_id' => $this->customer_id, // This can be null for walk-in customers
                'amount' => $this->discount_amount,
                'nature' => 'debit',
                'transaction_id' => $this->id,
                'transaction_type' => 'pos_sale',
                'date' => $this->sale_date,
                'description' => "Sales Discount - POS sale #{$this->pos_number}",
                'branch_id' => $this->branch_id,
                'user_id' => $userId,
            ];
        }

        // 4. Credit VAT Payable (if VAT exists)
        if ($this->vat_amount > 0) {
            $transactions[] = [
                'chart_account_id' => $this->getVatAccountId(),
                'customer_id' => $this->customer_id, // This can be null for walk-in customers
                'amount' => $this->vat_amount,
                'nature' => 'credit',
                'transaction_id' => $this->id,
                'transaction_type' => 'pos_sale',
                'date' => $this->sale_date,
                'description' => "VAT Payable - POS sale #{$this->pos_number}",
                'branch_id' => $this->branch_id,
                'user_id' => $userId,
            ];
        }

        // 5. Credit Withholding Tax Payable (if withholding tax > 0)
        if ($this->withholding_tax_amount > 0) {
            $transactions[] = [
                'chart_account_id' => $this->getWithholdingTaxAccountId(),
                'customer_id' => $this->customer_id, // This can be null for walk-in customers
                'amount' => $this->withholding_tax_amount,
                'nature' => 'credit',
                'transaction_id' => $this->id,
                'transaction_type' => 'pos_sale',
                'date' => $this->sale_date,
                'description' => "Withholding Tax Payable - POS sale #{$this->pos_number}",
                'branch_id' => $this->branch_id,
                'user_id' => $userId,
            ];
        }

        // 6. Debit Cost of Goods Sold and Credit Inventory
        $totalCostOfGoodsSold = 0;
        foreach ($this->items as $item) {
            $inventoryItem = $item->inventoryItem;
            $unitCost = $inventoryItem->cost_price ?? 0;
            $totalCostOfGoodsSold += $item->quantity * $unitCost;
        }

        if ($totalCostOfGoodsSold > 0) {
            // Debit Cost of Goods Sold
            $transactions[] = [
                'chart_account_id' => $this->getCostOfGoodsSoldAccountId(),
                'customer_id' => $this->customer_id,
                'amount' => $totalCostOfGoodsSold,
                'nature' => 'debit',
                'transaction_id' => $this->id,
                'transaction_type' => 'pos_sale',
                'date' => $this->sale_date,
                'description' => "Cost of Goods Sold - POS sale #{$this->pos_number}",
                'branch_id' => $this->branch_id,
                'user_id' => $userId,
            ];

            // Credit Inventory
            $transactions[] = [
                'chart_account_id' => $this->getInventoryAccountId(),
                'customer_id' => $this->customer_id,
                'amount' => $totalCostOfGoodsSold,
                'nature' => 'credit',
                'transaction_id' => $this->id,
                'transaction_type' => 'pos_sale',
                'date' => $this->sale_date,
                'description' => "Inventory Reduction - POS sale #{$this->pos_number}",
                'branch_id' => $this->branch_id,
                'user_id' => $userId,
            ];
        }

        foreach ($transactions as $transaction) {
            GlTransaction::create($transaction);
        }

        // $this->updateInventory();
    }

    /**
     * Update inventory levels for all items
     */
    public function updateInventory()
    {
        foreach ($this->items as $item) {
            $inventoryItem = $item->inventoryItem;
            
            // Get current stock before movement
            $balanceBefore = $inventoryItem->current_stock ?? 0;
            $balanceAfter = $balanceBefore - $item->quantity;
            
            // Create inventory movement
            InventoryMovement::create([
                'branch_id' => $this->branch_id,
                'item_id' => $inventoryItem->id,
                'user_id' => auth()->id(),
                'movement_type' => 'sold',
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
                'unit_cost' => $inventoryItem->cost_price ?? 0,
                'total_cost' => $item->quantity * ($inventoryItem->cost_price ?? 0),
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'reference' => $this->pos_number,
                'reference_type' => 'pos_sale',
                'reference_id' => $this->id,
                'reason' => 'POS sale',
                'notes' => "POS sale #{$this->pos_number}",
                'movement_date' => $this->sale_date,
            ]);

            // Update inventory item stock
            $inventoryItem->decrement('current_stock', $item->quantity);
        }
    }

    /**
     * Get sales account ID from system settings
     */
    private function getSalesAccountId(): int
    {
        $systemSetting = SystemSetting::where('key', 'inventory_default_sales_account')->value('value');
        
        if ($systemSetting) {
            return $systemSetting;
        }
        
        // Fallback: use the sales account from the first inventory item in this sale
        $firstItem = $this->items->first();
        if ($firstItem && $firstItem->inventoryItem && $firstItem->inventoryItem->sales_account_id) {
            return $firstItem->inventoryItem->sales_account_id;
        }
        
        // Final fallback to default sales account
        return 53; // Sales Revenue
    }

    /**
     * Get VAT account ID from system settings
     */
    private function getVatAccountId(): int
    {
        $systemSetting = SystemSetting::where('key', 'inventory_default_vat_account')->value('value');
        
        if ($systemSetting) {
            return $systemSetting;
        }
        
        // Fallback: use the VAT account from the first inventory item in this sale
        $firstItem = $this->items->first();
        if ($firstItem && $firstItem->inventoryItem && $firstItem->inventoryItem->vat_account_id) {
            return $firstItem->inventoryItem->vat_account_id;
        }
        
        // Final fallback to default VAT account
        return 36; // VAT Payable
    }

    /**
     * Get withholding tax account ID from system settings
     */
    private function getWithholdingTaxAccountId(): int
    {
        $systemSetting = SystemSetting::where('key', 'inventory_default_withholding_tax_account')->value('value');
        
        if ($systemSetting) {
            return $systemSetting;
        }
        
        // Fallback: use the withholding tax account from the first inventory item in this sale
        $firstItem = $this->items->first();
        if ($firstItem && $firstItem->inventoryItem && $firstItem->inventoryItem->withholding_tax_account_id) {
            return $firstItem->inventoryItem->withholding_tax_account_id;
        }
        
        // Final fallback to default withholding tax account
        return 37; // Withholding Tax Payable
    }

    /**
     * Get discount account ID from system settings
     */
    private function getDiscountAccountId(): int
    {
        $systemSetting = SystemSetting::where('key', 'inventory_default_discount_account')->value('value');
        
        if ($systemSetting) {
            return $systemSetting;
        }
        
        // Fallback: use the discount account from the first inventory item in this sale
        $firstItem = $this->items->first();
        if ($firstItem && $firstItem->inventoryItem && $firstItem->inventoryItem->discount_account_id) {
            return $firstItem->inventoryItem->discount_account_id;
        }
        
        // Final fallback to default discount account
        return 172; // Discount Expense
    }

    /**
     * Get cost of goods sold account ID from system settings
     */
    private function getCostOfGoodsSoldAccountId(): int
    {
        $systemSetting = SystemSetting::where('key', 'inventory_default_cogs_account')->value('value');
        
        if ($systemSetting) {
            return $systemSetting;
        }
        
        // Fallback: use the cost account from the first inventory item in this sale
        $firstItem = $this->items->first();
        if ($firstItem && $firstItem->inventoryItem && $firstItem->inventoryItem->cost_account_id) {
            return $firstItem->inventoryItem->cost_account_id;
        }
        
        // Final fallback to default COGS account
        return 173; // Cost of Goods Sold
    }

    /**
     * Get inventory account ID from system settings
     */
    private function getInventoryAccountId(): int
    {
        $systemSetting = SystemSetting::where('key', 'inventory_default_inventory_account')->value('value');
        
        if ($systemSetting) {
            return $systemSetting;
        }
        
        // Fallback: use the inventory account from the first inventory item in this sale
        $firstItem = $this->items->first();
        if ($firstItem && $firstItem->inventoryItem && $firstItem->inventoryItem->inventory_account_id) {
            return $firstItem->inventoryItem->inventory_account_id;
        }
        
        // Final fallback to default inventory account
        return 185; // Merchandise Inventory
    }

    /**
     * Process payment and mark as completed
     */
    public function processPayment()
    {
        // For POS sales, payment is always immediate
        // The payment amounts are already recorded in cash_amount, card_amount, mobile_money_amount
        // Mark as completed
        $this->receipt_printed = true;
        $this->save();
    }

    /**
     * Get all receipts for this POS sale
     */
    public function receipts()
    {
        return $this->hasMany(\App\Models\Receipt::class, 'reference')
            ->where('reference_type', 'pos_sale');
    }

    /**
     * Get all journals for this POS sale
     */
    public function journals()
    {
        return $this->hasMany(\App\Models\Journal::class, 'reference')
            ->where('reference_type', 'pos_sale');
    }

    /**
     * Get the customer name for display
     */
    public function getCustomerNameAttribute()
    {
        if ($this->customer_id) {
            return $this->customer->name ?? 'Unknown Customer';
        }
        return $this->customer_name ?? 'Walk-in Customer';
    }

    /**
     * Get the customer relationship
     */
} 