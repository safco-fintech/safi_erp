@extends('layouts.main')

@section('title', 'Edit Sales Order')

@section('content')
<div class="page-wrapper">
    <div class="page-content">
        <x-breadcrumbs-with-icons :links="[
            ['label' => 'Dashboard', 'url' => route('dashboard'), 'icon' => 'bx bx-home'],
            ['label' => 'Sales', 'url' => route('sales.index'), 'icon' => 'bx bx-shopping-bag'],
            ['label' => 'Sales Orders', 'url' => route('sales.orders.index'), 'icon' => 'bx bx-cart'],
            ['label' => 'Edit', 'url' => '#', 'icon' => 'bx bx-edit']
        ]" />
        <h6 class="mb-0 text-uppercase">EDIT SALES ORDER</h6>
        <hr />

        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="bx bx-cart me-2"></i>Edit Sales Order</h5>
            </div>
            <div class="card-body">
                <form id="order-form" method="POST" action="{{ route('sales.orders.update', Hashids::encode($order->id)) }}">
                    @method('PUT')
                    @csrf
                    <div class="row">
                        <!-- Customer Information -->
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="customer_id" class="form-label">Customer <span class="text-danger">*</span></label>
                                <select class="form-select select2-single" id="customer_id" name="customer_id" required>
                                    <option value="">Select Customer</option>
                                    @foreach($customers as $customer)
                                        <option value="{{ $customer->id }}" {{ $order->customer_id == $customer->id ? 'selected' : '' }}>{{ $customer->name }}</option>
                                    @endforeach
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="order_date" class="form-label">Order Date <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="order_date" name="order_date" 
                                       value="{{ date('Y-m-d') }}" required>
                                <div class="invalid-feedback"></div>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="expected_delivery_date" class="form-label">Expected Delivery <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="expected_delivery_date" name="expected_delivery_date" 
                                       value="{{ date('Y-m-d', strtotime('+7 days')) }}" required>
                                <div class="invalid-feedback"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Payment Terms -->
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="payment_terms" class="form-label">Payment Terms <span class="text-danger">*</span></label>
                                <select class="form-select" id="payment_terms" name="payment_terms" required>
                                    <option value="immediate">Immediate</option>
                                    <option value="net_15">Net 15</option>
                                    <option value="net_30">Net 30</option>
                                    <option value="net_45">Net 45</option>
                                    <option value="net_60">Net 60</option>
                                    <option value="custom">Custom</option>
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3" id="custom-payment-days" style="display: none;">
                                <label for="payment_days" class="form-label">Payment Days</label>
                                <input type="number" class="form-control" id="payment_days" name="payment_days" 
                                       value="0" min="0" placeholder="Enter payment days">
                                <div class="invalid-feedback"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Items Section -->
                    <div class="card mt-4">
                        <div class="card-header">
                            <div class="d-flex justify-content-between align-items-center">
                                <h6 class="mb-0">Items</h6>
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
                                            <th width="20%">Item</th>
                                            <th width="12%">Quantity</th>
                                            <th width="12%">Unit Price</th>
                                            <th width="10%">Discount</th>
                                            <th width="10%">VAT</th>
                                            <th width="12%">Total</th>
                                            <th width="10%">Action</th>
                                            <th width="4%"></th>
                                        </tr>
                                    </thead>
                                    <tbody id="items-tbody">
                                        <!-- Items will be added here dynamically -->
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <td colspan="5" class="text-end"><strong>Subtotal:</strong></td>
                                            <td><strong id="subtotal">0.00</strong></td>
                                            <td></td>
                                            <td></td>
                                        </tr>
                                        <tr id="vat-row" style="display: none;">
                                            <td colspan="5" class="text-end"><strong>VAT (<span id="vat-rate-display">0</span>%):</strong></td>
                                            <td><strong id="vat-amount">0.00</strong></td>
                                            <td></td>
                                            <td></td>
                                        </tr>
                                        <tr>
                                            <td colspan="5" class="text-end"><strong>Additional Tax:</strong></td>
                                            <td>
                                                <input type="number" class="form-control" id="tax_amount" name="tax_amount" 
                                                       value="0" step="0.01" min="0">
                                            </td>
                                            <td></td>
                                            <td></td>
                                        </tr>
                                        <tr>
                                            <td colspan="5" class="text-end"><strong>Discount:</strong></td>
                                            <td>
                                                <input type="number" class="form-control" id="discount_amount" name="discount_amount" 
                                                       value="0" step="0.01" min="0">
                                            </td>
                                            <td></td>
                                            <td></td>
                                        </tr>
                                        <tr class="table-info">
                                            <td colspan="5" class="text-end"><strong>Total Amount:</strong></td>
                                            <td><strong id="total-amount">0.00</strong></td>
                                            <td></td>
                                            <td></td>
                                        </tr>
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
                                          placeholder="Additional notes for this proforma..."></textarea>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="terms_conditions" class="form-label">Terms & Conditions</label>
                                <textarea class="form-control" id="terms_conditions" name="terms_conditions" rows="4" 
                                          placeholder="Terms and conditions..."></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <!-- Hidden fields for form submission -->
                    <input type="hidden" name="subtotal" id="subtotal-input" value="0">
                    <input type="hidden" name="vat_amount" id="vat-amount-input" value="0">
                    <input type="hidden" name="total_amount" id="total-amount-input" value="0">

                    <div class="d-flex gap-2 justify-content-end">
                        <a href="{{ route('sales.orders.index') }}" class="btn btn-outline-secondary">
                            <i class="bx bx-x me-1"></i>Cancel
                        </a>
                        <button type="submit" class="btn btn-primary" id="submit-btn">
                            <i class="bx bx-check me-1"></i>Update Order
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
                    <label for="modal_item_id" class="form-label">Select Item</label>
                    <select class="form-select select2-modal" id="modal_item_id">
                        <option value="">Choose an item...</option>
                        @foreach($items as $item)
                            <option value="{{ $item->id }}" 
                                    data-name="{{ $item->name }}" 
                                    data-code="{{ $item->code }}"
                                    data-price="{{ $item->selling_price }}"
                                    data-stock="{{ $item->current_stock }}"
                                    data-unit="{{ $item->unit_of_measure }}">
                                {{ $item->name }} ({{ $item->code }}) - Stock: {{ $item->current_stock }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="modal_quantity" class="form-label">Quantity</label>
                            <input type="number" class="form-control" id="modal_quantity" value="1" step="0.01" min="0.01">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="modal_unit_price" class="form-label">Unit Price</label>
                            <input type="number" class="form-control" id="modal_unit_price" step="0.01" min="0">
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="modal_discount_type" class="form-label">Discount Type</label>
                            <select class="form-select" id="modal_discount_type">
                                <option value="fixed">Fixed Amount</option>
                                <option value="percent">Percentage (%)</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="modal_discount_value" class="form-label">Discount Value</label>
                            <div class="input-group">
                                <input type="number" class="form-control" id="modal_discount_value" value="0" step="0.01" min="0">
                                <span class="input-group-text" id="discount-unit">Amount</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="modal_item_vat_type" class="form-label">Item VAT Type</label>
                            <select class="form-select" id="modal_item_vat_type">
                                                                    <option value="no_vat">No VAT</option>
                                    <option value="inclusive">VAT Inclusive</option>
                                    <option value="exclusive">VAT Exclusive</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="modal_item_vat_rate" class="form-label">Item VAT Rate (%)</label>
                            <input type="number" class="form-control" id="modal_item_vat_rate" value="18" step="0.01" min="0" max="100">
                            <small class="text-muted">Individual VAT rate for this item</small>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Item Total Preview</label>
                            <div class="form-control-plaintext border rounded p-2 bg-light">
                                <strong id="modal_item_total_preview">0.00</strong>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Discount Amount</label>
                            <div class="form-control-plaintext border rounded p-2 bg-light">
                                <strong id="modal_discount_preview">0.00</strong>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="mb-3">
                    <label for="modal_description" class="form-label">Description</label>
                    <textarea class="form-control" id="modal_description" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="add-item-to-table">Add Item</button>
            </div>
        </div>
    </div>
</div>
@endsection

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
    
    // Customer selection change
    $('#customer_id').on('change', function() {
        const customerId = $(this).val();
        if (customerId) {
            // You can add AJAX call here to get customer credit info
            // For now, just show a simple notification
            const customerName = $(this).find('option:selected').text();
            Swal.fire({
                title: 'Customer Selected',
                text: `Customer "${customerName}" has been selected for this order.`,
                icon: 'info',
                timer: 2000,
                showConfirmButton: false
            });
        }
    });

    // Initialize Select2 for modal with search
    $('.select2-modal').select2({
        placeholder: 'Search for an item...',
        allowClear: true,
        width: '100%',
        theme: 'bootstrap-5',
        dropdownParent: $('#itemModal'),
        minimumInputLength: 0,
        templateResult: formatItemOption,
        templateSelection: formatItemSelection
    });

    // Initialize form with existing order data
    
    try {
        initializeOrderData();
    } catch (error) {
        console.error('Error initializing order data:', error);
    }

    // Add Item Button
    $('#add-item').click(function() {
        $('#itemModal').modal('show');
        resetItemModal();
    });

    // Item selection change
    $('#modal_item_id').change(function() {
        const selectedOption = $(this).find(':selected');
        const price = selectedOption.data('price');
        $('#modal_unit_price').val(price || 0);
        calculateModalItemTotal();
    });

    // Modal item calculations
    $('#modal_quantity, #modal_unit_price, #modal_discount_value, #modal_item_vat_rate').on('input', function() {
        calculateModalItemTotal();
    });

    $('#modal_item_vat_type, #modal_discount_type').on('change', function() {
        if ($(this).attr('id') === 'modal_discount_type') {
            updateDiscountInputLabel();
        }
        calculateModalItemTotal();
    });

    // Add item to table
    $('#add-item-to-table').click(function() {
        const itemId = $('#modal_item_id').val();
        const itemName = $('#modal_item_id option:selected').data('name');
        const itemCode = $('#modal_item_id option:selected').data('code');
        const quantity = parseFloat($('#modal_quantity').val()) || 0;
        const unitPrice = parseFloat($('#modal_unit_price').val()) || 0;
        const discountType = $('#modal_discount_type').val();
        const discountValue = parseFloat($('#modal_discount_value').val()) || 0;
        const description = $('#modal_description').val();
        const itemVatType = $('#modal_item_vat_type').val();
        const itemVatRate = parseFloat($('#modal_item_vat_rate').val()) || 0;

        if (!itemId || quantity <= 0) {
            Swal.fire('Error', 'Please select an item and enter a valid quantity', 'error');
            return;
        }

        // Check if item already exists
        if ($(`tr[data-item-id="${itemId}"]`).length > 0) {
            Swal.fire('Error', 'This item is already added. Please edit the existing entry.', 'error');
            return;
        }

        // Calculate discount amount
        const baseAmount = quantity * unitPrice;
        let discountAmount = 0;
        let discountPercentage = 0;
        
        if (discountType === 'percent') {
            discountPercentage = discountValue;
            discountAmount = baseAmount * (discountValue / 100);
        } else {
            // Fixed amount discount
            discountAmount = discountValue;
            discountPercentage = 0; // Don't calculate percentage for fixed amounts
        }

        // Calculate item total with VAT
        let lineTotal = baseAmount - discountAmount;
        let itemVatAmount = 0;
        
        if (itemVatType === 'inclusive' && itemVatRate > 0) {
            const vatFactor = itemVatRate / 100;
            itemVatAmount = lineTotal * vatFactor / (1 + vatFactor);
        } else if (itemVatType === 'exclusive' && itemVatRate > 0) {
            itemVatAmount = lineTotal * (itemVatRate / 100);
            lineTotal += itemVatAmount;
        }

        itemCounter++;

        const vatDisplay = itemVatType === 'no_vat' ? 'No VAT' : `${itemVatRate}% (${itemVatType.replace('_', ' ')})`;
        const discountDisplay = discountType === 'fixed' ? `Fixed: ${discountAmount.toFixed(2)}` : `${discountPercentage.toFixed(1)}%`;

        const row = `
            <tr data-item-id="${itemId}" data-row-id="${itemCounter}">
                <td>
                    <strong>${itemName}</strong><br>
                    <small class="text-muted">${itemCode}</small>
                    <input type="hidden" name="items[${itemCounter}][inventory_item_id]" value="${itemId}">
                    <input type="hidden" name="items[${itemCounter}][notes]" value="${description}">
                    <input type="hidden" name="items[${itemCounter}][vat_type]" value="${itemVatType}">
                    <input type="hidden" name="items[${itemCounter}][vat_rate]" value="${itemVatRate}">
                    <input type="hidden" name="items[${itemCounter}][vat_amount]" value="${itemVatAmount}">
                    <input type="hidden" name="items[${itemCounter}][discount_type]" value="${discountType}">
                    <input type="hidden" name="items[${itemCounter}][discount_rate]" value="${discountPercentage}">
                    <input type="hidden" name="items[${itemCounter}][line_total]" value="${lineTotal}">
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
                    <input type="number" class="form-control item-discount" 
                           name="items[${itemCounter}][discount_amount]" value="${discountAmount}" 
                           step="0.01" min="0" data-row="${itemCounter}">
                    <small class="text-muted">${discountDisplay}</small>
                </td>
                <td>
                    <small class="text-muted">${vatDisplay}</small>
                </td>
                <td>
                    <span class="item-total">${lineTotal.toFixed(2)}</span>
                </td>
                <td>
                    <button type="button" class="btn btn-outline-danger btn-sm remove-item">
                        <i class="bx bx-trash"></i>
                    </button>
                </td>
                <td></td>
            </tr>
        `;

        $('#items-tbody').append(row);
        $('#itemModal').modal('hide');
        calculateTotals();
    });

    // Remove item
    $(document).on('click', '.remove-item', function() {
        const itemName = $(this).closest('tr').find('strong').first().text();
        
        Swal.fire({
            title: 'Remove Item',
            text: `Are you sure you want to remove "${itemName}" from this order?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, remove it!',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                $(this).closest('tr').remove();
                calculateTotals();
            }
        });
    });

    // Recalculate on input change
    $(document).on('input change', '.item-quantity, .item-price, .item-discount, #tax_amount, #discount_amount', function() {
        const row = $(this).data('row');
        if (row) {
            updateRowTotal(row);
        }
        calculateTotals();
    });

            // Handle payment terms change
        $('#payment_terms').change(function() {
            if ($(this).val() === 'custom') {
                $('#custom-payment-days').show();
            } else {
                $('#custom-payment-days').hide();
                $('#payment_days').val(0);
            }
        });

        // Form submission
        $('#order-form').submit(function(e) {
        e.preventDefault();
        
        if ($('#items-tbody tr').length === 0) {
            Swal.fire('Error', 'Please add at least one item to the order', 'error');
            return;
        }

        const formData = new FormData(this);
        
        // Debug: Log form data

        
        const submitBtn = $('#submit-btn');
        
        submitBtn.prop('disabled', true).html('<i class="spinner-border spinner-border-sm me-1"></i>Updating...');

        $.ajax({
            url: '{{ route("sales.orders.update", Hashids::encode($order->id)) }}',
            type: 'POST',
            data: formData,
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    Swal.fire({
                        title: 'Success!',
                        text: response.message,
                        icon: 'success',
                        confirmButtonText: 'OK'
                    }).then(() => {
                        window.location.href = '{{ route("sales.orders.index") }}';
                    });
                } else {
                    Swal.fire('Error', response.message, 'error');
                }
            },
            error: function(xhr) {
                if (xhr.status === 422) {
                    const errors = xhr.responseJSON.errors;
                    displayValidationErrors(errors);
                    Swal.fire('Validation Error', 'Please check the form for errors', 'error');
                } else {
                    Swal.fire('Error', 'Something went wrong. Please try again.', 'error');
                }
            },
            complete: function() {
                submitBtn.prop('disabled', false).html('<i class="bx bx-check me-1"></i>Update Order');
            }
        });
    });

    function updateRowTotal(row) {
        const quantity = parseFloat($(`input[name="items[${row}][quantity]"]`).val()) || 0;
        const unitPrice = parseFloat($(`input[name="items[${row}][unit_price]"]`).val()) || 0;
        const discountAmount = parseFloat($(`input[name="items[${row}][discount_amount]"]`).val()) || 0;
        const itemVatType = $(`input[name="items[${row}][vat_type]"]`).val();
        const itemVatRate = parseFloat($(`input[name="items[${row}][vat_rate]"]`).val()) || 0;
        
        // Calculate base amount
        const baseAmount = quantity * unitPrice;
        
        // Update discount rate based on discount amount (assuming fixed discount)
        const discountPercentage = baseAmount > 0 ? (discountAmount / baseAmount) * 100 : 0;
        $(`input[name="items[${row}][discount_rate]"]`).val(discountPercentage.toFixed(2));
        
        // Update discount display
        const discountDisplay = `Fixed: ${discountAmount.toFixed(2)}`;
        $(`tr[data-row-id="${row}"] .item-discount`).next('small').text(discountDisplay);
        
        let lineTotal = baseAmount - discountAmount;
        let itemVatAmount = 0;
        
        // Calculate VAT amount
        if (itemVatType === 'inclusive' && itemVatRate > 0) {
            const vatFactor = itemVatRate / 100;
            itemVatAmount = lineTotal * vatFactor / (1 + vatFactor);
        } else if (itemVatType === 'exclusive' && itemVatRate > 0) {
            itemVatAmount = lineTotal * (itemVatRate / 100);
            lineTotal += itemVatAmount;
        }
        
        // Update the VAT amount field if it exists
        if ($(`input[name="items[${row}][vat_amount]"]`).length) {
            $(`input[name="items[${row}][vat_amount]"]`).val(itemVatAmount.toFixed(2));
        }
        
        // Update line total field if it exists
        if ($(`input[name="items[${row}][line_total]"]`).length) {
            $(`input[name="items[${row}][line_total]"]`).val(lineTotal.toFixed(2));
        }
        
        $(`tr[data-row-id="${row}"] .item-total`).text(`${lineTotal.toFixed(2)}`);
    }

    function calculateTotals() {
        let subtotal = 0;
        let totalVatFromItems = 0;
        
        // Calculate subtotal and individual VAT amounts
        $('.item-total').each(function(index) {
            const rowId = $(this).closest('tr').data('row-id');
            const itemVatType = $(`input[name="items[${rowId}][vat_type]"]`).val();
            const itemVatRate = parseFloat($(`input[name="items[${rowId}][vat_rate]"]`).val()) || 0;
            const lineTotal = parseFloat($(this).text()) || 0;
            
            if (itemVatType === 'inclusive' && itemVatRate > 0) {
                // Extract VAT from inclusive amount
                const vatFactor = itemVatRate / 100;
                const vatAmount = lineTotal * vatFactor / (1 + vatFactor);
                totalVatFromItems += vatAmount;
                subtotal += lineTotal - vatAmount; // Add net amount
            } else if (itemVatType === 'exclusive' && itemVatRate > 0) {
                // VAT is already added to line total
                const netAmount = lineTotal / (1 + itemVatRate / 100);
                const vatAmount = lineTotal - netAmount;
                totalVatFromItems += vatAmount;
                subtotal += netAmount;
            } else {
                // No VAT
                subtotal += lineTotal;
            }
        });

        const tax = parseFloat($('#tax_amount').val()) || 0;
        const discount = parseFloat($('#discount_amount').val()) || 0;
        
        const total = subtotal + tax + totalVatFromItems - discount;

        $('#subtotal').text(`${subtotal.toFixed(2)}`);
        $('#vat-amount').text(`${totalVatFromItems.toFixed(2)}`);
        $('#vat-rate-display').text('Mixed');
        $('#total-amount').text(`${total.toFixed(2)}`);
        
        // Update hidden fields for form submission
        $('#subtotal-input').val(subtotal.toFixed(2));
        $('#vat-amount-input').val(totalVatFromItems.toFixed(2));
        $('#total-amount-input').val(total.toFixed(2));
    }

    function initializeOrderData() {

        // Set form field values
        $('#order_date').val('{{ $order->order_date->format("Y-m-d") }}');
        $('#expected_delivery_date').val('{{ $order->expected_delivery_date->format("Y-m-d") }}');
        $('#payment_terms').val('{{ $order->payment_terms }}').trigger('change');
        $('#payment_days').val('{{ $order->payment_days ?? 0 }}');
        $('#notes').val('{{ $order->notes ?? "" }}');
        $('#terms_conditions').val('{{ $order->terms_conditions ?? "" }}');
        $('#tax_amount').val('{{ $order->tax_amount ?? 0 }}');
        $('#discount_amount').val('{{ $order->discount_amount ?? 0 }}');


        // Load existing items
        const existingItems = [];
        @foreach($order->items as $item)
            @php
                $vatType = $item->vat_type ?? 'no_vat';
                if ($vatType === 'vat_inclusive') {
                    $vatType = 'inclusive';
                } elseif ($vatType === 'vat_exclusive') {
                    $vatType = 'exclusive';
                }
            @endphp
            existingItems.push({
                itemId: {{ $item->inventory_item_id }},
                itemName: '{{ addslashes($item->inventoryItem->name ?? 'N/A') }}',
                itemCode: '{{ addslashes($item->inventoryItem->code ?? 'N/A') }}',
                quantity: {{ (float) $item->quantity }},
                unitPrice: {{ (float) $item->unit_price }},
                discountAmount: {{ (float) ($item->discount_amount ?? 0) }},
                discountPercentage: {{ (float) ($item->discount_rate ?? 0) }},
                discountType: '{{ $item->discount_type ?? 'percentage' }}',
                description: '{{ addslashes($item->notes ?? '') }}',
                itemVatType: '{{ $vatType }}',
                itemVatRate: {{ (float) ($item->vat_rate ?? 0) }},
                vatAmount: {{ (float) ($item->vat_amount ?? 0) }},
                lineTotal: {{ (float) $item->line_total }}
            });
        @endforeach
        

        
        existingItems.forEach(function(itemData) {
            addExistingItem(itemData);
        });

        // Calculate totals
        calculateTotals();
    }

    function addExistingItem(itemData) {
        itemCounter++;
        
        const vatDisplay = itemData.itemVatType === 'no_vat' ? 'No VAT' : `${itemData.itemVatRate}% (${itemData.itemVatType})`;
        const discountDisplay = itemData.discountType === 'fixed' ? `Fixed: ${itemData.discountAmount.toFixed(2)}` : `${itemData.discountPercentage.toFixed(1)}%`;

        const row = `
            <tr data-item-id="${itemData.itemId}" data-row-id="${itemCounter}">
                <td>
                    <strong>${itemData.itemName}</strong><br>
                    <small class="text-muted">${itemData.itemCode}</small>
                    <input type="hidden" name="items[${itemCounter}][inventory_item_id]" value="${itemData.itemId}">
                    <input type="hidden" name="items[${itemCounter}][notes]" value="${itemData.description}">
                    <input type="hidden" name="items[${itemCounter}][vat_type]" value="${itemData.itemVatType}">
                    <input type="hidden" name="items[${itemCounter}][vat_rate]" value="${itemData.itemVatRate}">
                    <input type="hidden" name="items[${itemCounter}][vat_amount]" value="${itemData.vatAmount || 0}">
                    <input type="hidden" name="items[${itemCounter}][discount_type]" value="${itemData.discountType}">
                    <input type="hidden" name="items[${itemCounter}][discount_rate]" value="${itemData.discountPercentage}">
                    <input type="hidden" name="items[${itemCounter}][line_total]" value="${itemData.lineTotal}">
                </td>
                <td>
                    <input type="number" class="form-control item-quantity" 
                           name="items[${itemCounter}][quantity]" value="${itemData.quantity}" 
                           step="0.01" min="0.01" data-row="${itemCounter}">
                </td>
                <td>
                    <input type="number" class="form-control item-price" 
                           name="items[${itemCounter}][unit_price]" value="${itemData.unitPrice}" 
                           step="0.01" min="0" data-row="${itemCounter}">
                </td>
                <td>
                    <input type="number" class="form-control item-discount" 
                           name="items[${itemCounter}][discount_amount]" value="${itemData.discountAmount}" 
                           step="0.01" min="0" data-row="${itemCounter}">
                    <small class="text-muted">${discountDisplay}</small>
                </td>
                <td>
                    <small class="text-muted">${vatDisplay}</small>
                </td>
                <td>
                    <span class="item-total">${itemData.lineTotal.toFixed(2)}</span>
                </td>
                <td>
                    <button type="button" class="btn btn-outline-danger btn-sm remove-item">
                        <i class="bx bx-trash"></i>
                    </button>
                </td>
                <td></td>
            </tr>
        `;

        $('#items-tbody').append(row);
    }

    function resetItemModal() {
        $('#modal_item_id').val('').trigger('change');
        $('#modal_quantity').val(1);
        $('#modal_unit_price').val(0);
        $('#modal_discount_type').val('fixed');
        $('#modal_discount_value').val(0);
        $('#modal_description').val('');
        $('#modal_item_vat_type').val('no_vat');
        $('#modal_item_vat_rate').val(18);
        $('#modal_item_total_preview').text('0.00');
        $('#modal_discount_preview').text('0.00');
        updateDiscountInputLabel();
    }

    function updateDiscountInputLabel() {
        const discountType = $('#modal_discount_type').val();
        const unit = discountType === 'percent' ? '%' : 'Amount';
        $('#discount-unit').text(unit);
        const maxAttr = discountType === 'percent' ? 100 : null;
        $('#modal_discount_value').attr('max', maxAttr);
    }

    function calculateModalItemTotal() {
        const quantity = parseFloat($('#modal_quantity').val()) || 0;
        const unitPrice = parseFloat($('#modal_unit_price').val()) || 0;
        const discountType = $('#modal_discount_type').val();
        const discountValue = parseFloat($('#modal_discount_value').val()) || 0;
        const vatType = $('#modal_item_vat_type').val();
        const vatRate = parseFloat($('#modal_item_vat_rate').val()) || 0;
        
        const baseAmount = quantity * unitPrice;
        let discountAmount = 0;
        
        if (discountType === 'percent') {
            discountAmount = baseAmount * (discountValue / 100);
        } else {
            discountAmount = discountValue;
        }
        
        let lineTotal = baseAmount - discountAmount;
        
        if (vatType === 'inclusive' && vatRate > 0) {
            // VAT is included, no additional calculation needed for display
        } else if (vatType === 'exclusive' && vatRate > 0) {
            lineTotal += lineTotal * (vatRate / 100);
        }
        
        $('#modal_item_total_preview').text(lineTotal.toFixed(2));
        $('#modal_discount_preview').text(discountAmount.toFixed(2));
    }

    function formatItemOption(item) {
        if (!item.id) {
            return item.text;
        }
        
        const $item = $(item.element);
        const stock = $item.data('stock');
        const code = $item.data('code');
        const price = $item.data('price');
        
        return $(`
            <div>
                <strong>${item.text.split(' (')[0]}</strong>
                <br>
                <small class="text-muted">Code: ${code} | Price: ${price} | Stock: ${stock}</small>
            </div>
        `);
    }

    function formatItemSelection(item) {
        return item.text;
    }

    function displayValidationErrors(errors) {
        // Clear previous errors
        $('.is-invalid').removeClass('is-invalid');
        $('.invalid-feedback').empty();

        // Display new errors
        $.each(errors, function(field, messages) {
            const input = $(`[name="${field}"]`);
            input.addClass('is-invalid');
            input.siblings('.invalid-feedback').text(messages[0]);
        });
    }
});
</script>
@endpush
