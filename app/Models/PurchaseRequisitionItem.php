<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseRequisitionItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'purchase_requisition_id',
        'inventory_item_id',
        'item_name',
        'item_code',
        'quantity',
        'unit_price',
        'total_amount',
        'unit_of_measure',
        'specifications',
        'notes'
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'total_amount' => 'decimal:2'
    ];

    public function purchaseRequisition()
    {
        return $this->belongsTo(PurchaseRequisition::class);
    }

    public function inventoryItem()
    {
        return $this->belongsTo(Inventory\Item::class, 'inventory_item_id');
    }
} 