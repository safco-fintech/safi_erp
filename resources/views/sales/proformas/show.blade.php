@extends('layouts.main')

@section('title', 'Proforma Details - ' . $proforma->proforma_number)

@section('content')
<div class="page-wrapper">
    <div class="page-content">
        <x-breadcrumbs-with-icons :links="[
            ['label' => 'Dashboard', 'url' => route('dashboard'), 'icon' => 'bx bx-home'],
            ['label' => 'Sales', 'url' => route('sales.index'), 'icon' => 'bx bx-shopping-bag'],
            ['label' => 'Proformas', 'url' => route('sales.proformas.index'), 'icon' => 'bx bx-file-blank'],
            ['label' => $proforma->proforma_number, 'url' => '#', 'icon' => 'bx bx-show']
        ]" />
        <h6 class="mb-0 text-uppercase">PROFORMA DETAILS</h6>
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

        <!-- Proforma Header -->
        <div class="row">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <div>
                                <h4 class="mb-1">Proforma #{{ $proforma->proforma_number }}</h4>
                                <p class="text-muted mb-0">Created on {{ $proforma->created_at->format('M d, Y \a\t h:i A') }}</p>
                            </div>
                            <div class="text-end">
                                <span class="badge bg-{{ $proforma->status === 'draft' ? 'secondary' : ($proforma->status === 'sent' ? 'info' : ($proforma->status === 'accepted' ? 'success' : ($proforma->status === 'rejected' ? 'danger' : 'warning'))) }} fs-6">
                                    {{ strtoupper($proforma->status) }}
                                </span>
                            </div>
                        </div>

                        <!-- Customer Information -->
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <h6 class="text-primary mb-3">Customer Information</h6>
                                <p><strong>Name:</strong> {{ $proforma->customer->name }}</p>
                                <p><strong>Email:</strong> {{ $proforma->customer->email ?? 'N/A' }}</p>
                                <p><strong>Phone:</strong> {{ $proforma->customer->phone ?? 'N/A' }}</p>
                                <p><strong>Address:</strong> {{ $proforma->customer->address ?? 'N/A' }}</p>
                            </div>
                            <div class="col-md-6">
                                <h6 class="text-primary mb-3">Proforma Information</h6>
                                <p><strong>Date:</strong> {{ $proforma->proforma_date->format('M d, Y') }}</p>
                                <p><strong>Valid Until:</strong> {{ $proforma->valid_until->format('M d, Y') }}</p>
                                <p><strong>Created By:</strong> {{ $proforma->createdBy->name ?? 'N/A' }}</p>
                                <p><strong>Branch:</strong> {{ $proforma->branch->name ?? 'N/A' }}</p>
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
                            @if($proforma->status === 'draft')
                                <a href="{{ route('sales.proformas.edit', Hashids::encode($proforma->id)) }}" class="btn btn-warning">
                                    <i class="bx bx-edit me-1"></i> Edit Proforma
                                </a>
                                <button type="button" class="btn btn-info" onclick="updateStatus('sent')">
                                    <i class="bx bx-send me-1"></i> Mark as Sent
                                </button>
                            @endif

                            @if($proforma->status === 'sent')
                                <button type="button" class="btn btn-success" onclick="updateStatus('accepted')">
                                    <i class="bx bx-check-circle me-1"></i> Mark as Accepted
                                </button>
                                <button type="button" class="btn btn-danger" onclick="updateStatus('rejected')">
                                    <i class="bx bx-x-circle me-1"></i> Mark as Rejected
                                </button>
                            @endif

                            @if($proforma->status === 'accepted')
                                @can('create sales order')
                                <a href="{{ route('sales.orders.create', ['proforma_id' => Hashids::encode($proforma->id)]) }}" class="btn btn-primary">
                                    <i class="bx bx-cart me-1"></i> Convert to Order
                                </a>
                                @endcan
                            @endif

                            @if($proforma->status === 'draft')
                                <button type="button" class="btn btn-danger" onclick="deleteProforma()">
                                    <i class="bx bx-trash me-1"></i> Delete Proforma
                                </button>
                            @endif

                            <a href="{{ route('sales.proformas.index') }}" class="btn btn-secondary">
                                <i class="bx bx-arrow-back me-1"></i> Back to List
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Proforma Items -->
        <div class="card">
            <div class="card-body">
                <h6 class="text-primary mb-3">Proforma Items</h6>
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
                            @foreach($proforma->items as $index => $item)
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

        <!-- Proforma Summary -->
        <div class="row">
            <div class="col-lg-8">
                @if($proforma->notes)
                    <div class="card">
                        <div class="card-body">
                            <h6 class="text-primary mb-3">Notes</h6>
                            <p>{{ $proforma->notes }}</p>
                        </div>
                    </div>
                @endif

                @if($proforma->terms_conditions)
                    <div class="card">
                        <div class="card-body">
                            <h6 class="text-primary mb-3">Terms & Conditions</h6>
                            <p>{{ $proforma->terms_conditions }}</p>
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
                            <span>TZS {{ number_format($proforma->subtotal, 2) }}</span>
                        </div>
                        @if($proforma->discount_amount > 0)
                            <div class="d-flex justify-content-between mb-2">
                                <span>Discount:</span>
                                <span class="text-danger">-TZS {{ number_format($proforma->discount_amount, 2) }}</span>
                            </div>
                        @endif
                        @if($proforma->vat_amount > 0)
                            <div class="d-flex justify-content-between mb-2">
                                <span>VAT ({{ $proforma->vat_rate }}%):</span>
                                <span>TZS {{ number_format($proforma->vat_amount, 2) }}</span>
                            </div>
                        @endif
                        <hr>
                        <div class="d-flex justify-content-between">
                            <strong>Total Amount:</strong>
                            <strong class="text-primary fs-5">TZS {{ number_format($proforma->total_amount, 2) }}</strong>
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
    if (!confirm('Are you sure you want to update the proforma status to ' + status.toUpperCase() + '?')) {
        return;
    }

    $.ajax({
        url: '{{ route("sales.proformas.update-status", $proforma->id) }}',
        type: 'PATCH',
        data: {
            status: status,
            _token: '{{ csrf_token() }}'
        },
        success: function(response) {
            if (response.success) {
                location.reload();
            } else {
                alert('Error: ' + response.message);
            }
        },
        error: function(xhr) {
            alert('Error updating status. Please try again.');
        }
    });
}

function deleteProforma() {
    if (!confirm('Are you sure you want to delete this proforma? This action cannot be undone.')) {
        return;
    }

    $.ajax({
        url: '{{ route("sales.proformas.destroy", $proforma->id) }}',
        type: 'DELETE',
        data: {
            _token: '{{ csrf_token() }}'
        },
        success: function(response) {
            if (response.success) {
                window.location.href = '{{ route("sales.proformas.index") }}';
            } else {
                alert('Error: ' + response.message);
            }
        },
        error: function(xhr) {
            alert('Error deleting proforma. Please try again.');
        }
    });
}
</script>
@endpush 