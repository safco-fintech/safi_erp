<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class PurchaseOrder extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'po_number', 'purchase_requisition_id', 'tender_id', 'supplier_id', 'tender_bid_id',
        'title', 'description', 'po_date', 'expected_delivery_date', 'currency',
        'subtotal', 'tax_amount', 'total_amount', 'status', 'approval_status',
        'current_approval_level', 'approval_history', 'payment_terms', 'delivery_terms',
        'shipping_address', 'billing_address', 'notes', 'terms_conditions',
        'company_id', 'branch_id', 'created_by', 'approved_by', 'approved_at',
        'sent_to_supplier_at', 'acknowledgment_received_at', 'acknowledgment_reference'
    ];

    protected $casts = [
        'po_date' => 'date',
        'expected_delivery_date' => 'date',
        'approved_at' => 'datetime',
        'sent_to_supplier_at' => 'datetime',
        'acknowledgment_received_at' => 'datetime',
        'subtotal' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'current_approval_level' => 'integer',
        'approval_history' => 'array',
    ];

    // Constants
    const STATUSES = [
        'draft', 'pending_approval', 'approved', 'sent_to_supplier', 
        'acknowledged', 'partially_received', 'fully_received', 'cancelled', 'completed'
    ];

    const APPROVAL_STATUSES = [
        'pending', 'approved', 'rejected', 'cancelled'
    ];

    // Relationships
    public function purchaseRequisition()
    {
        return $this->belongsTo(PurchaseRequisition::class);
    }

    public function tender()
    {
        return $this->belongsTo(Tender::class);
    }

    public function tenderBid()
    {
        return $this->belongsTo(TenderBid::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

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

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function items()
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    public function receipts()
    {
        return $this->hasMany(GoodsReceipt::class);
    }

    public function invoices()
    {
        return $this->hasMany(SupplierInvoice::class);
    }

    public function payments()
    {
        return $this->hasMany(SupplierPayment::class);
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

    public function scopeByStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    public function scopePendingApproval($query)
    {
        return $query->where('status', 'pending_approval');
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    public function scopeSentToSupplier($query)
    {
        return $query->where('status', 'sent_to_supplier');
    }

    public function scopePartiallyReceived($query)
    {
        return $query->where('status', 'partially_received');
    }

    public function scopeFullyReceived($query)
    {
        return $query->where('status', 'fully_received');
    }

    // Helper Methods
    public function generatePONumber()
    {
        $prefix = \App\Models\SystemSetting::getValue('purchases_po_prefix', 'PO');
        $year = date('Y');
        $lastPO = self::where('po_number', 'like', $prefix . '-' . $year . '-%')
            ->orderBy('id', 'desc')
            ->first();

        if ($lastPO) {
            $lastNumber = intval(substr($lastPO->po_number, -4));
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }

        return $prefix . '-' . $year . '-' . str_pad($newNumber, 4, '0', STR_PAD_LEFT);
    }

    public function getStatusBadgeClass()
    {
        return match($this->status) {
            'draft' => 'bg-secondary',
            'pending_approval' => 'bg-warning',
            'approved' => 'bg-success',
            'sent_to_supplier' => 'bg-info',
            'acknowledged' => 'bg-primary',
            'partially_received' => 'bg-warning',
            'fully_received' => 'bg-success',
            'cancelled' => 'bg-danger',
            'completed' => 'bg-dark',
            default => 'bg-secondary'
        };
    }

    public function getApprovalStatusBadgeClass()
    {
        return match($this->approval_status) {
            'pending' => 'bg-warning',
            'approved' => 'bg-success',
            'rejected' => 'bg-danger',
            'cancelled' => 'bg-secondary',
            default => 'bg-secondary'
        };
    }

    public function isDraft()
    {
        return $this->status === 'draft';
    }

    public function isPendingApproval()
    {
        return $this->status === 'pending_approval';
    }

    public function isApproved()
    {
        return $this->status === 'approved';
    }

    public function isSentToSupplier()
    {
        return $this->status === 'sent_to_supplier';
    }

    public function isAcknowledged()
    {
        return $this->status === 'acknowledged';
    }

    public function isPartiallyReceived()
    {
        return $this->status === 'partially_received';
    }

    public function isFullyReceived()
    {
        return $this->status === 'fully_received';
    }

    public function isCancelled()
    {
        return $this->status === 'cancelled';
    }

    public function isCompleted()
    {
        return $this->status === 'completed';
    }

    public function canBeApproved()
    {
        return $this->status === 'pending_approval';
    }

    public function canBeSentToSupplier()
    {
        return $this->status === 'approved';
    }

    public function canBeCancelled()
    {
        return in_array($this->status, ['draft', 'pending_approval', 'approved']);
    }

    public function getReceivedQuantity()
    {
        return $this->receipts()->sum('total_quantity');
    }

    public function getOrderedQuantity()
    {
        return $this->items()->sum('quantity');
    }

    public function getReceiptPercentage()
    {
        $ordered = $this->getOrderedQuantity();
        $received = $this->getReceivedQuantity();
        
        return $ordered > 0 ? ($received / $ordered) * 100 : 0;
    }

    public function getTotalInvoicedAmount()
    {
        return $this->invoices()->where('status', 'approved')->sum('total_amount');
    }

    public function getTotalPaidAmount()
    {
        return $this->payments()->where('status', 'completed')->sum('amount');
    }

    public function getOutstandingAmount()
    {
        return $this->total_amount - $this->getTotalPaidAmount();
    }

    public function getDaysSinceCreation()
    {
        return Carbon::now()->diffInDays($this->created_at);
    }

    public function getDaysUntilDelivery()
    {
        if (!$this->expected_delivery_date) {
            return null;
        }
        return Carbon::now()->diffInDays($this->expected_delivery_date, false);
    }

    public function isOverdue()
    {
        if (!$this->expected_delivery_date) {
            return false;
        }
        return $this->expected_delivery_date < Carbon::now() && !$this->isFullyReceived();
    }

    public function approve($approver, $comments = null)
    {
        $this->update([
            'status' => 'approved',
            'approval_status' => 'approved',
            'approved_by' => $approver->id,
            'approved_at' => now()
        ]);

        $this->addToApprovalHistory($approver, 'approved', $comments);
    }

    public function reject($approver, $comments = null)
    {
        $this->update([
            'status' => 'cancelled',
            'approval_status' => 'rejected'
        ]);

        $this->addToApprovalHistory($approver, 'rejected', $comments);
    }

    public function sendToSupplier()
    {
        $this->update([
            'status' => 'sent_to_supplier',
            'sent_to_supplier_at' => now()
        ]);
    }

    public function acknowledgeReceipt($acknowledgmentReference = null)
    {
        $this->update([
            'status' => 'acknowledged',
            'acknowledgment_received_at' => now(),
            'acknowledgment_reference' => $acknowledgmentReference
        ]);
    }

    public function updateReceiptStatus()
    {
        $receivedPercentage = $this->getReceiptPercentage();
        
        if ($receivedPercentage >= 100) {
            $this->update(['status' => 'fully_received']);
        } elseif ($receivedPercentage > 0) {
            $this->update(['status' => 'partially_received']);
        }
    }

    public function cancel($reason = null)
    {
        $this->update([
            'status' => 'cancelled',
            'approval_status' => 'cancelled'
        ]);

        $this->addToApprovalHistory(auth()->user(), 'cancelled', $reason);
    }

    private function addToApprovalHistory($approver, $action, $comments = null)
    {
        $history = $this->approval_history ?? [];
        $history[] = [
            'level' => $this->current_approval_level + 1,
            'approver_id' => $approver->id,
            'approver_name' => $approver->name,
            'action' => $action,
            'comments' => $comments,
            'approved_at' => now()->toDateTimeString()
        ];

        $this->update([
            'approval_history' => $history,
            'current_approval_level' => $this->current_approval_level + 1
        ]);
    }

    // Boot method to auto-generate PO number
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($po) {
            if (empty($po->po_number)) {
                $po->po_number = $po->generatePONumber();
            }
        });
    }
} 