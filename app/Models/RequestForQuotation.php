<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RequestForQuotation extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'rfq_number',
        'purchase_requisition_id',
        'supplier_id',
        'title',
        'description',
        'total_estimated_value',
        'currency',
        'status',
        'submission_deadline',
        'valid_until',
        'terms_conditions',
        'special_instructions',
        'sent_at',
        'sent_by',
        'company_id',
        'branch_id'
    ];

    protected $casts = [
        'total_estimated_value' => 'decimal:2',
        'submission_deadline' => 'datetime',
        'valid_until' => 'datetime',
        'sent_at' => 'datetime'
    ];

    // Status constants
    const STATUS_DRAFT = 'draft';
    const STATUS_SENT = 'sent';
    const STATUS_RESPONDED = 'responded';
    const STATUS_CLOSED = 'closed';
    const STATUS_AWARDED = 'awarded';
    const STATUS_CANCELLED = 'cancelled';

    public function purchaseRequisition()
    {
        return $this->belongsTo(PurchaseRequisition::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function items()
    {
        return $this->hasMany(RequestForQuotationItem::class);
    }

    public function responses()
    {
        return $this->hasMany(SupplierQuotation::class);
    }

    public function sentBy()
    {
        return $this->belongsTo(User::class, 'sent_by');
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
     * Generate RFQ number
     */
    public static function generateNumber()
    {
        $prefix = 'RFQ';
        $lastRFQ = self::where('rfq_number', 'like', $prefix . '-%')
            ->orderBy('id', 'desc')
            ->first();

        if ($lastRFQ) {
            $lastNumber = (int) str_replace($prefix . '-', '', $lastRFQ->rfq_number);
            $nextNumber = $lastNumber + 1;
        } else {
            $nextNumber = 1;
        }

        return $prefix . '-' . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);
    }

    /**
     * Mark RFQ as sent
     */
    public function markAsSent($sentBy)
    {
        $this->update([
            'status' => self::STATUS_SENT,
            'sent_at' => now(),
            'sent_by' => $sentBy
        ]);
    }

    /**
     * Check if RFQ has responses
     */
    public function hasResponses()
    {
        return $this->responses()->count() > 0;
    }

    /**
     * Get best quotation (lowest price)
     */
    public function getBestQuotation()
    {
        return $this->responses()
            ->where('status', SupplierQuotation::STATUS_SUBMITTED)
            ->orderBy('total_amount')
            ->first();
    }

    /**
     * Get status badge class
     */
    public function getStatusBadgeClass()
    {
        return match($this->status) {
            self::STATUS_DRAFT => 'badge bg-secondary',
            self::STATUS_SENT => 'badge bg-info',
            self::STATUS_RESPONDED => 'badge bg-warning',
            self::STATUS_CLOSED => 'badge bg-dark',
            self::STATUS_AWARDED => 'badge bg-success',
            self::STATUS_CANCELLED => 'badge bg-danger',
            default => 'badge bg-secondary'
        };
    }

    /**
     * Scope for sent RFQs
     */
    public function scopeSent($query)
    {
        return $query->where('status', self::STATUS_SENT);
    }

    /**
     * Scope for RFQs with responses
     */
    public function scopeWithResponses($query)
    {
        return $query->where('status', self::STATUS_RESPONDED);
    }

    /**
     * Scope for pending responses
     */
    public function scopePendingResponses($query)
    {
        return $query->where('status', self::STATUS_SENT)
            ->where('submission_deadline', '>', now());
    }
} 