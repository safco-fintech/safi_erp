<?php

namespace App\Models\Inventory;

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
        'selling_price',
        'current_stock',
        'minimum_stock',
        'maximum_stock',
        'reorder_level',
        'inventory_account_id',
        'sales_account_id',
        'cost_account_id',
        'is_active',
        'track_stock',
    ];

    protected $casts = [
        'cost_price' => 'decimal:2',
        'selling_price' => 'decimal:2',
        'current_stock' => 'decimal:2',
        'minimum_stock' => 'integer',
        'maximum_stock' => 'integer',
        'reorder_level' => 'integer',
        'is_active' => 'boolean',
        'track_stock' => 'boolean',
    ];

    protected $dates = ['deleted_at'];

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
        $actions .= '<a href="' . route('inventory.items.show', $this->id) . '" class="btn btn-sm btn-outline-info" title="View"><i class="bx bx-show"></i></a>';
        $actions .= '<a href="' . route('inventory.items.edit', $this->id) . '" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bx bx-edit"></i></a>';
        $actions .= '<button type="button" class="btn btn-sm btn-outline-danger delete-btn" data-id="' . $this->id . '" title="Delete"><i class="bx bx-trash"></i></button>';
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
}
