<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseOrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'purchase_order_id', 'inventory_item_id', 'item_name', 'item_code',
        'quantity', 'unit_price', 'total_amount', 'unit_of_measure',
        'specifications', 'notes', 'received_quantity', 'invoiced_quantity'
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'received_quantity' => 'decimal:2',
        'invoiced_quantity' => 'decimal:2',
    ];

    // Relationships
    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function inventoryItem()
    {
        return $this->belongsTo(Item::class, 'inventory_item_id');
    }

    public function receiptItems()
    {
        return $this->hasMany(GoodsReceiptItem::class);
    }

    public function invoiceItems()
    {
        return $this->hasMany(SupplierInvoiceItem::class);
    }

    // Helper Methods
    public function getRemainingQuantity()
    {
        return $this->quantity - $this->received_quantity;
    }

    public function getRemainingInvoicedQuantity()
    {
        return $this->quantity - $this->invoiced_quantity;
    }

    public function isFullyReceived()
    {
        return $this->received_quantity >= $this->quantity;
    }

    public function isFullyInvoiced()
    {
        return $this->invoiced_quantity >= $this->quantity;
    }

    public function getReceiptPercentage()
    {
        return $this->quantity > 0 ? ($this->received_quantity / $this->quantity) * 100 : 0;
    }

    public function getInvoicePercentage()
    {
        return $this->quantity > 0 ? ($this->invoiced_quantity / $this->quantity) * 100 : 0;
    }
} 