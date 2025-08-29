<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class TenderBid extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'tender_id', 'supplier_id', 'tender_lot_id', 'bid_number', 'submission_hash',
        'receipt_hash', 'submitted_at', 'last_modified_at', 'submission_type',
        'amended_bid_id', 'technical_envelope_status', 'financial_envelope_status',
        'technical_opened_at', 'financial_opened_at', 'compliance_status',
        'compliance_notes', 'passed_compliance_gate', 'technical_status',
        'financial_status', 'overall_status', 'technical_score', 'financial_score',
        'total_score', 'rank', 'bid_amount', 'bid_currency', 'evaluated_cost',
        'fx_rate', 'price_breakdown', 'adjustments', 'ip_address', 'user_agent',
        'audit_trail', 'is_withdrawn', 'withdrawn_at', 'withdrawal_reason'
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
        'last_modified_at' => 'datetime',
        'technical_opened_at' => 'datetime',
        'financial_opened_at' => 'datetime',
        'withdrawn_at' => 'datetime',
        'passed_compliance_gate' => 'boolean',
        'is_withdrawn' => 'boolean',
        'bid_amount' => 'decimal:2',
        'evaluated_cost' => 'decimal:2',
        'fx_rate' => 'decimal:4',
        'technical_score' => 'decimal:2',
        'financial_score' => 'decimal:2',
        'total_score' => 'decimal:2',
        'price_breakdown' => 'array',
        'adjustments' => 'array',
        'audit_trail' => 'array',
    ];

    // Constants
    const SUBMISSION_TYPES = ['initial', 'amendment', 'withdrawal'];
    const ENVELOPE_STATUSES = ['sealed', 'opened', 'evaluated'];
    const COMPLIANCE_STATUSES = ['pending', 'compliant', 'non_compliant', 'disqualified'];
    const EVALUATION_STATUSES = ['pending', 'evaluated', 'passed', 'failed'];
    const OVERALL_STATUSES = ['pending', 'evaluated', 'awarded', 'rejected'];

    // Relationships
    public function tender()
    {
        return $this->belongsTo(Tender::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function lot()
    {
        return $this->belongsTo(TenderLot::class, 'tender_lot_id');
    }

    public function amendedBid()
    {
        return $this->belongsTo(TenderBid::class, 'amended_bid_id');
    }

    public function amendments()
    {
        return $this->hasMany(TenderBid::class, 'amended_bid_id');
    }

    public function documents()
    {
        return $this->hasMany(TenderBidDocument::class);
    }

    public function technicalDocuments()
    {
        return $this->hasMany(TenderBidDocument::class)->where('envelope_type', 'technical');
    }

    public function financialDocuments()
    {
        return $this->hasMany(TenderBidDocument::class)->where('envelope_type', 'financial');
    }

    public function evaluations()
    {
        return $this->hasMany(TenderEvaluation::class);
    }

    public function technicalEvaluations()
    {
        return $this->hasMany(TenderEvaluation::class)
            ->whereHas('criterion', function($q) {
                $q->where('type', 'technical');
            });
    }

    public function financialEvaluations()
    {
        return $this->hasMany(TenderEvaluation::class)
            ->whereHas('criterion', function($q) {
                $q->where('type', 'financial');
            });
    }

    // Scopes
    public function scopeCompliant($query)
    {
        return $query->where('compliance_status', 'compliant');
    }

    public function scopeTechnicalPassed($query)
    {
        return $query->where('technical_status', 'passed');
    }

    public function scopeAwarded($query)
    {
        return $query->where('overall_status', 'awarded');
    }

    public function scopeNotWithdrawn($query)
    {
        return $query->where('is_withdrawn', false);
    }

    public function scopeByTender($query, $tenderId)
    {
        return $query->where('tender_id', $tenderId);
    }

    public function scopeBySupplier($query, $supplierId)
    {
        return $query->where('supplier_id', $supplierId);
    }

    // Helper Methods
    public function generateBidNumber()
    {
        $prefix = 'BID';
        $year = date('Y');
        $lastBid = self::where('bid_number', 'like', $prefix . '-' . $year . '-%')
            ->orderBy('id', 'desc')
            ->first();

        if ($lastBid) {
            $lastNumber = intval(substr($lastBid->bid_number, -4));
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }

        return $prefix . '-' . $year . '-' . str_pad($newNumber, 4, '0', STR_PAD_LEFT);
    }

    public function generateSubmissionHash()
    {
        $data = [
            'tender_id' => $this->tender_id,
            'supplier_id' => $this->supplier_id,
            'submitted_at' => $this->submitted_at,
            'bid_amount' => $this->bid_amount,
            'bid_currency' => $this->bid_currency,
        ];

        return hash('sha256', json_encode($data) . config('app.key'));
    }

    public function generateReceiptHash()
    {
        $data = [
            'bid_number' => $this->bid_number,
            'submission_hash' => $this->submission_hash,
            'submitted_at' => $this->submitted_at,
            'tender_number' => $this->tender->tender_number ?? '',
        ];

        return hash('sha256', json_encode($data) . config('app.key'));
    }

    public function isCompliant()
    {
        return $this->compliance_status === 'compliant';
    }

    public function isTechnicalPassed()
    {
        return $this->technical_status === 'passed';
    }

    public function isAwarded()
    {
        return $this->overall_status === 'awarded';
    }

    public function isWithdrawn()
    {
        return $this->is_withdrawn;
    }

    public function canBeAmended()
    {
        return $this->tender->canSubmitBids() && !$this->isWithdrawn();
    }

    public function canBeWithdrawn()
    {
        return $this->tender->canSubmitBids() && !$this->isWithdrawn();
    }

    public function getComplianceStatusBadgeClass()
    {
        return match($this->compliance_status) {
            'pending' => 'bg-warning',
            'compliant' => 'bg-success',
            'non_compliant' => 'bg-danger',
            'disqualified' => 'bg-dark',
            default => 'bg-secondary'
        };
    }

    public function getTechnicalStatusBadgeClass()
    {
        return match($this->technical_status) {
            'pending' => 'bg-warning',
            'evaluated' => 'bg-info',
            'passed' => 'bg-success',
            'failed' => 'bg-danger',
            default => 'bg-secondary'
        };
    }

    public function getOverallStatusBadgeClass()
    {
        return match($this->overall_status) {
            'pending' => 'bg-warning',
            'evaluated' => 'bg-info',
            'awarded' => 'bg-success',
            'rejected' => 'bg-danger',
            default => 'bg-secondary'
        };
    }

    public function getEnvelopeStatusBadgeClass($envelopeType)
    {
        $status = $envelopeType === 'technical' ? $this->technical_envelope_status : $this->financial_envelope_status;
        
        return match($status) {
            'sealed' => 'bg-success',
            'opened' => 'bg-warning',
            'evaluated' => 'bg-info',
            default => 'bg-secondary'
        };
    }

    public function getFormattedBidAmount()
    {
        if (!$this->bid_amount) {
            return 'N/A';
        }

        return number_format($this->bid_amount, 2) . ' ' . ($this->bid_currency ?? 'TZS');
    }

    public function getFormattedEvaluatedCost()
    {
        if (!$this->evaluated_cost) {
            return 'N/A';
        }

        return number_format($this->evaluated_cost, 2) . ' ' . ($this->tender->base_currency ?? 'TZS');
    }

    public function getDaysSinceSubmission()
    {
        return Carbon::now()->diffInDays($this->submitted_at);
    }

    public function addToAuditTrail($action, $details = null)
    {
        $auditTrail = $this->audit_trail ?? [];
        $auditTrail[] = [
            'action' => $action,
            'details' => $details,
            'timestamp' => now()->toDateTimeString(),
            'user_id' => auth()->id(),
            'ip_address' => request()->ip(),
        ];

        $this->update(['audit_trail' => $auditTrail]);
    }

    public function withdraw($reason = null)
    {
        $this->update([
            'is_withdrawn' => true,
            'withdrawn_at' => now(),
            'withdrawal_reason' => $reason,
            'overall_status' => 'rejected'
        ]);

        $this->addToAuditTrail('withdrawn', $reason);
    }

    public function openTechnicalEnvelope()
    {
        if ($this->technical_envelope_status === 'sealed') {
            $this->update([
                'technical_envelope_status' => 'opened',
                'technical_opened_at' => now()
            ]);

            $this->addToAuditTrail('technical_envelope_opened');
        }
    }

    public function openFinancialEnvelope()
    {
        if ($this->financial_envelope_status === 'sealed') {
            $this->update([
                'financial_envelope_status' => 'opened',
                'financial_opened_at' => now()
            ]);

            $this->addToAuditTrail('financial_envelope_opened');
        }
    }

    public function markComplianceStatus($status, $notes = null)
    {
        $this->update([
            'compliance_status' => $status,
            'compliance_notes' => $notes,
            'passed_compliance_gate' => $status === 'compliant'
        ]);

        $this->addToAuditTrail('compliance_status_updated', "Status: {$status}, Notes: {$notes}");
    }

    public function updateScores($technicalScore = null, $financialScore = null, $totalScore = null)
    {
        $updates = [];
        
        if ($technicalScore !== null) {
            $updates['technical_score'] = $technicalScore;
            $updates['technical_status'] = 'evaluated';
        }
        
        if ($financialScore !== null) {
            $updates['financial_score'] = $financialScore;
            $updates['financial_status'] = 'evaluated';
        }
        
        if ($totalScore !== null) {
            $updates['total_score'] = $totalScore;
            $updates['overall_status'] = 'evaluated';
        }

        if (!empty($updates)) {
            $this->update($updates);
            $this->addToAuditTrail('scores_updated', $updates);
        }
    }

    // Boot method to auto-generate bid number and hash
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($bid) {
            if (empty($bid->bid_number)) {
                $bid->bid_number = $bid->generateBidNumber();
            }
            
            if (empty($bid->submission_hash)) {
                $bid->submission_hash = $bid->generateSubmissionHash();
            }
            
            if (empty($bid->receipt_hash)) {
                $bid->receipt_hash = $bid->generateReceiptHash();
            }
        });
    }
} 