<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Services\PurchaseApprovalService;
use Vinkla\Hashids\Facades\Hashids;

class PurchaseRequisition extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'pr_number',
        'title',
        'description',
        'requester_id',
        'department_id',
        'cost_center',
        'total_amount',
        'currency',
        'status',
        'current_approval_level',
        'approval_history',
        'budget_center',
        'priority',
        'expected_delivery_date',
        'purchase_type',
        'company_id',
        'branch_id'
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'current_approval_level' => 'integer',
        'approval_history' => 'array',
        'expected_delivery_date' => 'date',
    ];

    // Status constants
    const STATUS_DRAFT = 'draft';
    const STATUS_PENDING_APPROVAL = 'pending_approval';
    const STATUS_APPROVED = 'approved';
    const STATUS_REJECTED = 'rejected';
    const STATUS_FULLY_APPROVED = 'fully_approved';
    const STATUS_CANCELLED = 'cancelled';
    const STATUS_PENDING_TENDER_CREATION = 'pending_tender_creation';
    const STATUS_PENDING_RFQ_CREATION = 'pending_rfq_creation';

    // Priority constants
    const PRIORITY_LOW = 'low';
    const PRIORITY_MEDIUM = 'medium';
    const PRIORITY_HIGH = 'high';
    const PRIORITY_URGENT = 'urgent';

    // Purchase type constants
    const TYPE_DIRECT = 'direct';
    const TYPE_RFQ = 'rfq';
    const TYPE_TENDER = 'tender';

    public function requester()
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function items()
    {
        return $this->hasMany(PurchaseRequisitionItem::class);
    }

    public function rfqs()
    {
        return $this->hasMany(RequestForQuotation::class);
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
     * Get the approval status for this PR
     */
    public function getApprovalStatus()
    {
        $approvalService = new PurchaseApprovalService();
        return $approvalService->getApprovalStatus($this);
    }

    /**
     * Check if approval is required for this PR
     */
    public function isApprovalRequired()
    {
        $approvalService = new PurchaseApprovalService();
        return $approvalService->isApprovalRequired($this->total_amount);
    }

    /**
     * Get the next approver for this PR
     */
    public function getNextApprover()
    {
        $approvalService = new PurchaseApprovalService();
        return $approvalService->getNextApprover($this, $this->current_approval_level ?? 0);
    }

    /**
     * Check if a user can approve this PR
     */
    public function canUserApprove($user)
    {
        $approvalService = new PurchaseApprovalService();
        return $approvalService->canUserApproveLevel($user, $this, $this->current_approval_level ?? 0);
    }

    /**
     * Process approval for this PR
     */
    public function processApproval($approver, $comments = null)
    {
        $approvalService = new PurchaseApprovalService();
        return $approvalService->processApproval($this, $approver, $comments);
    }

    /**
     * Get approval history as formatted text
     */
    public function getApprovalHistoryText()
    {
        if (empty($this->approval_history)) {
            return 'No approvals yet';
        }

        $history = [];
        foreach ($this->approval_history as $approval) {
            $history[] = "Level {$approval['level']} ({$approval['level_name']}): {$approval['approver_name']} - {$approval['approved_at']}";
            if ($approval['comments']) {
                $history[] = "  Comments: {$approval['comments']}";
            }
        }

        return implode("\n", $history);
    }

    /**
     * Scope for pending approvals
     */
    public function scopePendingApproval($query)
    {
        return $query->where('status', self::STATUS_PENDING_APPROVAL);
    }

    /**
     * Scope for approved PRs
     */
    public function scopeApproved($query)
    {
        return $query->where('status', self::STATUS_FULLY_APPROVED);
    }

    /**
     * Scope for user's own PRs
     */
    public function scopeForUser($query, $userId)
    {
        return $query->where('requester_id', $userId);
    }

    /**
     * Generate PR number
     */
    public static function generateNumber()
    {
        $prefix = \App\Models\SystemSetting::getValue('purchases_pr_prefix', 'PR');
        $lastPR = self::where('pr_number', 'like', $prefix . '-%')
            ->orderBy('id', 'desc')
            ->first();

        if ($lastPR) {
            $lastNumber = (int) str_replace($prefix . '-', '', $lastPR->pr_number);
            $nextNumber = $lastNumber + 1;
        } else {
            $nextNumber = 1;
        }

        return $prefix . '-' . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);
    }

    /**
     * Get status badge class
     */
    public function getStatusBadgeClass()
    {
        return match($this->status) {
            self::STATUS_DRAFT => 'badge bg-secondary',
            self::STATUS_PENDING_APPROVAL => 'badge bg-warning',
            self::STATUS_APPROVED => 'badge bg-info',
            self::STATUS_FULLY_APPROVED => 'badge bg-success',
            self::STATUS_REJECTED => 'badge bg-danger',
            self::STATUS_CANCELLED => 'badge bg-dark',
            self::STATUS_PENDING_TENDER_CREATION => 'badge bg-primary',
            self::STATUS_PENDING_RFQ_CREATION => 'badge bg-info',
            default => 'badge bg-secondary'
        };
    }

    /**
     * Get status label for display
     */
    public function getStatusLabel()
    {
        return match($this->status) {
            self::STATUS_DRAFT => 'Draft',
            self::STATUS_PENDING_APPROVAL => 'Pending Approval',
            self::STATUS_APPROVED => 'Approved',
            self::STATUS_FULLY_APPROVED => 'Fully Approved',
            self::STATUS_REJECTED => 'Rejected',
            self::STATUS_CANCELLED => 'Cancelled',
            self::STATUS_PENDING_TENDER_CREATION => 'Pending Tender Creation',
            self::STATUS_PENDING_RFQ_CREATION => 'Pending RFQ Creation',
            default => ucfirst($this->status)
        };
    }

    /**
     * Get priority badge class
     */
    public function getPriorityBadgeClass()
    {
        return match($this->priority) {
            self::PRIORITY_LOW => 'badge bg-success',
            self::PRIORITY_MEDIUM => 'badge bg-info',
            self::PRIORITY_HIGH => 'badge bg-warning',
            self::PRIORITY_URGENT => 'badge bg-danger',
            default => 'badge bg-secondary'
        };
    }

    /**
     * Get purchase type badge class
     */
    public function getPurchaseTypeBadgeClass()
    {
        return match($this->purchase_type) {
            self::TYPE_DIRECT => 'badge bg-success',
            self::TYPE_RFQ => 'badge bg-info',
            self::TYPE_TENDER => 'badge bg-primary',
            default => 'badge bg-secondary'
        };
    }

    /**
     * Get purchase type label
     */
    public function getPurchaseTypeLabel()
    {
        return match($this->purchase_type) {
            self::TYPE_DIRECT => 'Direct Purchase',
            self::TYPE_RFQ => 'Request for Quotation',
            self::TYPE_TENDER => 'Tender',
            default => 'Unknown'
        };
    }

    /**
     * Check if PR can be edited
     */
    public function canBeEdited()
    {
        return in_array($this->status, [
            self::STATUS_DRAFT,
            self::STATUS_PENDING_APPROVAL
        ]) && $this->requester_id === auth()->id();
    }

    /**
     * Check if PR can be approved by current user
     */
    public function canBeApprovedBy($user)
    {
        $approvalService = new PurchaseApprovalService();
        return $approvalService->canUserApproveLevel($user, $this, $this->current_approval_level);
    }

    /**
     * Get next action for this PR
     */
    public function getNextAction()
    {
        return match($this->status) {
            self::STATUS_DRAFT => 'Submit for Approval',
            self::STATUS_PENDING_APPROVAL => 'Approve/Reject',
            self::STATUS_FULLY_APPROVED => match($this->purchase_type) {
                self::TYPE_TENDER => 'Create Tender',
                self::TYPE_RFQ => 'Create RFQ', // Most purchases go here
                self::TYPE_DIRECT => 'Create Purchase Order', // Only very small purchases
                default => 'Create RFQ' // Default to RFQ for safety
            },
            self::STATUS_APPROVED => match($this->purchase_type) {
                self::TYPE_DIRECT => 'Create Purchase Order',
                default => 'Create RFQ'
            },
            self::STATUS_PENDING_TENDER_CREATION => 'Create Tender',
            self::STATUS_PENDING_RFQ_CREATION => 'Create RFQ',
            default => 'No Action'
        };
    }

    /**
     * Get formatted total amount
     */
    public function getFormattedTotal()
    {
        return number_format($this->total_amount, 2) . ' ' . $this->currency;
    }

    /**
     * Get days until expected delivery
     */
    public function getDaysUntilDelivery()
    {
        if (!$this->expected_delivery_date) {
            return null;
        }

        $today = now()->startOfDay();
        $deliveryDate = $this->expected_delivery_date->startOfDay();
        
        return $today->diffInDays($deliveryDate, false);
    }

    /**
     * Check if delivery is overdue
     */
    public function isDeliveryOverdue()
    {
        $daysUntilDelivery = $this->getDaysUntilDelivery();
        return $daysUntilDelivery !== null && $daysUntilDelivery < 0;
    }

    /**
     * Get delivery status
     */
    public function getDeliveryStatus()
    {
        if (!$this->expected_delivery_date) {
            return 'No delivery date set';
        }

        $daysUntilDelivery = $this->getDaysUntilDelivery();
        
        if ($daysUntilDelivery < 0) {
            return 'Overdue by ' . abs($daysUntilDelivery) . ' days';
        } elseif ($daysUntilDelivery === 0) {
            return 'Due today';
        } elseif ($daysUntilDelivery <= 7) {
            return 'Due in ' . $daysUntilDelivery . ' days';
        } else {
            return 'Due in ' . $daysUntilDelivery . ' days';
        }
    }

    /**
     * Get the hash ID for the purchase requisition
     *
     * @return string
     */
    public function getHashIdAttribute()
    {
        return Hashids::encode($this->id);
    }

    /**
     * Get the route key for the model
     *
     * @return string
     */
    public function getRouteKeyName()
    {
        return 'hash_id';
    }

    /**
     * Resolve the model from the route parameter
     *
     * @param string $value
     * @return \Illuminate\Database\Eloquent\Model|null
     */
    public function resolveRouteBinding($value, $field = null)
    {
        // Try to decode the hash ID first
        $decoded = Hashids::decode($value);

        if (!empty($decoded)) {
            return static::where('id', $decoded[0])->first();
        }

        // Fallback to regular ID lookup
        return static::where('id', $value)->first();
    }

    /**
     * Get the route key for the model
     *
     * @return string
     */
    public function getRouteKey()
    {
        return $this->hash_id;
    }
} 