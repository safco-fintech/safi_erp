<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SupplierQuotationItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'supplier_quotation_id',
        'rfq_item_id',
        'item_name',
        'item_code',
        'quantity',
        'unit_of_measure',
        'unit_price',
        'total_price',
        'total_amount',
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

    public function rfqItem()
    {
        return $this->belongsTo(RequestForQuotationItem::class, 'rfq_item_id');
    }
} 