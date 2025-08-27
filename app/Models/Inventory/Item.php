<?php

namespace App\Models\Inventory;

use Vinkla\Hashids\Facades\Hashids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\ChartAccount;
use App\Models\Branch;
use App\Models\User;

class Item extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'inventory_items';

    protected $fillable = [
        'branch_id',
        'category_id',
        'location_id',
        'name',
        'code',
        'description',
        'unit_of_measure',
        'item_type',
        'cost_price',
        'unit_price',
        'current_stock',
        'minimum_stock',
        'maximum_stock',
        'reorder_level',
        'inventory_account_id',
        'sales_account_id',
        'cost_account_id',
        'vat_account_id',
        'withholding_tax_account_id',
        'withholding_tax_expense_account_id',
        'purchase_payable_account_id',
        'discount_account_id',
        'discount_income_account_id',
        'is_withholding_receivable',
        'is_active',
        'track_stock',
        'has_opening_balance',
        'opening_balance_quantity',
        'opening_balance_value',
    ];

    protected $casts = [
        'cost_price' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'current_stock' => 'decimal:2',
        'minimum_stock' => 'integer',
        'maximum_stock' => 'integer',
        'reorder_level' => 'integer',
        'is_active' => 'boolean',
        'track_stock' => 'boolean',
        'is_withholding_receivable' => 'boolean',
        'has_opening_balance' => 'boolean',
        'opening_balance_quantity' => 'decimal:2',
        'opening_balance_value' => 'decimal:2',
    ];

    protected $dates = ['deleted_at'];

    /**
     * Get the encoded ID for this item
     */
    public function getEncodedIdAttribute()
    {
        return Hashids::encode($this->id);
    }

    // Relationships
    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function location()
    {
        return $this->belongsTo(\App\Models\InventoryLocation::class, 'location_id');
    }

    public function inventoryAccount()
    {
        return $this->belongsTo(ChartAccount::class, 'inventory_account_id');
    }

    public function salesAccount()
    {
        return $this->belongsTo(ChartAccount::class, 'sales_account_id');
    }

    public function costAccount()
    {
        return $this->belongsTo(ChartAccount::class, 'cost_account_id');
    }

    public function vatAccount()
    {
        return $this->belongsTo(ChartAccount::class, 'vat_account_id');
    }

    public function withholdingTaxAccount()
    {
        return $this->belongsTo(ChartAccount::class, 'withholding_tax_account_id');
    }

    public function withholdingTaxExpenseAccount()
    {
        return $this->belongsTo(ChartAccount::class, 'withholding_tax_expense_account_id');
    }

    public function purchasePayableAccount()
    {
        return $this->belongsTo(ChartAccount::class, 'purchase_payable_account_id');
    }

    public function discountAccount()
    {
        return $this->belongsTo(ChartAccount::class, 'discount_account_id');
    }

    public function discountIncomeAccount()
    {
        return $this->belongsTo(ChartAccount::class, 'discount_income_account_id');
    }

    public function movements()
    {
        return $this->hasMany(Movement::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeForBranch($query, $branchId)
    {
        return $query->where('branch_id', $branchId);
    }

    // Accessors
    public function getStatusBadgeAttribute()
    {
        return $this->is_active 
            ? '<span class="badge bg-success">Active</span>' 
            : '<span class="badge bg-danger">Inactive</span>';
    }

    public function getCategoryNameAttribute()
    {
        return $this->category ? $this->category->name : 'No Category';
    }

    public function getLocationNameAttribute()
    {
        return $this->location ? $this->location->name : 'No Location';
    }

    public function getActionsAttribute()
    {
        $actions = '<div class="btn-group" role="group">';
        $actions .= '<a href="' . route('inventory.items.show', $this->encoded_id) . '" class="btn btn-sm btn-outline-info" title="View"><i class="bx bx-show"></i></a>';
        $actions .= '<a href="' . route('inventory.items.edit', $this->encoded_id) . '" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bx bx-edit"></i></a>';
        $actions .= '<button type="button" class="btn btn-sm btn-outline-danger delete-btn" data-id="' . $this->encoded_id . '" title="Delete"><i class="bx bx-trash"></i></button>';
        $actions .= '</div>';
        
        return $actions;
    }

    public function scopeLowStock($query)
    {
        return $query->whereColumn('current_stock', '<=', 'minimum_stock');
    }

    public function scopeOutOfStock($query)
    {
        return $query->where('current_stock', '<=', 0);
    }

    // Accessors
    public function getStockValueAttribute()
    {
        return $this->current_stock * $this->cost_price;
    }

    public function getIsLowStockAttribute()
    {
        return $this->current_stock <= $this->minimum_stock;
    }

    public function getIsOutOfStockAttribute()
    {
        return $this->current_stock <= 0;
    }

    public function getStockStatusAttribute()
    {
        if ($this->is_out_of_stock) {
            return 'Out of Stock';
        } elseif ($this->is_low_stock) {
            return 'Low Stock';
        } elseif ($this->maximum_stock && $this->current_stock >= $this->maximum_stock) {
            return 'Overstock';
        } else {
            return 'In Stock';
        }
    }

    public function getStockStatusClassAttribute()
    {
        if ($this->is_out_of_stock) {
            return 'danger';
        } elseif ($this->is_low_stock) {
            return 'warning';
        } elseif ($this->maximum_stock && $this->current_stock >= $this->maximum_stock) {
            return 'info';
        } else {
            return 'success';
        }
    }

    /**
     * Get the route key for the model.
     */
    public function getRouteKeyName()
    {
        return 'hash_id';
    }

    /**
     * Resolve the model instance for the given hash ID.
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
     * Get the hash ID for this model.
     */
    public function getHashIdAttribute()
    {
        return Hashids::encode($this->id);
    }

    /**
     * Get the hash ID for routing.
     */
    public function getRouteKey()
    {
        return Hashids::encode($this->id);
    }
}
