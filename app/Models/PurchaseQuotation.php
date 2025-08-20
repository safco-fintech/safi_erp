<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseQuotation extends Model
{
    use HasFactory;

    protected $table = 'purchase_quotation';

    protected $fillable = [
        'supplier_id',
        'start_date',
        'due_date',
        'status',
        'reference',
        'discount_type',
        'discount_amount',
        'total_amount',
        'branch_id',
        'createdby'
    ];

    protected $casts = [
        'start_date' => 'date',
        'due_date' => 'date',
        'discount_amount' => 'decimal:2',
        'total_amount' => 'decimal:2'
    ];

    // Relationships
    public function supplier()
    {
        return $this->belongsTo(ChartAccount::class, 'supplier_id');
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'createdby');
    }

    public function items()
    {
        return $this->hasMany(PurchaseQuotationItem::class, 'purchase_id');
    }
}
