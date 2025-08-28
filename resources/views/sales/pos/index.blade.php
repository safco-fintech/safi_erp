@extends('layouts.main')

@section('title', 'Point of Sale')

@push('styles')
<!-- SweetAlert2 CSS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<style>
.product-card {
    cursor: pointer;
    transition: all 0.3s ease;
    border: 2px solid transparent;
}

.product-card:hover {
    border-color: #007bff;
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}

.cart-item {
    transition: all 0.3s ease;
}

.cart-item:hover {
    background-color: #f8f9fa;
}

.card {
    border-radius: 10px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.btn {
    border-radius: 8px;
}

.form-control, .form-select {
    border-radius: 8px;
}
</style>
@endpush

@section('content')
<div class="page-wrapper">
    <div class="page-content">
        <x-breadcrumbs-with-icons :links="[
            ['label' => 'Dashboard', 'url' => route('dashboard'), 'icon' => 'bx bx-home'],
            ['label' => 'Sales', 'url' => route('sales.index'), 'icon' => 'bx bx-store'],
            ['label' => 'Point of Sale', 'url' => '#', 'icon' => 'bx bx-cart']
        ]" />

        <div class="row">
            <div class="col-12">
                <div class="page-title-box d-flex align-items-center justify-content-between">
                    <h4 class="mb-0">Point of Sale</h4>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Product Grid -->
            <div class="col-lg-7">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Products</h5>
                        <div class="d-flex gap-2">
                            <input type="text" id="searchInput" class="form-control form-control-sm" placeholder="Search products..." style="width: 200px;">
                            <select id="categoryFilter" class="form-control form-control-sm" style="width: 150px;">
                                <option value="">All Categories</option>
                                @foreach($inventoryItems->pluck('category.name')->unique()->filter() as $categoryName)
                                    <option value="{{ $categoryName }}">{{ $categoryName }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row" id="productGrid">
                            @foreach($inventoryItems as $item)
                            <div class="col-md-4 col-lg-3 mb-3 product-item" 
                                 data-id="{{ $item->id }}" 
                                 data-name="{{ strtolower($item->name) }}" 
                                 data-code="{{ strtolower($item->code) }}"
                                 data-category="{{ $item->category->name ?? '' }}">
                                <div class="card h-100 product-card" 
                                    onclick="showItemModal({{ $item->id }}, '{{ $item->name }}', {{ $item->unit_price }}, {{ $item->current_stock }}, '{{ $defaultVatType }}', {{ $defaultVatRate }})">
                                    <div class="card-body text-center p-3">
                                        <div class="mb-2">
                                            <i class="bx bx-package fs-1 text-primary"></i>
                                        </div>
                                        <h6 class="mb-1">{{ $item->name }}</h6>
                                        <small class="text-muted">{{ $item->code }}</small>
                                        <div class="mt-2">
                                            <span class="badge bg-success">{{ number_format($item->unit_price, 0) }} TZS</span>
                                        </div>
                                        <div class="mt-1">
                                            <small class="text-muted">Stock: {{ $item->current_stock }}</small>
                                        </div>
                                        @if($item->category)
                                        <div class="mt-1">
                                            <small class="text-muted">{{ $item->category->name }}</small>
                                        </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <!-- Cart -->
            <div class="col-lg-5">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Cart</h5>
                    </div>
                    <div class="card-body">
                        <!-- Date Field -->
                        <div class="mb-3">
                            <label for="saleDate" class="form-label">Sale Date</label>
                            <input type="datetime-local" class="form-control" id="saleDate" value="{{ now()->format('Y-m-d\TH:i') }}">
                        </div>

                        <!-- Currency Fields -->
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="currency" class="form-label">Currency</label>
                                <select class="form-select" id="currency">
                                    <option value="TZS" selected>Tanzanian Shilling (TZS)</option>
                                    <option value="USD">US Dollar (USD)</option>
                                    <option value="EUR">Euro (EUR)</option>
                                    <option value="GBP">British Pound (GBP)</option>
                                    <option value="KES">Kenyan Shilling (KES)</option>
                                    <option value="UGX">Ugandan Shilling (UGX)</option>
                                    <option value="RWF">Rwandan Franc (RWF)</option>
                                    <option value="BIF">Burundian Franc (BIF)</option>
                                    <option value="CDF">Congolese Franc (CDF)</option>
                                    <option value="ZAR">South African Rand (ZAR)</option>
                                    <option value="CNY">Chinese Yuan (CNY)</option>
                                    <option value="JPY">Japanese Yen (JPY)</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="exchange_rate" class="form-label">Exchange Rate</label>
                                <input type="number" class="form-control" id="exchange_rate" value="1.000000" step="0.000001" min="0.000001" placeholder="1.000000">
                                <small class="text-muted">Rate relative to TZS</small>
                            </div>
                        </div>

                        <!-- Customer Selection -->
                        <div class="mb-3">
                            <label class="form-label">Customer</label>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-outline-primary btn-sm" onclick="selectCustomer(0, 'Walk-in Customer')">
                                    Walk-in Customer
                                </button>
                                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="showCustomerModal()">
                                    Select Customer
                                </button>
                            </div>
                            <input type="hidden" id="selectedCustomerId" value="0">
                            <input type="hidden" id="selectedCustomerName" value="Walk-in Customer">
                        </div>

                        <!-- Cart Items -->
                        <div class="cart-items mb-3" id="cartItems">
                            <div class="text-muted text-center py-3">No items in cart</div>
                        </div>

                        <!-- Cart Totals -->
                        <div class="cart-totals mb-3">
                            <div class="d-flex justify-content-between">
                                <span>Subtotal:</span>
                                <span id="subtotal">0 TZS</span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span>VAT:</span>
                                <span id="vatAmount">0 TZS</span>
                            </div>
                            
                            <!-- Cart Level Discount -->
                            <div class="mb-3">
                                <label for="cartDiscountType" class="form-label">Discount</label>
                                <div class="d-flex gap-2 mb-2">
                                    <select class="form-control form-control-sm" id="cartDiscountType" onchange="toggleCartDiscount()" style="width: 120px;">
                                        <option value="none">No Discount</option>
                                        <option value="percentage">Percentage</option>
                                        <option value="fixed">Fixed Amount</option>
                                    </select>
                                    <input type="number" class="form-control form-control-sm" id="cartDiscountRate" min="0" step="0.01" value="0" onchange="updateCartTotals()" style="width: 100px;" placeholder="Rate">
                                </div>
                            </div>
                            
                            <div class="d-flex justify-content-between">
                                <span>Discount:</span>
                                <span id="discountAmount">0 TZS</span>
                            </div>
                            <hr>
                            <div class="d-flex justify-content-between fw-bold">
                                <span>Total:</span>
                                <span id="totalAmount">0 TZS</span>
                            </div>
                        </div>

                        <!-- Payment Section -->
                        <div class="payment-section">
                            <h6>Payment</h6>
                            
                            <!-- Paid From -->
                            <div class="mb-3">
                                <label for="paymentMethod" class="form-label">Paid From <span class="text-danger">*</span></label>
                                <select class="form-select" id="paymentMethod" required>
                                    <option value="">Select Bank</option>
                                    @foreach($bankAccounts as $bank)
                                        <option value="{{ $bank->id }}" data-account-id="{{ $bank->id }}">{{ $bank->name }}</option>
                                    @endforeach
                                </select>
                                <input type="hidden" id="bankAccountId" name="bank_account_id">
                            </div>

                            <!-- Amount -->
                            <div class="mb-3">
                                <label for="amountPaid" class="form-label">Amount Paid (TZS) <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" id="amountPaid" name="bank_amount" step="0.01" required>
                                <div class="form-check mt-2">
                                    <input class="form-check-input" type="checkbox" id="roundToHundreds" onchange="updateAmountPaid()">
                                    <label class="form-check-label" for="roundToHundreds">
                                        Round to nearest hundred
                                    </label>
                                </div>
                            </div>

                            <!-- Notes -->
                            <div class="mb-3">
                                <label for="notes" class="form-label">Notes</label>
                                <textarea class="form-control" id="notes" rows="2"></textarea>
                            </div>

                            <!-- Action Buttons -->
                            <div class="d-grid gap-2">
                                <button type="button" class="btn btn-success" onclick="processSale()">
                                    <i class="bx bx-check"></i> Complete Sale
                                </button>
                                <button type="button" class="btn btn-outline-secondary" onclick="clearCart()">
                                    <i class="bx bx-refresh"></i> Clear Cart
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Item Modal -->
<div class="modal fade" id="itemModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Item to Cart</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Item Name</label>
                    <input type="text" class="form-control" id="modalItemName" readonly>
                </div>
                <div class="mb-3">
                    <label class="form-label">Available Stock</label>
                    <input type="text" class="form-control" id="modalAvailableStock" readonly>
                </div>
                <div class="mb-3">
                    <label for="modalQuantity" class="form-label">Quantity</label>
                    <input type="number" class="form-control" id="modalQuantity" min="0.01" step="0.01" value="1" max="999999" onchange="validateQuantity()">
                    <small class="text-muted">Maximum available: <span id="maxQuantity">0</span> units</small>
                </div>
                <div class="mb-3">
                    <label for="modalUnitPrice" class="form-label">Unit Price (TZS)</label>
                    <input type="number" class="form-control" id="modalUnitPrice" min="0" step="100">
                </div>
                <div class="mb-3">
                    <label for="modalVatType" class="form-label">VAT Type</label>
                    <select class="form-control" id="modalVatType" onchange="updateVatCalculation()">
                        <option value="inclusive">Inclusive</option>
                        <option value="exclusive">Exclusive</option>
                        <option value="no_vat">No VAT</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label for="modalVatRate" class="form-label">VAT Rate (%)</label>
                    <input type="number" class="form-control" id="modalVatRate" min="0" max="100" step="0.01" value="18" onchange="updateVatCalculation()">
                </div>
                <div class="mb-3">
                    <label class="form-label">Line Total (TZS)</label>
                    <input type="text" class="form-control" id="modalLineTotal" readonly>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="addItemToCart()">Add to Cart</button>
            </div>
        </div>
    </div>
</div>

<!-- Customer Selection Modal -->
<div class="modal fade" id="customerModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Select Customer</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <input type="text" class="form-control" id="customerSearch" placeholder="Search customers...">
                </div>
                <div id="customerList">
                    <!-- Customer list will be loaded here -->
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<!-- SweetAlert2 JS -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
let cart = [];
let currentItem = null;

// Initialize
document.addEventListener('DOMContentLoaded', function() {
    updateCartDisplay();
});

// Search functionality
document.getElementById('searchInput').addEventListener('input', function() {
    const searchTerm = this.value.toLowerCase();
    const productItems = document.querySelectorAll('.product-item');
    
    productItems.forEach(item => {
        const name = item.dataset.name;
        const code = item.dataset.code;
        const category = item.dataset.category;
        
        if (name.includes(searchTerm) || code.includes(searchTerm) || category.includes(searchTerm)) {
            item.style.display = 'block';
        } else {
            item.style.display = 'none';
        }
    });
});

// Category filter
document.getElementById('categoryFilter').addEventListener('change', function() {
    const selectedCategory = this.value.toLowerCase();
    const productItems = document.querySelectorAll('.product-item');
    
    productItems.forEach(item => {
        const category = item.dataset.category.toLowerCase();
        
        if (!selectedCategory || category === selectedCategory) {
            item.style.display = 'block';
        } else {
            item.style.display = 'none';
        }
    });
});

// Show item modal
function showItemModal(itemId, itemName, unitPrice, stock, vatType, vatRate) {
    currentItem = {
        id: itemId,
        name: itemName,
        unitPrice: unitPrice,
        stock: stock
    };
    
    document.getElementById('modalItemName').value = itemName;
    document.getElementById('modalAvailableStock').value = stock + ' units';
    document.getElementById('maxQuantity').textContent = stock + ' units';
    document.getElementById('modalQuantity').value = 1;
    document.getElementById('modalQuantity').max = stock;
    document.getElementById('modalUnitPrice').value = unitPrice;
    document.getElementById('modalVatType').value = vatType;
    document.getElementById('modalVatRate').value = vatRate;
    
    updateVatCalculation();
    
    new bootstrap.Modal(document.getElementById('itemModal')).show();
}

// Update VAT calculation
function updateVatCalculation() {
    const quantity = parseFloat(document.getElementById('modalQuantity').value) || 0;
    const unitPrice = parseFloat(document.getElementById('modalUnitPrice').value) || 0;
    const vatType = document.getElementById('modalVatType').value;
    const vatRate = parseFloat(document.getElementById('modalVatRate').value) || 0;
    
    const baseAmount = quantity * unitPrice;
    let vatAmount = 0;
    let lineTotal = baseAmount;
    
    if (vatType === 'inclusive') {
        vatAmount = baseAmount * (vatRate / (100 + vatRate));
    } else if (vatType === 'exclusive') {
        vatAmount = baseAmount * (vatRate / 100);
        lineTotal += vatAmount;
    }
    
    document.getElementById('modalLineTotal').value = lineTotal.toFixed(2);
}

// Handle currency change
document.getElementById('currency').addEventListener('change', function() {
    if (this.value !== 'TZS') {
        document.getElementById('exchange_rate').required = true;
    } else {
        document.getElementById('exchange_rate').required = false;
        document.getElementById('exchange_rate').value = '1.000000';
    }
});

// Add item to cart
function addItemToCart() {
    if (!currentItem) return;
    
    const quantity = parseFloat(document.getElementById('modalQuantity').value);
    const unitPrice = parseFloat(document.getElementById('modalUnitPrice').value);
    const vatType = document.getElementById('modalVatType').value;
    const vatRate = parseFloat(document.getElementById('modalVatRate').value);
    
    if (quantity <= 0 || unitPrice <= 0) {
        Swal.fire({
            icon: 'warning',
            title: 'Invalid Input',
            text: 'Please enter valid quantity and unit price',
            confirmButtonColor: '#3085d6'
        });
        return;
    }
    
    if (quantity > currentItem.stock) {
        Swal.fire({
            icon: 'error',
            title: 'Insufficient Stock',
            text: `Available stock: ${currentItem.stock} units`,
            confirmButtonColor: '#d33'
        });
        return;
    }
    
    const cartItem = {
        id: currentItem.id,
        name: currentItem.name,
        quantity: quantity,
        unit_price: unitPrice,
        vat_type: vatType,
        vat_rate: vatRate,
        stock: currentItem.stock
    };
    
    // Check if item already exists in cart
    const existingIndex = cart.findIndex(item => item.id === cartItem.id);
    if (existingIndex >= 0) {
        cart[existingIndex].quantity += quantity;
        Swal.fire({
            icon: 'info',
            title: 'Item Updated',
            text: `Quantity updated for ${cartItem.name}`,
            timer: 1500,
            showConfirmButton: false
        });
    } else {
        cart.push(cartItem);
        Swal.fire({
            icon: 'success',
            title: 'Item Added',
            text: `${cartItem.name} added to cart`,
            timer: 1500,
            showConfirmButton: false
        });
    }
    
    updateCartDisplay();
    bootstrap.Modal.getInstance(document.getElementById('itemModal')).hide();
}

// Update cart display
function updateCartDisplay() {
    const cartContainer = document.getElementById('cartItems');
    cartContainer.innerHTML = '';
    
    if (cart.length === 0) {
        cartContainer.innerHTML = '<div class="text-muted text-center py-3">No items in cart</div>';
        updateCartTotals();
        return;
    }
    
    cart.forEach((item, index) => {
        // Calculate line total
        const baseAmount = item.quantity * item.unit_price;
        let vatAmount = 0;
        
        // Calculate VAT
        if (item.vat_type === 'inclusive') {
            vatAmount = baseAmount * (item.vat_rate / (100 + item.vat_rate));
        } else if (item.vat_type === 'exclusive') {
            vatAmount = baseAmount * (item.vat_rate / 100);
        }
        
        const lineTotal = baseAmount + vatAmount;
        
        const cartItem = document.createElement('div');
        cartItem.className = 'd-flex justify-content-between align-items-center border-bottom py-2';
        cartItem.innerHTML = `
            <div class="flex-grow-1">
                <h6 class="mb-1">${item.name}</h6>
                <small class="text-muted">
                    ${item.quantity} x ${parseFloat(item.unit_price).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',')} TZS
                </small>
                <br>
                <small class="text-muted">
                    VAT: ${item.vat_type === 'inclusive' ? 'Inclusive' : item.vat_type === 'exclusive' ? 'Exclusive' : 'No VAT'} 
                    (${item.vat_rate}%)
                </small>
            </div>
            <div class="text-end">
                <div class="fw-bold">${parseFloat(lineTotal).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',')} TZS</div>
                <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeFromCart(${index})">
                    <i class="bx bx-trash"></i>
                </button>
            </div>
        `;
        cartContainer.appendChild(cartItem);
    });
    
    updateCartTotals();
}

// Remove item from cart
function removeFromCart(index) {
    const itemName = cart[index].name;
    cart.splice(index, 1);
    
    Swal.fire({
        icon: 'success',
        title: 'Item Removed',
        text: `${itemName} removed from cart`,
        timer: 1500,
        showConfirmButton: false
    });
    
    updateCartDisplay();
}

// Toggle cart discount fields
function toggleCartDiscount() {
    const discountType = document.getElementById('cartDiscountType').value;
    const discountRateInput = document.getElementById('cartDiscountRate');
    
    if (discountType === 'none') {
        discountRateInput.style.display = 'none';
        discountRateInput.value = 0;
    } else {
        discountRateInput.style.display = 'block';
        if (discountType === 'percentage') {
            discountRateInput.placeholder = 'Percentage %';
        } else {
            discountRateInput.placeholder = 'Amount TZS';
        }
    }
    
    updateCartTotals();
}

// Update cart totals
function updateCartTotals() {
    let subtotal = 0;
    let vatTotal = 0;
    
    cart.forEach(item => {
        const baseAmount = item.quantity * item.unit_price;
        let vatAmount = 0;
        
        // Calculate VAT
        if (item.vat_type === 'inclusive') {
            vatAmount = baseAmount * (item.vat_rate / (100 + item.vat_rate));
        } else if (item.vat_type === 'exclusive') {
            vatAmount = baseAmount * (item.vat_rate / 100);
        }
        
        subtotal += baseAmount;
        vatTotal += vatAmount;
    });
    
    // Calculate cart-level discount
    const discountType = document.getElementById('cartDiscountType').value;
    const discountRate = parseFloat(document.getElementById('cartDiscountRate').value) || 0;
    let discountTotal = 0;
    
    if (discountType === 'percentage') {
        discountTotal = subtotal * (discountRate / 100);
    } else if (discountType === 'fixed') {
        discountTotal = discountRate;
    }
    
    const total = subtotal + vatTotal - discountTotal;
    
    document.getElementById('subtotal').textContent = parseFloat(subtotal).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',') + ' TZS';
    document.getElementById('vatAmount').textContent = parseFloat(vatTotal).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',') + ' TZS';
    document.getElementById('discountAmount').textContent = parseFloat(discountTotal).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',') + ' TZS';
    document.getElementById('totalAmount').textContent = parseFloat(total).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',') + ' TZS';
    
    // Update amount paid if it's less than total or if cart is empty
    const amountPaidInput = document.getElementById('amountPaid');
    const currentAmountPaid = parseFloat(amountPaidInput.value) || 0;
    
    if (cart.length === 0) {
        // If cart is empty, reset amount paid to 0
        amountPaidInput.value = 0;
    } else if (currentAmountPaid < total) {
        // If amount paid is less than total, update it
        amountPaidInput.value = parseFloat(total).toFixed(2);
        // Check if rounding to hundreds is enabled
        updateAmountPaid();
    }
}

// Update amount paid with rounding to hundreds if checkbox is checked
function updateAmountPaid() {
    console.log('updateAmountPaid function called');
    const roundToHundreds = document.getElementById('roundToHundreds').checked;
    const amountPaidInput = document.getElementById('amountPaid');
    let currentAmount = parseFloat(amountPaidInput.value) || 0;
    
    // If no amount is set, get the total from the display
    if (currentAmount === 0) {
        const totalText = document.getElementById('totalAmount').textContent;
        const totalMatch = totalText.match(/[\d,]+\.\d+/);
        if (totalMatch) {
            currentAmount = parseFloat(totalMatch[0].replace(/,/g, ''));
        }
    }
    
    console.log('roundToHundreds:', roundToHundreds, 'currentAmount:', currentAmount);
    
    if (roundToHundreds && currentAmount > 0) {
        // Round to nearest hundred
        const roundedAmount = Math.round(currentAmount / 100) * 100;
        amountPaidInput.value = roundedAmount.toFixed(2);
        console.log('Rounded amount:', currentAmount, 'to', roundedAmount);
    }
}

// Toggle payment fields based on payment method
function togglePaymentFields() {
    const paymentMethod = document.getElementById('paymentMethod').value;
    const bankAccountId = document.getElementById('bankAccountId');
    
    if (paymentMethod) {
        bankAccountId.value = paymentMethod;
    } else {
        bankAccountId.value = '';
    }
}

// Add event listener for payment method change
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('paymentMethod').addEventListener('change', togglePaymentFields);
    
    // Format amount paid to 2 decimal places and apply rounding if needed
    document.getElementById('amountPaid').addEventListener('blur', function() {
        const value = parseFloat(this.value) || 0;
        this.value = value.toFixed(2);
        // Check if rounding to hundreds is enabled
        updateAmountPaid();
    });
});

// Select customer
function selectCustomer(customerId, customerName) {
    document.getElementById('selectedCustomerId').value = customerId;
    document.getElementById('selectedCustomerName').value = customerName;
}

// Show customer modal
function showCustomerModal() {
    // Load customers via AJAX
    fetch('/customers/search?term=' + document.getElementById('customerSearch').value)
        .then(response => response.json())
        .then(data => {
            let html = '';
            data.forEach(customer => {
                html += `
                    <div class="customer-item p-2 border-bottom" onclick="selectCustomer(${customer.id}, '${customer.name}')" style="cursor: pointer;">
                        <div class="fw-bold">${customer.name}</div>
                        <small class="text-muted">${customer.phone1 || 'No phone'}</small>
                    </div>
                `;
            });
            document.getElementById('customerList').innerHTML = html;
        });
    
    new bootstrap.Modal(document.getElementById('customerModal')).show();
}

// Validate quantity input
function validateQuantity() {
    const quantityInput = document.getElementById('modalQuantity');
    const currentQuantity = parseFloat(quantityInput.value) || 0;
    const currentStock = currentItem ? currentItem.stock : 0;

    if (currentQuantity > currentStock) {
        quantityInput.value = currentStock;
        Swal.fire({
            icon: 'warning',
            title: 'Quantity Exceeds Stock',
            text: `Quantity cannot exceed available stock of ${currentStock} units.`,
            confirmButtonColor: '#f39c12'
        });
    }
    
    updateVatCalculation();
}

// Process sale
function processSale() {
    if (cart.length === 0) {
        Swal.fire({
            icon: 'warning',
            title: 'Empty Cart',
            text: 'Please add items to cart before processing sale',
            confirmButtonColor: '#3085d6'
        });
        return;
    }

    const customerId = document.getElementById('selectedCustomerId').value;
    const bankAccountId = document.getElementById('bankAccountId').value;
    const amountPaid = parseFloat(document.getElementById('amountPaid').value) || 0;
    const saleDate = document.getElementById('saleDate').value;

    if (!bankAccountId) {
        Swal.fire({
            icon: 'warning',
            title: 'Payment Method Required',
            text: 'Please select a bank account',
            confirmButtonColor: '#3085d6'
        });
        return;
    }

    if (amountPaid <= 0) {
        Swal.fire({
            icon: 'warning',
            title: 'Invalid Amount',
            text: 'Please enter a valid amount',
            confirmButtonColor: '#3085d6'
        });
        return;
    }
    
    const discountType = document.getElementById('cartDiscountType').value;
    const discountRate = parseFloat(document.getElementById('cartDiscountRate').value) || 0;
    
    const saleData = {
        customer_id: parseInt(document.getElementById('selectedCustomerId').value),
        payment_method: 'bank',
        bank_account_id: bankAccountId,
        cash_amount: 0,
        bank_amount: parseFloat(document.getElementById('amountPaid').value) || 0,
        mobile_money_amount: 0,
        sale_date: document.getElementById('saleDate').value,
        currency: document.getElementById('currency').value,
        exchange_rate: parseFloat(document.getElementById('exchange_rate').value) || 1.000000,
        discount_type: discountType,
        discount_rate: discountRate,
        notes: document.getElementById('notes').value,
        items: cart.map(item => ({
            inventory_item_id: item.id,
            quantity: item.quantity,
            unit_price: item.unit_price,
            vat_type: item.vat_type,
            vat_rate: item.vat_rate
        }))
    };
    

    
    // Show loading
    Swal.fire({
        title: 'Processing Sale...',
        text: 'Please wait while we process your sale',
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });
    
    // Send request
    fetch('/sales/pos', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        },
        body: JSON.stringify(saleData)
    })
    .then(response => {
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        return response.json();
    })
    .then(data => {
        if (data.success) {
            Swal.fire({
                icon: 'success',
                title: 'Sale Completed!',
                text: 'Your sale has been processed successfully',
                confirmButtonColor: '#28a745'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = data.redirect_url;
                }
            });
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Sale Failed',
                text: data.message || 'An error occurred while processing the sale',
                confirmButtonColor: '#d33'
            });
        }
    })
    .catch(error => {
        console.error('Error:', error);
        Swal.fire({
            icon: 'error',
            title: 'Network Error',
            text: 'Failed to process sale. Please check your connection and try again.',
            confirmButtonColor: '#d33'
        });
    });
}

// Clear cart
function clearCart() {
    Swal.fire({
        title: 'Clear Cart?',
        text: 'Are you sure you want to clear all items from the cart?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Yes, clear it!',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            cart = [];
            document.getElementById('amountPaid').value = 0;
            document.getElementById('cartDiscountType').value = 'none';
            document.getElementById('cartDiscountRate').value = 0;
            toggleCartDiscount();
            updateCartDisplay();
            
            Swal.fire({
                icon: 'success',
                title: 'Cart Cleared!',
                text: 'All items have been removed from the cart',
                timer: 1500,
                showConfirmButton: false
            });
        }
    });
}
</script>
@endpush 