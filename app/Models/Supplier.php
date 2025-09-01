<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'supplier_code',
        'name',
        'contact_person',
        'email',
        'phone',
        'address',
        'city',
        'country',
        'tax_registration_number',
        'vat_number',
        'credit_limit',
        'payment_terms',
        'currency',
        'status',
        'supplier_category_id',
        'preferred_supplier',
        'company_id',
        'branch_id',
        'access_token',
        'created_by'
    ];

    protected $casts = [
        'credit_limit' => 'decimal:2',
        'preferred_supplier' => 'boolean',
        'status' => 'string'
    ];

    // Status constants
    const STATUS_ACTIVE = 'active';
    const STATUS_INACTIVE = 'inactive';
    const STATUS_BLACKLISTED = 'blacklisted';

    public function category()
    {
        return $this->belongsTo(SupplierCategory::class, 'supplier_category_id');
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

    public function rfqs()
    {
        return $this->hasMany(RequestForQuotation::class);
    }

    public function purchaseOrders()
    {
        return $this->hasMany(PurchaseOrder::class);
    }

    public function documents()
    {
        return $this->hasMany(SupplierDocument::class);
    }

    public function contacts()
    {
        return $this->hasMany(SupplierContact::class);
    }

    public function bankAccounts()
    {
        return $this->hasMany(SupplierBankAccount::class);
    }

    public function quotations()
    {
        return $this->hasMany(SupplierQuotation::class);
    }

    public function tenderParticipations()
    {
        return $this->hasMany(TenderParticipation::class);
    }

    public function tenderClarifications()
    {
        return $this->hasMany(TenderClarification::class);
    }

    public function tenderDocuments()
    {
        return $this->hasMany(TenderDocument::class);
    }

    public function tenderEvaluations()
    {
        return $this->hasMany(TenderEvaluation::class);
    }

    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function scopePreferred($query)
    {
        return $query->where('preferred_supplier', true);
    }

    public function scopeForCategory($query, $categoryId)
    {
        return $query->where('supplier_category_id', $categoryId);
    }

    /**
     * Scope for filtering by company
     */
    public function scopeByCompany($query, $companyId)
    {
        return $query->where('company_id', $companyId);
    }

    /**
     * Scope for filtering by branch
     */
    public function scopeByBranch($query, $branchId)
    {
        return $query->where('branch_id', $branchId);
    }

    /**
     * Check if supplier can handle the requested items
     */
    public function canSupplyItems($itemIds)
    {
        // TODO: Implement supplier-item capability mapping
        // This would check if supplier can provide the requested items
        return true; // Placeholder
    }

    /**
     * Get status options for forms
     */
    public static function getStatusOptions()
    {
        return [
            self::STATUS_ACTIVE => 'Active',
            self::STATUS_INACTIVE => 'Inactive',
            self::STATUS_BLACKLISTED => 'Blacklisted',
        ];
    }

    /**
     * Check if supplier has sufficient credit limit
     */
    public function hasSufficientCredit($amount)
    {
        if ($this->credit_limit === null) {
            return true; // No credit limit set
        }
        return $amount <= $this->credit_limit;
    }

    /**
     * Get supplier performance rating
     */
    public function getPerformanceRating()
    {
        // TODO: Calculate performance based on delivery time, quality, etc.
        return 4.5; // Placeholder
    }
}
