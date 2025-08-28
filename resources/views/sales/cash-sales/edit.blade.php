@extends('layouts.main')

@section('title', 'Edit Cash Sale')

@section('content')
<div class="page-wrapper">
    <div class="page-content">
        <x-breadcrumbs-with-icons :links="[
            ['label' => 'Dashboard', 'url' => route('dashboard'), 'icon' => 'bx bx-home'],
            ['label' => 'Sales', 'url' => route('sales.index'), 'icon' => 'bx bx-store'],
            ['label' => 'Cash Sales', 'url' => route('sales.cash-sales.index'), 'icon' => 'bx bx-dollar-circle'],
            ['label' => 'Edit Cash Sale', 'url' => '#', 'icon' => 'bx bx-edit']
        ]" />
        <h6 class="mb-0 text-uppercase">EDIT CASH SALE</h6>
        <hr />

        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="bx bx-dollar-circle me-2"></i>Edit Cash Sale</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('sales.cash-sales.update', $cashSale->encoded_id) }}" id="cash-sale-form">
                    @csrf
                    @method('PUT')
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="customer_id" class="form-label">Customer <span class="text-danger">*</span></label>
                                <select class="form-select select2-single" id="customer_id" name="customer_id" required>
                                    <option value="">Select Customer</option>
                                    @foreach($customers as $customer)
                                        <option value="{{ $customer->id }}" 
                                            {{ $cashSale->customer_id == $customer->id ? 'selected' : '' }}
                                            data-encoded-id="{{ $customer->encoded_id }}">
                                            {{ $customer->name }} - {{ $customer->phone }}
                                        </option>
                                    @endforeach
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="sale_date" class="form-label">Sale Date <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="sale_date" name="sale_date" 
                                       value="{{ $cashSale->sale_date->format('Y-m-d') }}" required>
                                <div class="invalid-feedback"></div>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="payment_method" class="form-label">Payment Method <span class="text-danger">*</span></label>
                                <select class="form-select" id="payment_method" name="payment_method" required>
                                    <option value="cash" {{ $cashSale->payment_method == 'cash' ? 'selected' : '' }}>Cash</option>
                                    <option value="bank" {{ $cashSale->payment_method == 'bank' ? 'selected' : '' }}>Bank</option>
                                    <option value="cash_deposit" {{ $cashSale->payment_method == 'cash_deposit' ? 'selected' : '' }}>Cash Deposit</option>
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="currency" class="form-label">Currency</label>
                                <select class="form-select" id="currency" name="currency">
                                    @php $currencies = app(\App\Services\ExchangeRateService::class)->getSupportedCurrencies(); @endphp
                                    @foreach($currencies as $code => $label)
                                        <option value="{{ $code }}" {{ old('currency', $cashSale->currency ?? 'TZS') == $code ? 'selected' : '' }}>{{ $label }} ({{ $code }})</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="exchange_rate" class="form-label">Exchange Rate</label>
                                <input type="number" class="form-control" id="exchange_rate" name="exchange_rate" value="{{ old('exchange_rate', number_format($cashSale->exchange_rate ?? 1, 6, '.', '')) }}" step="0.000001" min="0.000001">
                                <small class="text-muted">Rate relative to TZS</small>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3" id="bank_account_section" style="display: {{ $cashSale->payment_method == 'bank' ? 'block' : 'none' }};">
                                <label for="bank_account_id" class="form-label">Bank Account</label>
                                <select class="form-select select2-single" id="bank_account_id" name="bank_account_id">
                                    <option value="">Select Bank Account</option>
                                    @foreach($bankAccounts as $bankAccount)
                                        <option value="{{ $bankAccount->id }}" 
                                            {{ $cashSale->bank_account_id == $bankAccount->id ? 'selected' : '' }}>
                                            {{ $bankAccount->name }} ({{ $bankAccount->account_number }})
                                        </option>
                                    @endforeach
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="mb-3" id="cash_deposit_section" style="display: {{ $cashSale->payment_method == 'cash_deposit' ? 'block' : 'none' }};">
                                <label for="cash_deposit_id" class="form-label">Customer Account</label>
                                <select class="form-select select2-single" id="cash_deposit_id" name="cash_deposit_id">
                                    <option value="">Select Customer Account</option>
                                    @if($cashSale->cashDeposit)
                                        <option value="{{ $cashSale->cash_deposit_id }}" selected>
                                            {{ $cashSale->cashDeposit->type->name }} - TZS {{ number_format($cashSale->cashDeposit->amount, 2) }}
                                        </option>
                                    @elseif($cashSale->payment_method == 'cash_deposit' && $cashSale->cash_deposit_id === null)
                                        <option value="customer_balance" selected>
                                            Customer Balance - TZS {{ number_format($cashSale->customer->complete_account_balance, 2) }}
                                        </option>
                                    @endif
                                </select>
                                <small class="text-muted">Select a customer first to see their account and balance</small>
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
                                            <th width="25%">Item</th>
                                            <th width="15%">Quantity</th>
                                            <th width="15%">Unit Price</th>
                                            <th width="15%">VAT</th>
                                            <th width="15%">Total</th>
                                            <th width="10%">Action</th>
                                            <th width="5%"></th>
                                        </tr>
                                    </thead>
                                    <tbody id="items-tbody">
                                        @foreach($cashSale->items as $index => $item)
                                        <tr>
                                            <td>
                                                <input type="hidden" name="items[{{ $index }}][inventory_item_id]" value="{{ $item->inventory_item_id }}">
                                                <input type="hidden" name="items[{{ $index }}][item_name]" value="{{ $item->item_name }}">
                                                <input type="hidden" name="items[{{ $index }}][vat_type]" value="{{ $item->vat_type }}">
                                                <input type="hidden" name="items[{{ $index }}][vat_rate]" value="{{ $item->vat_rate }}">
                                                <input type="hidden" name="items[{{ $index }}][notes]" value="{{ $item->notes }}">
                                                <div class="fw-bold">{{ $item->item_name }}</div>
                                                <small class="text-muted">{{ $item->notes || '' }}</small>
                                            </td>
                                            <td>
                                                <input type="number" class="form-control item-quantity" 
                                                       name="items[{{ $index }}][quantity]" value="{{ $item->quantity }}" 
                                                       step="0.01" min="0.01" data-row="{{ $index }}">
                                            </td>
                                            <td>
                                                <input type="number" class="form-control item-price" 
                                                       name="items[{{ $index }}][unit_price]" value="{{ $item->unit_price }}" 
                                                       step="0.01" min="0" data-row="{{ $index }}">
                                            </td>
                                            <td>
                                                <small class="text-muted">
                                                    @if($item->vat_type == 'no_vat')
                                                        No VAT
                                                    @else
                                                        {{ $item->vat_rate }}%
                                                    @endif
                                                </small>
                                            </td>
                                            <td>
                                                <span class="item-total">{{ number_format($item->total_amount, 2) }}</span>
                                            </td>
                                            <td>
                                                <button type="button" class="btn btn-outline-danger btn-sm remove-item">
                                                    <i class="bx bx-trash"></i>
                                                </button>
                                            </td>
                                            <td></td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <td colspan="4" class="text-end"><strong>Subtotal:</strong></td>
                                            <td><strong id="subtotal">{{ number_format($cashSale->subtotal, 2) }}</strong></td>
                                            <td></td>
                                            <td></td>
                                        </tr>
                                        <input type="hidden" name="subtotal" id="subtotal-input" value="{{ $cashSale->subtotal }}">
                                        <tr id="vat-row" style="display: {{ $cashSale->vat_amount > 0 ? 'table-row' : 'none' }};">
                                            <td colspan="4" class="text-end"><strong>VAT Amount:</strong></td>
                                            <td><strong id="vat-amount">{{ number_format($cashSale->vat_amount, 2) }}</strong></td>
                                            <td></td>
                                            <td></td>
                                        </tr>
                                        <input type="hidden" name="vat_amount" id="vat-amount-input" value="{{ $cashSale->vat_amount }}">
                                        <tr id="withholding-tax-row" style="display: {{ $cashSale->withholding_tax_amount > 0 ? 'table-row' : 'none' }};">
                                            <td colspan="4" class="text-end"><strong>Withholding Tax (<span id="withholding-tax-rate-display">{{ $cashSale->withholding_tax_rate ?? 0 }}</span>%):</strong></td>
                                            <td><strong id="withholding-tax-amount">{{ number_format($cashSale->withholding_tax_amount, 2) }}</strong></td>
                                            <td></td>
                                            <td></td>
                                        </tr>
                                        <input type="hidden" name="withholding_tax_amount" id="withholding-tax-amount-input" value="{{ $cashSale->withholding_tax_amount }}">
                                        <tr>
                                            <td colspan="4" class="text-end"><strong>Total Discount:</strong></td>
                                            <td>
                                                <input type="number" class="form-control" id="discount_amount" name="discount_amount" 
                                                       value="{{ $cashSale->discount_amount }}" step="0.01" min="0" placeholder="0.00">
                                            </td>
                                            <td></td>
                                            <td></td>
                                        </tr>
                                        <tr class="table-info">
                                            <td colspan="5" class="text-end"><strong>Total Amount:</strong></td>
                                            <td><strong id="total-amount">{{ number_format($cashSale->total_amount, 2) }}</strong></td>
                                            <td></td>
                                            <td></td>
                                        </tr>
                                        <input type="hidden" name="total_amount" id="total-amount-input" value="{{ $cashSale->total_amount }}">
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Withholding Tax Settings -->
                    <div class="row mt-4">
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h6 class="mb-0">Withholding Tax Settings</h6>
                                </div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <div class="form-check">
                                            <input type="hidden" name="withholding_tax_enabled" value="0">
                                            <input class="form-check-input" type="checkbox" id="withholding_tax_enabled" name="withholding_tax_enabled" value="1" {{ ($cashSale->withholding_tax_amount > 0 || $cashSale->withholding_tax_rate > 0) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="withholding_tax_enabled">
                                                Apply Withholding Tax
                                            </label>
                                        </div>
                                    </div>
                                    <div id="withholding_tax_fields" style="display: {{ ($cashSale->withholding_tax_amount > 0 || $cashSale->withholding_tax_rate > 0) ? 'block' : 'none' }};">
                                        <div class="mb-3">
                                            <label for="withholding_tax_rate" class="form-label">Withholding Tax Rate (%)</label>
                                            <input type="number" class="form-control" id="withholding_tax_rate" name="withholding_tax_rate" 
                                                   value="{{ $cashSale->withholding_tax_rate ?? 5 }}" min="0" max="100" step="0.01">
                                        </div>

                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Notes and Terms -->
                    <div class="row mt-4">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="notes" class="form-label">Notes</label>
                                <textarea class="form-control" id="notes" name="notes" rows="4" 
                                          placeholder="Additional notes for this cash sale...">{{ $cashSale->notes }}</textarea>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="terms_conditions" class="form-label">Terms & Conditions</label>
                                <textarea class="form-control" id="terms_conditions" name="terms_conditions" rows="4" 
                                          placeholder="Terms and conditions...">{{ $cashSale->terms_conditions }}</textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="d-flex gap-2 justify-content-end">
                        <a href="{{ route('sales.cash-sales.index') }}" class="btn btn-outline-secondary">
                            <i class="bx bx-x me-1"></i>Cancel
                        </a>
                        <button type="submit" class="btn btn-primary" id="submit-btn">
                            <i class="bx bx-check me-1"></i>Update Cash Sale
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
                                data-price="{{ $item->unit_price }}"
                                data-stock="{{ $item->current_stock }}"
                                data-unit="{{ $item->unit_of_measure }}"
                                data-vat-rate="{{ $item->vat_rate ?? 18 }}"
                                data-vat-type="{{ $item->vat_type ?? 'inclusive' }}">
                            {{ $item->name }} ({{ $item->code }}) - Price: {{ number_format($item->unit_price, 2) }} - Stock: {{ $item->current_stock }}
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
                            <label for="modal_vat_type" class="form-label">VAT Type</label>
                            <select class="form-select" id="modal_vat_type">
                                <option value="no_vat">No VAT</option>
                                <option value="inclusive">Inclusive</option>
                                <option value="exclusive">Exclusive</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="modal_vat_rate" class="form-label">VAT Rate (%)</label>
                            <input type="number" class="form-control" id="modal_vat_rate" value="18" step="0.01" min="0">
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="modal_notes" class="form-label">Notes</label>
                    <textarea class="form-control" id="modal_notes" rows="2" placeholder="Optional notes for this item..."></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label">Line Total</label>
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
    // Initialize Select2
    $('.select2-single').select2({
        theme: 'bootstrap-5',
        width: '100%'
    });

    $('.select2-modal').select2({
        theme: 'bootstrap-5',
        width: '100%',
        dropdownParent: $('#itemModal')
    });

    // Initialize customer accounts if payment method is cash_deposit
    if ($('#payment_method').val() === 'cash_deposit') {
        const selectedCustomer = $('#customer_id').find('option:selected');
        const customerId = selectedCustomer.attr('data-encoded-id');
        if (customerId) {
            loadCustomerCashDeposits(customerId);
        }
    }

    // Add item button click
    $('#add-item').click(function() {
        $('#itemModal').modal('show');
        resetModalForm();
    });

    // Item selection in modal
    $('#modal_item_id').change(function() {
        const selectedOption = $(this).find('option:selected');
        if (selectedOption.val()) {
            $('#modal_unit_price').val(selectedOption.data('price'));
            $('#modal_vat_rate').val(selectedOption.data('vat-rate'));
            $('#modal_vat_type').val(selectedOption.data('vat-type'));
            calculateModalLineTotal();
        }
    });

    // Calculate modal line total on input change
    $('#modal_quantity, #modal_unit_price, #modal_vat_rate').on('input', function() {
        calculateModalLineTotal();
    });

    // Add item button in modal
    $('#add-item-btn').click(function() {
        addItemToTable();
    });

    // Remove item
    $(document).on('click', '.remove-item', function() {
        $(this).closest('tr').remove();
        calculateTotals();
    });

    // Recalculate on input change
    $(document).on('input', '.item-quantity, .item-price, .item-discount, #discount_amount, #withholding_tax_rate', function() {
        const row = $(this).data('row');
        if (row) {
            updateRowTotal(row);
        }
        calculateTotals();
    });

    // Handle withholding tax checkbox
    $('#withholding_tax_enabled').change(function() {
        if ($(this).is(':checked')) {
            $('#withholding_tax_fields').show();
            $('#withholding_tax_rate').val(5); // Set default 5%
        } else {
            $('#withholding_tax_fields').hide();
        }
        calculateTotals();
    });

    // Sync withholding tax settings
    $('#withholding_tax_rate').on('input change', function() {
        calculateTotals();
    });

    // Handle discount amount changes
    $(document).on('input', '#discount_amount', function() {
        calculateTotals();
    });

    // Form submission
    $('#cash-sale-form').submit(function(e) {
        e.preventDefault();
        
        if ($('#items-tbody tr').length === 0) {
            Swal.fire('Error', 'Please add at least one item to the cash sale', 'error');
            return;
        }

        const formData = new FormData(this);
        const submitBtn = $('#submit-btn');
        
        submitBtn.prop('disabled', true).html('<i class="spinner-border spinner-border-sm me-1"></i>Updating...');

        $.ajax({
            url: '{{ route("sales.cash-sales.update", $cashSale->encoded_id) }}',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                Swal.fire({
                    title: 'Success!',
                    text: 'Cash sale updated successfully',
                    icon: 'success',
                    confirmButtonText: 'OK'
                }).then((result) => {
                    window.location.href = '{{ route("sales.cash-sales.index") }}';
                });
            },
            error: function(xhr) {
                submitBtn.prop('disabled', false).html('<i class="bx bx-check me-1"></i>Update Cash Sale');
                
                if (xhr.status === 422) {
                    const errors = xhr.responseJSON.errors;
                    displayValidationErrors(errors);
                    Swal.fire('Error', 'Please check the form for errors', 'error');
                } else {
                    Swal.fire('Error', 'An error occurred while updating the cash sale', 'error');
                }
            }
        });
    });

    // Initialize item counter
    let itemCounter = {{ $cashSale->items->count() }};

    function resetModalForm() {
        $('#modal_item_id').val('').trigger('change');
        $('#modal_quantity').val(1);
        $('#modal_unit_price').val('');
        $('#modal_vat_type').val('inclusive');
        $('#modal_vat_rate').val(18);
        $('#modal_notes').val('');
        $('#modal-line-total').text('0.00');
    }

    function calculateModalLineTotal() {
        const quantity = parseFloat($('#modal_quantity').val()) || 0;
        const unitPrice = parseFloat($('#modal_unit_price').val()) || 0;
        const vatRate = parseFloat($('#modal_vat_rate').val()) || 0;
        const vatType = $('#modal_vat_type').val();

        const subtotal = quantity * unitPrice;
        let vatAmount = 0;
        let lineTotal = 0;

        if (vatType === 'no_vat') {
            vatAmount = 0;
            lineTotal = subtotal;
        } else if (vatType === 'exclusive') {
            vatAmount = subtotal * (vatRate / 100);
            lineTotal = subtotal + vatAmount;
        } else {
            vatAmount = subtotal * (vatRate / (100 + vatRate));
            lineTotal = subtotal;
        }

        // Update modal display
        $('#modal-line-total').text(lineTotal.toFixed(2));
    }

    function addItemToTable() {
        const itemId = $('#modal_item_id').val();
        const itemName = $('#modal_item_id option:selected').text();
        const quantity = parseFloat($('#modal_quantity').val()) || 0;
        const unitPrice = parseFloat($('#modal_unit_price').val()) || 0;
        const vatRate = parseFloat($('#modal_vat_rate').val()) || 0;
        const vatType = $('#modal_vat_type').val();
        const notes = $('#modal_notes').val();

        if (!itemId || quantity <= 0 || unitPrice <= 0) {
            Swal.fire('Error', 'Please fill in all required fields correctly', 'error');
            return;
        }
        
        const subtotal = quantity * unitPrice;
        let vatAmount = 0;
        let lineTotal = 0;

        if (vatType === 'no_vat') {
            vatAmount = 0;
            lineTotal = subtotal;
        } else if (vatType === 'exclusive') {
            vatAmount = subtotal * (vatRate / 100);
            lineTotal = subtotal + vatAmount;
        } else {
            vatAmount = subtotal * (vatRate / (100 + vatRate));
            lineTotal = subtotal;
        }
    
        const vatDisplay = vatType === 'no_vat' ? 'No VAT' : `${vatRate}%`;

        const row = `
            <tr>
                <td>
                    <input type="hidden" name="items[${itemCounter}][inventory_item_id]" value="${itemId}">
                    <input type="hidden" name="items[${itemCounter}][item_name]" value="${itemName}">
                    <input type="hidden" name="items[${itemCounter}][vat_type]" value="${vatType}">
                    <input type="hidden" name="items[${itemCounter}][vat_rate]" value="${vatRate}">
                    <input type="hidden" name="items[${itemCounter}][notes]" value="${notes}">
                    <div class="fw-bold">${itemName}</div>
                    <small class="text-muted">${notes || ''}</small>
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
        itemCounter++;
        calculateTotals();
    }

    function updateRowTotal(row) {
        const quantity = parseFloat($(`input[name="items[${row}][quantity]"]`).val()) || 0;
        const unitPrice = parseFloat($(`input[name="items[${row}][unit_price]"]`).val()) || 0;
        const itemVatType = $(`input[name="items[${row}][vat_type]"]`).val();
        const itemVatRate = parseFloat($(`input[name="items[${row}][vat_rate]"]`).val()) || 0;

        const rowSubtotal = quantity * unitPrice;
        let rowVatAmount = 0;

        if (itemVatType === 'no_vat') {
            rowVatAmount = 0;
        } else if (itemVatType === 'exclusive') {
            rowVatAmount = rowSubtotal * (itemVatRate / 100);
        } else {
            rowVatAmount = rowSubtotal * (itemVatRate / (100 + itemVatRate));
        }

        const lineTotal = rowSubtotal + rowVatAmount;
        $(`.item-total`).eq(row).text(lineTotal.toFixed(2));
    }

    function calculateTotals() {
        let subtotal = 0;
        let vatAmount = 0;

        $('#items-tbody tr').each(function() {
            const quantity = parseFloat($(this).find('.item-quantity').val()) || 0;
            const unitPrice = parseFloat($(this).find('.item-price').val()) || 0;
            const itemVatType = $(this).find('input[name*="[vat_type]"]').val();
            const itemVatRate = parseFloat($(this).find('input[name*="[vat_rate]"]').val()) || 0;

            const rowSubtotal = quantity * unitPrice;
            let rowVatAmount = 0;

            if (itemVatType === 'no_vat') {
                rowVatAmount = 0;
            } else if (itemVatType === 'exclusive') {
                rowVatAmount = rowSubtotal * (itemVatRate / 100);
            } else {
                rowVatAmount = rowSubtotal * (itemVatRate / (100 + itemVatRate));
            }

            subtotal += rowSubtotal;
            vatAmount += rowVatAmount;
        });

        // Get invoice-level discount
        const invoiceDiscount = parseFloat($('#discount_amount').val()) || 0;

        // Calculate withholding tax
        const withholdingTaxEnabled = $('#withholding_tax_enabled').is(':checked');
        const withholdingTaxRate = parseFloat($('#withholding_tax_rate').val()) || 0;
        let withholdingTaxAmount = 0;

        if (withholdingTaxEnabled && withholdingTaxRate > 0) {
            withholdingTaxAmount = subtotal * (withholdingTaxRate / 100);
        }
        
        // Calculate final total
        const totalAmount = subtotal + vatAmount - invoiceDiscount - withholdingTaxAmount;

        // Update displays
        $('#subtotal').text(subtotal.toFixed(2));
        $('#subtotal-input').val(subtotal.toFixed(2));
        
        if (vatAmount > 0) {
            $('#vat-row').show();
            $('#vat-amount').text(vatAmount.toFixed(2));
            $('#vat-amount-input').val(vatAmount.toFixed(2));
        } else {
            $('#vat-row').hide();
        }

        if (withholdingTaxEnabled && withholdingTaxAmount > 0) {
            $('#withholding-tax-row').show();
            $('#withholding-tax-amount').text(withholdingTaxAmount.toFixed(2));
            $('#withholding-tax-amount-input').val(withholdingTaxAmount.toFixed(2));
            $('#withholding-tax-rate-display').text(withholdingTaxRate);
        } else {
            $('#withholding-tax-row').hide();
        }

        $('#total-amount').text(totalAmount.toFixed(2));
        $('#total-amount-input').val(totalAmount.toFixed(2));
    }

    function displayValidationErrors(errors) {
        // Clear previous errors
        $('.is-invalid').removeClass('is-invalid');
        $('.invalid-feedback').text('');

        // Check if errors object exists and has properties
        if (!errors || typeof errors !== 'object') {
            console.log('No validation errors to display or invalid errors object:', errors);
            return;
        }

        // Display new errors
        Object.keys(errors).forEach(field => {
            const input = $(`[name="${field}"]`);
            if (input.length) {
                input.addClass('is-invalid');
                input.siblings('.invalid-feedback').text(errors[field][0]);
            }
        });
    }

    // Handle payment method changes
    $('#payment_method').change(function() {
        const selectedMethod = $(this).val();
        
        // Hide all sections first
        $('#bank_account_section, #cash_deposit_section').hide();
        
        // Show relevant section based on selection
        if (selectedMethod === 'bank') {
            $('#bank_account_section').show();
        } else if (selectedMethod === 'cash_deposit') {
            $('#cash_deposit_section').show();
            
            // Load customer account if a customer is already selected
            const selectedCustomer = $('#customer_id').find('option:selected');
            const customerId = selectedCustomer.attr('data-encoded-id');
            if (customerId) {
                loadCustomerCashDeposits(customerId);
            }
        }
    });

    // Handle customer selection for cash deposits
    $('#customer_id').change(function() {
        const selectedOption = $(this).find('option:selected');
        const customerId = selectedOption.attr('data-encoded-id');
        
        if (customerId && $('#payment_method').val() === 'cash_deposit') {
            loadCustomerCashDeposits(customerId);
        }
    });

    // Load customer cash deposits
    function loadCustomerCashDeposits(customerId) {
        console.log('Loading cash deposits for customer:', customerId);
        
        // Store current selection before clearing
        const currentSelection = $('#cash_deposit_id').val();
        console.log('Current selection before loading:', currentSelection);
        
        $.ajax({
            url: `/sales/cash-sales/customer/${customerId}/cash-deposits`,
            type: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            success: function(response) {
                console.log('Cash deposits response:', response);
                const select = $('#cash_deposit_id');
                select.empty();
                select.append('<option value="">Select Customer Account</option>');
                
                if (response.data && response.data.length > 0) {
                    response.data.forEach(function(deposit) {
                        // For customer balance, send a special value to indicate customer balance
                        const depositId = String(deposit.id);
                        const value = depositId.startsWith('customer_balance') ? 'customer_balance' : deposit.id;
                        select.append(`<option value="${value}" data-balance-id="${deposit.id}">${deposit.balance_text}</option>`);
                    });
                    console.log('Added', response.data.length, 'balance options');
                    
                    // Restore current selection if it exists in the new options
                    if (currentSelection) {
                        console.log('Attempting to restore selection:', currentSelection);
                        select.val(currentSelection);
                        console.log('Selection after restore:', select.val());
                    } else {
                        // If no current selection, try to auto-select based on the original cash sale data
                        const originalCashDepositId = '{{ $cashSale->cash_deposit_id }}';
                        const originalPaymentMethod = '{{ $cashSale->payment_method }}';
                        
                        if (originalPaymentMethod === 'cash_deposit') {
                            if (originalCashDepositId === 'null' || originalCashDepositId === '') {
                                // Customer balance was used
                                select.val('customer_balance');
                                console.log('Auto-selected customer_balance');
                            } else {
                                // Specific cash deposit was used
                                select.val(originalCashDepositId);
                                console.log('Auto-selected specific deposit:', originalCashDepositId);
                            }
                        }
                    }
                } else {
                    select.append('<option value="">No customer accounts available</option>');
                    console.log('No customer accounts available');
                }
            },
            error: function(xhr) {
                console.error('Error loading cash deposits:', xhr);
                console.error('Response text:', xhr.responseText);
                const select = $('#cash_deposit_id');
                select.empty();
                select.append('<option value="">Error loading accounts</option>');
            }
        });
    }
});
</script>
@endpush
@endsection 