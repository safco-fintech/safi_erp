<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseQuotationItem extends Model
{
    use HasFactory;

    protected $table = 'purchase_quotation_items';

    protected $fillable = [
        'purchase_id',
        'item_id',
        'quantity',
        'unit_price',
        'tax_type',
        'tax_amount',
        'total_amount'
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total_amount' => 'decimal:2'
    ];

    // Relationships
    public function purchaseQuotation()
    {
        return $this->belongsTo(PurchaseQuotation::class, 'purchase_id');
    }

    public function item()
    {
        return $this->belongsTo(\App\Models\Inventory\Item::class, 'item_id');
    }
}
