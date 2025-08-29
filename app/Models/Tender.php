<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class Tender extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'tender_number', 'title', 'description', 'tender_type', 'evaluation_method',
        'envelope_model', 'base_currency', 'permitted_currencies', 'fx_source',
        'fx_date_type', 'tax_inclusive', 'local_supplier_margin', 'sme_preference',
        'domestic_preference', 'publish_at', 'close_at', 'technical_evaluation_start',
        'financial_opening', 'award_date', 'status', 'min_evaluators', 'require_consensus',
        'blind_evaluation', 'enable_lots', 'allow_partial_awards', 'lot_constraints',
        'sealed_hash', 'opening_register', 'tamper_evident', 'company_id', 'branch_id',
        'created_by', 'procurement_officer_id'
    ];

    protected $casts = [
        'permitted_currencies' => 'array',
        'lot_constraints' => 'array',
        'opening_register' => 'array',
        'publish_at' => 'datetime',
        'close_at' => 'datetime',
        'technical_evaluation_start' => 'datetime',
        'financial_opening' => 'datetime',
        'award_date' => 'datetime',
        'local_supplier_margin' => 'decimal:2',
        'sme_preference' => 'decimal:2',
        'domestic_preference' => 'decimal:2',
        'tamper_evident' => 'boolean',
        'require_consensus' => 'boolean',
        'blind_evaluation' => 'boolean',
        'enable_lots' => 'boolean',
        'allow_partial_awards' => 'boolean',
    ];

    // Constants
    const TENDER_TYPES = ['goods', 'works', 'services', 'consultancy'];
    const EVALUATION_METHODS = ['meat', 'qcbs', 'lowest_price', 'lowest_evaluated_cost'];
    const ENVELOPE_MODELS = ['single', 'two_envelope', 'three_stage'];
    const STATUSES = [
        'draft', 'published', 'submission_closed', 'compliance_check',
        'technical_evaluation', 'financial_evaluation', 'evaluation_complete',
        'awarded', 'cancelled', 'completed'
    ];

    // Relationships
    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function procurementOfficer()
    {
        return $this->belongsTo(User::class, 'procurement_officer_id');
    }

    public function criteria()
    {
        return $this->hasMany(TenderCriterion::class);
    }

    public function complianceCriteria()
    {
        return $this->hasMany(TenderCriterion::class)->where('type', 'compliance');
    }

    public function technicalCriteria()
    {
        return $this->hasMany(TenderCriterion::class)->where('type', 'technical');
    }

    public function financialCriteria()
    {
        return $this->hasMany(TenderCriterion::class)->where('type', 'financial');
    }

    public function lots()
    {
        return $this->hasMany(TenderLot::class);
    }

    public function bids()
    {
        return $this->hasMany(TenderBid::class);
    }

    public function compliantBids()
    {
        return $this->hasMany(TenderBid::class)->where('compliance_status', 'compliant');
    }

    public function evaluationCommittee()
    {
        return $this->hasMany(TenderEvaluationCommittee::class);
    }

    public function evaluations()
    {
        return $this->hasManyThrough(TenderEvaluation::class, TenderBid::class);
    }

    // Scopes
    public function scopeForCompany($query, $companyId)
    {
        return $query->where('company_id', $companyId);
    }

    public function scopeForBranch($query, $branchId)
    {
        return $query->where('branch_id', $branchId);
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }

    public function scopeActive($query)
    {
        return $query->whereIn('status', ['published', 'submission_closed', 'compliance_check', 'technical_evaluation', 'financial_evaluation']);
    }

    public function scopeClosingSoon($query, $days = 7)
    {
        return $query->where('close_at', '<=', Carbon::now()->addDays($days))
                    ->where('status', 'published');
    }

    // Helper Methods
    public function generateTenderNumber()
    {
        $prefix = 'TDR';
        $year = date('Y');
        $lastTender = self::where('tender_number', 'like', $prefix . '-' . $year . '-%')
            ->orderBy('id', 'desc')
            ->first();

        if ($lastTender) {
            $lastNumber = intval(substr($lastTender->tender_number, -4));
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }

        return $prefix . '-' . $year . '-' . str_pad($newNumber, 4, '0', STR_PAD_LEFT);
    }

    public function isPublished()
    {
        return $this->status === 'published';
    }

    public function isClosed()
    {
        return $this->close_at <= Carbon::now();
    }

    public function canSubmitBids()
    {
        return $this->status === 'published' && !$this->isClosed();
    }

    public function getDaysUntilClosing()
    {
        return Carbon::now()->diffInDays($this->close_at, false);
    }

    public function getTotalBidsCount()
    {
        return $this->bids()->count();
    }

    public function getCompliantBidsCount()
    {
        return $this->bids()->where('compliance_status', 'compliant')->count();
    }

    public function getTechnicalPassedBidsCount()
    {
        return $this->bids()->where('technical_status', 'passed')->count();
    }

    public function getAwardedBidsCount()
    {
        return $this->bids()->where('overall_status', 'awarded')->count();
    }

    public function getStatusBadgeClass()
    {
        return match($this->status) {
            'draft' => 'bg-secondary',
            'published' => 'bg-primary',
            'submission_closed' => 'bg-warning',
            'compliance_check' => 'bg-info',
            'technical_evaluation' => 'bg-info',
            'financial_evaluation' => 'bg-info',
            'evaluation_complete' => 'bg-success',
            'awarded' => 'bg-success',
            'cancelled' => 'bg-danger',
            'completed' => 'bg-dark',
            default => 'bg-secondary'
        };
    }

    public function getTenderTypeBadgeClass()
    {
        return match($this->tender_type) {
            'goods' => 'bg-primary',
            'works' => 'bg-warning',
            'services' => 'bg-info',
            'consultancy' => 'bg-success',
            default => 'bg-secondary'
        };
    }

    public function getEvaluationMethodLabel()
    {
        return match($this->evaluation_method) {
            'meat' => 'Most Economically Advantageous Tender (MEAT)',
            'qcbs' => 'Quality & Cost Based Selection (QCBS)',
            'lowest_price' => 'Lowest Price',
            'lowest_evaluated_cost' => 'Lowest Evaluated Cost',
            default => $this->evaluation_method
        };
    }

    public function getEnvelopeModelLabel()
    {
        return match($this->envelope_model) {
            'single' => 'Single Envelope',
            'two_envelope' => 'Two Envelope (Technical + Financial)',
            'three_stage' => 'Three Stage (Pre-qual + Technical + Financial)',
            default => $this->envelope_model
        };
    }

    // Evaluation Methods
    public function calculateTechnicalScore($bidId)
    {
        $evaluations = TenderEvaluation::where('tender_bid_id', $bidId)
            ->whereHas('criterion', function($q) {
                $q->where('type', 'technical');
            })
            ->get();

        if ($evaluations->isEmpty()) {
            return 0;
        }

        $totalWeightedScore = 0;
        $totalWeight = 0;

        foreach ($evaluations as $evaluation) {
            $criterion = $evaluation->criterion;
            $weight = $criterion->weight;
            $score = $evaluation->consensus_score ?? $evaluation->normalized_score ?? 0;
            
            $totalWeightedScore += ($weight * $score);
            $totalWeight += $weight;
        }

        return $totalWeight > 0 ? $totalWeightedScore / $totalWeight : 0;
    }

    public function calculateFinancialScore($bidId)
    {
        $bid = TenderBid::find($bidId);
        if (!$bid || !$bid->evaluated_cost) {
            return 0;
        }

        $lowestCost = $this->bids()
            ->where('compliance_status', 'compliant')
            ->where('technical_status', 'passed')
            ->whereNotNull('evaluated_cost')
            ->min('evaluated_cost');

        if ($lowestCost && $lowestCost > 0) {
            return ($lowestCost / $bid->evaluated_cost) * 100;
        }

        return 0;
    }

    public function calculateTotalScore($bidId)
    {
        $technicalScore = $this->calculateTechnicalScore($bidId);
        $financialScore = $this->calculateFinancialScore($bidId);

        // Get weights from criteria
        $technicalWeight = $this->technicalCriteria()->sum('weight');
        $financialWeight = $this->financialCriteria()->sum('weight');
        $totalWeight = $technicalWeight + $financialWeight;

        if ($totalWeight > 0) {
            return (($technicalScore * $technicalWeight) + ($financialScore * $financialWeight)) / $totalWeight;
        }

        return 0;
    }

    // Boot method to auto-generate tender number
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($tender) {
            if (empty($tender->tender_number)) {
                $tender->tender_number = $tender->generateTenderNumber();
            }
        });
    }
} 