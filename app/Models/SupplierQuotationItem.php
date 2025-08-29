<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SupplierQuotationItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'supplier_quotation_id',
        'inventory_item_id',
        'description',
        'quantity',
        'unit_price',
        'total_price',
        'brand',
        'model',
        'specifications',
        'notes'
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'total_price' => 'decimal:2'
    ];

    public function supplierQuotation()
    {
        return $this->belongsTo(SupplierQuotation::class);
    }

    public function inventoryItem()
    {
        return $this->belongsTo(Inventory\Item::class, 'inventory_item_id');
    }
} 