<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SupplierDocument extends Model
{
    use HasFactory;

    protected $fillable = [
        'supplier_id',
        'document_type',
        'file_name',
        'file_path',
        'file_size',
        'mime_type',
        'status',
        'rejection_reason',
        'expiry_date',
        'verified_by',
        'verified_at'
    ];

    protected $casts = [
        'file_size' => 'integer',
        'expiry_date' => 'date',
        'verified_at' => 'datetime',
    ];

    // Status constants
    const STATUS_PENDING_VERIFICATION = 'pending_verification';
    const STATUS_VERIFIED = 'verified';
    const STATUS_REJECTED = 'rejected';
    const STATUS_EXPIRED = 'expired';

    // Document type constants
    const TYPE_BUSINESS_LICENSE = 'Business License';
    const TYPE_BRELA_CERTIFICATE = 'BRELA Certificate';
    const TYPE_TIN_CERTIFICATE = 'TIN Certificate';
    const TYPE_VAT_CERTIFICATE = 'VAT Certificate';

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function verifiedBy()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * Check if document is verified
     */
    public function isVerified()
    {
        return $this->status === self::STATUS_VERIFIED;
    }

    /**
     * Check if document is pending verification
     */
    public function isPendingVerification()
    {
        return $this->status === self::STATUS_PENDING_VERIFICATION;
    }

    /**
     * Check if document is rejected
     */
    public function isRejected()
    {
        return $this->status === self::STATUS_REJECTED;
    }

    /**
     * Check if document is expired
     */
    public function isExpired()
    {
        return $this->status === self::STATUS_EXPIRED;
    }

    /**
     * Check if document has expired based on expiry date
     */
    public function hasExpired()
    {
        return $this->expiry_date && $this->expiry_date->isPast();
    }

    /**
     * Get status badge class
     */
    public function getStatusBadgeClass()
    {
        return match($this->status) {
            self::STATUS_PENDING_VERIFICATION => 'badge bg-warning',
            self::STATUS_VERIFIED => 'badge bg-success',
            self::STATUS_REJECTED => 'badge bg-danger',
            self::STATUS_EXPIRED => 'badge bg-dark',
            default => 'badge bg-secondary'
        };
    }

    /**
     * Scope for pending verification documents
     */
    public function scopePendingVerification($query)
    {
        return $query->where('status', self::STATUS_PENDING_VERIFICATION);
    }

    /**
     * Scope for verified documents
     */
    public function scopeVerified($query)
    {
        return $query->where('status', self::STATUS_VERIFIED);
    }

    /**
     * Scope for rejected documents
     */
    public function scopeRejected($query)
    {
        return $query->where('status', self::STATUS_REJECTED);
    }

    /**
     * Scope for expired documents
     */
    public function scopeExpired($query)
    {
        return $query->where('status', self::STATUS_EXPIRED);
    }

    /**
     * Get document type options
     */
    public static function getDocumentTypeOptions()
    {
        return [
            self::TYPE_BUSINESS_LICENSE => 'Business License',
            self::TYPE_BRELA_CERTIFICATE => 'BRELA Certificate',
            self::TYPE_TIN_CERTIFICATE => 'TIN Certificate',
            self::TYPE_VAT_CERTIFICATE => 'VAT Certificate',
        ];
    }

    /**
     * Get status options
     */
    public static function getStatusOptions()
    {
        return [
            self::STATUS_PENDING_VERIFICATION => 'Pending Verification',
            self::STATUS_VERIFIED => 'Verified',
            self::STATUS_REJECTED => 'Rejected',
            self::STATUS_EXPIRED => 'Expired',
        ];
    }
}
