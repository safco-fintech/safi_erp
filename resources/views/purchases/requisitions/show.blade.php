@extends('layouts.main')

@section('title', 'Purchase Requisition Details')

@section('content')
<div class="page-wrapper">
    <div class="page-content">
        <!-- Breadcrumbs -->
        <x-breadcrumbs-with-icons :links="[
            ['label' => 'Dashboard', 'url' => route('dashboard'), 'icon' => 'bx bx-home'],
            ['label' => 'Purchases', 'url' => route('purchases.index'), 'icon' => 'bx bx-shopping-bag'],
            ['label' => 'Purchase Requisitions', 'url' => route('purchases.requisitions.index'), 'icon' => 'bx bx-list-ul'],
            ['label' => 'PR-' . $pr->pr_number, 'url' => '#', 'icon' => 'bx bx-show']
        ]" />

        <!-- Header Section -->
        <div class="row">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <div class="d-flex align-items-center mb-2">
                                    <div class="me-3">
                                        <div class="bg-primary bg-opacity-10 rounded-circle p-3">
                                            <i class="bx bx-file-doc text-primary fs-2"></i>
                                        </div>
                                    </div>
                                    <div>
                                        <h4 class="mb-1 fw-bold text-dark">Purchase Requisition #{{ $pr->pr_number }}</h4>
                                        <p class="text-muted mb-0">{{ $pr->title }}</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 text-md-end">
                                <div class="d-flex flex-column align-items-md-end">
                                    <span class="badge fs-6 px-3 py-2 {{ $pr->getStatusBadgeClass() }} mb-2">
                                        {{ $pr->getStatusLabel() }}
                                    </span>
                                    <span class="badge fs-6 px-3 py-2 {{ $pr->getPriorityBadgeClass() }}">
                                        {{ ucfirst($pr->priority) }} Priority
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="row mt-4">
            <!-- Left Column - Details -->
            <div class="col-lg-8">
                <!-- Requisition Information -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-light border-0 py-3">
                        <h6 class="mb-0 fw-bold text-dark">
                            <i class="bx bx-info-circle me-2 text-primary"></i>Requisition Information
                        </h6>
                    </div>
                    <div class="card-body p-4">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label text-muted small fw-semibold">Requisition Title</label>
                                <p class="mb-0 fw-semibold">{{ $pr->title }}</p>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label text-muted small fw-semibold">Department</label>
                                <p class="mb-0 fw-semibold">{{ $pr->department->name ?? 'N/A' }}</p>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label text-muted small fw-semibold">Budget Center</label>
                                <p class="mb-0 fw-semibold">{{ $pr->budget_center ?? 'N/A' }}</p>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label text-muted small fw-semibold">Expected Delivery</label>
                                <p class="mb-0 fw-semibold">
                                    {{ $pr->expected_delivery_date ? $pr->expected_delivery_date->format('M d, Y') : 'Not specified' }}
                                </p>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label text-muted small fw-semibold">Currency</label>
                                <p class="mb-0 fw-semibold">{{ $pr->currency }}</p>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label text-muted small fw-semibold">Total Amount</label>
                                <p class="mb-0 fw-bold text-primary fs-5">{{ number_format($pr->total_amount, 2) }} {{ $pr->currency }}</p>
                            </div>
                            @if($pr->description)
                            <div class="col-12 mb-3">
                                <label class="form-label text-muted small fw-semibold">Description</label>
                                <p class="mb-0">{{ $pr->description }}</p>
                            </div>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Requested Items -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-light border-0 py-3">
                        <h6 class="mb-0 fw-bold text-dark">
                            <i class="bx bx-package me-2 text-primary"></i>Requested Items
                        </h6>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="border-0 ps-4">Item</th>
                                        <th class="border-0 text-center">Quantity</th>
                                        <th class="border-0 text-center">Unit Price</th>
                                        <th class="border-0 text-center">Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($pr->items as $item)
                                    <tr>
                                        <td class="ps-4">
                                            <div class="d-flex align-items-center">
                                                <div class="bg-light rounded p-2 me-3">
                                                    <i class="bx bx-package text-muted"></i>
                                                </div>
                                                <div>
                                                    <div class="fw-semibold">{{ $item->item_name }}</div>
                                                    <small class="text-muted">{{ $item->item_code }}</small>
                                                    @if($item->specifications)
                                                    <div class="text-muted small mt-1">{{ $item->specifications }}</div>
                                                    @endif
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-light text-dark">{{ $item->quantity }} {{ $item->unit_of_measure }}</span>
                                        </td>
                                        <td class="text-center">{{ number_format($item->unit_price, 2) }}</td>
                                        <td class="text-center fw-semibold">{{ number_format($item->total_amount, 2) }}</td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="4" class="text-center py-4 text-muted">
                                            <i class="bx bx-package fs-2 mb-2"></i>
                                            <div>No items found</div>
                                        </td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Generated RFQs -->
                @if($pr->rfqs->count() > 0)
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-light border-0 py-3">
                        <h6 class="mb-0 fw-bold text-dark">
                            <i class="bx bx-envelope me-2 text-primary"></i>Generated RFQs
                        </h6>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="border-0 ps-4">RFQ Number</th>
                                        <th class="border-0">Supplier</th>
                                        <th class="border-0 text-center">Status</th>
                                        <th class="border-0 text-center">Created</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($pr->rfqs as $rfq)
                                    <tr>
                                        <td class="ps-4">
                                            <div class="fw-semibold">{{ $rfq->rfq_number }}</div>
                                        </td>
                                        <td>{{ $rfq->supplier->name ?? 'N/A' }}</td>
                                        <td class="text-center">
                                            <span class="badge bg-info">{{ ucfirst($rfq->status) }}</span>
                                        </td>
                                        <td class="text-center">{{ $rfq->created_at->format('M d, Y') }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                @endif
            </div>

            <!-- Right Column - Approval & Actions -->
            <div class="col-lg-4">
                <!-- Approval Status -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-light border-0 py-3">
                        <h6 class="mb-0 fw-bold text-dark">
                            <i class="bx bx-check-shield me-2 text-primary"></i>Approval Status
                        </h6>
                    </div>
                    <div class="card-body p-4">
                        @php
                            $approvalStatus = $pr->getApprovalStatus();
                        @endphp
                        
                        <div class="mb-4">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-muted small">Overall Progress</span>
                                <span class="fw-semibold">{{ $approvalStatus['completed_levels'] }}/{{ $approvalStatus['total_levels'] }}</span>
                            </div>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar bg-success" style="width: {{ $approvalStatus['percentage'] }}%"></div>
                            </div>
                        </div>

                        @if($approvalStatus['total_levels'] > 0)
                        <div class="approval-timeline">
                            @foreach($approvalStatus['levels'] as $index => $level)
                            <div class="timeline-item">
                                <div class="timeline-marker {{ $level['status'] === 'completed' ? 'bg-success' : ($level['status'] === 'current' ? 'bg-warning' : 'bg-light') }}">
                                    @if($level['status'] === 'completed')
                                        <i class="bx bx-check text-white"></i>
                                    @elseif($level['status'] === 'current')
                                        <i class="bx bx-time text-white"></i>
                                    @else
                                        <i class="bx bx-circle text-muted"></i>
                                    @endif
                                </div>
                                <div class="timeline-content">
                                    <div class="fw-semibold">{{ $level['name'] }}</div>
                                    <div class="text-muted small">{{ $level['approver'] }}</div>
                                    @if($level['status'] === 'completed')
                                        <div class="text-success small">
                                            <i class="bx bx-check me-1"></i>Approved
                                            @if($level['approved_at'])
                                                <span class="ms-1">{{ \Carbon\Carbon::parse($level['approved_at'])->format('M d, Y H:i') }}</span>
                                            @endif
                                        </div>
                                    @elseif($level['status'] === 'current')
                                        <div class="text-warning small">
                                            <i class="bx bx-time me-1"></i>Pending Approval
                                        </div>
                                    @else
                                        <div class="text-muted small">Waiting</div>
                                    @endif
                                </div>
                            </div>
                            @endforeach
                        </div>
                        @else
                        <div class="text-center py-3">
                            <i class="bx bx-info-circle fs-2 text-muted mb-2"></i>
                            <div class="text-muted">No approval levels configured</div>
                        </div>
                        @endif
                    </div>
                </div>

                <!-- Approval Actions -->
                @if($pr->canUserApprove(auth()->user()))
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-light border-0 py-3">
                        <h6 class="mb-0 fw-bold text-dark">
                            <i class="bx bx-edit me-2 text-primary"></i>Approval Actions
                        </h6>
                    </div>
                    <div class="card-body p-4">
                        <div class="d-grid gap-2">
                            <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#approveModal">
                                <i class="bx bx-check me-2"></i>Approve Requisition
                            </button>
                            <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#rejectModal">
                                <i class="bx bx-x me-2"></i>Reject Requisition
                            </button>
                        </div>
                    </div>
                </div>
                @endif

                <!-- Generate RFQ Action -->
                @if($pr->status === 'fully_approved')
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-light border-0 py-3">
                        <h6 class="mb-0 fw-bold text-dark">
                            <i class="bx bx-envelope me-2 text-primary"></i>Next Steps
                        </h6>
                    </div>
                    <div class="card-body p-4">
                        <div class="d-grid">
                            <a href="{{ route('purchases.requisitions.generate-rfq', $pr) }}" class="btn btn-primary">
                                <i class="bx bx-plus me-2"></i>Generate RFQ
                            </a>
                        </div>
                        <small class="text-muted mt-2 d-block">
                            Create Request for Quotation to send to suppliers
                        </small>
                    </div>
                </div>
                @endif

                <!-- Requester Information -->
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-light border-0 py-3">
                        <h6 class="mb-0 fw-bold text-dark">
                            <i class="bx bx-user me-2 text-primary"></i>Requester Information
                        </h6>
                    </div>
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center mb-3">
                            <div class="bg-primary bg-opacity-10 rounded-circle p-2 me-3">
                                <i class="bx bx-user text-primary"></i>
                            </div>
                            <div>
                                <div class="fw-semibold">{{ $pr->requester->name ?? 'N/A' }}</div>
                                <div class="text-muted small">{{ $pr->requester->email ?? 'N/A' }}</div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-6">
                                <label class="form-label text-muted small fw-semibold">Created</label>
                                <p class="mb-0 small">{{ $pr->created_at->format('M d, Y H:i') }}</p>
                            </div>
                            <div class="col-6">
                                <label class="form-label text-muted small fw-semibold">Updated</label>
                                <p class="mb-0 small">{{ $pr->updated_at->format('M d, Y H:i') }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <div class="d-flex gap-2 justify-content-between">
                            <div>
                                <a href="{{ route('purchases.requisitions.index') }}" class="btn btn-outline-secondary">
                                    <i class="bx bx-arrow-back me-2"></i>Back to List
                                </a>
                                @if($pr->status === 'draft' && $pr->requester_id === auth()->id())
                                <a href="{{ route('purchases.requisitions.edit', $pr) }}" class="btn btn-outline-primary">
                                    <i class="bx bx-edit me-2"></i>Edit Requisition
                                </a>
                                <form action="{{ route('purchases.requisitions.submit', $pr) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-success" id="submit-approval-btn">
                                        <i class="bx bx-send me-2"></i>Submit for Approval
                                    </button>
                                </form>
                                @endif
                            </div>
                            <div>
                                <a href="{{ route('purchases.requisitions.export-pdf', $pr) }}" class="btn btn-success" target="_blank" id="export-pdf-btn">
                                    <i class="bx bx-download me-2"></i>Export PDF
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Approve Modal -->
<div class="modal fade" id="approveModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bx bx-check-circle text-success me-2"></i>Approve Requisition
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('purchases.requisitions.approve', $pr) }}" method="POST">
                @csrf
                <div class="modal-body">
                    <p>Are you sure you want to approve this purchase requisition?</p>
                    <div class="mb-3">
                        <label for="approval_comments" class="form-label">Comments (Optional)</label>
                        <textarea class="form-control" id="approval_comments" name="comments" rows="3" placeholder="Add any comments..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">
                        <i class="bx bx-check me-2"></i>Approve
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Reject Modal -->
<div class="modal fade" id="rejectModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bx bx-x-circle text-danger me-2"></i>Reject Requisition
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('purchases.requisitions.reject', $pr) }}" method="POST">
                @csrf
                <div class="modal-body">
                    <p>Are you sure you want to reject this purchase requisition?</p>
                    <div class="mb-3">
                        <label for="rejection_reason" class="form-label">Reason for Rejection <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="rejection_reason" name="comments" rows="3" placeholder="Please provide a reason for rejection..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">
                        <i class="bx bx-x me-2"></i>Reject
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('styles')
<style>
.timeline-item {
    position: relative;
    margin-bottom: 25px;
    padding-left: 30px;
}

.timeline-item:last-child {
    margin-bottom: 0;
}

.timeline-marker {
    position: absolute;
    left: 0;
    top: 0;
    width: 24px;
    height: 24px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 2;
}

.timeline-item:not(:last-child)::after {
    content: '';
    position: absolute;
    left: 11px;
    top: 24px;
    width: 2px;
    height: calc(100% + 1px);
    background-color: #e9ecef;
    z-index: 1;
}

.timeline-content {
    padding-top: 2px;
}

.progress {
    border-radius: 10px;
    background-color: #f8f9fa;
}

.progress-bar {
    border-radius: 10px;
}

.table th {
    font-weight: 600;
    font-size: 0.875rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.card {
    border-radius: 12px;
    overflow: hidden;
}

.card-header {
    border-bottom: 1px solid #f1f3f4;
}

.btn {
    border-radius: 8px;
    font-weight: 500;
}

.badge {
    border-radius: 6px;
    font-weight: 500;
}


</style>
@endpush

@push('scripts')
<script>
$(document).ready(function() {
    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Handle submit for approval with SweetAlert
    $('#submit-approval-btn').on('click', function(e) {
        e.preventDefault();
        
        Swal.fire({
            title: 'Submit for Approval?',
            text: 'Are you sure you want to submit this requisition for approval? This action cannot be undone.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#28a745',
            cancelButtonColor: '#6c757d',
            confirmButtonText: '<i class="bx bx-send me-2"></i>Yes, Submit!',
            cancelButtonText: '<i class="bx bx-x me-2"></i>Cancel',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                // Show loading state
                const btn = $(this);
                const originalText = btn.html();
                btn.prop('disabled', true).html('<i class="spinner-border spinner-border-sm me-2"></i>Submitting...');
                
                // Submit the form
                btn.closest('form').submit();
            }
        });
    });

    // Handle approve button with SweetAlert
    $('[data-bs-target="#approveModal"]').on('click', function(e) {
        e.preventDefault();
        
        Swal.fire({
            title: 'Approve Requisition?',
            text: 'Are you sure you want to approve this purchase requisition?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#28a745',
            cancelButtonColor: '#6c757d',
            confirmButtonText: '<i class="bx bx-check me-2"></i>Yes, Approve!',
            cancelButtonText: '<i class="bx bx-x me-2"></i>Cancel',
            reverseButtons: true,
            input: 'textarea',
            inputLabel: 'Comments (Optional)',
            inputPlaceholder: 'Add any comments...',
            inputAttributes: {
                'aria-label': 'Comments'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                // Set the comments in the modal form
                $('#approval_comments').val(result.value);
                // Show the modal
                $('#approveModal').modal('show');
            }
        });
    });

    // Handle reject button with SweetAlert
    $('[data-bs-target="#rejectModal"]').on('click', function(e) {
        e.preventDefault();
        
        Swal.fire({
            title: 'Reject Requisition?',
            text: 'Are you sure you want to reject this purchase requisition?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: '<i class="bx bx-x me-2"></i>Yes, Reject!',
            cancelButtonText: '<i class="bx bx-arrow-back me-2"></i>Cancel',
            reverseButtons: true,
            input: 'textarea',
            inputLabel: 'Reason for Rejection',
            inputPlaceholder: 'Please provide a reason for rejection...',
            inputAttributes: {
                'aria-label': 'Rejection reason',
                'required': 'required'
            },
            inputValidator: (value) => {
                if (!value) {
                    return 'You need to provide a reason for rejection!';
                }
            }
        }).then((result) => {
            if (result.isConfirmed) {
                // Set the rejection reason in the modal form
                $('#rejection_reason').val(result.value);
                // Show the modal
                $('#rejectModal').modal('show');
            }
        });
    });

    // Handle form submissions
    $('form').on('submit', function() {
        const submitBtn = $(this).find('button[type="submit"]');
        const originalText = submitBtn.html();
        submitBtn.prop('disabled', true).html('<i class="spinner-border spinner-border-sm me-2"></i>Processing...');
        
        // Re-enable button after 5 seconds as fallback
        setTimeout(function() {
            submitBtn.prop('disabled', false).html(originalText);
        }, 5000);
    });

    // Handle PDF export button
    $('#export-pdf-btn').on('click', function() {
        const btn = $(this);
        const originalText = btn.html();
        btn.prop('disabled', true).html('<i class="spinner-border spinner-border-sm me-2"></i>Generating PDF...');
        
        // Re-enable button after 10 seconds as fallback
        setTimeout(function() {
            btn.prop('disabled', false).html(originalText);
        }, 10000);
    });
});
</script>
@endpush
@endsection