@extends('layouts.main')

@section('title', 'Edit Proforma - ' . $proforma->proforma_number)

@section('content')
<div class="page-wrapper">
    <div class="page-content">
        <x-breadcrumbs-with-icons :links="[
            ['label' => 'Dashboard', 'url' => route('dashboard'), 'icon' => 'bx bx-home'],
            ['label' => 'Sales', 'url' => route('sales.index'), 'icon' => 'bx bx-shopping-bag'],
            ['label' => 'Proformas', 'url' => route('sales.proformas.index'), 'icon' => 'bx bx-file-blank'],
            ['label' => 'Edit ' . $proforma->proforma_number, 'url' => '#', 'icon' => 'bx bx-edit']
        ]" />
        <h6 class="mb-0 text-uppercase">EDIT PROFORMA</h6>
        <hr />

        <form id="proformaForm" method="POST" action="{{ route('sales.proformas.update', $proforma->id) }}">
            @csrf
            @method('PUT')
            
            <div class="row">
                <div class="col-lg-8">
                    <!-- Proforma Details -->
                    <div class="card">
                        <div class="card-body">
                            <h6 class="text-primary mb-3">Proforma Details</h6>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="customer_id" class="form-label">Customer <span class="text-danger">*</span></label>
                                        <select class="form-select" id="customer_id" name="customer_id" required>
                                            <option value="">Select Customer</option>
                                            @foreach($customers as $customer)
                                                <option value="{{ $customer->id }}" {{ $proforma->customer_id == $customer->id ? 'selected' : '' }}>
                                                    {{ $customer->name }} - {{ $customer->phone ?? 'N/A' }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="proforma_number" class="form-label">Proforma Number</label>
                                        <input type="text" class="form-control" id="proforma_number" value="{{ $proforma->proforma_number }}" readonly>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="proforma_date" class="form-label">Proforma Date <span class="text-danger">*</span></label>
                                        <input type="date" class="form-control" id="proforma_date" name="proforma_date" value="{{ $proforma->proforma_date->format('Y-m-d') }}" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="valid_until" class="form-label">Valid Until <span class="text-danger">*</span></label>
                                        <input type="date" class="form-control" id="valid_until" name="valid_until" value="{{ $proforma->valid_until->format('Y-m-d') }}" required>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Proforma Items -->
                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="text-primary mb-0">Proforma Items</h6>
                                <button type="button" class="btn btn-primary btn-sm" onclick="addItem()">
                                    <i class="bx bx-plus"></i> Add Item
                                </button>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-bordered" id="itemsTable">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Item</th>
                                            <th width="100">Quantity</th>
                                            <th width="120">Unit Price</th>
                                            <th width="80">VAT %</th>
                                            <th width="80">Discount %</th>
                                            <th width="120">Line Total</th>
                                            <th width="60">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody id="itemsTableBody">
                                        @foreach($proforma->items as $index => $item)
                                            <tr class="item-row" data-index="{{ $index }}">
                                                <td>
                                                    <select class="form-select item-select" name="items[{{ $index }}][inventory_item_id]" required>
                                                        <option value="">Select Item</option>
                                                        @foreach($inventoryItems as $inventoryItem)
                                                            <option value="{{ $inventoryItem->id }}" 
                                                                data-price="{{ $inventoryItem->unit_price }}"
                                                                data-stock="{{ $inventoryItem->current_stock }}"
                                                                {{ $item->inventory_item_id == $inventoryItem->id ? 'selected' : '' }}>
                                                                {{ $inventoryItem->name }} ({{ $inventoryItem->code }})
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                    <input type="hidden" name="items[{{ $index }}][item_name]" value="{{ $item->item_name }}">
                                                    <input type="hidden" name="items[{{ $index }}][item_code]" value="{{ $item->item_code }}">
                                                </td>
                                                <td>
                                                    <input type="number" class="form-control quantity" name="items[{{ $index }}][quantity]" 
                                                        value="{{ $item->quantity }}" min="0.01" step="0.01" required>
                                                </td>
                                                <td>
                                                    <input type="number" class="form-control unit-price" name="items[{{ $index }}][unit_price]" 
                                                        value="{{ $item->unit_price }}" min="0" step="0.01" required>
                                                </td>
                                                <td>
                                                    <input type="number" class="form-control vat-rate" name="items[{{ $index }}][vat_rate]" 
                                                        value="{{ $item->vat_rate }}" min="0" max="100" step="0.01">
                                                </td>
                                                <td>
                                                    <input type="number" class="form-control discount-rate" name="items[{{ $index }}][discount_rate]" 
                                                        value="{{ $item->discount_rate }}" min="0" max="100" step="0.01">
                                                </td>
                                                <td>
                                                    <input type="text" class="form-control line-total" name="items[{{ $index }}][line_total]" 
                                                        value="{{ $item->line_total }}" readonly>
                                                </td>
                                                <td>
                                                    <button type="button" class="btn btn-danger btn-sm" onclick="removeItem(this)">
                                                        <i class="bx bx-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Notes and Terms -->
                    <div class="card">
                        <div class="card-body">
                            <h6 class="text-primary mb-3">Additional Information</h6>
                            <div class="mb-3">
                                <label for="notes" class="form-label">Notes</label>
                                <textarea class="form-control" id="notes" name="notes" rows="3">{{ $proforma->notes }}</textarea>
                            </div>
                            <div class="mb-3">
                                <label for="terms_conditions" class="form-label">Terms & Conditions</label>
                                <textarea class="form-control" id="terms_conditions" name="terms_conditions" rows="3">{{ $proforma->terms_conditions }}</textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <!-- Summary -->
                    <div class="card">
                        <div class="card-body">
                            <h6 class="text-primary mb-3">Summary</h6>
                            <div class="mb-3">
                                <label for="vat_type" class="form-label">VAT Type</label>
                                <select class="form-select" id="vat_type" name="vat_type">
                                    <option value="no_vat" {{ $proforma->vat_type == 'no_vat' ? 'selected' : '' }}>No VAT</option>
                                    <option value="inclusive" {{ $proforma->vat_type == 'inclusive' ? 'selected' : '' }}>VAT Inclusive</option>
                                    <option value="exclusive" {{ $proforma->vat_type == 'exclusive' ? 'selected' : '' }}>VAT Exclusive</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="discount_type" class="form-label">Discount Type</label>
                                <select class="form-select" id="discount_type" name="discount_type">
                                    <option value="percentage" {{ $proforma->discount_type == 'percentage' ? 'selected' : '' }}>Percentage</option>
                                    <option value="fixed" {{ $proforma->discount_type == 'fixed' ? 'selected' : '' }}>Fixed Amount</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="subtotal" class="form-label">Subtotal</label>
                                <input type="number" class="form-control" id="subtotal" name="subtotal" value="{{ $proforma->subtotal }}" readonly>
                            </div>
                            <div class="mb-3">
                                <label for="vat_amount" class="form-label">VAT Amount</label>
                                <input type="number" class="form-control" id="vat_amount" name="vat_amount" value="{{ $proforma->vat_amount }}" readonly>
                            </div>
                            <div class="mb-3">
                                <label for="discount_amount" class="form-label">Discount Amount</label>
                                <input type="number" class="form-control" id="discount_amount" name="discount_amount" value="{{ $proforma->discount_amount }}" readonly>
                            </div>
                            <div class="mb-3">
                                <label for="total_amount" class="form-label">Total Amount</label>
                                <input type="number" class="form-control fs-5 fw-bold" id="total_amount" name="total_amount" value="{{ $proforma->total_amount }}" readonly>
                            </div>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="card">
                        <div class="card-body">
                            <h6 class="text-primary mb-3">Actions</h6>
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bx bx-save me-1"></i> Update Proforma
                                </button>
                                <a href="{{ route('sales.proformas.show', $proforma->id) }}" class="btn btn-secondary">
                                    <i class="bx bx-arrow-back me-1"></i> Cancel
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
let itemIndex = {{ count($proforma->items) }};

function addItem() {
    const tbody = document.getElementById('itemsTableBody');
    const newRow = document.createElement('tr');
    newRow.className = 'item-row';
    newRow.setAttribute('data-index', itemIndex);
    
    newRow.innerHTML = `
        <td>
            <select class="form-select item-select" name="items[${itemIndex}][inventory_item_id]" required>
                <option value="">Select Item</option>
                @foreach($inventoryItems as $inventoryItem)
                    <option value="{{ $inventoryItem->id }}" 
                        data-price="{{ $inventoryItem->unit_price }}"
                        data-stock="{{ $inventoryItem->current_stock }}">
                        {{ $inventoryItem->name }} ({{ $inventoryItem->code }})
                    </option>
                @endforeach
            </select>
            <input type="hidden" name="items[${itemIndex}][item_name]" value="">
            <input type="hidden" name="items[${itemIndex}][item_code]" value="">
        </td>
        <td>
            <input type="number" class="form-control quantity" name="items[${itemIndex}][quantity]" 
                min="0.01" step="0.01" required>
        </td>
        <td>
            <input type="number" class="form-control unit-price" name="items[${itemIndex}][unit_price]" 
                min="0" step="0.01" required>
        </td>
        <td>
            <input type="number" class="form-control vat-rate" name="items[${itemIndex}][vat_rate]" 
                min="0" max="100" step="0.01">
        </td>
        <td>
            <input type="number" class="form-control discount-rate" name="items[${itemIndex}][discount_rate]" 
                min="0" max="100" step="0.01">
        </td>
        <td>
            <input type="text" class="form-control line-total" name="items[${itemIndex}][line_total]" readonly>
        </td>
        <td>
            <button type="button" class="btn btn-danger btn-sm" onclick="removeItem(this)">
                <i class="bx bx-trash"></i>
            </button>
        </td>
    `;
    
    tbody.appendChild(newRow);
    itemIndex++;
    
    // Add event listeners to new row
    addItemEventListeners(newRow);
}

function removeItem(button) {
    if (document.querySelectorAll('.item-row').length > 1) {
        button.closest('tr').remove();
        calculateTotals();
    } else {
        alert('At least one item is required.');
    }
}

function addItemEventListeners(row) {
    const itemSelect = row.querySelector('.item-select');
    const quantityInput = row.querySelector('.quantity');
    const unitPriceInput = row.querySelector('.unit-price');
    const vatRateInput = row.querySelector('.vat-rate');
    const discountRateInput = row.querySelector('.discount-rate');
    
    itemSelect.addEventListener('change', function() {
        const selectedOption = this.options[this.selectedIndex];
        if (selectedOption.value) {
            const price = selectedOption.getAttribute('data-price');
            const stock = selectedOption.getAttribute('data-stock');
            const itemName = selectedOption.text.split(' (')[0];
            const itemCode = selectedOption.text.match(/\(([^)]+)\)/)[1];
            
            unitPriceInput.value = price;
            row.querySelector('input[name*="[item_name]"]').value = itemName;
            row.querySelector('input[name*="[item_code]"]').value = itemCode;
            
            calculateLineTotal(row);
        }
    });
    
    [quantityInput, unitPriceInput, vatRateInput, discountRateInput].forEach(input => {
        input.addEventListener('input', () => calculateLineTotal(row));
    });
}

function calculateLineTotal(row) {
    const quantity = parseFloat(row.querySelector('.quantity').value) || 0;
    const unitPrice = parseFloat(row.querySelector('.unit-price').value) || 0;
    const vatRate = parseFloat(row.querySelector('.vat-rate').value) || 0;
    const discountRate = parseFloat(row.querySelector('.discount-rate').value) || 0;
    
    const subtotal = quantity * unitPrice;
    const discountAmount = subtotal * (discountRate / 100);
    const afterDiscount = subtotal - discountAmount;
    const vatAmount = afterDiscount * (vatRate / 100);
    const lineTotal = afterDiscount + vatAmount;
    
    row.querySelector('.line-total').value = lineTotal.toFixed(2);
    calculateTotals();
}

function calculateTotals() {
    let subtotal = 0;
    let totalVat = 0;
    let totalDiscount = 0;
    
    document.querySelectorAll('.item-row').forEach(row => {
        const quantity = parseFloat(row.querySelector('.quantity').value) || 0;
        const unitPrice = parseFloat(row.querySelector('.unit-price').value) || 0;
        const vatRate = parseFloat(row.querySelector('.vat-rate').value) || 0;
        const discountRate = parseFloat(row.querySelector('.discount-rate').value) || 0;
        
        const lineSubtotal = quantity * unitPrice;
        const lineDiscount = lineSubtotal * (discountRate / 100);
        const afterDiscount = lineSubtotal - lineDiscount;
        const lineVat = afterDiscount * (vatRate / 100);
        
        subtotal += lineSubtotal;
        totalVat += lineVat;
        totalDiscount += lineDiscount;
    });
    
    const totalAmount = subtotal - totalDiscount + totalVat;
    
    document.getElementById('subtotal').value = subtotal.toFixed(2);
    document.getElementById('vat_amount').value = totalVat.toFixed(2);
    document.getElementById('discount_amount').value = totalDiscount.toFixed(2);
    document.getElementById('total_amount').value = totalAmount.toFixed(2);
}

// Initialize event listeners for existing rows
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.item-row').forEach(row => {
        addItemEventListeners(row);
    });
    
    // Form submission
    document.getElementById('proformaForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        // Validate form
        if (!this.checkValidity()) {
            this.reportValidity();
            return;
        }
        
        // Submit form via AJAX
        const formData = new FormData(this);
        
        fetch(this.action, {
            method: 'POST',
            body: formData,
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
                window.location.href = data.redirect_url;
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred. Please try again.');
        });
    });
});
</script>
@endpush
