<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SupplierQuotation extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'quotation_number',
        'request_for_quotation_id',
        'supplier_id',
        'total_amount',
        'currency',
        'status',
        'submitted_at',
        'valid_until',
        'delivery_terms',
        'payment_terms',
        'delivery_time',
        'warranty_terms',
        'technical_specifications',
        'additional_notes',
        'submitted_by',
        'company_id',
        'branch_id'
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'submitted_at' => 'datetime',
        'valid_until' => 'datetime',
        'delivery_time' => 'integer' // in days
    ];

    // Status constants
    const STATUS_DRAFT = 'draft';
    const STATUS_SUBMITTED = 'submitted';
    const STATUS_EVALUATED = 'evaluated';
    const STATUS_ACCEPTED = 'accepted';
    const STATUS_REJECTED = 'rejected';
    const STATUS_EXPIRED = 'expired';

    public function requestForQuotation()
    {
        return $this->belongsTo(RequestForQuotation::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function items()
    {
        return $this->hasMany(SupplierQuotationItem::class);
    }

    public function submittedBy()
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * Generate quotation number
     */
    public static function generateNumber()
    {
        $prefix = 'QT';
        $lastQuotation = self::where('quotation_number', 'like', $prefix . '-%')
            ->orderBy('id', 'desc')
            ->first();

        if ($lastQuotation) {
            $lastNumber = (int) str_replace($prefix . '-', '', $lastQuotation->quotation_number);
            $nextNumber = $lastNumber + 1;
        } else {
            $nextNumber = 1;
        }

        return $prefix . '-' . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);
    }

    /**
     * Mark quotation as submitted
     */
    public function markAsSubmitted($submittedBy)
    {
        $this->update([
            'status' => self::STATUS_SUBMITTED,
            'submitted_at' => now(),
            'submitted_by' => $submittedBy
        ]);

        // Update RFQ status to responded
        $this->requestForQuotation->update(['status' => RequestForQuotation::STATUS_RESPONDED]);
    }

    /**
     * Accept quotation
     */
    public function accept()
    {
        $this->update(['status' => self::STATUS_ACCEPTED]);
        
        // Update RFQ status to awarded
        $this->requestForQuotation->update(['status' => RequestForQuotation::STATUS_AWARDED]);
    }

    /**
     * Reject quotation
     */
    public function reject($reason = null)
    {
        $this->update([
            'status' => self::STATUS_REJECTED,
            'rejection_reason' => $reason
        ]);
    }

    /**
     * Check if quotation is expired
     */
    public function isExpired()
    {
        return $this->valid_until && $this->valid_until->isPast();
    }

    /**
     * Get status badge class
     */
    public function getStatusBadgeClass()
    {
        return match($this->status) {
            self::STATUS_DRAFT => 'badge bg-secondary',
            self::STATUS_SUBMITTED => 'badge bg-info',
            self::STATUS_EVALUATED => 'badge bg-warning',
            self::STATUS_ACCEPTED => 'badge bg-success',
            self::STATUS_REJECTED => 'badge bg-danger',
            self::STATUS_EXPIRED => 'badge bg-dark',
            default => 'badge bg-secondary'
        };
    }

    /**
     * Scope for submitted quotations
     */
    public function scopeSubmitted($query)
    {
        return $query->where('status', self::STATUS_SUBMITTED);
    }

    /**
     * Scope for accepted quotations
     */
    public function scopeAccepted($query)
    {
        return $query->where('status', self::STATUS_ACCEPTED);
    }

    /**
     * Scope for valid quotations (not expired)
     */
    public function scopeValid($query)
    {
        return $query->where(function($q) {
            $q->whereNull('valid_until')
              ->orWhere('valid_until', '>', now());
        });
    }
} 