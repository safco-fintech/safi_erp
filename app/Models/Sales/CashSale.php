<?php

namespace App\Models\Sales;

use App\Models\Customer;
use App\Models\Inventory\Item as InventoryItem;
use App\Models\Inventory\Movement as InventoryMovement;
use App\Models\User;
use App\Models\Branch;
use App\Models\Company;
use App\Models\GlTransaction;
use App\Models\Journal;
use App\Models\JournalItem;
use App\Models\Receipt;
use App\Models\ReceiptItem;
use App\Models\SystemSetting;
use App\Models\BankAccount;
use App\Models\CashDeposit;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;
use Vinkla\Hashids\Facades\Hashids;

class CashSale extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'sale_number',
        'customer_id',
        'sale_date',
        'payment_method',
        'bank_account_id',
        'cash_deposit_id',
        'subtotal',
        'vat_amount',
        'discount_amount',
        'total_amount',
        'paid_amount',
        'currency',
        'exchange_rate',
        'vat_rate',
        'vat_type',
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
        'sale_date' => 'date',
        'subtotal' => 'decimal:2',
        'vat_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'currency' => 'string',
        'exchange_rate' => 'decimal:6',
        'vat_rate' => 'decimal:2',
        'withholding_tax_amount' => 'decimal:2',
        'withholding_tax_rate' => 'decimal:2',
    ];

    protected $dates = ['deleted_at'];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($cashSale) {
            if (empty($cashSale->sale_number)) {
                $cashSale->sale_number = self::generateSaleNumber();
            }
        });
    }

    /**
     * Generate unique sale number
     */
    public static function generateSaleNumber(): string
    {
        $prefix = 'CS';
        $year = date('Y');
        $month = date('m');
        
        $lastSale = self::where('sale_number', 'like', "{$prefix}{$year}{$month}%")
            ->orderBy('sale_number', 'desc')
            ->first();

        if ($lastSale) {
            $lastNumber = (int) substr($lastSale->sale_number, -4);
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }

        return $prefix . $year . $month . str_pad($newNumber, 4, '0', STR_PAD_LEFT);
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
        return $this->hasMany(CashSaleItem::class);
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

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class);
    }

    public function cashDeposit(): BelongsTo
    {
        return $this->belongsTo(CashDeposit::class);
    }

    public function glTransactions(): HasMany
    {
        return $this->hasMany(GlTransaction::class, 'transaction_id')
            ->where('transaction_type', 'cash_sale');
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

    public function scopeByPaymentMethod($query, $paymentMethod)
    {
        return $query->where('payment_method', $paymentMethod);
    }

    public function scopeToday($query)
    {
        return $query->whereDate('sale_date', today());
    }

    public function scopeThisMonth($query)
    {
        return $query->whereMonth('sale_date', now()->month)
            ->whereYear('sale_date', now()->year);
    }

    /**
     * Accessors
     */
    public function getEncodedIdAttribute(): string
    {
        return Hashids::encode($this->id);
    }

    public function getPaymentMethodTextAttribute(): string
    {
        return ucfirst(str_replace('_', ' ', $this->payment_method));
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
     * Create double entry transactions for cash sale
     */
    public function createDoubleEntryTransactions()
    {
        $user = auth()->user();
        $userId = $user ? $user->id : ($this->created_by ?? 1); // Fallback to created_by or default user ID
        
        // Delete existing transactions for this sale
        $this->glTransactions()->delete();

        $transactions = [];

        // Determine the debit account based on payment method
        $debitAccountId = null;
        if ($this->payment_method === 'bank' && $this->bank_account_id) {
            $debitAccountId = $this->bankAccount->chart_account_id;
        } elseif ($this->payment_method === 'cash_deposit') {
            if ($this->cash_deposit_id) {
                // For specific cash deposits
                $debitAccountId = $this->cashDeposit->type->chart_account_id;
            } else {
                // For customer balance (cash_deposit_id is null)
                // Find the first available cash deposit account for this customer
                $firstDeposit = $this->customer->cashDeposits()
                    ->where('amount', '>', 0)
                    ->with('type')
                    ->first();
                
                if ($firstDeposit) {
                    $debitAccountId = $firstDeposit->type->chart_account_id;
                } else {
                    // Fallback to default cash account if no deposits found
                    $debitAccountId = SystemSetting::where('key', 'inventory_default_cash_account')->value('value') ?? 7; // Cash on Hand (1001)
                }
            }
        } else {
            // Cash payment - use default cash account
            $debitAccountId = SystemSetting::where('key', 'inventory_default_cash_account')->value('value') ?? 7; // Cash on Hand (1001)
        }

        // 1. Debit Cash/Bank/Cash Deposit Account (full amount received)
        $transactions[] = [
            'chart_account_id' => $debitAccountId,
            'customer_id' => $this->customer_id,
            'amount' => $this->subtotal + $this->vat_amount - $this->withholding_tax_amount,
            'nature' => 'debit',
            'transaction_id' => $this->id,
            'transaction_type' => 'cash_sale',
            'date' => $this->sale_date,
            'description' => "Cash sale #{$this->sale_number} - {$this->customer->name}",
            'branch_id' => $this->branch_id,
            'user_id' => $userId,
        ];

        // 2. Credit Sales Revenue (full amount)
        $transactions[] = [
            'chart_account_id' => $this->getSalesAccountId(),
            'customer_id' => $this->customer_id,
            'amount' => $this->subtotal,
            'nature' => 'credit',
            'transaction_id' => $this->id,
            'transaction_type' => 'cash_sale',
            'date' => $this->sale_date,
            'description' => "Sales Revenue - Cash sale #{$this->sale_number}",
            'branch_id' => $this->branch_id,
            'user_id' => $userId,
        ];

        // 3. Debit Sales Discount (if discount exists)
        if ($this->discount_amount > 0) {
            $transactions[] = [
                'chart_account_id' => $this->getDiscountAccountId(),
                'customer_id' => $this->customer_id,
                'amount' => $this->discount_amount,
                'nature' => 'debit',
                'transaction_id' => $this->id,
                'transaction_type' => 'cash_sale',
                'date' => $this->sale_date,
                'description' => "Sales Discount - Cash sale #{$this->sale_number}",
                'branch_id' => $this->branch_id,
                'user_id' => $userId,
            ];
        }

        // 3. Credit VAT Payable (if VAT amount > 0)
        if ($this->vat_amount > 0) {
            $transactions[] = [
                'chart_account_id' => $this->getVatAccountId(),
                'customer_id' => $this->customer_id,
                'amount' => $this->vat_amount,
                'nature' => 'credit',
                'transaction_id' => $this->id,
                'transaction_type' => 'cash_sale',
                'date' => $this->sale_date,
                'description' => "VAT Payable - Cash sale #{$this->sale_number}",
                'branch_id' => $this->branch_id,
                'user_id' => $userId,
            ];
        }

        // 4. Credit Withholding Tax Payable (if withholding tax > 0)
        if ($this->withholding_tax_amount > 0) {
            $transactions[] = [
                'chart_account_id' => $this->getWithholdingTaxAccountId(),
                'customer_id' => $this->customer_id,
                'amount' => $this->withholding_tax_amount,
                'nature' => 'credit',
                'transaction_id' => $this->id,
                'transaction_type' => 'cash_sale',
                'date' => $this->sale_date,
                'description' => "Withholding Tax Payable - Cash sale #{$this->sale_number}",
                'branch_id' => $this->branch_id,
                'user_id' => $userId,
            ];
        }

        // 5. Debit Cost of Goods Sold and Credit Inventory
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
                'transaction_type' => 'cash_sale',
                'date' => $this->sale_date,
                'description' => "Cost of Goods Sold - Cash sale #{$this->sale_number}",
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
                'transaction_type' => 'cash_sale',
                'date' => $this->sale_date,
                'description' => "Inventory Reduction - Cash sale #{$this->sale_number}",
                'branch_id' => $this->branch_id,
                'user_id' => $userId,
            ];
        }

        // Create all transactions
        foreach ($transactions as $transaction) {
            GlTransaction::create($transaction);
        }

        // Update inventory for each item
        $this->updateInventory();
    }

    /**
     * Update inventory levels for all items
     */
    public function updateInventory()
    {
        foreach ($this->items as $item) {
            $inventoryItem = $item->inventoryItem;
            
            // Check if movement already exists for this item and sale
            $existingMovement = InventoryMovement::where('item_id', $inventoryItem->id)
                ->where('reference_type', 'cash_sale')
                ->where('reference_id', $this->id)
                ->first();
            
            if ($existingMovement) {
                // Update existing movement
                $existingMovement->update([
                    'quantity' => $item->quantity,
                    'unit_cost' => $inventoryItem->cost_price ?? 0,
                    'unit_price' => $inventoryItem->cost_price ?? 0,
                    'total_cost' => $item->quantity * ($inventoryItem->cost_price ?? 0),
                    'balance_after' => $existingMovement->balance_before - $item->quantity,
                    'notes' => "Cash sale #{$this->sale_number}",
                ]);
            } else {
                // Get current stock before movement
                $balanceBefore = $inventoryItem->current_stock ?? 0;
                $balanceAfter = $balanceBefore - $item->quantity;
                
                // Create new inventory movement
                InventoryMovement::create([
                    'item_id' => $inventoryItem->id,
                    'user_id' => auth()->id() ?? $this->created_by ?? 1,
                    'branch_id' => $this->branch_id,
                    'movement_type' => 'sold',
                    'quantity' => $item->quantity,
                    'unit_cost' => $inventoryItem->cost_price ?? 0,
                    'unit_price' => $inventoryItem->cost_price ?? 0,
                    'total_cost' => $item->quantity * ($inventoryItem->cost_price ?? 0),
                    'balance_before' => $balanceBefore,
                    'balance_after' => $balanceAfter,
                    'reference' => $this->sale_number,
                    'reference_type' => 'cash_sale',
                    'reference_id' => $this->id,
                    'reason' => 'Cash sale',
                    'notes' => "Cash sale #{$this->sale_number}",
                    'movement_date' => $this->sale_date,
                ]);

                // Update inventory item stock (only for new movements)
                $inventoryItem->decrement('current_stock', $item->quantity);
            }
        }
    }

    /**
     * Update existing inventory movements for this cash sale
     */
    public function updateInventoryMovements($oldMovements = null)
    {
        foreach ($this->items as $item) {
            $inventoryItem = $item->inventoryItem;
            
            // Find existing movement for this item and sale
            $existingMovement = null;
            
            if ($oldMovements) {
                // Use provided old movements to find existing one
                $existingMovement = $oldMovements->where('item_id', $inventoryItem->id)->first();
            } else {
                // Find existing movement in database
                $existingMovement = InventoryMovement::where('item_id', $inventoryItem->id)
                    ->where('reference', $this->sale_number)
                    ->where('movement_type', 'sold')
                    ->first();
            }
            
            if ($existingMovement) {
                // Calculate the difference in quantity
                $quantityDifference = $item->quantity - $existingMovement->quantity;
                
                if ($quantityDifference != 0) {
                    // Update the existing movement
                    $existingMovement->update([
                        'quantity' => $item->quantity,
                        'total_cost' => $item->quantity * ($inventoryItem->cost_price ?? 0),
                        'balance_after' => $existingMovement->balance_before - $item->quantity,
                        'notes' => "Cash sale #{$this->sale_number}",
                    ]);
                    
                    // Update inventory item stock (only the difference)
                    if ($quantityDifference > 0) {
                        // More items sold - reduce stock
                        $inventoryItem->decrement('current_stock', $quantityDifference);
                    } else {
                        // Fewer items sold - increase stock
                        $inventoryItem->increment('current_stock', abs($quantityDifference));
                    }
                }
            } else {
                // No existing movement found, create a new one
                $balanceBefore = $inventoryItem->current_stock ?? 0;
                $balanceAfter = $balanceBefore - $item->quantity;
                
                InventoryMovement::create([
                    'item_id' => $inventoryItem->id,
                    'user_id' => auth()->id(),
                    'movement_type' => 'sold',
                    'quantity' => $item->quantity,
                    'unit_cost' => $inventoryItem->cost_price ?? 0,
                    'total_cost' => $item->quantity * ($inventoryItem->cost_price ?? 0),
                    'balance_before' => $balanceBefore,
                    'balance_after' => $balanceAfter,
                    'reference' => $this->sale_number,
                    'reference_type' => 'cash_sale',
                    'reference_id' => $this->id,
                    'reason' => 'Cash sale',
                    'notes' => "Cash sale #{$this->sale_number}",
                    'movement_date' => $this->sale_date,
                ]);

                // Update inventory item stock
                $inventoryItem->decrement('current_stock', $item->quantity);
            }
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
        return 52; // Sales Revenue (4201)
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
        return 36; // VAT Payable (2107)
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
        return 37; // Withholding Tax Payable (2108)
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
        return 157; // Discount Expense (5405)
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
     * Update totals based on items
     */
    public function updateTotals()
    {
        $this->subtotal = $this->items()->sum('line_total');
        $this->vat_amount = $this->items()->sum('vat_amount');
        // Note: discount_amount is set manually by user, not calculated from items
        
        // Calculate withholding tax amount
        if ($this->withholding_tax_type === 'fixed') {
            $this->withholding_tax_amount = $this->withholding_tax_rate;
        } else {
            $this->withholding_tax_amount = $this->subtotal * ($this->withholding_tax_rate / 100);
        }
        
        $this->total_amount = $this->subtotal + $this->vat_amount - $this->discount_amount - $this->withholding_tax_amount;
        $this->paid_amount = $this->total_amount; // Cash sales are always fully paid
        $this->save();
    }

    /**
     * Process payment based on payment method
     */
    public function processPayment()
    {
        if ($this->payment_method === 'cash_deposit') {
            if ($this->cash_deposit_id) {
                // Reduce specific cash deposit balance
                $this->cashDeposit->decrement('amount', $this->total_amount);
                
                // Create payment record using cash deposit's chart account
                \App\Models\Payment::create([
                    'customer_id' => $this->customer_id,
                    'amount' => $this->total_amount,
                    'date' => $this->sale_date,
                    'reference' => $this->sale_number,
                    'reference_type' => 'cash_sale',
                    'description' => "Cash sale payment - {$this->sale_number}",
                    'branch_id' => $this->branch_id,
                    'user_id' => auth()->id(),
                    'bank_account_id' => $this->cashDeposit->type->chart_account_id,
                    'cash_deposit_id' => $this->cash_deposit_id,
                ]);
            } else {
                // For customer_balance case, create a payment record to reduce customer balance
                // This will be reflected in the customer's account balance calculation
                \App\Models\Payment::create([
                    'customer_id' => $this->customer_id,
                    'amount' => $this->total_amount,
                    'date' => $this->sale_date,
                    'reference' => $this->sale_number,
                    'reference_type' => 'cash_sale',
                    'description' => "Cash sale payment - {$this->sale_number}",
                    'branch_id' => $this->branch_id,
                    'user_id' => auth()->id(),
                    'bank_account_id' => 1, // Use the default Cash Account bank account
                ]);
            }
        } elseif ($this->payment_method === 'bank' && $this->bank_account_id) {
            // For bank payments, create a payment record using the selected bank account
            \App\Models\Payment::create([
                'customer_id' => $this->customer_id,
                'amount' => $this->total_amount,
                'date' => $this->sale_date,
                'reference' => $this->sale_number,
                'reference_type' => 'cash_sale',
                'description' => "Cash sale payment - {$this->sale_number}",
                'branch_id' => $this->branch_id,
                'user_id' => auth()->id(),
                'bank_account_id' => $this->bank_account_id,
            ]);
        }
        
        // Mark as paid
        $this->paid_amount = $this->total_amount;
        $this->save();
    }

    /**
     * Get all receipts for this cash sale
     */
    public function receipts()
    {
        return $this->hasMany(Receipt::class, 'reference')
            ->where('reference_type', 'cash_sale');
    }

    /**
     * Get all journals for this cash sale
     */
    public function journals()
    {
        return $this->hasMany(Journal::class, 'reference')
            ->where('reference_type', 'cash_sale');
    }
} 