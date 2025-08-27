@extends('layouts.main')

@section('title', 'Order Details - ' . $order->order_number)

@section('content')
<div class="page-wrapper">
    <div class="page-content">
        <x-breadcrumbs-with-icons :links="[
            ['label' => 'Dashboard', 'url' => route('dashboard'), 'icon' => 'bx bx-home'],
            ['label' => 'Sales', 'url' => route('sales.index'), 'icon' => 'bx bx-shopping-bag'],
            ['label' => 'Orders', 'url' => route('sales.orders.index'), 'icon' => 'bx bx-shopping-cart'],
            ['label' => $order->order_number, 'url' => '#', 'icon' => 'bx bx-show']
        ]" />
        <h6 class="mb-0 text-uppercase">ORDER DETAILS</h6>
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
                                <span class="badge bg-{{ $order->status === 'draft' ? 'secondary' : ($order->status === 'pending_approval' ? 'warning' : ($order->status === 'approved' ? 'success' : ($order->status === 'in_production' ? 'info' : ($order->status === 'ready_for_delivery' ? 'primary' : 'danger')))) }} fs-6">
                                    {{ strtoupper(str_replace('_', ' ', $order->status)) }}
                                </span>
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
                                <p><strong>Payment Terms:</strong> {{ $order->payment_terms ?? 'N/A' }}</p>
                                <p><strong>Created By:</strong> {{ $order->createdBy->name ?? 'N/A' }}</p>
                                <p><strong>Branch:</strong> {{ $order->branch->name ?? 'N/A' }}</p>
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
                                <button type="button" class="btn btn-danger" onclick="deleteOrder()">
                                    <i class="bx bx-trash me-1"></i> Delete Order
                                </button>
                            @endif

                            @if($order->status === 'pending_approval')
                                <button type="button" class="btn btn-success" onclick="updateStatus('approved')">
                                    <i class="bx bx-check-circle me-1"></i> Approve Order
                                </button>
                                <button type="button" class="btn btn-danger" onclick="updateStatus('rejected')">
                                    <i class="bx bx-x-circle me-1"></i> Reject Order
                                </button>
                            @endif

                            @if($order->status === 'approved')
                                @php
                                    $existingInvoice = \App\Models\Sales\SalesInvoice::where('sales_order_id', $order->id)->first();
                                @endphp
                                @if(!$existingInvoice)
                                    <button type="button" class="btn btn-primary" onclick="convertToInvoice()">
                                        <i class="bx bx-receipt me-1"></i> Convert to Invoice
                                    </button>
                                @else
                                    <a href="{{ route('sales.invoices.show', $existingInvoice->encoded_id) }}" class="btn btn-primary">
                                        <i class="bx bx-receipt me-1"></i> View Invoice
                                    </a>
                                @endif
                                @php
                                    $existingDelivery = \App\Models\Sales\Delivery::where('sales_order_id', $order->id)->first();
                                @endphp
                                @if(!$existingDelivery)
                                    <button type="button" class="btn btn-info" onclick="convertToDelivery()">
                                        <i class="bx bx-package me-1"></i> Convert to Delivery
                                    </button>
                                @else
                                    <a href="{{ route('sales.deliveries.show', $existingDelivery->encoded_id) }}" class="btn btn-info">
                                        <i class="bx bx-package me-1"></i> View Delivery
                                    </a>
                                @endif
                                <button type="button" class="btn btn-success" onclick="convertToCash()">
                                    <i class="bx bx-money me-1"></i> Convert to Cash
                                </button>
                            @endif

                            <a href="{{ route('sales.orders.index') }}" class="btn btn-secondary">
                                <i class="bx bx-arrow-back me-1"></i> Back to List
                            </a>
                        </div>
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
                                    <td class="text-end"><strong>TZS {{ number_format($item->total, 2) }}</strong></td>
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
                        <h6 class="text-primary mb-3">Summary</h6>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Subtotal:</span>
                            <span>TZS {{ number_format($order->subtotal, 2) }}</span>
                        </div>
                        @if($order->discount_amount > 0)
                            <div class="d-flex justify-content-between mb-2">
                                <span>Discount:</span>
                                <span class="text-danger">-TZS {{ number_format($order->discount_amount, 2) }}</span>
                            </div>
                        @endif
                        @if($order->vat_amount > 0)
                            <div class="d-flex justify-content-between mb-2">
                                <span>VAT ({{ $order->vat_rate }}%):</span>
                                <span>TZS {{ number_format($order->vat_amount, 2) }}</span>
                            </div>
                        @endif
                        <hr>
                        <div class="d-flex justify-content-between">
                            <strong>Total Amount:</strong>
                            <strong class="text-primary fs-5">TZS {{ number_format($order->total_amount, 2) }}</strong>
                        </div>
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
    Swal.fire({
        title: 'Are you sure?',
        text: 'Mark order as ' + status.toUpperCase() + '?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Yes, proceed'
    }).then((result)=>{
        if(!result.isConfirmed) return;
        $.ajax({
            url: '{{ route("sales.orders.update-status", Hashids::encode($order->id)) }}',
            type: 'PATCH',
            data: { status: status, _token: '{{ csrf_token() }}' },
            success: function(response) {
                if (response.success) {
                    Swal.fire('Updated','Status updated successfully','success').then(()=>location.reload());
                } else {
                    Swal.fire('Error', response.message || 'Failed to update status', 'error');
                }
            },
            error: function() { Swal.fire('Error', 'Error updating status. Please try again.', 'error'); }
        });
    });
}

function deleteOrder() {
    Swal.fire({
        title: 'Delete Order?',
        text: 'This will soft-delete {{ $order->order_number }}. You can restore later if needed.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Yes, delete'
    }).then((result)=>{
        if(!result.isConfirmed) return;
        $.ajax({
            url: '{{ route("sales.orders.destroy", Hashids::encode($order->id)) }}',
            type: 'DELETE',
            data: { _token: '{{ csrf_token() }}' },
            success: function(response) {
                if (response.success) {
                    Swal.fire('Deleted','Order deleted successfully','success').then(()=>{ window.location.href = '{{ route("sales.orders.index") }}'; });
                } else {
                    Swal.fire('Error', response.message || 'Failed to delete', 'error');
                }
            },
            error: function() { Swal.fire('Error', 'Error deleting order. Please try again.', 'error'); }
        });
    });
}

function convertToInvoice() {
    Swal.fire({
        title: 'Convert to Invoice',
        text: 'Are you sure you want to convert this order to an invoice?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Yes, convert it!',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (!result.isConfirmed) return;
        
        $.ajax({
            url: '{{ route("sales.orders.convert-to-invoice", Hashids::encode($order->id)) }}',
            type: 'POST',
            data: {
                _token: '{{ csrf_token() }}'
            },
            success: function(response) {
                if (response.success) {
                    Swal.fire({
                        title: 'Converted Successfully!',
                        text: 'Order has been converted to invoice successfully.',
                        icon: 'success',
                        showCancelButton: true,
                        confirmButtonText: 'View Invoice',
                        cancelButtonText: 'Stay Here'
                    }).then((result) => {
                        if (result.isConfirmed && response.invoice_url) {
                            window.open(response.invoice_url, '_blank');
                        }
                    });
                } else {
                    Swal.fire('Error', response.message || 'Failed to convert order to invoice', 'error');
                }
            },
            error: function(xhr) {
                console.error('AJAX Error:', xhr);
                Swal.fire('Error', 'Error converting order to invoice. Please try again.', 'error');
            }
        });
    });
}

function convertToDelivery() {
    Swal.fire({
        title: 'Convert to Delivery',
        text: 'Are you sure you want to convert this order to a delivery note?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Yes, convert it!',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (!result.isConfirmed) return;
        
        $.ajax({
            url: '{{ route("sales.orders.convert-to-delivery", Hashids::encode($order->id)) }}',
            type: 'POST',
            data: {
                _token: '{{ csrf_token() }}'
            },
            success: function(response) {
                if (response.success) {
                    Swal.fire({
                        title: 'Converted Successfully!',
                        text: 'Order has been converted to delivery successfully.',
                        icon: 'success',
                        showCancelButton: true,
                        confirmButtonText: 'View Delivery',
                        cancelButtonText: 'Stay Here'
                    }).then((result) => {
                        if (result.isConfirmed && response.delivery_url) {
                            window.open(response.delivery_url, '_blank');
                        }
                    });
                } else {
                    Swal.fire('Error', response.message || 'Failed to convert order to delivery', 'error');
                }
            },
            error: function(xhr) {
                console.error('AJAX Error:', xhr);
                Swal.fire('Error', 'Error converting order to delivery. Please try again.', 'error');
            }
        });
    });
}

function convertToCash() {
    Swal.fire({
        title: 'Convert to Cash Sale',
        text: 'Are you sure you want to convert this order to a cash sale?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Yes, convert it!',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (!result.isConfirmed) return;
        
        $.ajax({
            url: '{{ route("sales.orders.convert-to-cash", Hashids::encode($order->id)) }}',
            type: 'POST',
            data: {
                _token: '{{ csrf_token() }}'
            },
            success: function(response) {
                if (response.success) {
                    Swal.fire({
                        title: 'Converted Successfully!',
                        text: 'Order has been converted to cash sale successfully.',
                        icon: 'success',
                        showCancelButton: true,
                        confirmButtonText: 'View Transaction',
                        cancelButtonText: 'Stay Here'
                    }).then((result) => {
                        if (result.isConfirmed && response.transaction_url) {
                            window.open(response.transaction_url, '_blank');
                        }
                    });
                } else {
                    Swal.fire('Error', response.message || 'Failed to convert order to cash sale', 'error');
                }
            },
            error: function(xhr) {
                console.error('AJAX Error:', xhr);
                Swal.fire('Error', 'Error converting order to cash sale. Please try again.', 'error');
            }
        });
    });
}
</script>
@endpush 