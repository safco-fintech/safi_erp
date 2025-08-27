@extends('layouts.main')

@section('title', 'Edit Credit Note')

@section('content')
<div class="page-wrapper">
    <div class="page-content">
        <x-breadcrumbs-with-icons :links="[
            ['label' => 'Dashboard', 'url' => route('dashboard'), 'icon' => 'bx bx-home'],
            ['label' => 'Sales', 'url' => route('sales.index'), 'icon' => 'bx bx-shopping-bag'],
            ['label' => 'Credit Notes', 'url' => route('sales.credit-notes.index'), 'icon' => 'bx bx-undo'],
            ['label' => 'Edit', 'url' => '#', 'icon' => 'bx bx-edit']
        ]" />
        
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">
                                <i class="bx bx-edit me-2"></i>Edit Credit Note #{{ $creditNote->credit_note_number }}
                            </h5>
                            <div class="d-flex gap-2">
                                <span class="badge bg-light text-dark">{{ ucfirst($creditNote->status) }}</span>
                                <span class="badge bg-info">{{ $creditNote->type }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('sales.credit-notes.update', $creditNote->encoded_id) }}" id="edit-credit-note-form">
                            @csrf
                            @method('PUT')
                            
                            <!-- Header Information -->
                            <div class="row mb-4">
                                <div class="col-md-8">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="customer_id" class="form-label fw-bold">Customer <span class="text-danger">*</span></label>
                                                <select class="form-select select2-single @error('customer_id') is-invalid @enderror" id="customer_id" name="customer_id" required>
                                                    <option value="">Select Customer</option>
                                                    @foreach($customers as $customer)
                                                        <option value="{{ $customer->id }}" {{ $creditNote->customer_id == $customer->id ? 'selected' : '' }}>
                                                            {{ $customer->name }} - {{ $customer->phone ?? 'No Phone' }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                @error('customer_id')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="credit_note_date" class="form-label fw-bold">Credit Note Date <span class="text-danger">*</span></label>
                                                <input type="date" class="form-control @error('credit_note_date') is-invalid @enderror" 
                                                       id="credit_note_date" name="credit_note_date" 
                                                       value="{{ $creditNote->credit_note_date->format('Y-m-d') }}" required>
                                                @error('credit_note_date')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="card bg-light">
                                        <div class="card-body text-center">
                                            <h6 class="mb-2">Current Total</h6>
                                            <h4 class="text-primary mb-0">TZS {{ number_format($creditNote->total_amount, 2) }}</h4>
                                            <small class="text-muted">Original amount</small>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Credit Note Details -->
                            <div class="row mb-4">
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="type" class="form-label fw-bold">Credit Note Type <span class="text-danger">*</span></label>
                                        <select class="form-select select2-single @error('type') is-invalid @enderror" id="type" name="type" required>
                                            <option value="">Select Type</option>
                                            <option value="return" {{ $creditNote->type == 'return' ? 'selected' : '' }}>Return</option>
                                            <option value="discount" {{ $creditNote->type == 'discount' ? 'selected' : '' }}>Discount</option>
                                            <option value="correction" {{ $creditNote->type == 'correction' ? 'selected' : '' }}>Correction</option>
                                            <option value="other" {{ $creditNote->type == 'other' ? 'selected' : '' }}>Other</option>
                                        </select>
                                        @error('type')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>

                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label class="form-label fw-bold">Status</label>
                                        <div class="input-group">
                                            <input type="text" class="form-control" value="{{ ucfirst($creditNote->status) }}" readonly>
                                            <span class="input-group-text">
                                                @if($creditNote->status == 'draft')
                                                    <i class="bx bx-edit text-warning"></i>
                                                @elseif($creditNote->status == 'approved')
                                                    <i class="bx bx-check text-success"></i>
                                                @elseif($creditNote->status == 'cancelled')
                                                    <i class="bx bx-x text-danger"></i>
                                                @endif
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Reason and Notes -->
                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="reason" class="form-label fw-bold">Reason for Credit Note <span class="text-danger">*</span></label>
                                        <textarea class="form-control @error('reason') is-invalid @enderror" 
                                                  id="reason" name="reason" rows="4" 
                                                  placeholder="Explain the reason for this credit note..." required>{{ old('reason', $creditNote->reason) }}</textarea>
                                        @error('reason')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="notes" class="form-label fw-bold">Additional Notes</label>
                                        <textarea class="form-control @error('notes') is-invalid @enderror" 
                                                  id="notes" name="notes" rows="4" 
                                                  placeholder="Any additional notes or comments...">{{ old('notes', $creditNote->notes) }}</textarea>
                                        @error('notes')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                            </div>

                            <!-- Existing Items Summary -->
                            @if($creditNote->items && $creditNote->items->count() > 0)
                            <div class="card mb-4">
                                <div class="card-header bg-info text-white">
                                    <h6 class="mb-0">
                                        <i class="bx bx-package me-2"></i>Credit Note Items ({{ $creditNote->items->count() }} items)
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-sm table-bordered">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Item Name</th>
                                                    <th class="text-center">Quantity</th>
                                                    <th class="text-end">Unit Price</th>
                                                    <th class="text-end">VAT Amount</th>
                                                    <th class="text-end">Line Total</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($creditNote->items as $item)
                                                <tr>
                                                    <td>{{ $item->item_name }}</td>
                                                    <td class="text-center">{{ $item->quantity }}</td>
                                                    <td class="text-end">TZS {{ number_format($item->unit_price, 2) }}</td>
                                                    <td class="text-end">TZS {{ number_format($item->vat_amount ?? 0, 2) }}</td>
                                                    <td class="text-end fw-bold">TZS {{ number_format($item->line_total, 2) }}</td>
                                                </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                    
                                    <div class="row mt-3">
                                        <div class="col-md-6">
                                                                                <div class="alert alert-info">
                                        <strong>Note:</strong> Only basic information can be edited. Individual item details cannot be modified after creation. 
                                        If you need to change items, please create a new credit note.
                                    </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="text-end">
                                                <h6>Summary:</h6>
                                                <p class="mb-1">Subtotal: TZS {{ number_format($creditNote->subtotal, 2) }}</p>
                                                <p class="mb-1">VAT Amount: TZS {{ number_format($creditNote->vat_amount, 2) }}</p>
                                                <p class="mb-1">Discount: TZS {{ number_format($creditNote->discount_amount ?? 0, 2) }}</p>
                                                <hr class="my-2">
                                                <h5 class="text-primary">Total: TZS {{ number_format($creditNote->total_amount, 2) }}</h5>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            @endif

                            <!-- Related Documents -->
                            @if($creditNote->sales_invoice)
                            <div class="card mb-4">
                                <div class="card-header bg-secondary text-white">
                                    <h6 class="mb-0">
                                        <i class="bx bx-link me-2"></i>Related Documents
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="d-flex align-items-center p-3 border rounded">
                                                <i class="bx bx-receipt fs-2 text-primary me-3"></i>
                                                <div>
                                                    <h6 class="mb-1">Original Invoice</h6>
                                                    <p class="mb-1 text-muted">{{ $creditNote->sales_invoice->invoice_number }}</p>
                                                    <small class="text-muted">Date: {{ $creditNote->sales_invoice->invoice_date->format('M d, Y') }}</small>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="d-flex align-items-center p-3 border rounded">
                                                <i class="bx bx-user fs-2 text-success me-3"></i>
                                                <div>
                                                    <h6 class="mb-1">Customer</h6>
                                                    <p class="mb-1 text-muted">{{ $creditNote->customer->name }}</p>
                                                    <small class="text-muted">Phone: {{ $creditNote->customer->phone ?? 'N/A' }}</small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            @endif

                            <!-- Form Actions -->
                            <div class="card">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <a href="{{ route('sales.credit-notes.show', $creditNote->encoded_id) }}" class="btn btn-outline-secondary">
                                                <i class="bx bx-arrow-back"></i> Back to Details
                                            </a>
                                            <a href="{{ route('sales.credit-notes.index') }}" class="btn btn-outline-info ms-2">
                                                <i class="bx bx-list-ul"></i> All Credit Notes
                                            </a>
                                        </div>
                                        <div class="d-flex gap-2">
                                            @if($creditNote->status == 'draft')
                                            <button type="submit" class="btn btn-primary">
                                                <i class="bx bx-save"></i> Update Credit Note
                                            </button>
                                            @else
                                            <button type="button" class="btn btn-secondary" disabled>
                                                <i class="bx bx-lock"></i> Cannot Edit ({{ ucfirst($creditNote->status) }})
                                            </button>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // Initialize Select2
    $('.select2-single').select2({
        theme: 'bootstrap-5',
        width: '100%',
        placeholder: 'Select an option'
    });

    // Form validation
    $('#edit-credit-note-form').submit(function(e) {
        const requiredFields = ['customer_id', 'credit_note_date', 'type', 'reason'];
        let isValid = true;
        
        requiredFields.forEach(function(field) {
            const value = $(`#${field}`).val().trim();
            if (!value) {
                $(`#${field}`).addClass('is-invalid');
                isValid = false;
            } else {
                $(`#${field}`).removeClass('is-invalid');
            }
        });
        
        if (!isValid) {
            e.preventDefault();
            Swal.fire('Error', 'Please fill in all required fields', 'error');
            return false;
        }
        
        // Submit form normally
        return true;
    });



    // Character counter for textareas
    $('#reason, #notes').on('input', function() {
        const maxLength = 1000;
        const currentLength = $(this).val().length;
        const remaining = maxLength - currentLength;
        
        if (!$(this).next('.char-counter').length) {
            $(this).after(`<small class="char-counter text-muted"></small>`);
        }
        
        $(this).next('.char-counter').text(`${currentLength}/${maxLength} characters`);
        
        if (remaining < 0) {
            $(this).next('.char-counter').addClass('text-danger');
        } else {
            $(this).next('.char-counter').removeClass('text-danger');
        }
    });
});
</script>
@endpush 