<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class GoodsReceipt extends Model
{
    use HasFactory;

    protected $fillable = [
        'purchase_order_id', 'grn_number', 'receipt_date', 'received_by',
        'total_quantity', 'total_amount', 'notes', 'status',
        'quality_check_status', 'quality_check_by', 'quality_check_date',
        'warehouse_id', 'company_id', 'branch_id'
    ];

    protected $casts = [
        'receipt_date' => 'date',
        'quality_check_date' => 'datetime',
        'total_quantity' => 'decimal:2',
        'total_amount' => 'decimal:2',
    ];

    // Constants
    const STATUSES = ['draft', 'received', 'quality_checked', 'approved', 'rejected'];
    const QUALITY_STATUSES = ['pending', 'passed', 'failed', 'partial'];

    // Relationships
    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function receivedBy()
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function qualityCheckedBy()
    {
        return $this->belongsTo(User::class, 'quality_check_by');
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function items()
    {
        return $this->hasMany(GoodsReceiptItem::class);
    }

    // Scopes
    public function scopeByStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    public function scopePendingQualityCheck($query)
    {
        return $query->where('quality_check_status', 'pending');
    }

    public function scopeQualityPassed($query)
    {
        return $query->where('quality_check_status', 'passed');
    }

    // Helper Methods
    public function generateGRNNumber()
    {
        $prefix = 'GRN';
        $year = date('Y');
        $lastGRN = self::where('grn_number', 'like', $prefix . '-' . $year . '-%')
            ->orderBy('id', 'desc')
            ->first();

        if ($lastGRN) {
            $lastNumber = intval(substr($lastGRN->grn_number, -4));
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
            'received' => 'bg-info',
            'quality_checked' => 'bg-warning',
            'approved' => 'bg-success',
            'rejected' => 'bg-danger',
            default => 'bg-secondary'
        };
    }

    public function getQualityStatusBadgeClass()
    {
        return match($this->quality_check_status) {
            'pending' => 'bg-warning',
            'passed' => 'bg-success',
            'failed' => 'bg-danger',
            'partial' => 'bg-info',
            default => 'bg-secondary'
        };
    }

    public function isDraft()
    {
        return $this->status === 'draft';
    }

    public function isReceived()
    {
        return $this->status === 'received';
    }

    public function isQualityChecked()
    {
        return $this->status === 'quality_checked';
    }

    public function isApproved()
    {
        return $this->status === 'approved';
    }

    public function isRejected()
    {
        return $this->status === 'rejected';
    }

    public function canBeQualityChecked()
    {
        return $this->status === 'received';
    }

    public function canBeApproved()
    {
        return $this->status === 'quality_checked' && $this->quality_check_status === 'passed';
    }

    public function approve()
    {
        $this->update(['status' => 'approved']);
        
        // Update PO receipt status
        $this->purchaseOrder->updateReceiptStatus();
        
        // Update inventory
        $this->updateInventory();
    }

    public function reject($reason = null)
    {
        $this->update([
            'status' => 'rejected',
            'notes' => $this->notes . "\nRejection Reason: " . $reason
        ]);
    }

    public function performQualityCheck($checker, $status, $notes = null)
    {
        $this->update([
            'status' => 'quality_checked',
            'quality_check_status' => $status,
            'quality_check_by' => $checker->id,
            'quality_check_date' => now(),
            'notes' => $this->notes . "\nQuality Check: " . $notes
        ]);
    }

    private function updateInventory()
    {
        foreach ($this->items as $item) {
            $inventoryItem = $item->purchaseOrderItem->inventoryItem;
            if ($inventoryItem) {
                $inventoryItem->increment('current_stock', $item->quantity_received);
            }
        }
    }

    // Boot method to auto-generate GRN number
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($receipt) {
            if (empty($receipt->grn_number)) {
                $receipt->grn_number = $receipt->generateGRNNumber();
            }
        });
    }
} 