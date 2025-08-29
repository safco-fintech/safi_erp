<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RequestForQuotationItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'request_for_quotation_id',
        'inventory_item_id',
        'item_name',
        'item_code',
        'quantity',
        'unit_of_measure',
        'estimated_unit_price',
        'specifications',
        'notes'
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'estimated_unit_price' => 'decimal:2'
    ];

    public function requestForQuotation()
    {
        return $this->belongsTo(RequestForQuotation::class);
    }

    public function inventoryItem()
    {
        return $this->belongsTo(Inventory\Item::class, 'inventory_item_id');
    }
} 