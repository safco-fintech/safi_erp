@extends('layouts.main')

@section('title', 'Edit Purchase Requisition')

@section('content')
<div class="page-wrapper">
    <div class="page-content">
        <x-breadcrumbs-with-icons :links="[
            ['label' => 'Dashboard', 'url' => route('dashboard'), 'icon' => 'bx bx-home'],
            ['label' => 'Purchases', 'url' => route('purchases.index'), 'icon' => 'bx bx-purchase-tag'],
            ['label' => 'Purchase Requisitions', 'url' => route('purchases.requisitions.index'), 'icon' => 'bx bx-file'],
            ['label' => $pr->pr_number, 'url' => route('purchases.requisitions.show', $pr), 'icon' => 'bx bx-show'],
            ['label' => 'Edit', 'url' => '#', 'icon' => 'bx bx-edit']
        ]" />
        <h6 class="mb-0 text-uppercase">EDIT PURCHASE REQUISITION</h6>
        <hr />

        <div class="card">
            <div class="card-header bg-warning text-dark">
                <h5 class="mb-0"><i class="bx bx-edit me-2"></i>Edit Purchase Requisition: {{ $pr->pr_number }}</h5>
            </div>
            <div class="card-body">
                <form id="requisition-form" method="POST" action="{{ route('purchases.requisitions.update', $pr) }}">
                    @csrf
                    @method('PUT')
                    <div class="row">
                        <!-- Basic Information -->
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="title" class="form-label">Requisition Title <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="title" name="title" required 
                                       value="{{ old('title', $pr->title) }}"
                                       placeholder="Enter requisition title">
                                <div class="invalid-feedback"></div>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="department_id" class="form-label">Department 
                                    @if(\App\Models\SystemSetting::getValue('purchases_require_department', true))
                                        <span class="text-danger">*</span>
                                    @endif
                                </label>
                                <select class="form-select select2-single" id="department_id" name="department_id" 
                                        @if(\App\Models\SystemSetting::getValue('purchases_require_department', true)) required @endif>
                                    <option value="">Select Department</option>
                                    @foreach($departments ?? [] as $department)
                                        <option value="{{ $department->id }}" {{ old('department_id', $pr->department_id) == $department->id ? 'selected' : '' }}>
                                            {{ $department->name }}
                                        </option>
                                    @endforeach
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="priority" class="form-label">Priority <span class="text-danger">*</span></label>
                                <select class="form-select" id="priority" name="priority" required>
                                    <option value="low" {{ old('priority', $pr->priority) == 'low' ? 'selected' : '' }}>Low</option>
                                    <option value="medium" {{ old('priority', $pr->priority) == 'medium' ? 'selected' : '' }}>Medium</option>
                                    <option value="high" {{ old('priority', $pr->priority) == 'high' ? 'selected' : '' }}>High</option>
                                    <option value="urgent" {{ old('priority', $pr->priority) == 'urgent' ? 'selected' : '' }}>Urgent</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="description" class="form-label">Description</label>
                                <textarea class="form-control" id="description" name="description" rows="3" 
                                          placeholder="Describe the purpose and requirements of this requisition">{{ old('description', $pr->description) }}</textarea>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="cost_center" class="form-label">Cost Center
                                    @if(\App\Models\SystemSetting::getValue('purchases_require_cost_center', true))
                                        <span class="text-danger">*</span>
                                    @endif
                                </label>
                                <input type="text" class="form-control" id="cost_center" name="cost_center" 
                                       placeholder="e.g., IT-2024, HR-2024" value="{{ old('cost_center', $pr->cost_center) }}"
                                       @if(\App\Models\SystemSetting::getValue('purchases_require_cost_center', true)) required @endif>
                                <div class="invalid-feedback"></div>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="expected_delivery_date" class="form-label">Expected Delivery Date</label>
                                <input type="date" class="form-control" id="expected_delivery_date" name="expected_delivery_date" 
                                       value="{{ old('expected_delivery_date', $pr->expected_delivery_date ? $pr->expected_delivery_date->format('Y-m-d') : date('Y-m-d', strtotime('+30 days'))) }}" min="{{ date('Y-m-d') }}">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="currency" class="form-label">Currency</label>
                                <select class="form-select" id="currency" name="currency">
                                    <option value="TZS" {{ old('currency', $pr->currency) == 'TZS' ? 'selected' : '' }}>TZS</option>
                                    <option value="USD" {{ old('currency', $pr->currency) == 'USD' ? 'selected' : '' }}>USD</option>
                                    <option value="EUR" {{ old('currency', $pr->currency) == 'EUR' ? 'selected' : '' }}>EUR</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="col-md-9">
                            <div class="mb-3">
                                <div class="alert alert-info">
                                    <i class="bx bx-info-circle me-2"></i>
                                    <strong>Purchase Type:</strong> 
                                    <span id="purchase-type-indicator">Will be determined based on amount and settings</span>
                                    <br>
                                    <small>
                                        • Direct Purchase: < {{ number_format(\App\Models\SystemSetting::getValue('purchases_direct_purchase_threshold', 100000)) }} {{ \App\Models\SystemSetting::getValue('currency', 'TZS') }}<br>
                                        • RFQ Required: {{ number_format(\App\Models\SystemSetting::getValue('purchases_direct_purchase_threshold', 100000)) }} - {{ number_format(\App\Models\SystemSetting::getValue('purchases_tender_threshold', 5000000)) }} {{ \App\Models\SystemSetting::getValue('currency', 'TZS') }}<br>
                                        • Tender Required: > {{ number_format(\App\Models\SystemSetting::getValue('purchases_tender_threshold', 5000000)) }} {{ \App\Models\SystemSetting::getValue('currency', 'TZS') }}
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Items Section -->
                    <div class="card mt-4">
                        <div class="card-header">
                            <div class="d-flex justify-content-between align-items-center">
                                <h6 class="mb-0">Requested Items</h6>
                                <button type="button" class="btn btn-primary btn-sm" id="add-item">
                                    <i class="bx bx-plus me-1"></i>Add Item
                                </button>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table" id="items-table">
                                    <thead>
                                        <tr>
                                            <th width="25%">Item Description</th>
                                            <th width="12%">Quantity</th>
                                            <th width="12%">Unit Price</th>
                                            <th width="12%">Total</th>
                                            <th width="15%">Specifications</th>
                                            <th width="10%">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody id="items-tbody">
                                        @foreach($pr->items as $item)
                                            <tr data-row="{{ $loop->iteration }}">
                                                <td>
                                                    <strong>{{ $item->item_name }}</strong><br>
                                                    <small class="text-muted">{{ $item->item_code || '' }}</small>
                                                    <input type="hidden" name="items[{{ $loop->iteration }}][inventory_item_id]" value="{{ $item->inventory_item_id }}">
                                                    <input type="hidden" name="items[{{ $loop->iteration }}][item_name]" value="{{ $item->item_name }}">
                                                    <input type="hidden" name="items[{{ $loop->iteration }}][item_code]" value="{{ $item->item_code }}">
                                                    <input type="hidden" name="items[{{ $loop->iteration }}][unit_of_measure]" value="{{ $item->unit_of_measure }}">
                                                    <input type="hidden" name="items[{{ $loop->iteration }}][specifications]" value="{{ $item->specifications }}">
                                                    <input type="hidden" name="items[{{ $loop->iteration }}][notes]" value="{{ $item->notes }}">
                                                </td>
                                                <td>
                                                    <input type="number" class="form-control item-quantity" 
                                                           name="items[{{ $loop->iteration }}][quantity]" value="{{ $item->quantity }}" 
                                                           step="0.01" min="0.01" data-row="{{ $loop->iteration }}">
                                                </td>
                                                <td>
                                                    <input type="number" class="form-control item-price" 
                                                           name="items[{{ $loop->iteration }}][unit_price]" value="{{ $item->unit_price }}" 
                                                           step="0.01" min="0" data-row="{{ $loop->iteration }}">
                                                </td>
                                                <td>
                                                    <span class="item-total">{{ number_format($item->total_price, 2) }}</span>
                                                </td>
                                                <td>
                                                    <small class="text-muted">{{ $item->specifications || 'N/A' }}</small>
                                                </td>
                                                <td>
                                                    <button type="button" class="btn btn-outline-danger btn-sm remove-item">
                                                        <i class="bx bx-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                    <tfoot>
                                        <tr class="table-info">
                                            <td colspan="3" class="text-end"><strong>Total Amount:</strong></td>
                                            <td><strong id="total-amount">{{ number_format($pr->total_amount, 2) }}</strong></td>
                                            <td></td>
                                            <td></td>
                                        </tr>
                                        <input type="hidden" name="total_amount" id="total-amount-input" value="{{ $pr->total_amount }}">
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Notes and Terms -->
                    <div class="row mt-4">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="notes" class="form-label">Notes</label>
                                <textarea class="form-control" id="notes" name="notes" rows="4" 
                                          placeholder="Additional notes for this requisition...">{{ $pr->notes }}</textarea>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="terms_conditions" class="form-label">Special Requirements</label>
                                <textarea class="form-control" id="terms_conditions" name="terms_conditions" rows="4" 
                                          placeholder="Special terms, conditions, or requirements...">{{ $pr->terms_conditions }}</textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="d-flex gap-2 justify-content-end">
                        <a href="{{ route('purchases.requisitions.index') }}" class="btn btn-outline-secondary">
                            <i class="bx bx-x me-1"></i>Cancel
                        </a>
                        <button type="submit" class="btn btn-primary" id="submit-btn">
                            <i class="bx bx-check me-1"></i>Update Requisition
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Item Selection Modal -->
<div class="modal fade" id="itemModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Item</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="modal_item_id" class="form-label">Select Item (Optional)</label>
                    <select class="form-select select2-modal" id="modal_item_id">
                        <option value="">Choose an item or enter custom description...</option>
                        @foreach($items ?? [] as $item)
                            <option value="{{ $item->id }}" 
                                    data-name="{{ $item->name }}" 
                                    data-code="{{ $item->code }}"
                                    data-price="{{ $item->unit_price }}"
                                    data-unit="{{ $item->unit_of_measure }}">
                                {{ $item->name }} ({{ $item->code }}) - Price: {{ number_format($item->unit_price, 2) }}
                            </option>
                        @endforeach
                    </select>
                    <small class="text-muted">Select from inventory or leave empty for custom items</small>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="modal_item_name" class="form-label">Item Description <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="modal_item_name" 
                                   placeholder="Enter item description">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="modal_item_code" class="form-label">Item Code</label>
                            <input type="text" class="form-control" id="modal_item_code" 
                                   placeholder="Enter item code">
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="modal_quantity" class="form-label">Quantity <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="modal_quantity" value="1" step="0.01" min="0.01">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="modal_unit_price" class="form-label">Estimated Unit Price</label>
                            <input type="number" class="form-control" id="modal_unit_price" step="0.01" min="0" placeholder="0.00">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="modal_unit_of_measure" class="form-label">Unit of Measure</label>
                            <input type="text" class="form-control" id="modal_unit_of_measure" placeholder="e.g., Pcs, Kg, Ltr">
                        </div>
                    </div>
                </div>
                <div class="mb-3">
                    <label for="modal_specifications" class="form-label">Specifications</label>
                    <textarea class="form-control" id="modal_specifications" rows="3" 
                              placeholder="Technical specifications, quality requirements, etc."></textarea>
                </div>
                <div class="mb-3">
                    <label for="modal_notes" class="form-label">Item Notes</label>
                    <textarea class="form-control" id="modal_notes" rows="2" 
                              placeholder="Additional notes for this item"></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label">Estimated Total</label>
                    <div class="border rounded p-2 bg-light">
                        <span class="fw-bold" id="modal-line-total">0.00</span>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="add-item-btn">Add Item</button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
$(document).ready(function() {
    let itemCounter = 0;

    // Initialize Select2
    $('.select2-single').select2({
        placeholder: 'Select',
        allowClear: true,
        width: '100%',
        theme: 'bootstrap-5'
    });

    $('.select2-modal').select2({
        placeholder: 'Search for an item...',
        allowClear: true,
        width: '100%',
        theme: 'bootstrap-5',
        dropdownParent: $('#itemModal')
    });

    // Item selection change
    $('#modal_item_id').change(function() {
        const selected = $(this).find('option:selected');
        if (selected.val()) {
            $('#modal_item_name').val(selected.data('name'));
            $('#modal_item_code').val(selected.data('code'));
            $('#modal_unit_price').val(selected.data('price'));
            $('#modal_unit_of_measure').val(selected.data('unit'));
        } else {
            $('#modal_item_name').val('');
            $('#modal_item_code').val('');
            $('#modal_unit_price').val('');
            $('#modal_unit_of_measure').val('');
        }
        calculateModalLineTotal();
    });

    // Calculate line total
    $('#modal_quantity, #modal_unit_price').on('input', function() {
        calculateModalLineTotal();
    });

    // Add item button
    $('#add-item').click(function() {
        $('#itemModal').modal('show');
        resetModalForm();
    });

    // Add item to table
    $('#add-item-btn').click(function() {
        const itemId = $('#modal_item_id').val();
        const itemName = $('#modal_item_name').val();
        const itemCode = $('#modal_item_code').val();
        const quantity = parseFloat($('#modal_quantity').val()) || 0;
        const unitPrice = parseFloat($('#modal_unit_price').val()) || 0;
        const unitOfMeasure = $('#modal_unit_of_measure').val();
        const specifications = $('#modal_specifications').val();
        const notes = $('#modal_notes').val();

        if (!itemName || quantity <= 0) {
            Swal.fire('Error', 'Please enter item description and valid quantity', 'error');
            return;
        }

        const lineTotal = quantity * unitPrice;
        itemCounter++;

        const row = `
            <tr data-row="${itemCounter}">
                <td>
                    <strong>${itemName}</strong><br>
                    <small class="text-muted">${itemCode || ''}</small>
                    <input type="hidden" name="items[${itemCounter}][inventory_item_id]" value="${itemId || ''}">
                    <input type="hidden" name="items[${itemCounter}][item_name]" value="${itemName}">
                    <input type="hidden" name="items[${itemCounter}][item_code]" value="${itemCode || ''}">
                    <input type="hidden" name="items[${itemCounter}][unit_of_measure]" value="${unitOfMeasure || ''}">
                    <input type="hidden" name="items[${itemCounter}][specifications]" value="${specifications || ''}">
                    <input type="hidden" name="items[${itemCounter}][notes]" value="${notes || ''}">
                </td>
                <td>
                    <input type="number" class="form-control item-quantity" 
                           name="items[${itemCounter}][quantity]" value="${quantity}" 
                           step="0.01" min="0.01" data-row="${itemCounter}">
                </td>
                <td>
                    <input type="number" class="form-control item-price" 
                           name="items[${itemCounter}][unit_price]" value="${unitPrice}" 
                           step="0.01" min="0" data-row="${itemCounter}">
                </td>
                <td>
                    <span class="item-total">${lineTotal.toFixed(2)}</span>
                </td>
                <td>
                    <small class="text-muted">${specifications || 'N/A'}</small>
                </td>
                <td>
                    <button type="button" class="btn btn-outline-danger btn-sm remove-item">
                        <i class="bx bx-trash"></i>
                    </button>
                </td>
            </tr>
        `;

        $('#items-tbody').append(row);
        $('#itemModal').modal('hide');
        calculateTotals();
    });

    // Remove item
    $(document).on('click', '.remove-item', function() {
        $(this).closest('tr').remove();
        calculateTotals();
    });

    // Recalculate on input change
    $(document).on('input', '.item-quantity, .item-price', function() {
        const row = $(this).data('row');
        updateRowTotal(row);
        calculateTotals();
    });

    // Form submission
    $('#requisition-form').submit(function(e) {
        e.preventDefault();
        
        if ($('#items-tbody tr').length === 0) {
            Swal.fire('Error', 'Please add at least one item to the requisition', 'error');
            return;
        }

        const formData = new FormData(this);
        const submitBtn = $('#submit-btn');
        
        submitBtn.prop('disabled', true).html('<i class="spinner-border spinner-border-sm me-1"></i>Updating...');

        $.ajax({
            url: this.action,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    Swal.fire({
                        title: 'Success!',
                        text: response.message || 'Purchase requisition updated successfully!',
                        icon: 'success',
                        confirmButtonText: 'OK'
                    }).then(() => {
                        if (response.redirect_url) {
                            window.location.href = response.redirect_url;
                        } else {
                            window.location.href = '{{ route("purchases.requisitions.index") }}';
                        }
                    });
                } else {
                    Swal.fire('Error', response.message || 'Failed to update requisition', 'error');
                }
            },
            error: function(xhr) {
                if (xhr.status === 422) {
                    const errors = xhr.responseJSON?.errors;
                    displayValidationErrors(errors);
                    Swal.fire('Validation Error', 'Please check the form for errors', 'error');
                } else {
                    Swal.fire('Error', 'Something went wrong. Please try again.', 'error');
                }
            },
            complete: function() {
                submitBtn.prop('disabled', false).html('<i class="bx bx-check me-1"></i>Update Requisition');
            }
        });
    });

    function calculateModalLineTotal() {
        const quantity = parseFloat($('#modal_quantity').val()) || 0;
        const unitPrice = parseFloat($('#modal_unit_price').val()) || 0;
        const lineTotal = quantity * unitPrice;
        $('#modal-line-total').text(lineTotal.toFixed(2));
    }

    function updateRowTotal(row) {
        const quantity = parseFloat($(`input[name="items[${row}][quantity]"]`).val()) || 0;
        const unitPrice = parseFloat($(`input[name="items[${row}][unit_price]"]`).val()) || 0;
        const lineTotal = quantity * unitPrice;
        $(`tr[data-row="${row}"] .item-total`).text(lineTotal.toFixed(2));
    }

    function calculateTotals() {
        let total = 0;
        $('.item-total').each(function() {
            total += parseFloat($(this).text()) || 0;
        });
        $('#total-amount').text(total.toFixed(2));
        $('#total-amount-input').val(total.toFixed(2));
        
        // Update purchase type indicator
        updatePurchaseTypeIndicator(total);
    }

    function updatePurchaseTypeIndicator(total) {
        const directPurchaseThreshold = {{ \App\Models\SystemSetting::getValue('purchases_direct_purchase_threshold', 100000) }};
        const tenderThreshold = {{ \App\Models\SystemSetting::getValue('purchases_tender_threshold', 5000000) }};
        const tenderEnabled = {{ \App\Models\SystemSetting::getValue('purchases_tender_enabled', true) ? 'true' : 'false' }};
        const rfqEnabled = {{ \App\Models\SystemSetting::getValue('purchases_rfq_enabled', true) ? 'true' : 'false' }};
        
        let purchaseType = 'Direct Purchase';
        let badgeClass = 'badge bg-success';
        
        if (tenderEnabled && total >= tenderThreshold) {
            purchaseType = 'Tender Required';
            badgeClass = 'badge bg-primary';
        } else if (rfqEnabled && total >= directPurchaseThreshold) {
            purchaseType = 'RFQ Required';
            badgeClass = 'badge bg-info';
        }
        
        $('#purchase-type-indicator').html(`<span class="${badgeClass}">${purchaseType}</span>`);
    }

    function resetModalForm() {
        $('#modal_item_id').val('').trigger('change');
        $('#modal_item_name').val('');
        $('#modal_item_code').val('');
        $('#modal_quantity').val(1);
        $('#modal_unit_price').val('');
        $('#modal_unit_of_measure').val('');
        $('#modal_specifications').val('');
        $('#modal_notes').val('');
        $('#modal-line-total').text('0.00');
    }

    function displayValidationErrors(errors) {
        $('.is-invalid').removeClass('is-invalid');
        $('.invalid-feedback').text('');
        
        if (!errors || typeof errors !== 'object') return;
        
        Object.keys(errors).forEach(field => {
            const input = $(`[name="${field}"]`);
            if (input.length) {
                input.addClass('is-invalid');
                const message = errors[field][0];
                if (input.siblings('.invalid-feedback').length) {
                    input.siblings('.invalid-feedback').text(message);
                }
            }
        });
    }
});
</script>
@endpush
@endsection