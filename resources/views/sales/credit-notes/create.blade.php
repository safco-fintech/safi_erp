@extends('layouts.main')

@section('title', 'Create Credit Note')

@section('content')
<div class="page-wrapper">
    <div class="page-content">
        <x-breadcrumbs-with-icons :links="[
            ['label' => 'Dashboard', 'url' => route('dashboard'), 'icon' => 'bx bx-home'],
            ['label' => 'Sales', 'url' => route('sales.index'), 'icon' => 'bx bx-shopping-bag'],
            ['label' => 'Credit Notes', 'url' => route('sales.credit-notes.index'), 'icon' => 'bx bx-undo'],
            ['label' => 'Create', 'url' => '#', 'icon' => 'bx bx-plus']
        ]" />
        <h6 class="mb-0 text-uppercase">CREATE CREDIT NOTE</h6>
        <hr />

        <form id="credit-note-form" method="POST" action="{{ route('sales.credit-notes.store') }}">
            @csrf
            
            <!-- Basic Information Card -->
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0"><i class="bx bx-info-circle me-2"></i>Basic Information</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="customer_id" class="form-label">Customer <span class="text-danger">*</span></label>
                                <select class="form-select select2-single @error('customer_id') is-invalid @enderror" id="customer_id" name="customer_id" required>
                                    <option value="">Select Customer</option>
                                    @foreach($customers as $customer)
                                        <option value="{{ $customer->id }}" {{ old('customer_id') == $customer->id ? 'selected' : '' }}>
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
                                <label for="sales_invoice_id" class="form-label">Sales Invoice <span class="text-danger">*</span></label>
                                <select class="form-select select2-single @error('sales_invoice_id') is-invalid @enderror" id="sales_invoice_id" name="sales_invoice_id" required>
                                    <option value="">Select Invoice</option>
                                </select>
                                @error('sales_invoice_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                                        <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="credit_note_date" class="form-label">Credit Note Date <span class="text-danger">*</span></label>
                                <input type="date" class="form-control @error('credit_note_date') is-invalid @enderror" 
                                       id="credit_note_date" name="credit_note_date" 
                                       value="{{ old('credit_note_date', date('Y-m-d')) }}" required>
                                @error('credit_note_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="type" class="form-label">Type <span class="text-danger">*</span></label>
                                <select class="form-select select2-single @error('type') is-invalid @enderror" id="type" name="type" required>
                                    <option value="">Select Type</option>
                                    <option value="return" {{ old('type') == 'return' ? 'selected' : '' }}>Return</option>
                                    <option value="discount" {{ old('type') == 'discount' ? 'selected' : '' }}>Discount</option>
                                    <option value="correction" {{ old('type') == 'correction' ? 'selected' : '' }}>Correction</option>
                                    <option value="other" {{ old('type') == 'other' ? 'selected' : '' }}>Other</option>
                                </select>
                                @error('type')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="reason" class="form-label">Reason <span class="text-danger">*</span></label>
                                <textarea class="form-control @error('reason') is-invalid @enderror" 
                                          id="reason" name="reason" rows="3" 
                                          placeholder="Enter reason for credit note..." required>{{ old('reason') }}</textarea>
                                @error('reason')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="notes" class="form-label">Notes</label>
                                <textarea class="form-control @error('notes') is-invalid @enderror" 
                                          id="notes" name="notes" rows="3" 
                                          placeholder="Additional notes...">{{ old('notes') }}</textarea>
                                @error('notes')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Items Section -->
            <div class="card mt-4">
                <div class="card-header">
                    <h6 class="mb-0"><i class="bx bx-package me-2"></i>Credit Note Items (Read-only from Invoice)</h6>
                </div>
                <div class="card-body">
                    <div id="items-container">
                        <!-- Items will be loaded here -->
                    </div>
                    
                    <!-- No Items Message -->
                    <div id="no-items-message" class="text-center py-4">
                        <i class="bx bx-package fs-1 text-muted"></i>
                        <p class="text-muted mt-2">No items loaded yet. Please select a customer and invoice to load items.</p>
                    </div>
                </div>
            </div>

            <!-- Totals Section -->
            <div class="row mt-4">
                <div class="col-md-6 offset-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h6 class="mb-0"><i class="bx bx-calculator me-2"></i>Summary</h6>
                        </div>
                        <div class="card-body">
                            <div class="d-flex justify-content-between mb-2">
                                <span>Subtotal:</span>
                                <span id="subtotal" class="fw-bold">TZS 0.00</span>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span>VAT Amount:</span>
                                <span id="vat_amount" class="fw-bold">TZS 0.00</span>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Discount:</span>
                                <span id="discount_amount" class="fw-bold">TZS 0.00</span>
                            </div>
                            <hr>
                            <div class="d-flex justify-content-between fw-bold fs-5">
                                <span>Total:</span>
                                <span id="total_amount" class="text-primary">TZS 0.00</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Form Actions -->
            <div class="card mt-4">
                <div class="card-body">
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary" id="submit-btn">
                            <i class="bx bx-save"></i> Create Credit Note
                        </button>
                        <a href="{{ route('sales.credit-notes.index') }}" class="btn btn-secondary">
                            <i class="bx bx-x"></i> Cancel
                        </a>
                        <button type="button" class="btn btn-outline-info" id="preview-btn">
                            <i class="bx bx-show"></i> Preview
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Item Template (Hidden) -->
<template id="item-template">
    <div class="item-row border rounded p-3 mb-3" data-item-index="">
        <div class="row">
            <div class="col-md-3">
                <label class="form-label">Item Name <span class="text-danger">*</span></label>
                <input type="text" class="form-control item-name" name="items[INDEX][item_name]" required>
                <input type="hidden" class="item-inventory-id" name="items[INDEX][inventory_item_id]">
            </div>
            <div class="col-md-2">
                <label class="form-label">Quantity <span class="text-danger">*</span></label>
                <input type="number" class="form-control item-quantity" name="items[INDEX][quantity]" 
                       step="0.01" min="0.01" required readonly>
            </div>
            <div class="col-md-2">
                <label class="form-label">Unit Price <span class="text-danger">*</span></label>
                <input type="number" class="form-control item-unit-price" name="items[INDEX][unit_price]" 
                       step="0.01" min="0" required readonly>
            </div>
            <div class="col-md-2">
                <label class="form-label">VAT Type</label>
                <select class="form-select item-vat-type" name="items[INDEX][vat_type]">
                    <option value="inclusive">Inclusive</option>
                    <option value="exclusive">Exclusive</option>
                    <option value="no_vat">No VAT</option>
                </select>
            </div>
            <div class="col-md-2 vat-rate-column" style="display: none;">
                <label class="form-label">VAT Rate (%)</label>
                <input type="number" class="form-control item-vat-rate" name="items[INDEX][vat_rate]" 
                       step="0.01" min="0" max="100" readonly>
            </div>
            <div class="col-md-1">
                <label class="form-label">&nbsp;</label>
                <div class="text-muted small">Read-only</div>
            </div>
        </div>
        
        <div class="row mt-3">
            <div class="col-md-3">
                <label class="form-label">Discount Type</label>
                <select class="form-select item-discount-type" name="items[INDEX][discount_type]">
                    <option value="none">None</option>
                    <option value="percentage">Percentage</option>
                    <option value="fixed">Fixed Amount</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Discount Rate/Amount</label>
                <input type="number" class="form-control item-discount-rate" name="items[INDEX][discount_rate]" 
                       step="0.01" min="0" value="0" readonly>
            </div>
            <div class="col-md-3">
                <label class="form-label">Line Total</label>
                <input type="text" class="form-control item-line-total" readonly>
            </div>
            <div class="col-md-3">
                <label class="form-label">VAT Amount</label>
                <input type="text" class="form-control item-vat-amount" readonly>
            </div>
        </div>
    </div>
</template>

<!-- Preview Modal -->
<div class="modal fade" id="previewModal" tabindex="-1" aria-labelledby="previewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="previewModalLabel">Credit Note Preview</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="preview-content">
                <!-- Preview content will be loaded here -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" onclick="document.getElementById('credit-note-form').submit()">
                    <i class="bx bx-save"></i> Create Credit Note
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    let itemCounter = 0;
    let selectedInvoice = null;

    // Initialize Select2
    $('.select2-single').select2({
        theme: 'bootstrap-5',
        width: '100%',
        placeholder: 'Select an option'
    });

    // Load invoices when customer is selected
    $('#customer_id').change(function() {
        const customerId = $(this).val();
        if (customerId) {
            loadInvoices(customerId);
        } else {
            $('#sales_invoice_id').html('<option value="">Select Invoice</option>');
            clearItems();
        }
    });

    // Load invoice items when invoice is selected
    $('#sales_invoice_id').change(function() {
        const invoiceId = $(this).val();
        if (invoiceId) {
            loadInvoiceItems(invoiceId);
        } else {
            clearItems();
        }
    });

    // Credit note items are read-only and loaded from invoice
    // No manual item addition needed

    // Credit note items are read-only - no removal needed

    // Credit note items are read-only - no input change handlers needed

    // Preview button
    $('#preview-btn').click(function() {
        generatePreview();
    });

    function loadInvoices(customerId) {
        $.ajax({
            url: '{{ route("sales.credit-notes.customer-invoices", ":id") }}'.replace(':id', customerId),
            type: 'GET',
            success: function(response) {
                let options = '<option value="">Select Invoice</option>';
                response.forEach(function(invoice) {
                    options += `<option value="${invoice.id}">${invoice.invoice_number} - TZS ${parseFloat(invoice.total_amount).toFixed(2)}</option>`;
                });
                $('#sales_invoice_id').html(options);
            },
            error: function() {
                Swal.fire('Error', 'Failed to load invoices', 'error');
            }
        });
    }

    function loadInvoiceItems(invoiceId) {
        $.ajax({
            url: '{{ route("sales.credit-notes.invoice-items", ":id") }}'.replace(':id', invoiceId),
            type: 'GET',
            success: function(response) {
                clearItems();
                
                // Check if any item has VAT
                let hasVat = response.some(item => item.vat_rate > 0);
                
                response.forEach(function(item) {
                    addItemRow(item, hasVat);
                });
                calculateTotals();
                updateNoItemsMessage();
            },
            error: function() {
                Swal.fire('Error', 'Failed to load invoice items', 'error');
            }
        });
    }

    function addItemRow(item = null, hasVat = false) {
        const template = document.getElementById('item-template').innerHTML;
        const newRow = template.replace(/INDEX/g, itemCounter);
        $('#items-container').append(newRow);
        
        const $newRow = $('#items-container .item-row').last();
        $newRow.attr('data-item-index', itemCounter);

        if (item) {
            $newRow.find('.item-name').val(item.item_name);
            $newRow.find('.item-inventory-id').val(item.inventory_item_id);
            $newRow.find('.item-quantity').val(item.quantity);
            $newRow.find('.item-unit-price').val(item.unit_price);
            $newRow.find('.item-vat-type').val(item.vat_type || 'inclusive');
            $newRow.find('.item-vat-rate').val(item.vat_rate || 0);
            $newRow.find('.item-discount-type').val(item.discount_type || 'none');
            $newRow.find('.item-discount-rate').val(item.discount_rate || 0);
            
            // Show/hide VAT rate column based on whether the item has VAT
            if (item.vat_type === 'no_vat' || item.vat_rate == 0) {
                $newRow.find('.vat-rate-column').hide();
            } else {
                $newRow.find('.vat-rate-column').show();
            }
        } else {
            // For manually added items (should not happen in credit notes)
            $newRow.find('.item-vat-type').val('inclusive');
            $newRow.find('.item-vat-rate').val(0);
            $newRow.find('.item-discount-type').val('none');
            $newRow.find('.item-discount-rate').val(0);
        }

        // Make all inputs readonly for credit notes but keep selects enabled for form submission
        $newRow.find('input').prop('readonly', true);
        $newRow.find('select').prop('disabled', false); // Keep selects enabled for form submission

        calculateLineTotal($newRow);
        itemCounter++;
        updateNoItemsMessage();
    }

    function calculateLineTotal(row) {
        const quantity = parseFloat(row.find('.item-quantity').val()) || 0;
        const unitPrice = parseFloat(row.find('.item-unit-price').val()) || 0;
        const vatType = row.find('.item-vat-type').val();
        const vatRate = parseFloat(row.find('.item-vat-rate').val()) || 0;
        const discountType = row.find('.item-discount-type').val();
        const discountRate = parseFloat(row.find('.item-discount-rate').val()) || 0;

        let subtotal = quantity * unitPrice;
        let discountAmount = 0;

        // Calculate discount
        if (discountType === 'percentage') {
            discountAmount = subtotal * (discountRate / 100);
        } else if (discountType === 'fixed') {
            discountAmount = discountRate;
        }

        subtotal -= discountAmount;

        // Calculate VAT
        let vatAmount = 0;
        if (vatType === 'exclusive') {
            vatAmount = subtotal * (vatRate / 100);
        } else if (vatType === 'inclusive') {
            vatAmount = subtotal - (subtotal / (1 + (vatRate / 100)));
        } else if (vatType === 'no_vat') {
            vatAmount = 0;
        }

        const lineTotal = subtotal + vatAmount;

        row.find('.item-line-total').val('TZS ' + lineTotal.toFixed(2));
        row.find('.item-vat-amount').val('TZS ' + vatAmount.toFixed(2));
    }

    function calculateTotals() {
        let subtotal = 0;
        let vatAmount = 0;
        let discountAmount = 0;

        $('.item-row').each(function() {
            const quantity = parseFloat($(this).find('.item-quantity').val()) || 0;
            const unitPrice = parseFloat($(this).find('.item-unit-price').val()) || 0;
            const vatType = $(this).find('.item-vat-type').val();
            const vatRate = parseFloat($(this).find('.item-vat-rate').val()) || 0;
            const discountType = $(this).find('.item-discount-type').val();
            const discountRate = parseFloat($(this).find('.item-discount-rate').val()) || 0;

            let lineSubtotal = quantity * unitPrice;
            let lineDiscount = 0;

            if (discountType === 'percentage') {
                lineDiscount = lineSubtotal * (discountRate / 100);
            } else if (discountType === 'fixed') {
                lineDiscount = discountRate;
            }

            lineSubtotal -= lineDiscount;
            subtotal += lineSubtotal;
            discountAmount += lineDiscount;

            let lineVat = 0;
            if (vatType === 'exclusive') {
                lineVat = lineSubtotal * (vatRate / 100);
            } else if (vatType === 'inclusive') {
                lineVat = lineSubtotal - (lineSubtotal / (1 + (vatRate / 100)));
            } else if (vatType === 'no_vat') {
                lineVat = 0;
            }
            vatAmount += lineVat;
        });

        const total = subtotal + vatAmount;

        $('#subtotal').text('TZS ' + subtotal.toFixed(2));
        $('#vat_amount').text('TZS ' + vatAmount.toFixed(2));
        $('#discount_amount').text('TZS ' + discountAmount.toFixed(2));
        $('#total_amount').text('TZS ' + total.toFixed(2));
    }

    function updateItemIndexes() {
        $('.item-row').each(function(index) {
            const $row = $(this);
            $row.attr('data-item-index', index);
            
            // Update all input names
            $row.find('input, select').each(function() {
                const name = $(this).attr('name');
                if (name) {
                    $(this).attr('name', name.replace(/items\[\d+\]/, `items[${index}]`));
                }
            });
        });
        itemCounter = $('.item-row').length;
    }

    function clearItems() {
        $('#items-container').empty();
        itemCounter = 0;
        updateNoItemsMessage();
    }

    function updateNoItemsMessage() {
        const hasItems = $('.item-row').length > 0;
        $('#no-items-message').toggle(!hasItems);
    }

    function generatePreview() {
        let previewHtml = `
            <div class="row">
                <div class="col-md-6">
                    <h6>Credit Note Details</h6>
                    <table class="table table-sm">
                        <tr><td><strong>Customer:</strong></td><td>${$('#customer_id option:selected').text()}</td></tr>
                        <tr><td><strong>Invoice:</strong></td><td>${$('#sales_invoice_id option:selected').text()}</td></tr>
                        <tr><td><strong>Date:</strong></td><td>${$('#credit_note_date').val()}</td></tr>
                        <tr><td><strong>Type:</strong></td><td>${$('#type option:selected').text()}</td></tr>
                        <tr><td><strong>Reason:</strong></td><td>${$('#reason').val()}</td></tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <h6>Summary</h6>
                    <table class="table table-sm">
                        <tr><td>Subtotal:</td><td>${$('#subtotal').text()}</td></tr>
                        <tr><td>VAT Amount:</td><td>${$('#vat_amount').text()}</td></tr>
                        <tr><td>Discount:</td><td>${$('#discount_amount').text()}</td></tr>
                        <tr class="table-primary"><td><strong>Total:</strong></td><td><strong>${$('#total_amount').text()}</strong></td></tr>
                    </table>
                </div>
            </div>
        `;

        if ($('.item-row').length > 0) {
            previewHtml += `
                <div class="mt-4">
                    <h6>Items</h6>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered">
                            <thead>
                                <tr>
                                    <th>Item</th>
                                    <th>Qty</th>
                                    <th>Unit Price</th>
                                    <th>Line Total</th>
                                </tr>
                            </thead>
                            <tbody>
            `;

            $('.item-row').each(function() {
                const name = $(this).find('.item-name').val();
                const qty = $(this).find('.item-quantity').val();
                const price = $(this).find('.item-unit-price').val();
                const total = $(this).find('.item-line-total').val();
                
                previewHtml += `
                    <tr>
                        <td>${name}</td>
                        <td>${qty}</td>
                        <td>TZS ${parseFloat(price).toFixed(2)}</td>
                        <td>${total}</td>
                    </tr>
                `;
            });

            previewHtml += `
                            </tbody>
                        </table>
                    </div>
                </div>
            `;
        }

        $('#preview-content').html(previewHtml);
        $('#previewModal').modal('show');
    }

    // Form validation
    $('#credit-note-form').submit(function(e) {
        e.preventDefault();
        
        console.log('Form submission started');
        
        if ($('.item-row').length === 0) {
            Swal.fire('Error', 'Please select a customer and invoice to load items', 'error');
            return;
        }

        // Validate required fields
        const requiredFields = ['customer_id', 'sales_invoice_id', 'credit_note_date', 'type', 'reason'];
        for (let field of requiredFields) {
            if (!$(`#${field}`).val()) {
                Swal.fire('Error', `Please fill in the ${field.replace('_', ' ')} field`, 'error');
                $(`#${field}`).focus();
                return;
            }
        }

        console.log('Form validation passed, submitting...');
        
        // Debug: Log form data before submission
        const formData = new FormData(this);
        console.log('Form data being submitted:');
        for (let [key, value] of formData.entries()) {
            console.log(key + ': ' + value);
        }
        
        // Submit form normally since it's working
        this.submit();
    });

    // Initialize
    updateNoItemsMessage();
});
</script>
@endpush
