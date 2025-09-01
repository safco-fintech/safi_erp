@extends('layouts.main')

@section('title', 'RFQ Details - ' . $rfq->rfq_number)

@section('content')
<div class="page-wrapper">
    <div class="page-content">
        <x-breadcrumbs-with-icons :links="[
            ['label' => 'Dashboard', 'url' => route('dashboard'), 'icon' => 'bx bx-home'],
            ['label' => 'Purchases', 'url' => route('purchases.index'), 'icon' => 'bx bx-shopping-bag'],
            ['label' => 'Request for Quotations', 'url' => route('purchases.rfq.index'), 'icon' => 'bx bx-envelope'],
            ['label' => $rfq->rfq_number, 'url' => '#', 'icon' => 'bx bx-show']
        ]" />
        
        <div class="row">
            <div class="col-12">
                <!-- Header -->
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <h4 class="mb-1 fw-bold text-dark">
                                    <i class="bx bx-envelope text-primary me-2"></i>Request for Quotation
                                </h4>
                                <p class="text-muted mb-0">{{ $rfq->rfq_number }} - {{ $rfq->title }}</p>
                            </div>
                            <div class="col-md-4 text-md-end">
                                <span class="badge fs-6 px-3 py-2 {{ $rfq->getStatusBadgeClass() }}">
                                    {{ ucfirst($rfq->status) }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- RFQ Details -->
                <div class="row mt-4">
                    <div class="col-md-8">
                        <!-- RFQ Information -->
                        <div class="card border-0 shadow-sm mb-4">
                            <div class="card-header bg-light border-0 py-3">
                                <h6 class="mb-0 fw-bold text-dark">
                                    <i class="bx bx-info-circle me-2 text-primary"></i>RFQ Information
                                </h6>
                            </div>
                            <div class="card-body p-4">
                                <div class="row">
                                    <div class="col-md-6">
                                        <p><strong>RFQ Number:</strong> {{ $rfq->rfq_number }}</p>
                                        <p><strong>Title:</strong> {{ $rfq->title }}</p>
                                        <p><strong>PR Number:</strong> {{ $rfq->purchaseRequisition->pr_number ?? 'N/A' }}</p>
                                        <p><strong>Total Estimated Value:</strong> {{ number_format($rfq->total_estimated_value, 2) }} {{ $rfq->currency }}</p>
                                    </div>
                                    <div class="col-md-6">
                                        <p><strong>Sent Date:</strong> {{ $rfq->sent_at ? $rfq->sent_at->format('M d, Y H:i') : 'N/A' }}</p>
                                        <p><strong>Sent By:</strong> {{ $rfq->sentBy->name ?? 'N/A' }}</p>
                                        <p><strong>Submission Deadline:</strong> {{ $rfq->submission_deadline ? $rfq->submission_deadline->format('M d, Y') : 'N/A' }}</p>
                                        <p><strong>Valid Until:</strong> {{ $rfq->valid_until ? $rfq->valid_until->format('M d, Y') : 'N/A' }}</p>
                                    </div>
                                </div>
                                
                                @if($rfq->description)
                                <div class="mt-3">
                                    <strong>Description:</strong>
                                    <p class="text-muted">{{ $rfq->description }}</p>
                                </div>
                                @endif
                            </div>
                        </div>

                        <!-- Supplier Information -->
                        <div class="card border-0 shadow-sm mb-4">
                            <div class="card-header bg-light border-0 py-3">
                                <h6 class="mb-0 fw-bold text-dark">
                                    <i class="bx bx-user me-2 text-primary"></i>Supplier Information
                                </h6>
                            </div>
                            <div class="card-body p-4">
                                <div class="row">
                                    <div class="col-md-6">
                                        <p><strong>Supplier Name:</strong> {{ $rfq->supplier->name }}</p>
                                        <p><strong>Email:</strong> {{ $rfq->supplier->email }}</p>
                                    </div>
                                    <div class="col-md-6">
                                        <p><strong>Phone:</strong> {{ $rfq->supplier->phone }}</p>
                                        <p><strong>Address:</strong> {{ $rfq->supplier->address }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- RFQ Items -->
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-light border-0 py-3">
                                <h6 class="mb-0 fw-bold text-dark">
                                    <i class="bx bx-list-ul me-2 text-primary"></i>Requested Items
                                </h6>
                            </div>
                            <div class="card-body p-4">
                                <div class="table-responsive">
                                    <table class="table table-bordered">
                                        <thead>
                                            <tr>
                                                <th>Item</th>
                                                <th>Code</th>
                                                <th>Quantity</th>
                                                <th>Unit</th>
                                                <th>Estimated Unit Price</th>
                                                <th>Total</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($rfq->items as $item)
                                            <tr>
                                                <td>{{ $item->item_name }}</td>
                                                <td>{{ $item->item_code }}</td>
                                                <td>{{ number_format($item->quantity, 2) }}</td>
                                                <td>{{ $item->unit_of_measure }}</td>
                                                <td>{{ number_format($item->estimated_unit_price, 2) }} {{ $rfq->currency }}</td>
                                                <td>{{ number_format($item->quantity * $item->estimated_unit_price, 2) }} {{ $rfq->currency }}</td>
                                            </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <!-- Actions -->
                        <div class="card border-0 shadow-sm mb-4">
                            <div class="card-header bg-light border-0 py-3">
                                <h6 class="mb-0 fw-bold text-dark">
                                    <i class="bx bx-cog me-2 text-primary"></i>Actions
                                </h6>
                            </div>
                            <div class="card-body p-4">
                                <div class="d-grid gap-2">
                                    @if($rfq->status === 'sent')
                                        <a href="{{ route('purchases.rfq.responses', $rfq) }}" class="btn btn-info">
                                            <i class="bx bx-message-square-detail me-2"></i>View Responses
                                        </a>
                                    @endif
                                    
                                    @if($rfq->status === 'responded')
                                        <a href="{{ route('purchases.rfq.evaluate', $rfq) }}" class="btn btn-success">
                                            <i class="bx bx-check-circle me-2"></i>Evaluate Responses
                                        </a>
                                    @endif
                                    
                                    @if(in_array($rfq->status, ['sent', 'responded']))
                                        <form action="{{ route('purchases.rfq.close', $rfq) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-warning" onclick="return confirm('Are you sure you want to close this RFQ?')">
                                                <i class="bx bx-x-circle me-2"></i>Close RFQ
                                            </button>
                                        </form>
                                        
                                        <form action="{{ route('purchases.rfq.cancel', $rfq) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-danger" onclick="return confirm('Are you sure you want to cancel this RFQ?')">
                                                <i class="bx bx-trash me-2"></i>Cancel RFQ
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <!-- Responses Summary -->
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-light border-0 py-3">
                                <h6 class="mb-0 fw-bold text-dark">
                                    <i class="bx bx-message-square-detail me-2 text-primary"></i>Responses Summary
                                </h6>
                            </div>
                            <div class="card-body p-4">
                                <div class="text-center">
                                    <h3 class="text-primary mb-2">{{ $rfq->responses->count() }}</h3>
                                    <p class="text-muted mb-0">Total Responses</p>
                                </div>
                                
                                @if($rfq->responses->count() > 0)
                                <div class="mt-3">
                                    <h6>Recent Responses:</h6>
                                    @foreach($rfq->responses->take(3) as $response)
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span>{{ $response->supplier->name }}</span>
                                        <span class="badge bg-success">{{ number_format($response->total_amount, 2) }}</span>
                                    </div>
                                    @endforeach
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
@endsection 