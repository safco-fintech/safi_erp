<?php

namespace App\Models\Sales;

use App\Models\InventoryItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class SalesProformaItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'sales_proforma_id',
        'inventory_item_id',
        'item_name',
        'item_code',
        'quantity',
        'unit_price',
        'vat_type',
        'vat_rate',
        'vat_amount',
        'discount_type',
        'discount_rate',
        'discount_amount',
        'line_total'
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'vat_rate' => 'decimal:2',
        'vat_amount' => 'decimal:2',
        'discount_rate' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'line_total' => 'decimal:2',
    ];

    protected $attributes = [
        'vat_type' => 'no_vat',
        'discount_type' => 'percentage'
    ];

    // Relationships
    public function salesProforma()
    {
        return $this->belongsTo(SalesProforma::class);
    }

    public function inventoryItem()
    {
        return $this->belongsTo(InventoryItem::class);
    }

    // Auto-calculate line total when saving
    protected static function boot()
    {
        parent::boot();

        static::saving(function ($item) {
            $subtotal = $item->quantity * $item->unit_price;
            
            // Apply discount
            if ($item->discount_type === 'percentage') {
                $item->discount_amount = $subtotal * ($item->discount_rate / 100);
            } else {
                $item->discount_amount = $item->discount_rate; // Fixed amount
            }
            
            $afterDiscount = $subtotal - $item->discount_amount;
            
            // Apply VAT
            if ($item->vat_type === 'inclusive') {
                $item->vat_amount = $afterDiscount - ($afterDiscount / (1 + ($item->vat_rate / 100)));
                $item->line_total = $afterDiscount;
            } elseif ($item->vat_type === 'exclusive') {
                $item->vat_amount = $afterDiscount * ($item->vat_rate / 100);
                $item->line_total = $afterDiscount + $item->vat_amount;
            } else {
                $item->vat_amount = 0;
                $item->line_total = $afterDiscount;
            }
        });
    }
}
