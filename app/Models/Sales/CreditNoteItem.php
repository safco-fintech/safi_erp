<?php

namespace App\Models\Sales;

use App\Models\Inventory\Item as InventoryItem;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CreditNoteItem extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'credit_note_id',
        'sales_invoice_item_id',
        'inventory_item_id',
        'item_name',
        'item_code',
        'description',
        'unit_of_measure',
        'quantity',
        'unit_price',
        'line_total',
        'vat_type',
        'vat_rate',
        'vat_amount',
        'discount_type',
        'discount_rate',
        'discount_amount',
        'available_stock',
        'reserved_stock',
        'stock_available',
        'notes',
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'line_total' => 'decimal:2',
        'vat_rate' => 'decimal:2',
        'vat_amount' => 'decimal:2',
        'discount_rate' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'available_stock' => 'decimal:2',
        'reserved_stock' => 'decimal:2',
        'stock_available' => 'boolean',
    ];

    protected $dates = ['deleted_at'];

    /**
     * Relationships
     */
    public function creditNote(): BelongsTo
    {
        return $this->belongsTo(CreditNote::class);
    }

    public function salesInvoiceItem(): BelongsTo
    {
        return $this->belongsTo(SalesInvoiceItem::class);
    }

    public function inventoryItem(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class);
    }

    /**
     * Accessors
     */
    public function getVatTypeTextAttribute()
    {
        return ucfirst($this->vat_type);
    }

    public function getDiscountTypeTextAttribute()
    {
        return ucfirst($this->discount_type ?? 'none');
    }

    public function getStockStatusAttribute()
    {
        if ($this->stock_available) {
            return '<span class="badge bg-success">In Stock</span>';
        } else {
            return '<span class="badge bg-danger">Out of Stock</span>';
        }
    }

    /**
     * Calculate line total
     */
    public function calculateLineTotal()
    {
        $lineTotal = $this->quantity * $this->unit_price;
        
        // Apply discount
        if ($this->discount_type === 'percentage') {
            $discountAmount = $lineTotal * ($this->discount_rate / 100);
        } elseif ($this->discount_type === 'fixed') {
            $discountAmount = $this->discount_rate;
        } else {
            $discountAmount = 0;
        }
        
        $this->discount_amount = $discountAmount;
        $lineTotal -= $discountAmount;
        
        // Calculate VAT
        if ($this->vat_type === 'exclusive') {
            $this->vat_amount = $lineTotal * ($this->vat_rate / 100);
            $lineTotal += $this->vat_amount;
        } else {
            // VAT inclusive - extract VAT from total
            $this->vat_amount = $lineTotal * ($this->vat_rate / (100 + $this->vat_rate));
        }
        
        $this->line_total = $lineTotal;
        return $this;
    }

    /**
     * Update stock information
     */
    public function updateStockInfo()
    {
        if ($this->inventoryItem) {
            $this->available_stock = $this->inventoryItem->current_stock;
            $this->reserved_stock = $this->inventoryItem->reserved_stock ?? 0;
            $this->stock_available = $this->available_stock > 0;
        }
        
        return $this;
    }
}
