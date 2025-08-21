@extends('layouts.main')

@section('title', 'Sales Order Details - ' . $order->order_number)

@section('content')
<div class="page-wrapper">
    <div class="page-content">
        <x-breadcrumbs-with-icons :links="[
            ['label' => 'Dashboard', 'url' => route('dashboard'), 'icon' => 'bx bx-home'],
            ['label' => 'Sales', 'url' => route('sales.index'), 'icon' => 'bx bx-shopping-bag'],
            ['label' => 'Sales Orders', 'url' => route('sales.orders.index'), 'icon' => 'bx bx-cart'],
            ['label' => $order->order_number, 'url' => '#', 'icon' => 'bx bx-show']
        ]" />
        
        <h6 class="mb-0 text-uppercase">SALES ORDER DETAILS</h6>
        <hr />

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bx bx-check-circle me-2"></i>
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bx bx-error-circle me-2"></i>
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <!-- Order Header -->
        <div class="row">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <div>
                                <h4 class="mb-1">Order #{{ $order->order_number }}</h4>
                                <p class="text-muted mb-0">Created on {{ $order->created_at->format('M d, Y \a\t h:i A') }}</p>
                            </div>
                            <div class="text-end">
                                {!! $order->status_badge !!}
                            </div>
                        </div>

                        <!-- Customer Information -->
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <h6 class="text-primary mb-3">Customer Information</h6>
                                <p><strong>Name:</strong> {{ $order->customer->name }}</p>
                                <p><strong>Email:</strong> {{ $order->customer->email ?? 'N/A' }}</p>
                                <p><strong>Phone:</strong> {{ $order->customer->phone ?? 'N/A' }}</p>
                                <p><strong>Address:</strong> {{ $order->customer->address ?? 'N/A' }}</p>
                            </div>
                            <div class="col-md-6">
                                <h6 class="text-primary mb-3">Order Information</h6>
                                <p><strong>Order Date:</strong> {{ $order->order_date->format('M d, Y') }}</p>
                                <p><strong>Expected Delivery:</strong> {{ $order->expected_delivery_date->format('M d, Y') }}</p>
                                <p><strong>Payment Terms:</strong> {{ $order->payment_terms_text }}</p>
                                <p><strong>Created By:</strong> {{ $order->createdBy->name ?? 'N/A' }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card">
                    <div class="card-body">
                        <h6 class="text-primary mb-3">Actions</h6>
                        <div class="d-grid gap-2">
                            @if($order->status === 'draft')
                                <a href="{{ route('sales.orders.edit', Hashids::encode($order->id)) }}" class="btn btn-warning">
                                    <i class="bx bx-edit me-1"></i> Edit Order
                                </a>
                                <button type="button" class="btn btn-info" onclick="updateStatus('pending_approval')">
                                    <i class="bx bx-send me-1"></i> Submit for Approval
                                </button>
                            @endif

                            @if($order->status === 'pending_approval')
                                <button type="button" class="btn btn-success" onclick="updateStatus('approved')">
                                    <i class="bx bx-check-circle me-1"></i> Approve Order
                                </button>
                            @endif

                            @if($order->status === 'draft')
                                <button type="button" class="btn btn-danger" onclick="deleteOrder()">
                                    <i class="bx bx-trash me-1"></i> Delete Order
                                </button>
                            @endif

                            <a href="{{ route('sales.orders.index') }}" class="btn btn-secondary">
                                <i class="bx bx-arrow-back me-1"></i> Back to List
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Credit & Inventory Status -->
                <div class="card mt-3">
                    <div class="card-body">
                        <h6 class="text-primary mb-3">Validation Status</h6>
                        <div class="mb-2">
                            <strong>Credit Check:</strong> 
                            @if($order->credit_check_passed)
                                <span class="badge bg-success">Passed</span>
                            @else
                                <span class="badge bg-danger">Failed</span>
                            @endif
                        </div>
                        <div class="mb-2">
                            <strong>Inventory Check:</strong> 
                            @if($order->inventory_check_passed)
                                <span class="badge bg-success">Available</span>
                            @else
                                <span class="badge bg-danger">Unavailable</span>
                            @endif
                        </div>
                        @if($order->credit_check_notes)
                            <small class="text-muted">{{ $order->credit_check_notes }}</small>
                        @endif
                        @if($order->inventory_check_notes)
                            <small class="text-muted">{{ $order->inventory_check_notes }}</small>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Order Items -->
        <div class="card">
            <div class="card-body">
                <h6 class="text-primary mb-3">Order Items</h6>
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Item</th>
                                <th>Code</th>
                                <th class="text-end">Quantity</th>
                                <th class="text-end">Unit Price</th>
                                <th class="text-end">VAT Rate</th>
                                <th class="text-end">VAT Amount</th>
                                <th class="text-end">Discount</th>
                                <th class="text-end">Line Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($order->items as $index => $item)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td>
                                        <strong>{{ $item->item_name }}</strong>
                                        @if($item->inventoryItem)
                                            <br><small class="text-muted">{{ $item->inventoryItem->description }}</small>
                                        @endif
                                    </td>
                                    <td>{{ $item->item_code }}</td>
                                    <td class="text-end">{{ number_format($item->quantity, 2) }}</td>
                                    <td class="text-end">TZS {{ number_format($item->unit_price, 2) }}</td>
                                    <td class="text-end">{{ $item->vat_rate > 0 ? $item->vat_rate . '%' : 'N/A' }}</td>
                                    <td class="text-end">TZS {{ number_format($item->vat_amount, 2) }}</td>
                                    <td class="text-end">
                                        @if($item->discount_amount > 0)
                                            TZS {{ number_format($item->discount_amount, 2) }}
                                        @else
                                            N/A
                                        @endif
                                    </td>
                                    <td class="text-end"><strong>TZS {{ number_format($item->line_total, 2) }}</strong></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Order Summary -->
        <div class="row">
            <div class="col-lg-8">
                @if($order->notes)
                    <div class="card">
                        <div class="card-body">
                            <h6 class="text-primary mb-3">Notes</h6>
                            <p>{{ $order->notes }}</p>
                        </div>
                    </div>
                @endif

                @if($order->terms_conditions)
                    <div class="card">
                        <div class="card-body">
                            <h6 class="text-primary mb-3">Terms & Conditions</h6>
                            <p>{{ $order->terms_conditions }}</p>
                        </div>
                    </div>
                @endif
            </div>

            <div class="col-lg-4">
                <div class="card">
                    <div class="card-body">
                        <h6 class="text-primary mb-3">Order Summary</h6>
                        <table class="table table-borderless">
                            <tr>
                                <td><strong>Subtotal:</strong></td>
                                <td class="text-end">TZS {{ number_format($order->subtotal, 2) }}</td>
                            </tr>
                            @if($order->vat_amount > 0)
                                <tr>
                                    <td><strong>VAT Amount:</strong></td>
                                    <td class="text-end">TZS {{ number_format($order->vat_amount, 2) }}</td>
                                </tr>
                            @endif
                            @if($order->tax_amount > 0)
                                <tr>
                                    <td><strong>Additional Tax:</strong></td>
                                    <td class="text-end">TZS {{ number_format($order->tax_amount, 2) }}</td>
                                </tr>
                            @endif
                            @if($order->discount_amount > 0)
                                <tr>
                                    <td><strong>Discount:</strong></td>
                                    <td class="text-end">TZS {{ number_format($order->discount_amount, 2) }}</td>
                                </tr>
                            @endif
                            <tr class="border-top">
                                <td><strong>Total Amount:</strong></td>
                                <td class="text-end"><strong>TZS {{ number_format($order->total_amount, 2) }}</strong></td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function updateStatus(status) {
    if (!confirm('Are you sure you want to update the order status?')) {
        return;
    }

    $.ajax({
        url: '{{ route("sales.orders.update-status", $order->id) }}',
        type: 'PATCH',
        data: {
            _token: '{{ csrf_token() }}',
            status: status
        },
        success: function(response) {
            if (response.success) {
                location.reload();
            } else {
                alert('Error: ' + response.message);
            }
        },
        error: function() {
            alert('Error updating order status');
        }
    });
}

function deleteOrder() {
    if (!confirm('Are you sure you want to delete this order? This action cannot be undone.')) {
        return;
    }

    $.ajax({
        url: '{{ route("sales.orders.destroy", $order->id) }}',
        type: 'DELETE',
        data: {
            _token: '{{ csrf_token() }}'
        },
        success: function(response) {
            if (response.success) {
                window.location.href = '{{ route("sales.orders.index") }}';
            } else {
                alert('Error: ' + response.message);
            }
        },
        error: function() {
            alert('Error deleting order');
        }
    });
}
</script>
@endpush 