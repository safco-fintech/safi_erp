<?php

namespace App\Models\Purchase;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Supplier;
use App\Models\Branch;
use App\Models\User;

class PurchaseQuotation extends Model
{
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
        'createdby',
    ];

    protected $casts = [
        'start_date' => 'date',
        'due_date' => 'date',
        'discount_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
    ];

    // Relationships
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'createdby');
    }

    public function quotationItems(): HasMany
    {
        return $this->hasMany(PurchaseQuotationItem::class, 'purchase_quotation_id');
    }

    // Scopes
    public function scopeByStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    public function scopeBySupplier($query, $supplierId)
    {
        return $query->where('supplier_id', $supplierId);
    }

    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('start_date', [$startDate, $endDate]);
    }

    // Accessors
    public function getFormattedTotalAmountAttribute()
    {
        return number_format($this->total_amount, 2);
    }

    public function getFormattedDiscountAmountAttribute()
    {
        return number_format($this->discount_amount, 2);
    }

    public function getStatusBadgeAttribute()
    {
        $badges = [
            'draft' => 'bg-secondary',
            'sent' => 'bg-info',
            'approved' => 'bg-success',
            'rejected' => 'bg-danger',
            'expired' => 'bg-warning',
        ];

        $badgeClass = $badges[$this->status] ?? 'bg-secondary';
        return "<span class='badge {$badgeClass}'>" . ucfirst($this->status) . "</span>";
    }
}
