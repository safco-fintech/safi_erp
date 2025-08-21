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
        'description', // Added description
        'work',
        'workAddress',
        'phone1',
        'phone2',
        'registrar',
        'idType',
        'idNumber',
        'dob',
        'region_id',
        'district_id',
        'branch_id',
        'company_id',
        'sex',
        'password',
        'dateRegistered',
        'relation',
        'photo',
        'document',
        'category',
        'has_cash_deposit',
    ];

    protected $hidden = [
        'password',
    ];

    protected $casts = [
        'dob' => 'date',
        'dateRegistered' => 'date',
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

    public function loanOfficers()
    {
        return $this->belongsToMany(User::class, 'customer_officer', 'customer_id', 'officer_id')
            ->withTimestamps();
    }

    public function getLoanOfficerIdsAttribute()
    {
        return $this->loanOfficers->pluck('id')->toArray();
    }

    // Accessor for loan officer IDs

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
    


}
