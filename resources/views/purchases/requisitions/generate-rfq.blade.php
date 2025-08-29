@extends('layouts.main')

@section('title', 'Generate RFQ')

@section('content')
<div class="page-wrapper">
    <div class="page-content">
        <!-- Breadcrumbs -->
        <x-breadcrumbs-with-icons :links="[
            ['label' => 'Dashboard', 'url' => route('dashboard'), 'icon' => 'bx bx-home'],
            ['label' => 'Purchases', 'url' => route('purchases.index'), 'icon' => 'bx bx-shopping-bag'],
            ['label' => 'Purchase Requisitions', 'url' => route('purchases.requisitions.index'), 'icon' => 'bx bx-list-ul'],
            ['label' => 'PR-' . $pr->pr_number, 'url' => route('purchases.requisitions.show', $pr), 'icon' => 'bx bx-show'],
            ['label' => 'Generate RFQ', 'url' => '#', 'icon' => 'bx bx-envelope']
        ]" />

        <!-- Header -->
        <div class="row">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <h4 class="mb-1 fw-bold text-dark">
                                    <i class="bx bx-envelope text-primary me-2"></i>Generate Request for Quotation
                                </h4>
                                <p class="text-muted mb-0">Create RFQs for PR #{{ $pr->pr_number }} - {{ $pr->title }}</p>
                            </div>
                            <div class="col-md-4 text-md-end">
                                <span class="badge fs-6 px-3 py-2 {{ $pr->getStatusBadgeClass() }}">
                                    {{ $pr->getStatusLabel() }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- PR Summary -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-light border-0 py-3">
                        <h6 class="mb-0 fw-bold text-dark">
                            <i class="bx bx-info-circle me-2 text-primary"></i>Purchase Requisition Summary
                        </h6>
                    </div>
                    <div class="card-body p-4">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label text-muted small fw-semibold">Title</label>
                                <p class="mb-0 fw-semibold">{{ $pr->title }}</p>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label text-muted small fw-semibold">Total Amount</label>
                                <p class="mb-0 fw-bold text-primary fs-5">{{ number_format($pr->total_amount, 2) }} {{ $pr->currency }}</p>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label text-muted small fw-semibold">Department</label>
                                <p class="mb-0">{{ $pr->department->name ?? 'N/A' }}</p>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label text-muted small fw-semibold">Expected Delivery</label>
                                <p class="mb-0">{{ $pr->expected_delivery_date ? $pr->expected_delivery_date->format('M d, Y') : 'Not specified' }}</p>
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
            </div>
        </div>

        <!-- RFQ Generation Form -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-light border-0 py-3">
                        <h6 class="mb-0 fw-bold text-dark">
                            <i class="bx bx-send me-2 text-primary"></i>Select Suppliers & Generate RFQs
                        </h6>
                    </div>
                    <div class="card-body p-4">
                        <form id="rfq-form" method="POST" action="{{ route('purchases.requisitions.generate-rfq.submit', $pr) }}">
                            @csrf
                            
                            <!-- Supplier Selection -->
                            <div class="mb-4">
                                <label class="form-label fw-semibold">Select Suppliers <span class="text-danger">*</span></label>
                                <div class="alert alert-info">
                                    <i class="bx bx-info-circle me-2"></i>
                                    <strong>Note:</strong> Select suppliers to send RFQs to. Emails will be automatically sent to selected suppliers with RFQ details. You can select multiple suppliers for competitive pricing.
                                </div>
                                
                                <div class="row">
                                    @foreach($suppliers as $supplier)
                                    <div class="col-md-6 mb-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" 
                                                   name="supplier_ids[]" 
                                                   value="{{ $supplier->id }}" 
                                                   id="supplier_{{ $supplier->id }}"
                                                   {{ in_array($supplier->id, old('supplier_ids', [])) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="supplier_{{ $supplier->id }}">
                                                <div class="d-flex align-items-center">
                                                    <div class="me-3">
                                                        <div class="bg-primary bg-opacity-10 rounded-circle p-2">
                                                            <i class="bx bx-building text-primary"></i>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <div class="fw-semibold">{{ $supplier->name }}</div>
                                                        <div class="text-muted small">
                                                            {{ $supplier->email }} | {{ $supplier->phone }}
                                                        </div>
                                                        @if($supplier->is_preferred)
                                                        <span class="badge bg-success">Preferred</span>
                                                        @endif
                                                    </div>
                                                </div>
                                            </label>
                                        </div>
                                    </div>
                                    @endforeach
                                </div>
                                
                                @if($suppliers->isEmpty())
                                <div class="alert alert-warning">
                                    <i class="bx bx-exclamation-triangle me-2"></i>
                                    <strong>No suppliers available!</strong> Please add suppliers first before generating RFQs.
                                </div>
                                @endif
                            </div>

                            <!-- RFQ Settings -->
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="submission_deadline" class="form-label">Submission Deadline <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" id="submission_deadline" name="submission_deadline" 
                                           value="{{ old('submission_deadline', date('Y-m-d', strtotime('+7 days'))) }}" 
                                           min="{{ date('Y-m-d', strtotime('+1 day')) }}" required>
                                    <small class="text-muted">Suppliers must submit quotations by this date</small>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="valid_until" class="form-label">Valid Until <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" id="valid_until" name="valid_until" 
                                           value="{{ old('valid_until', date('Y-m-d', strtotime('+30 days'))) }}" 
                                           min="{{ date('Y-m-d', strtotime('+1 day')) }}" required>
                                    <small class="text-muted">RFQ validity period</small>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="special_instructions" class="form-label">Special Instructions</label>
                                <textarea class="form-control" id="special_instructions" name="special_instructions" rows="3" 
                                          placeholder="Any special instructions for suppliers...">{{ old('special_instructions') }}</textarea>
                            </div>

                            <div class="mb-3">
                                <label for="terms_conditions" class="form-label">Terms & Conditions</label>
                                <textarea class="form-control" id="terms_conditions" name="terms_conditions" rows="4" 
                                          placeholder="Standard terms and conditions...">{{ old('terms_conditions', '1. All prices must be quoted in ' . $pr->currency . '
2. Delivery must be completed by ' . ($pr->expected_delivery_date ? $pr->expected_delivery_date->format('M d, Y') : 'as specified') . '
3. Payment terms: Net 30 days
4. Warranty: Minimum 12 months
5. All quotations must be valid for 30 days') }}</textarea>
                            </div>

                            <!-- Action Buttons -->
                            <div class="d-flex gap-2 justify-content-end">
                                <a href="{{ route('purchases.requisitions.show', $pr) }}" class="btn btn-outline-secondary">
                                    <i class="bx bx-arrow-back me-2"></i>Back to PR
                                </a>
                                <button type="submit" class="btn btn-primary" id="generate-rfq-btn" {{ $suppliers->isEmpty() ? 'disabled' : '' }}>
                                    <i class="bx bx-send me-2"></i>Generate & Send RFQs
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
$(document).ready(function() {
    // Handle form submission
    $('#rfq-form').on('submit', function(e) {
        e.preventDefault();
        
        // Check if at least one supplier is selected
        const selectedSuppliers = $('input[name="supplier_ids[]"]:checked').length;
        if (selectedSuppliers === 0) {
            Swal.fire('Error', 'Please select at least one supplier', 'error');
            return;
        }
        
        // Show confirmation dialog
        Swal.fire({
            title: 'Generate RFQs?',
            text: `Are you sure you want to generate and send RFQs to ${selectedSuppliers} supplier(s)?`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#007bff',
            cancelButtonColor: '#6c757d',
            confirmButtonText: '<i class="bx bx-send me-2"></i>Yes, Generate RFQs!',
            cancelButtonText: '<i class="bx bx-x me-2"></i>Cancel',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                // Show loading state
                const btn = $('#generate-rfq-btn');
                const originalText = btn.html();
                btn.prop('disabled', true).html('<i class="spinner-border spinner-border-sm me-2"></i>Generating RFQs...');
                
                // Submit the form
                this.submit();
            }
        });
    });

    // Handle supplier selection
    $('input[name="supplier_ids[]"]').on('change', function() {
        const selectedCount = $('input[name="supplier_ids[]"]:checked').length;
        const btn = $('#generate-rfq-btn');
        
        if (selectedCount > 0) {
            btn.prop('disabled', false);
            btn.html(`<i class="bx bx-send me-2"></i>Generate & Send RFQs (${selectedCount} supplier${selectedCount > 1 ? 's' : ''})`);
        } else {
            btn.prop('disabled', true);
            btn.html('<i class="bx bx-send me-2"></i>Generate & Send RFQs');
        }
    });

    // Initialize with current selection
    $('input[name="supplier_ids[]"]').trigger('change');
});
</script>
@endpush
@endsection 