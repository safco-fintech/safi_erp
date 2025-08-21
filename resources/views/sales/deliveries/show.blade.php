@extends('layouts.main')

@section('title', 'Delivery Details')

@section('content')
<div class="page-wrapper">
    <div class="page-content">
        <x-breadcrumbs-with-icons :links="[
            ['label' => 'Dashboard', 'url' => route('dashboard'), 'icon' => 'bx bx-home'],
            ['label' => 'Sales', 'url' => route('sales.index'), 'icon' => 'bx bx-shopping-bag'],
            ['label' => 'Deliveries', 'url' => route('sales.deliveries.index'), 'icon' => 'bx bx-truck'],
            ['label' => $delivery->delivery_number, 'url' => '#', 'icon' => 'bx bx-show']
        ]" />
        
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="mb-0 text-uppercase">DELIVERY DETAILS</h6>
            <div class="d-flex gap-2">
                @if($delivery->status === 'draft')
                    @can('edit delivery')
                    <a href="{{ route('sales.deliveries.edit', Hashids::encode($delivery->id)) }}" class="btn btn-warning">
                        <i class="bx bx-edit me-1"></i> Edit Delivery
                    </a>
                    @endcan
                @endif
                
                @if($delivery->status === 'draft')
                    @can('manage delivery workflow')
                    <button type="button" class="btn btn-info" onclick="startPicking('{{ Hashids::encode($delivery->id) }}')">
                        <i class="bx bx-package me-1"></i> Start Picking
                    </button>
                    @endcan
                @endif
                
                @if($delivery->status === 'picking')
                    @can('manage delivery workflow')
                    <button type="button" class="btn btn-warning" onclick="completePicking('{{ Hashids::encode($delivery->id) }}')">
                        <i class="bx bx-check me-1"></i> Complete Picking
                    </button>
                    @endcan
                @endif
                
                @if($delivery->status === 'packed')
                    @can('manage delivery workflow')
                    <button type="button" class="btn btn-primary" onclick="startDelivery('{{ Hashids::encode($delivery->id) }}')">
                        <i class="bx bx-truck me-1"></i> Start Delivery
                    </button>
                    @endcan
                @endif
                
                @if($delivery->status === 'in_transit')
                    @can('manage delivery workflow')
                    <button type="button" class="btn btn-success" onclick="completeDelivery('{{ Hashids::encode($delivery->id) }}')">
                        <i class="bx bx-check-circle me-1"></i> Complete Delivery
                    </button>
                    @endcan
                @endif
                
                <button type="button" class="btn btn-secondary" onclick="generateDeliveryNote('{{ Hashids::encode($delivery->id) }}')">
                    <i class="bx bx-file me-1"></i> Generate Note
                </button>
            </div>
        </div>
        <hr />

        <!-- Delivery Information -->
        <div class="row">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0"><i class="bx bx-info-circle me-2"></i>Delivery Information</h6>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <table class="table table-borderless">
                                    <tr>
                                        <td><strong>Delivery Number:</strong></td>
                                        <td>{{ $delivery->delivery_number }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Status:</strong></td>
                                        <td>{!! $delivery->status_badge !!}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Delivery Date:</strong></td>
                                        <td>{{ $delivery->formatted_delivery_date_time }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Delivery Type:</strong></td>
                                        <td>{{ $delivery->delivery_type_text }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Total Quantity:</strong></td>
                                        <td>{{ number_format($delivery->total_quantity, 2) }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Total Weight:</strong></td>
                                        <td>{{ number_format($delivery->total_weight, 2) }} {{ $delivery->weight_unit }}</td>
                                    </tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <table class="table table-borderless">
                                    <tr>
                                        <td><strong>Created By:</strong></td>
                                        <td>{{ $delivery->createdBy->name ?? 'N/A' }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Created Date:</strong></td>
                                        <td>{{ $delivery->created_at->format('M d, Y H:i') }}</td>
                                    </tr>
                                    @if($delivery->picked_by)
                                    <tr>
                                        <td><strong>Picked By:</strong></td>
                                        <td>{{ $delivery->pickedBy->name ?? 'N/A' }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Picked At:</strong></td>
                                        <td>{{ $delivery->picked_at ? $delivery->picked_at->format('M d, Y H:i') : 'N/A' }}</td>
                                    </tr>
                                    @endif
                                    @if($delivery->packed_by)
                                    <tr>
                                        <td><strong>Packed By:</strong></td>
                                        <td>{{ $delivery->packedBy->name ?? 'N/A' }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Packed At:</strong></td>
                                        <td>{{ $delivery->packed_at ? $delivery->packed_at->format('M d, Y H:i') : 'N/A' }}</td>
                                    </tr>
                                    @endif
                                    @if($delivery->delivered_by)
                                    <tr>
                                        <td><strong>Delivered By:</strong></td>
                                        <td>{{ $delivery->deliveredBy->name ?? 'N/A' }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Delivered At:</strong></td>
                                        <td>{{ $delivery->delivered_at ? $delivery->delivered_at->format('M d, Y H:i') : 'N/A' }}</td>
                                    </tr>
                                    @endif
                                    @if($delivery->received_by)
                                    <tr>
                                        <td><strong>Received By:</strong></td>
                                        <td>{{ $delivery->received_by_name ?? ($delivery->receivedBy->name ?? 'N/A') }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Received At:</strong></td>
                                        <td>{{ $delivery->received_at ? $delivery->received_at->format('M d, Y H:i') : 'N/A' }}</td>
                                    </tr>
                                    @endif
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <!-- Customer Information -->
                <div class="card mb-3">
                    <div class="card-header">
                        <h6 class="mb-0"><i class="bx bx-user me-2"></i>Customer Information</h6>
                    </div>
                    <div class="card-body">
                        <h6>{{ $delivery->customer->name }}</h6>
                        <p class="mb-1"><strong>Phone:</strong> {{ $delivery->customer->phone ?? 'N/A' }}</p>
                        <p class="mb-1"><strong>Email:</strong> {{ $delivery->customer->email ?? 'N/A' }}</p>
                        <p class="mb-0"><strong>Address:</strong> {{ $delivery->customer->address ?? 'N/A' }}</p>
                    </div>
                </div>

                <!-- Delivery Details -->
                <div class="card mb-3">
                    <div class="card-header">
                        <h6 class="mb-0"><i class="bx bx-truck me-2"></i>Delivery Details</h6>
                    </div>
                    <div class="card-body">
                        @if($delivery->delivery_address)
                        <p class="mb-1"><strong>Address:</strong> {{ $delivery->delivery_address }}</p>
                        @endif
                        @if($delivery->contact_person)
                        <p class="mb-1"><strong>Contact:</strong> {{ $delivery->contact_person }}</p>
                        @endif
                        @if($delivery->contact_phone)
                        <p class="mb-1"><strong>Phone:</strong> {{ $delivery->contact_phone }}</p>
                        @endif
                        @if($delivery->vehicle_number)
                        <p class="mb-1"><strong>Vehicle:</strong> {{ $delivery->vehicle_number }}</p>
                        @endif
                        @if($delivery->driver_name)
                        <p class="mb-1"><strong>Driver:</strong> {{ $delivery->driver_name }}</p>
                        @endif
                        @if($delivery->driver_phone)
                        <p class="mb-0"><strong>Driver Phone:</strong> {{ $delivery->driver_phone }}</p>
                        @endif
                    </div>
                </div>

                <!-- Progress -->
                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0"><i class="bx bx-bar-chart me-2"></i>Progress</h6>
                    </div>
                    <div class="card-body">
                        <div class="progress mb-3" style="height: 25px;">
                            <div class="progress-bar" role="progressbar" style="width: {{ $delivery->progress_percentage }}%" 
                                 aria-valuenow="{{ $delivery->progress_percentage }}" aria-valuemin="0" aria-valuemax="100">
                                {{ $delivery->progress_percentage }}%
                            </div>
                        </div>
                        <div class="text-center">
                            <small class="text-muted">{{ ucfirst($delivery->status) }}</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Items -->
        <div class="card mt-4">
            <div class="card-header">
                <h6 class="mb-0"><i class="bx bx-package me-2"></i>Delivery Items</h6>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Quantity</th>
                                <th>Unit Weight</th>
                                <th>Total Weight</th>
                                <th>Location</th>
                                <th>Batch #</th>
                                <th>Expiry Date</th>
                                <th>Picking Status</th>
                                <th>Packing Status</th>
                                <th>Delivery Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($delivery->items as $item)
                            <tr>
                                <td>
                                    <strong>{{ $item->item_name }}</strong><br>
                                    <small class="text-muted">{{ $item->item_code }}</small>
                                </td>
                                <td>{{ number_format($item->quantity, 2) }} {{ $item->unit_of_measure }}</td>
                                <td>{{ number_format($item->unit_weight, 2) }} kg</td>
                                <td>{{ $item->formatted_weight }}</td>
                                <td>{{ $item->location ?? 'N/A' }}</td>
                                <td>{{ $item->batch_number ?? 'N/A' }}</td>
                                <td>{{ $item->formatted_expiry_date }}</td>
                                <td>{!! $item->picking_status_badge !!}</td>
                                <td>{!! $item->packing_status_badge !!}</td>
                                <td>{!! $item->delivery_status_badge !!}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="10" class="text-center">No items found</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Notes -->
        @if($delivery->notes || $delivery->delivery_instructions)
        <div class="card mt-4">
            <div class="card-header">
                <h6 class="mb-0"><i class="bx bx-note me-2"></i>Notes & Instructions</h6>
            </div>
            <div class="card-body">
                @if($delivery->delivery_instructions)
                <div class="mb-3">
                    <h6>Delivery Instructions:</h6>
                    <p class="mb-0">{{ $delivery->delivery_instructions }}</p>
                </div>
                @endif
                @if($delivery->notes)
                <div>
                    <h6>Notes:</h6>
                    <p class="mb-0">{{ $delivery->notes }}</p>
                </div>
                @endif
            </div>
        </div>
        @endif

        <!-- Related Sales Order -->
        @if($delivery->salesOrder)
        <div class="card mt-4">
            <div class="card-header">
                <h6 class="mb-0"><i class="bx bx-cart me-2"></i>Related Sales Order</h6>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>Order Number:</strong> {{ $delivery->salesOrder->order_number }}</p>
                        <p><strong>Order Date:</strong> {{ $delivery->salesOrder->order_date->format('M d, Y') }}</p>
                        <p><strong>Expected Delivery:</strong> {{ $delivery->salesOrder->expected_delivery_date->format('M d, Y') }}</p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Order Status:</strong> {!! $delivery->salesOrder->status_badge !!}</p>
                        <p><strong>Total Amount:</strong> TZS {{ number_format($delivery->salesOrder->total_amount, 2) }}</p>
                        <a href="{{ route('sales.orders.show', Hashids::encode($delivery->salesOrder->id)) }}" class="btn btn-sm btn-outline-primary">
                            <i class="bx bx-show me-1"></i>View Order
                        </a>
                    </div>
                </div>
            </div>
        </div>
        @endif
    </div>
</div>

@push('scripts')
<script>
// Start Picking
function startPicking(deliveryId) {
    Swal.fire({
        title: 'Start Picking?',
        text: 'This will start the picking process for this delivery.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Yes, start picking!'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: '{{ route("sales.deliveries.start-picking", ":id") }}'.replace(':id', deliveryId),
                type: 'PATCH',
                data: {
                    _token: '{{ csrf_token() }}'
                },
                success: function(response) {
                    if (response.success) {
                        Swal.fire('Success', response.message, 'success').then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire('Error', response.message, 'error');
                    }
                },
                error: function(xhr) {
                    Swal.fire('Error', 'An error occurred while starting picking.', 'error');
                }
            });
        }
    });
}

// Complete Picking
function completePicking(deliveryId) {
    Swal.fire({
        title: 'Complete Picking?',
        text: 'This will mark all items as picked and move to packing.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Yes, complete picking!'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: '{{ route("sales.deliveries.complete-picking", ":id") }}'.replace(':id', deliveryId),
                type: 'PATCH',
                data: {
                    _token: '{{ csrf_token() }}'
                },
                success: function(response) {
                    if (response.success) {
                        Swal.fire('Success', response.message, 'success').then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire('Error', response.message, 'error');
                    }
                },
                error: function(xhr) {
                    Swal.fire('Error', 'An error occurred while completing picking.', 'error');
                }
            });
        }
    });
}

// Start Delivery
function startDelivery(deliveryId) {
    Swal.fire({
        title: 'Start Delivery?',
        text: 'This will start the delivery process.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Yes, start delivery!'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: '{{ route("sales.deliveries.start-delivery", ":id") }}'.replace(':id', deliveryId),
                type: 'PATCH',
                data: {
                    _token: '{{ csrf_token() }}'
                },
                success: function(response) {
                    if (response.success) {
                        Swal.fire('Success', response.message, 'success').then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire('Error', response.message, 'error');
                    }
                },
                error: function(xhr) {
                    Swal.fire('Error', 'An error occurred while starting delivery.', 'error');
                }
            });
        }
    });
}

// Complete Delivery
function completeDelivery(deliveryId) {
    Swal.fire({
        title: 'Complete Delivery?',
        text: 'This will mark the delivery as completed and update stock.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Yes, complete delivery!'
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({
                title: 'Received By',
                input: 'text',
                inputLabel: 'Name of person who received the delivery',
                inputPlaceholder: 'Enter recipient name',
                showCancelButton: true,
                confirmButtonText: 'Complete Delivery',
                showLoaderOnConfirm: true,
                preConfirm: (receivedByName) => {
                    return $.ajax({
                        url: '{{ route("sales.deliveries.complete-delivery", ":id") }}'.replace(':id', deliveryId),
                        type: 'PATCH',
                        data: {
                            _token: '{{ csrf_token() }}',
                            received_by_name: receivedByName
                        }
                    });
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    if (result.value.success) {
                        Swal.fire('Success', result.value.message, 'success').then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire('Error', result.value.message, 'error');
                    }
                }
            });
        }
    });
}

// Generate Delivery Note
function generateDeliveryNote(deliveryId) {
    $.ajax({
        url: '{{ route("sales.deliveries.generate-note", ":id") }}'.replace(':id', deliveryId),
        type: 'GET',
        success: function(response) {
            if (response.success) {
                Swal.fire({
                    title: 'Delivery Note',
                    html: '<pre style="text-align: left; white-space: pre-wrap;">' + response.delivery_note + '</pre>',
                    width: '800px',
                    confirmButtonText: 'Close'
                });
            } else {
                Swal.fire('Error', 'Failed to generate delivery note.', 'error');
            }
        },
        error: function(xhr) {
            Swal.fire('Error', 'An error occurred while generating the delivery note.', 'error');
        }
    });
}
</script>
@endpush
@endsection 