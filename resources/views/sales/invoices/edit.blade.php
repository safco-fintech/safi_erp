@extends('layouts.main')

@section('title', 'Edit Sales Invoice')

@section('content')
<div class="page-wrapper">
    <div class="page-content">
        <x-breadcrumbs-with-icons :links="[
            ['label' => 'Dashboard', 'url' => route('dashboard'), 'icon' => 'bx bx-home'],
            ['label' => 'Sales', 'url' => route('sales.index'), 'icon' => 'bx bx-store'],
            ['label' => 'Sales Invoices', 'url' => route('sales.invoices.index'), 'icon' => 'bx bx-receipt'],
            ['label' => 'Edit Invoice', 'url' => '#', 'icon' => 'bx bx-edit']
        ]" />
                                <h6 class="mb-0 text-uppercase">EDIT SALES INVOICE</h6>
        <hr />

        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="bx bx-receipt me-2"></i>New Sales Invoice</h5>
                    </div>
                    <div class="card-body">
                <form id="invoice-form" method="POST" action="{{ route('sales.invoices.update', $invoice->encoded_id) }}">
                    @method('PUT')
                            @csrf
                    <input type="hidden" name="withholding_tax_rate" id="withholding_tax_rate_input" value="0">
                    <input type="hidden" name="withholding_tax_type" id="withholding_tax_type_input" value="percentage">
                            <div class="row">
                        <!-- Customer Information -->
                                <div class="col-md-6">
                                    <div class="mb-3">
                                <label for="customer_id" class="form-label">Customer <span class="text-danger">*</span></label>
                                <select class="form-select select2-single" id="customer_id" name="customer_id" required>
                                            <option value="">Select Customer</option>
                                            @foreach($customers as $customer)
                                            <option value="{{ $customer->id }}" {{ old('customer_id', $invoice->customer_id) == $customer->id ? 'selected' : '' }}>
                                                {{ $customer->name }} - {{ $customer->phone }}
                                            </option>
                                            @endforeach
                                        </select>
                                <div class="invalid-feedback"></div>
                                    </div>
                                </div>

                        <div class="col-md-3">
                                    <div class="mb-3">
                                <label for="invoice_date" class="form-label">Invoice Date <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="invoice_date" name="invoice_date" 
                                       value="{{ old('invoice_date', $invoice->invoice_date->format('Y-m-d')) }}" required>
                                <div class="invalid-feedback"></div>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="due_date" class="form-label">Due Date <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="due_date" name="due_date" 
                                       value="{{ old('due_date', $invoice->due_date->format('Y-m-d')) }}" required>
                                <div class="invalid-feedback"></div>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="sales_order_id" class="form-label">Sales Order</label>
                                        <select class="form-select select2-single" id="sales_order_id" name="sales_order_id">
                                            <option value="">Select Sales Order (Optional)</option>
                                            @foreach($salesOrders as $order)
                                                <option value="{{ $order->id }}" {{ old('sales_order_id', $invoice->sales_order_id) == $order->id ? 'selected' : '' }}>{{ $order->order_number }} - {{ $order->customer->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="currency" class="form-label">Currency</label>
                                        <select class="form-select" id="currency" name="currency">
                                            @php $currencies = app(\App\Services\ExchangeRateService::class)->getSupportedCurrencies(); @endphp
                                            @foreach($currencies as $code => $label)
                                                <option value="{{ $code }}" {{ old('currency', $invoice->currency ?? 'TZS') == $code ? 'selected' : '' }}>{{ $label }} ({{ $code }})</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="exchange_rate" class="form-label">Exchange Rate</label>
                                        <input type="number" class="form-control" id="exchange_rate" name="exchange_rate" value="{{ old('exchange_rate', number_format($invoice->exchange_rate ?? 1, 6, '.', '')) }}" step="0.000001" min="0.000001">
                                        <small class="text-muted">Rate relative to TZS</small>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                <label for="payment_terms" class="form-label">Payment Terms <span class="text-danger">*</span></label>
                                        <select class="form-select" id="payment_terms" name="payment_terms" required>
                                            <option value="immediate" {{ old('payment_terms', $invoice->payment_terms) == 'immediate' ? 'selected' : '' }}>Immediate</option>
                                            <option value="net_15" {{ old('payment_terms', $invoice->payment_terms) == 'net_15' ? 'selected' : '' }}>Net 15</option>
                                    <option value="net_30" {{ old('payment_terms', $invoice->payment_terms) == 'net_30' ? 'selected' : '' }}>Net 30</option>
                                            <option value="net_45" {{ old('payment_terms', $invoice->payment_terms) == 'net_45' ? 'selected' : '' }}>Net 45</option>
                                            <option value="net_60" {{ old('payment_terms', $invoice->payment_terms) == 'net_60' ? 'selected' : '' }}>Net 60</option>
                                    <option value="custom" {{ old('payment_terms', $invoice->payment_terms) == 'custom' ? 'selected' : '' }}>Custom</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                    <!-- Payment Days -->
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                <label for="payment_days" class="form-label">Payment Days <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" id="payment_days" name="payment_days" 
                                       value="{{ old('payment_days', $invoice->payment_days) }}" min="0" required>
                                <div class="invalid-feedback"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Payment Terms Configuration -->
                    <div class="row mt-3">
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h6 class="mb-0">Early Payment Discount</h6>
                                </div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <div class="form-check">
                                            <input type="hidden" name="early_payment_discount_enabled" value="0">
                                            <input class="form-check-input" type="checkbox" id="early_payment_discount_enabled" name="early_payment_discount_enabled" value="1" {{ $invoice->early_payment_discount_enabled ? 'checked' : '' }}>
                                            <label class="form-check-label" for="early_payment_discount_enabled">
                                                Early payment discount
                                            </label>
                                        </div>
                                    </div>
                                    <div id="early_payment_discount_fields" style="{{ $invoice->early_payment_discount_enabled ? '' : 'display: none;' }}">
                                        <div class="row">
                                            <div class="col-md-4">
                                                <label for="early_payment_discount_type" class="form-label">Type</label>
                                                <select class="form-select" id="early_payment_discount_type" name="early_payment_discount_type">
                                                    <option value="percentage" {{ ($invoice->early_payment_discount_type ?? 'percentage') == 'percentage' ? 'selected' : '' }}>Percentage</option>
                                                    <option value="fixed" {{ ($invoice->early_payment_discount_type ?? 'percentage') == 'fixed' ? 'selected' : '' }}>Fixed Amount</option>
                                                </select>
                                            </div>
                                            <div class="col-md-4">
                                                <label for="early_payment_discount_rate" class="form-label">Rate/Amount</label>
                                                <div class="input-group">
                                                    <input type="number" class="form-control" id="early_payment_discount_rate" name="early_payment_discount_rate" 
                                                           value="{{ $invoice->early_payment_discount_rate ?? 0 }}" step="0.01" min="0" placeholder="0">
                                                    <span class="input-group-text" id="early-discount-unit">{{ ($invoice->early_payment_discount_type ?? 'percentage') == 'percentage' ? '%' : 'TSh' }}</span>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <label for="early_payment_days" class="form-label">If paid within</label>
                                                <div class="input-group">
                                                    <input type="number" class="form-control" id="early_payment_days" name="early_payment_days" 
                                                           value="{{ $invoice->early_payment_days ?? 0 }}" min="0" placeholder="0">
                                                    <span class="input-group-text">days</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h6 class="mb-0">Late Payment Fees</h6>
                                </div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <div class="form-check">
                                            <input type="hidden" name="late_payment_fees_enabled" value="0">
                                            <input class="form-check-input" type="checkbox" id="late_payment_fees_enabled" name="late_payment_fees_enabled" value="1" {{ $invoice->late_payment_fees_enabled ? 'checked' : '' }}>
                                            <label class="form-check-label" for="late_payment_fees_enabled">
                                                Late payment fees
                                            </label>
                                        </div>
                                    </div>
                                    <div id="late_payment_fees_fields" style="{{ $invoice->late_payment_fees_enabled ? '' : 'display: none;' }}">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <label for="late_payment_fees_type" class="form-label">Type</label>
                                                <select class="form-select" id="late_payment_fees_type" name="late_payment_fees_type">
                                                    <option value="monthly" {{ ($invoice->late_payment_fees_type ?? 'monthly') == 'monthly' ? 'selected' : '' }}>Charge monthly</option>
                                                    <option value="one_time" {{ ($invoice->late_payment_fees_type ?? 'monthly') == 'one_time' ? 'selected' : '' }}>One-time charge</option>
                                                </select>
                                            </div>
                                            <div class="col-md-6">
                                                <label for="late_payment_fees_rate" class="form-label">Rate</label>
                                                <div class="input-group">
                                                    <input type="number" class="form-control" id="late_payment_fees_rate" name="late_payment_fees_rate" 
                                                           value="{{ $invoice->late_payment_fees_rate ?? 0 }}" step="0.01" min="0" placeholder="0">
                                                    <span class="input-group-text">%</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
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
                                        <!-- Items will be added here dynamically -->
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <td colspan="4" class="text-end"><strong>Subtotal:</strong></td>
                                            <td><strong id="subtotal">{{ number_format($invoice->subtotal, 2) }}</strong></td>
                                            <td></td>
                                            <td></td>
                                        </tr>
                                        <input type="hidden" name="subtotal" id="subtotal-input" value="{{ $invoice->subtotal }}">
                                        <tr id="vat-row" style="display: none;">
                                            <td colspan="4" class="text-end"><strong>VAT Amount:</strong></td>
                                            <td><strong id="vat-amount">{{ number_format($invoice->vat_amount, 2) }}</strong></td>
                                            <td></td>
                                            <td></td>
                                        </tr>
                                        <input type="hidden" name="vat_amount" id="vat-amount-input" value="{{ $invoice->vat_amount }}">
                                        <tr id="withholding-tax-row" style="display: none;">
                                            <td colspan="4" class="text-end"><strong>Withholding Tax (<span id="withholding-tax-rate-display">0</span>%):</strong></td>
                                            <td><strong id="withholding-tax-amount">{{ number_format($invoice->withholding_tax_amount, 2) }}</strong></td>
                                            <td></td>
                                            <td></td>
                                        </tr>
                                        <input type="hidden" name="withholding_tax_amount" id="withholding-tax-amount-input" value="{{ $invoice->withholding_tax_amount }}">
                                        <tr>
                                            <td colspan="4" class="text-end"><strong>Discount:</strong></td>
                                            <td>
                                                <input type="number" class="form-control" id="discount_amount" name="discount_amount" 
                                                       value="{{ $invoice->discount_amount ?? 0 }}" step="0.01" min="0" placeholder="0.00">
                                            </td>
                                            <td></td>
                                            <td></td>
                                        </tr>
                                        <tr class="table-info">
                                            <td colspan="4" class="text-end"><strong>Total Amount:</strong></td>
                                            <td><strong id="total-amount">{{ number_format($invoice->total_amount, 2) }}</strong></td>
                                            <td></td>
                                            <td></td>
                                        </tr>
                                        <input type="hidden" name="total_amount" id="total-amount-input" value="{{ $invoice->total_amount }}">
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
                                            <input class="form-check-input" type="checkbox" id="withholding_tax_enabled" name="withholding_tax_enabled" value="1" {{ $invoice->withholding_tax_rate > 0 ? 'checked' : '' }}>
                                            <label class="form-check-label" for="withholding_tax_enabled">
                                                Apply Withholding Tax
                                            </label>
                                        </div>
                                    </div>
                                    <div id="withholding_tax_fields" style="{{ $invoice->withholding_tax_rate > 0 ? '' : 'display: none;' }}">
                                        <div class="mb-3">
                                            <label for="withholding_tax_rate" class="form-label">Withholding Tax Rate (%)</label>
                                            <input type="number" class="form-control" id="withholding_tax_rate" name="withholding_tax_rate" 
                                                   value="{{ $invoice->withholding_tax_rate ?? 5 }}" min="0" max="100" step="0.01">
                                        </div>
                                        <div class="mb-3">
                                            <label for="withholding_tax_type" class="form-label">Withholding Tax Type</label>
                                            <select class="form-select" id="withholding_tax_type" name="withholding_tax_type">
                                                <option value="percentage" {{ ($invoice->withholding_tax_type ?? 'percentage') == 'percentage' ? 'selected' : '' }}>Percentage of Subtotal</option>
                                                <option value="fixed" {{ ($invoice->withholding_tax_type ?? 'percentage') == 'fixed' ? 'selected' : '' }}>Fixed Amount</option>
                                        </select>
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
                                          placeholder="Additional notes for this invoice...">{{ old('notes', $invoice->notes) }}</textarea>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="terms_conditions" class="form-label">Terms & Conditions</label>
                                <textarea class="form-control" id="terms_conditions" name="terms_conditions" rows="4" 
                                          placeholder="Terms and conditions...">{{ old('terms_conditions', $invoice->terms_conditions) }}</textarea>
                                    </div>
                                </div>
                            </div>

                    <!-- Action Buttons -->
                    <div class="d-flex gap-2 justify-content-end">
                        <a href="{{ route('sales.invoices.index') }}" class="btn btn-outline-secondary">
                                    <i class="bx bx-x me-1"></i>Cancel
                                </a>
                        <button type="submit" class="btn btn-primary" id="submit-btn">
                            <i class="bx bx-check me-1"></i>Update Invoice
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
                                        @error('payment_terms') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                    </div>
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


@push('scripts')
<script>
$(document).ready(function() {
    // Initialize item counter
    let itemCounter = {{ count($invoice->items) }};
    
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
            
            // Set max quantity to available stock
            const availableStock = selectedOption.data('stock');
            $('#modal_quantity').attr('max', availableStock);
            
            // Show stock information
            const itemName = selectedOption.data('name');
            if (availableStock <= 0) {
                alert(`Warning: ${itemName} is out of stock!`);
            } else if (availableStock <= 10) {
                alert(`Warning: ${itemName} has low stock (${availableStock} available)`);
            }
            
            calculateModalLineTotal();
        }
    });

    // Validate quantity against stock
    $('#modal_quantity').on('input', function() {
        const selectedOption = $('#modal_item_id option:selected');
        if (selectedOption.val()) {
            const availableStock = selectedOption.data('stock');
            const enteredQuantity = parseFloat($(this).val()) || 0;
            
            if (enteredQuantity > availableStock) {
                $(this).addClass('is-invalid');
                $(this).next('.invalid-feedback').remove();
                $(this).after(`<div class="invalid-feedback">Quantity cannot exceed available stock (${availableStock})</div>`);
            } else {
                $(this).removeClass('is-invalid');
                $(this).next('.invalid-feedback').remove();
            }
        }
        calculateModalLineTotal();
    });

    // Calculate modal line total on input change
    $('#modal_quantity, #modal_unit_price, #modal_vat_rate').on('input', function() {
        calculateModalLineTotal();
    });

    // Removed discount type change handler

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
    $(document).on('input', '.item-quantity, .item-price, #discount_amount, #withholding_tax_rate', function() {
        const row = $(this).data('row');
        if (row) {
            updateRowTotal(row);
        }
        calculateTotals();
    });

    // Handle payment terms change
    $('#payment_terms').change(function() {
        const terms = $(this).val();
        let days = 30;
        
        switch(terms) {
            case 'immediate':
                days = 0;
                break;
            case 'net_15':
                days = 15;
                break;
            case 'net_30':
                days = 30;
                break;
            case 'net_45':
                days = 45;
                break;
            case 'net_60':
                days = 60;
                break;
            case 'custom':
                // Keep current value for custom
                return;
        }
        
        $('#payment_days').val(days);
        updateDueDate();
    });

    // Update due date when invoice date or payment days change
    $('#invoice_date, #payment_days').change(function() {
        updateDueDate();
    });

    // Handle withholding tax checkbox
    $('#withholding_tax_enabled').change(function() {
        if ($(this).is(':checked')) {
            $('#withholding_tax_fields').show();
            $('#withholding_tax_rate').val(5); // Set default 5%
            $('#withholding_tax_rate_input').val(5);
            $('#withholding_tax_type_input').val($('#withholding_tax_type').val());
        } else {
            $('#withholding_tax_fields').hide();
            $('#withholding_tax_rate_input').val(0);
        }
        calculateTotals();
    });

    // Sync withholding tax settings
    $('#withholding_tax_rate, #withholding_tax_type').on('input change', function() {
        if ($('#withholding_tax_enabled').is(':checked')) {
            $('#withholding_tax_rate_input').val($('#withholding_tax_rate').val());
            $('#withholding_tax_type_input').val($('#withholding_tax_type').val());
        }
        calculateTotals();
    });

    // Early Payment Discount functionality
    $('#early_payment_discount_enabled').change(function() {
        if ($(this).is(':checked')) {
            $('#early_payment_discount_fields').show();
        } else {
            $('#early_payment_discount_fields').hide();
        }
    });

    // Early Payment Discount Type change
    $('#early_payment_discount_type').change(function() {
        const type = $(this).val();
        if (type === 'percentage') {
            $('#early-discount-unit').text('%');
        } else {
            $('#early-discount-unit').text('TSh');
        }
    });

    // Late Payment Fees functionality
    $('#late_payment_fees_enabled').change(function() {
        if ($(this).is(':checked')) {
            $('#late_payment_fees_fields').show();
        } else {
            $('#late_payment_fees_fields').hide();
        }
    });

    // Handle discount amount changes
    // Total discount is now calculated automatically from item discounts
    // No need for input event listener since it's readonly

    // Form submission
    $('#invoice-form').submit(function(e) {
        e.preventDefault();
        
        if ($('#items-tbody tr').length === 0) {
            Swal.fire('Error', 'Please add at least one item to the invoice', 'error');
            return;
        }

        const formData = new FormData(this);
        const submitBtn = $('#submit-btn');
        
        // Debug: Log form data
        console.log('Form data being sent:');
        console.log('Form action:', this.action);
        console.log('Form method:', this.method);
        console.log('Items count:', $('#items-tbody tr').length);
        
        for (let [key, value] of formData.entries()) {
            console.log(key + ': ' + value);
        }
        
        submitBtn.prop('disabled', true).html('<i class="spinner-border spinner-border-sm me-1"></i>Updating...');

        $.ajax({
            url: '{{ route("sales.invoices.update", $invoice->encoded_id) }}',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                console.log('Success response:', response);
                if (response.success) {
                    Swal.fire({
                        title: 'Success!',
                        text: response.message,
                        icon: 'success',
                        confirmButtonText: 'OK'
                    }).then(() => {
                        if (response.redirect_url) {
                            window.location.href = response.redirect_url;
                        } else {
                            window.location.href = '{{ route("sales.invoices.index") }}';
                        }
                    });
                } else {
                    Swal.fire('Error', response.message, 'error');
                }
            },
            error: function(xhr) {
                console.log('Error response:', xhr);
                console.log('Status:', xhr.status);
                console.log('Response:', xhr.responseText);
                
                if (xhr.status === 422) {
                    const errors = xhr.responseJSON?.errors;
                    console.log('Validation errors:', errors);
                    displayValidationErrors(errors);
                    Swal.fire('Validation Error', 'Please check the form for errors', 'error');
                } else if (xhr.status === 500) {
                    console.error('Server error:', xhr.responseText);
                    Swal.fire('Server Error', 'An internal server error occurred. Please try again later.', 'error');
                } else {
                    console.error('Unexpected error:', xhr.status, xhr.responseText);
                    Swal.fire('Error', 'Something went wrong. Please try again.', 'error');
                }
            },
            complete: function() {
                submitBtn.prop('disabled', false).html('<i class="bx bx-check me-1"></i>Update Invoice');
            }
        });
    });

    function updateDueDate() {
        const invoiceDate = $('#invoice_date').val();
        const paymentDays = parseInt($('#payment_days').val()) || 0;
        
        if (invoiceDate) {
            const dueDate = new Date(invoiceDate);
            dueDate.setDate(dueDate.getDate() + paymentDays);
            $('#due_date').val(dueDate.toISOString().split('T')[0]);
        }
    }

    function resetModalForm() {
        $('#modal_item_id').val('').trigger('change');
        $('#modal_quantity').val(1);
        $('#modal_unit_price').val('');
        $('#modal_vat_rate').val(18);
        $('#modal_vat_type').val('no_vat');
        $('#modal_notes').val('');
    }

    function calculateModalLineTotal() {
        const quantity = parseFloat($('#modal_quantity').val()) || 0;
        const unitPrice = parseFloat($('#modal_unit_price').val()) || 0;
        const vatRate = parseFloat($('#modal_vat_rate').val()) || 0;
        const vatType = $('#modal_vat_type').val();

        let subtotal = quantity * unitPrice;
        let vatAmount = 0;
        let lineTotal = 0;

        if (vatType === 'no_vat') {
            vatAmount = 0;
            lineTotal = subtotal;
        } else if (vatType === 'exclusive') {
            vatAmount = subtotal * (vatRate / 100);
            lineTotal = subtotal + vatAmount;
        } else {
            // VAT inclusive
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

        // Check stock availability
        const selectedOption = $('#modal_item_id option:selected');
        const availableStock = selectedOption.data('stock');
        
        if (quantity > availableStock) {
            Swal.fire('Error', `Insufficient stock for ${selectedOption.data('name')}. Available: ${availableStock}, Requested: ${quantity}`, 'error');
            return;
        }

        let subtotal = quantity * unitPrice;
        let vatAmount = 0;
        let lineTotal = 0;

        if (vatType === 'no_vat') {
            vatAmount = 0;
            lineTotal = subtotal;
        } else if (vatType === 'exclusive') {
            vatAmount = subtotal * (vatRate / 100);
            lineTotal = subtotal + vatAmount;
        } else {
            // VAT inclusive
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
                    <input type="hidden" name="items[${itemCounter}][discount_type]" value="percentage">
                    <input type="hidden" name="items[${itemCounter}][discount_rate]" value="0">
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
                    <small class="text-muted">${(vatType === 'no_vat') ? 'No VAT' : ((vatType === 'exclusive' ? 'Exclusive' : 'Inclusive') + ' (' + vatRate + '%) - ' + vatAmount.toFixed(2))}</small>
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

        let subtotal = quantity * unitPrice;
        let vatAmount = 0;
        let lineTotal = 0;

        if (itemVatType === 'no_vat') {
            vatAmount = 0;
            lineTotal = subtotal;
        } else if (itemVatType === 'exclusive') {
            vatAmount = subtotal * (itemVatRate / 100);
            lineTotal = subtotal + vatAmount;
        } else {
            vatAmount = subtotal * (itemVatRate / (100 + itemVatRate));
            lineTotal = subtotal;
        }

        $(`.item-total`).eq(row).text(lineTotal.toFixed(2));
    }

    function calculateTotals() {
        let subtotal = 0;
        let vatAmount = 0;
        let lineTotalSum = 0;

        $('#items-tbody tr').each(function() {
            const quantity = parseFloat($(this).find('.item-quantity').val()) || 0;
            const unitPrice = parseFloat($(this).find('.item-price').val()) || 0;
            const itemVatType = $(this).find('input[name*="[vat_type]"]').val();
            const itemVatRate = parseFloat($(this).find('input[name*="[vat_rate]"]').val()) || 0;

            const rowSubtotal = quantity * unitPrice;
            let rowVatAmount = 0;
            let rowLineTotal = 0;

            if (itemVatType === 'no_vat') {
                rowVatAmount = 0;
                rowLineTotal = rowSubtotal;
            } else if (itemVatType === 'exclusive') {
                rowVatAmount = rowSubtotal * (itemVatRate / 100);
                rowLineTotal = rowSubtotal + rowVatAmount;
            } else {
                // inclusive
                rowVatAmount = rowSubtotal * (itemVatRate / (100 + itemVatRate));
                rowLineTotal = rowSubtotal;
            }

            subtotal += rowSubtotal;
            vatAmount += rowVatAmount;
            lineTotalSum += rowLineTotal;
        });

        // Calculate withholding tax
        const withholdingTaxEnabled = $('#withholding_tax_enabled').is(':checked');
        const withholdingTaxRate = parseFloat($('#withholding_tax_rate').val()) || 0;
        const withholdingTaxType = $('#withholding_tax_type').val();
        let withholdingTaxAmount = 0;

        if (withholdingTaxEnabled && withholdingTaxRate > 0) {
            if (withholdingTaxType === 'percentage') {
                withholdingTaxAmount = subtotal * (withholdingTaxRate / 100);
            } else if (withholdingTaxType === 'fixed') {
                withholdingTaxAmount = withholdingTaxRate;
            }
        }

        // Calculate total discount (from invoice-level discount)
        const totalDiscount = parseFloat($('#discount_amount').val()) || 0;
        
        // Calculate final total using sum of line totals (handles inclusive/exclusive correctly)
        const totalAmount = lineTotalSum - withholdingTaxAmount - totalDiscount;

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

    // Load existing invoice items
    function loadExistingItems() {
        console.log('Loading existing items...');
        console.log('Total items to load:', {{ count($invoice->items) }});
        
        @foreach($invoice->items as $index => $item)
            console.log('Loading item {{ $index }}:', {
                id: {{ $item->inventory_item_id }},
                name: "{{ $item->item_name }}",
                quantity: {{ $item->quantity }},
                unitPrice: {{ $item->unit_price }},
                vatType: "{{ $item->vat_type }}",
                vatRate: {{ $item->vat_rate }},
                discountType: "{{ $item->discount_type ?? 'percentage' }}",
                discountRate: {{ $item->discount_rate ?? 0 }},
                discountAmount: {{ $item->discount_amount ?? 0 }},
                notes: "{{ $item->notes ?? '' }}",
                lineTotal: {{ $item->line_total }}
            });
            
            const item{{ $index }} = {
                id: {{ $item->inventory_item_id }},
                name: "{{ $item->item_name }}",
                quantity: {{ $item->quantity }},
                unitPrice: {{ $item->unit_price }},
                vatType: "{{ $item->vat_type }}",
                vatRate: {{ $item->vat_rate }},
                discountType: "{{ $item->discount_type ?? 'percentage' }}",
                discountRate: {{ $item->discount_rate ?? 0 }},
                discountAmount: {{ $item->discount_amount ?? 0 }},
                notes: "{{ $item->notes ?? '' }}",
                lineTotal: {{ $item->line_total }}
            };
            
            addExistingItemToTable(item{{ $index }}, {{ $index }});
        @endforeach
        
        console.log('Finished loading items. Item counter:', itemCounter);
    }

    function addExistingItemToTable(item, index) {
        console.log('Adding existing item to table:', item, 'at index:', index);
        
        const discountDisplay = item.discountType === 'percentage' ? `${item.discountRate}%` : `TSh ${item.discountRate.toFixed(2)}`;
        const vatDisplay = item.vatType === 'no_vat' ? 'No VAT' : `${item.vatRate}%`;

        const row = `
            <tr>
                <td>
                    <input type="hidden" name="items[${index}][inventory_item_id]" value="${item.id}">
                    <input type="hidden" name="items[${index}][item_name]" value="${item.name}">
                    <input type="hidden" name="items[${index}][vat_type]" value="${item.vatType}">
                    <input type="hidden" name="items[${index}][vat_rate]" value="${item.vatRate}">
                    <input type="hidden" name="items[${index}][discount_type]" value="${item.discountType}">
                    <input type="hidden" name="items[${index}][discount_rate]" value="${item.discountRate}">
                    <input type="hidden" name="items[${index}][notes]" value="${item.notes}">
                    <div class="fw-bold">${item.name}</div>
                    <small class="text-muted">${item.notes || ''}</small>
                </td>
                <td>
                    <input type="number" class="form-control item-quantity" 
                           name="items[${index}][quantity]" value="${item.quantity}" 
                           step="0.01" min="0.01" data-row="${index}">
                </td>
                <td>
                    <input type="number" class="form-control item-price" 
                           name="items[${index}][unit_price]" value="${item.unitPrice}" 
                           step="0.01" min="0" data-row="${index}">
                </td>
                <td>
                    <small class="text-muted">${(item.vatType === 'no_vat') ? 'No VAT' : ((item.vatType === 'exclusive' ? 'Exclusive' : 'Inclusive') + ' (' + item.vatRate + '%) - ' + (item.unitPrice * item.quantity * (item.vatType === 'exclusive' ? (item.vatRate/100) : (item.vatRate/(100+item.vatRate)))).toFixed(2))}</small>
                </td>
                <td>
                    <span class="item-total">${item.lineTotal.toFixed(2)}</span>
                </td>
                <td>
                    <button type="button" class="btn btn-outline-danger btn-sm remove-item">
                        <i class="bx bx-trash"></i>
                    </button>
                </td>
            </tr>
        `;

        $('#items-tbody').append(row);
        itemCounter = Math.max(itemCounter, index + 1);
    }

    // Load existing items and initialize calculations
    loadExistingItems();
    calculateTotals();
});
</script>
@endpush
@endsection 