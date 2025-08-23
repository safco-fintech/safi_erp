<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    use HasFactory,LogsActivity;

    protected $fillable = [
        'customerNo',
        'name',
        'description',
        'phone',
        'email',
        'branch_id',
        'company_id',
        'password',
        'has_cash_deposit',
        'status',
        'credit_limit',
        'company_name',
        'company_registration_number',
        'tin_number',
        'vat_number',
        'idType',
        'idNumber',
        'work',
        'workAddress',
        'phone1',
        'phone2',
        'category',
        'registrar',
        'dob',
        'region_id',
        'district_id',
        'sex',
        'dateRegistered',
        'relation',
        'photo',
        'document',
    ];

    protected $hidden = [
        'password',
    ];

    protected $casts = [
        'dob' => 'date',
        'dateRegistered' => 'date',
        'has_cash_deposit' => 'boolean',
    ];

    // Relationships
    public function region()
    {
        return $this->belongsTo(Region::class);
    }

    public function district()
    {
        return $this->belongsTo(District::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'registrar');
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function collaterals()
    {
        return $this->hasMany(CashDeposit::class);
    }



    public function ledGroups()
    {
    }


    // Mutator for customer number
    public function setCustomerNoAttribute($value)
    {
        if (empty($value)) {
            $this->attributes['customerNo'] = 100000 + (self::max('id') ?? 0) + 1;
        } else {
            $this->attributes['customerNo'] = $value;
        }
    }

    public function filetypes()
    {
        return $this->belongsToMany(Filetype::class, 'customer_file_types')
            ->withPivot('document_path')
            ->withTimestamps();
    }

    public function getCashDepositBalanceAttribute()
    {
        return 20000000;
    }

    // Sales Relationships
    public function salesOrders()
    {
        return $this->hasMany(\App\Models\Sales\SalesOrder::class);
    }

    public function salesProformas()
    {
        return $this->hasMany(\App\Models\Sales\SalesProforma::class);
    }

    public function salesInvoices()
    {
        return $this->hasMany(\App\Models\Sales\SalesInvoice::class);
    }

    public function salesDeliveries()
    {
        return $this->hasMany(\App\Models\Sales\Delivery::class);
    }

    // Financial Relationships
    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function receipts()
    {
        return $this->hasMany(Receipt::class, 'payee_id')->where('payee_type', 'customer');
    }

    public function journals()
    {
        return $this->hasMany(Journal::class);
    }

    public function glTransactions()
    {
        return $this->hasMany(GlTransaction::class);
    }



    // Computed Attributes
    public function getTotalOrdersAttribute()
    {
        return $this->salesOrders()->count();
    }

    public function getTotalProformasAttribute()
    {
        return $this->salesProformas()->count();
    }

    public function getTotalInvoicesAttribute()
    {
        return $this->salesInvoices()->count();
    }

    public function getTotalDueInvoicesAttribute()
    {
        return $this->salesInvoices()->where('status', 'unpaid')->sum('total_amount');
    }

    public function getTotalPaymentsAttribute()
    {
        return $this->payments()->sum('amount');
    }

    public function getTotalReceiptsAttribute()
    {
        return $this->receipts()->sum('amount');
    }

    public function getAccountBalanceAttribute()
    {
        $debits = $this->glTransactions()->where('nature', 'debit')->sum('amount');
        $credits = $this->glTransactions()->where('nature', 'credit')->sum('amount');
        return $debits - $credits;
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeInactive($query)
    {
        return $query->where('status', 'inactive');
    }

    public function scopeSuspended($query)
    {
        return $query->where('status', 'suspended');
    }

    public function scopeForBranch($query, $branchId)
    {
        return $query->where('branch_id', $branchId);
    }

    public function scopeForCompany($query, $companyId)
    {
        return $query->where('company_id', $companyId);
    }

    public function scopeByCategory($query, $category)
    {
        return $query->where('category', $category);
    }

    // Accessors
    public function getStatusBadgeAttribute()
    {
        $badges = [
            'active' => '<span class="badge bg-success">Active</span>',
            'inactive' => '<span class="badge bg-secondary">Inactive</span>',
            'suspended' => '<span class="badge bg-warning">Suspended</span>',
        ];

        return $badges[$this->status] ?? '<span class="badge bg-secondary">Unknown</span>';
    }

    public function getIsActiveAttribute()
    {
        return $this->status === 'active';
    }

}
