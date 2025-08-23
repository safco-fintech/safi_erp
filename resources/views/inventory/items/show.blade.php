@extends('layouts.main')

@section('content')
<div class="page-wrapper">
    <div class="page-content">
        <x-breadcrumbs-with-icons :links="[
            ['label' => 'Dashboard', 'url' => route('dashboard'), 'icon' => 'bx bx-home'],
            ['label' => 'Inventory', 'url' => route('inventory.index'), 'icon' => 'bx bx-package'],
            ['label' => 'Items', 'url' => route('inventory.items.index'), 'icon' => 'bx bx-box'],
            ['label' => $item->name, 'url' => '#', 'icon' => 'bx bx-show']
        ]" />

        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <div class="d-flex align-items-center">
                            <div class="flex-grow-1">
                                <h5 class="card-title mb-0">Item Details - {{ $item->name }}</h5>
                            </div>
                            <div class="d-flex gap-2">
                                @can('update', $item)
                                <a href="{{ route('inventory.items.edit', $item->hash_id) }}" class="btn btn-primary btn-sm">
                                    <i class="bx bx-edit me-1"></i> Edit
                                </a>
                                @endcan
                                <a href="{{ route('inventory.items.index') }}" class="btn btn-secondary btn-sm">
                                    <i class="bx bx-arrow-back me-1"></i> Back
                                </a>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <!-- Basic Information -->
                            <div class="col-md-6">
                                <div class="card border">
                                    <div class="card-header bg-light">
                                        <h6 class="card-title mb-0">Basic Information</h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="row mb-3">
                                            <div class="col-sm-4"><strong>Item Code:</strong></div>
                                            <div class="col-sm-8">{{ $item->code }}</div>
                                        </div>
                                        <div class="row mb-3">
                                            <div class="col-sm-4"><strong>Name:</strong></div>
                                            <div class="col-sm-8">{{ $item->name }}</div>
                                        </div>
                                        <div class="row mb-3">
                                            <div class="col-sm-4"><strong>Description:</strong></div>
                                            <div class="col-sm-8">{{ $item->description ?: 'N/A' }}</div>
                                        </div>
                                        <div class="row mb-3">
                                            <div class="col-sm-4"><strong>Category:</strong></div>
                                            <div class="col-sm-8">{{ $item->category_name }}</div>
                                        </div>
                                        <div class="row mb-3">
                                            <div class="col-sm-4"><strong>Location:</strong></div>
                                            <div class="col-sm-8">{{ $item->location_name }}</div>
                                        </div>
                                        <div class="row mb-3">
                                            <div class="col-sm-4"><strong>Type:</strong></div>
                                            <div class="col-sm-8">
                                                <span class="badge bg-{{ $item->item_type === 'product' ? 'primary' : 'info' }}">
                                                    {{ ucfirst($item->item_type) }}
                                                </span>
                                            </div>
                                        </div>
                                        <div class="row mb-0">
                                            <div class="col-sm-4"><strong>Unit:</strong></div>
                                            <div class="col-sm-8">{{ $item->unit_of_measure ?: 'N/A' }}</div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Stock Information -->
                            <div class="col-md-6">
                                <div class="card border">
                                    <div class="card-header bg-light">
                                        <h6 class="card-title mb-0">Stock Information</h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="row mb-3">
                                            <div class="col-sm-4"><strong>Current Stock:</strong></div>
                                            <div class="col-sm-8">
                                                <span class="badge bg-{{ $item->stock_status_class }}">
                                                    {{ number_format($item->current_stock, 2) }} {{ $item->unit_of_measure }}
                                                </span>
                                            </div>
                                        </div>
                                        <div class="row mb-3">
                                            <div class="col-sm-4"><strong>Stock Status:</strong></div>
                                            <div class="col-sm-8">
                                                <span class="badge bg-{{ $item->stock_status_class }}">
                                                    {{ $item->stock_status }}
                                                </span>
                                            </div>
                                        </div>
                                        <div class="row mb-3">
                                            <div class="col-sm-4"><strong>Minimum Stock:</strong></div>
                                            <div class="col-sm-8">{{ $item->minimum_stock ?: 'N/A' }}</div>
                                        </div>
                                        <div class="row mb-3">
                                            <div class="col-sm-4"><strong>Maximum Stock:</strong></div>
                                            <div class="col-sm-8">{{ $item->maximum_stock ?: 'N/A' }}</div>
                                        </div>
                                        <div class="row mb-3">
                                            <div class="col-sm-4"><strong>Reorder Level:</strong></div>
                                            <div class="col-sm-8">{{ $item->reorder_level ?: 'N/A' }}</div>
                                        </div>
                                        <div class="row mb-0">
                                            <div class="col-sm-4"><strong>Stock Value:</strong></div>
                                            <div class="col-sm-8">TZS {{ number_format($item->stock_value, 2) }}</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row mt-4">
                            <!-- Pricing Information -->
                            <div class="col-md-6">
                                <div class="card border">
                                    <div class="card-header bg-light">
                                        <h6 class="card-title mb-0">Pricing Information</h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="row mb-3">
                                            <div class="col-sm-4"><strong>Cost Price:</strong></div>
                                            <div class="col-sm-8">TZS {{ number_format($item->cost_price, 2) }}</div>
                                        </div>
                                        <div class="row mb-3">
                                            <div class="col-sm-4"><strong>Selling Price:</strong></div>
                                            <div class="col-sm-8">TZS {{ number_format($item->selling_price, 2) }}</div>
                                        </div>
                                        <div class="row mb-0">
                                            <div class="col-sm-4"><strong>Profit Margin:</strong></div>
                                            <div class="col-sm-8">
                                                @if($item->cost_price > 0)
                                                    {{ number_format((($item->selling_price - $item->cost_price) / $item->cost_price) * 100, 2) }}%
                                                @else
                                                    N/A
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Account Information -->
                            <div class="col-md-6">
                                <div class="card border">
                                    <div class="card-header bg-light">
                                        <h6 class="card-title mb-0">Account Information</h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="row mb-3">
                                            <div class="col-sm-4"><strong>Inventory Account:</strong></div>
                                            <div class="col-sm-8">
                                                @if($item->inventoryAccount)
                                                    {{ $item->inventoryAccount->account_code }} - {{ $item->inventoryAccount->account_name }}
                                                @else
                                                    N/A
                                                @endif
                                            </div>
                                        </div>
                                        <div class="row mb-3">
                                            <div class="col-sm-4"><strong>Sales Account:</strong></div>
                                            <div class="col-sm-8">
                                                @if($item->salesAccount)
                                                    {{ $item->salesAccount->account_code }} - {{ $item->salesAccount->account_name }}
                                                @else
                                                    N/A
                                                @endif
                                            </div>
                                        </div>
                                        <div class="row mb-3">
                                            <div class="col-sm-4"><strong>Cost Account:</strong></div>
                                            <div class="col-sm-8">
                                                @if($item->costAccount)
                                                    {{ $item->costAccount->account_code }} - {{ $item->costAccount->account_name }}
                                                @else
                                                    N/A
                                                @endif
                                            </div>
                                        </div>
                                        <div class="row mb-3">
                                            <div class="col-sm-4"><strong>VAT Account:</strong></div>
                                            <div class="col-sm-8">
                                                @if($item->vatAccount)
                                                    {{ $item->vatAccount->account_code }} - {{ $item->vatAccount->account_name }}
                                                @else
                                                    N/A
                                                @endif
                                            </div>
                                        </div>
                                        <div class="row mb-0">
                                            <div class="col-sm-4"><strong>Status:</strong></div>
                                            <div class="col-sm-8">{!! $item->status_badge !!}</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Cost Information -->
                        <div class="row mt-4">
                            <div class="col-12">
                                <div class="card border">
                                    <div class="card-header bg-info text-white">
                                        <h6 class="card-title mb-0">
                                            <i class="bx bx-calculator me-2"></i>Cost Information
                                            <small class="ms-2 opacity-75">({{ ucfirst(str_replace('_', ' ', \App\Models\SystemSetting::where('key', 'inventory_cost_method')->value('value') ?? 'FIFO')) }} Method)</small>
                                        </h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="row mb-2">
                                                    <div class="col-sm-6"><strong>Total Inventory Value:</strong></div>
                                                    <div class="col-sm-6">{{ number_format($inventoryValue['total_value'], 2) }}</div>
                                                </div>
                                                <div class="row mb-2">
                                                    <div class="col-sm-6"><strong>Available Quantity:</strong></div>
                                                    <div class="col-sm-6">{{ number_format($inventoryValue['total_quantity'], 2) }}</div>
                                                </div>
                                                <div class="row mb-0">
                                                    <div class="col-sm-6"><strong>Average Cost:</strong></div>
                                                    <div class="col-sm-6">{{ number_format($inventoryValue['average_cost'], 2) }}</div>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                @if($costLayers->count() > 0)
                                                    <h6 class="mb-3">Active Cost Layers:</h6>
                                                    <div class="table-responsive">
                                                        <table class="table table-sm">
                                                            <thead>
                                                                <tr>
                                                                    <th>Date</th>
                                                                    <th>Qty</th>
                                                                    <th>Unit Cost</th>
                                                                    <th>Total</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                @foreach($costLayers as $layer)
                                                                <tr>
                                                                    <td>{{ $layer->transaction_date->format('M d, Y') }}</td>
                                                                    <td>{{ number_format($layer->remaining_quantity, 2) }}</td>
                                                                    <td>{{ number_format($layer->unit_cost, 2) }}</td>
                                                                    <td>{{ number_format($layer->remaining_quantity * $layer->unit_cost, 2) }}</td>
                                                                </tr>
                                                                @endforeach
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                @else
                                                    <p class="text-muted">No active cost layers found.</p>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Recent Movements -->
                        <div class="row mt-4">
                            <div class="col-12">
                                <div class="card border">
                                    <div class="card-header bg-light">
                                        <h6 class="card-title mb-0">Recent Stock Movements</h6>
                                    </div>
                                    <div class="card-body">
                                        @if($item->movements->count() > 0)
                                            <div class="table-responsive">
                                                <table class="table table-striped">
                                                    <thead>
                                                        <tr>
                                                            <th>Date</th>
                                                            <th>Type</th>
                                                            <th>Reference</th>
                                                            <th>Quantity</th>
                                                            <th>Balance</th>
                                                            <th>Notes</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach($item->movements as $movement)
                                                        <tr>
                                                            <td>{{ $movement->movement_date ? $movement->movement_date->format('M d, Y') : 'N/A' }}</td>
                                                            <td>
                                                                @php
                                                                    $typeClasses = [
                                                                        'inventory_in' => 'bg-primary',
                                                                        'transfer_in' => 'bg-success',
                                                                        'transfer_out' => 'bg-info',
                                                                        'sold' => 'bg-danger',
                                                                        'purchased' => 'bg-success',
                                                                        'adjustment_in' => 'bg-warning',
                                                                        'adjustment_out' => 'bg-secondary'
                                                                    ];
                                                                    $typeLabels = [
                                                                        'inventory_in' => 'Inventory In',
                                                                        'transfer_in' => 'Transfer In',
                                                                        'transfer_out' => 'Transfer Out',
                                                                        'sold' => 'Sold',
                                                                        'purchased' => 'Purchased',
                                                                        'adjustment_in' => 'Adjustment In',
                                                                        'adjustment_out' => 'Adjustment Out'
                                                                    ];
                                                                @endphp
                                                                <span class="badge {{ $typeClasses[$movement->movement_type] ?? 'bg-secondary' }}">
                                                                    {{ $typeLabels[$movement->movement_type] ?? ucfirst($movement->movement_type) }}
                                                                </span>
                                                            </td>
                                                            <td>{{ $movement->reference }}</td>
                                                            <td>{{ number_format($movement->quantity, 2) }}</td>
                                                            <td>{{ number_format($movement->balance_after, 2) }}</td>
                                                            <td>{{ $movement->notes ?: 'N/A' }}</td>
                                                        </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        @else
                                            <div class="text-center text-muted">
                                                <i class="bx bx-info-circle fs-1"></i>
                                                <p class="mt-2">No stock movements recorded yet.</p>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
