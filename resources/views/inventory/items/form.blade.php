@if($errors->any())
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <i class="bx bx-error-circle me-2"></i>
    Please fix the following errors:
    <ul class="mb-0 mt-2">
        @foreach($errors->all() as $error)
        <li>{{ $error }}</li>
        @endforeach
    </ul>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

<!-- Basic Information -->
<div class="row">
    <div class="col-12">
        <h6 class="text-uppercase">Basic Information</h6>
        <hr>
    </div>
</div>

<div class="row">
    <!-- Product Type -->
    <div class="col-md-6 mb-3">
        <label class="form-label">Product Type <span class="text-danger">*</span></label>
        <select name="item_type" id="item_type" class="form-control @error('item_type') is-invalid @enderror" required>
            <option value="">Select Product Type</option>
            <option value="product" {{ old('item_type', $item->item_type ?? '') == 'product' ? 'selected' : '' }}>Product</option>
            <option value="service" {{ old('item_type', $item->item_type ?? '') == 'service' ? 'selected' : '' }}>Service</option>
        </select>
        @error('item_type') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>

<div class="row">
    <!-- Item Code -->
    <div class="col-md-6 mb-3">
        <label class="form-label">Item Code <span class="text-danger">*</span></label>
        <input type="text" name="code" class="form-control @error('code') is-invalid @enderror"
            value="{{ old('code', $item->code ?? '') }}" placeholder="Enter item code" required>
        @error('code') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <!-- Item Name -->
    <div class="col-md-6 mb-3">
        <label class="form-label">Item Name <span class="text-danger">*</span></label>
        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
            value="{{ old('name', $item->name ?? '') }}" placeholder="Enter item name" required>
        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <!-- Description -->
    <div class="col-md-12 mb-3 field-product">
        <label class="form-label">Description</label>
        <textarea name="description" class="form-control @error('description') is-invalid @enderror"
                  rows="3" placeholder="Enter item description">{{ old('description', $item->description ?? '') }}</textarea>
        @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <!-- Category -->
    <div class="col-md-4 mb-3">
        <label class="form-label">Category</label>
        <select name="category_id" class="form-control @error('category_id') is-invalid @enderror">
            <option value="">Select Category</option>
            @foreach($categories as $category)
            <option value="{{ $category->id }}" {{ old('category_id', $item->category_id ?? '') == $category->id ? 'selected' : '' }}>
                {{ $category->name }}
            </option>
            @endforeach
        </select>
        @error('category_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <!-- Location -->
    <div class="col-md-4 mb-3 field-product">
        <label class="form-label">Location</label>
        <select name="location_id" class="form-control @error('location_id') is-invalid @enderror">
            <option value="">Select Location</option>
            @foreach($locations as $location)
            <option value="{{ $location->id }}" {{ old('location_id', $item->location_id ?? '') == $location->id ? 'selected' : '' }}>
                {{ $location->name }}
            </option>
            @endforeach
        </select>
        @error('location_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <!-- Unit of Measure -->
    <div class="col-md-4 mb-3">
        <label class="form-label">Unit of Measure</label>
        <input type="text" name="unit_of_measure" class="form-control @error('unit_of_measure') is-invalid @enderror"
            value="{{ old('unit_of_measure', $item->unit_of_measure ?? '') }}" 
            placeholder="e.g., pieces, kg, liters">
        @error('unit_of_measure') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>

<!-- Pricing Information -->
<div class="row pricing-section">
    <div class="col-12">
        <h6 class="text-uppercase">Pricing Information</h6>
        <hr>
    </div>
</div>

<div class="row pricing-section">
    <!-- Cost Price -->
    <div class="col-md-6 mb-3 field-product">
        <label class="form-label">Cost Price</label>
        <input type="number" step="0.01" name="cost_price" class="form-control @error('cost_price') is-invalid @enderror"
            value="{{ old('cost_price', $item->cost_price ?? '') }}" placeholder="0.00">
        @error('cost_price') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <!-- Selling Price -->
    <div class="col-md-6 mb-3">
        <label class="form-label">Selling Price <span class="text-danger">*</span></label>
        <input type="number" step="0.01" name="selling_price" class="form-control @error('selling_price') is-invalid @enderror"
            value="{{ old('selling_price', $item->selling_price ?? '') }}" placeholder="0.00" required>
        @error('selling_price') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>

<!-- Stock Management -->
<div class="row field-product">
    <div class="col-12">
        <h6 class="text-uppercase">Stock Management</h6>
        <hr>
    </div>
</div>

<div class="row field-product">
    <!-- Minimum Stock -->
    <div class="col-md-4 mb-3">
        <label class="form-label">Minimum Stock</label>
        <input type="number" name="minimum_stock" class="form-control @error('minimum_stock') is-invalid @enderror"
            value="{{ old('minimum_stock', $item->minimum_stock ?? 0) }}" placeholder="0">
        @error('minimum_stock') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <!-- Maximum Stock -->
    <div class="col-md-4 mb-3">
        <label class="form-label">Maximum Stock</label>
        <input type="number" name="maximum_stock" class="form-control @error('maximum_stock') is-invalid @enderror"
            value="{{ old('maximum_stock', $item->maximum_stock ?? '') }}" placeholder="0">
        @error('maximum_stock') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <!-- Reorder Level -->
    <div class="col-md-4 mb-3">
        <label class="form-label">Reorder Level</label>
        <input type="number" name="reorder_level" class="form-control @error('reorder_level') is-invalid @enderror"
            value="{{ old('reorder_level', $item->reorder_level ?? '') }}" placeholder="0">
        @error('reorder_level') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>

<!-- Accounting Integration -->
<div class="row">
    <div class="col-12">
        <h6 class="text-uppercase">Accounting Integration</h6>
        <hr>
    </div>
</div>

<div class="row">
    <!-- Inventory Account -->
    <div class="col-md-4 mb-3 field-product">
        <label class="form-label">Inventory Account</label>
        <select name="inventory_account_id" class="form-control @error('inventory_account_id') is-invalid @enderror">
            <option value="">Select Inventory Account</option>
            @foreach($inventoryAccounts as $account)
            <option value="{{ $account->id }}" {{ old('inventory_account_id', $item->inventory_account_id ?? '') == $account->id ? 'selected' : '' }}>
                {{ $account->account_code }} - {{ $account->account_name }}
            </option>
            @endforeach
        </select>
        @error('inventory_account_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <!-- Sales Account -->
    <div class="col-md-4 mb-3">
        <label class="form-label">Sales Account <span class="text-danger">*</span></label>
        <select name="sales_account_id" class="form-control @error('sales_account_id') is-invalid @enderror" required>
            <option value="">Select Sales Account</option>
            @foreach($salesAccounts as $account)
            <option value="{{ $account->id }}" {{ old('sales_account_id', $item->sales_account_id ?? '') == $account->id ? 'selected' : '' }}>
                {{ $account->account_code }} - {{ $account->account_name }}
            </option>
            @endforeach
        </select>
        @error('sales_account_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <!-- Cost Account -->
    <div class="col-md-4 mb-3 field-product">
        <label class="form-label">Cost Account</label>
        <select name="cost_account_id" class="form-control @error('cost_account_id') is-invalid @enderror">
            <option value="">Select Cost Account</option>
            @foreach($costAccounts as $account)
            <option value="{{ $account->id }}" {{ old('cost_account_id', $item->cost_account_id ?? '') == $account->id ? 'selected' : '' }}>
                {{ $account->account_code }} - {{ $account->account_name }}
            </option>
            @endforeach
        </select>
        @error('cost_account_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>

<div class="row">
    <!-- VAT Account -->
    <div class="col-md-4 mb-3">
        <label class="form-label">VAT Account</label>
        <select name="vat_account_id" class="form-control @error('vat_account_id') is-invalid @enderror">
            <option value="">Select VAT Account</option>
            @foreach($vatAccounts as $account)
            <option value="{{ $account->id }}" {{ old('vat_account_id', $item->vat_account_id ?? '') == $account->id ? 'selected' : '' }}>
                {{ $account->account_code }} - {{ $account->account_name }}
            </option>
            @endforeach
        </select>
        @error('vat_account_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <!-- Withholding Tax Account -->
    <div class="col-md-4 mb-3">
        <label class="form-label">Withholding Tax Account</label>
        <select name="withholding_tax_account_id" class="form-control @error('withholding_tax_account_id') is-invalid @enderror">
            <option value="">Select Withholding Tax Account</option>
            @foreach($withholdingTaxAccounts as $account)
            <option value="{{ $account->id }}" {{ old('withholding_tax_account_id', $item->withholding_tax_account_id ?? '') == $account->id ? 'selected' : '' }}>
                {{ $account->account_code }} - {{ $account->account_name }}
            </option>
            @endforeach
        </select>
        @error('withholding_tax_account_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <!-- Withholding Tax Expense Account -->
    <div class="col-md-4 mb-3">
        <label class="form-label">Withholding Tax Expense Account</label>
        <select name="withholding_tax_expense_account_id" class="form-control @error('withholding_tax_expense_account_id') is-invalid @enderror">
            <option value="">Select Withholding Tax Expense Account</option>
            @foreach($withholdingTaxExpenseAccounts as $account)
            <option value="{{ $account->id }}" {{ old('withholding_tax_expense_account_id', $item->withholding_tax_expense_account_id ?? '') == $account->id ? 'selected' : '' }}>
                {{ $account->account_code }} - {{ $account->account_name }}
            </option>
            @endforeach
        </select>
        @error('withholding_tax_expense_account_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <!-- Purchase Payable Account -->
    <div class="col-md-4 mb-3 field-product">
        <label class="form-label">Purchase Payable Account</label>
        <select name="purchase_payable_account_id" class="form-control @error('purchase_payable_account_id') is-invalid @enderror">
            <option value="">Select Purchase Payable Account</option>
            @foreach($purchasePayableAccounts as $account)
            <option value="{{ $account->id }}" {{ old('purchase_payable_account_id', $item->purchase_payable_account_id ?? '') == $account->id ? 'selected' : '' }}>
                {{ $account->account_code }} - {{ $account->account_name }}
            </option>
            @endforeach
        </select>
        @error('purchase_payable_account_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>

<div class="row">
    <!-- Discount Account -->
    <div class="col-md-4 mb-3">
        <label class="form-label">Discount Account</label>
        <select name="discount_account_id" class="form-control @error('discount_account_id') is-invalid @enderror">
            <option value="">Select Discount Account</option>
            @foreach($discountAccounts as $account)
            <option value="{{ $account->id }}" {{ old('discount_account_id', $item->discount_account_id ?? '') == $account->id ? 'selected' : '' }}>
                {{ $account->account_code }} - {{ $account->account_name }}
            </option>
            @endforeach
        </select>
        @error('discount_account_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <!-- Discount Income Account -->
    <div class="col-md-4 mb-3">
        <label class="form-label">Discount Income Account</label>
        <select name="discount_income_account_id" class="form-control @error('discount_income_account_id') is-invalid @enderror">
            <option value="">Select Discount Income Account</option>
            @foreach($discountIncomeAccounts as $account)
            <option value="{{ $account->id }}" {{ old('discount_income_account_id', $item->discount_income_account_id ?? '') == $account->id ? 'selected' : '' }}>
                {{ $account->account_code }} - {{ $account->account_name }}
            </option>
            @endforeach
        </select>
        @error('discount_income_account_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <!-- Withholding Tax Type -->
    <div class="col-md-4 mb-3">
        <label class="form-label">Withholding Tax Type</label>
        <div class="form-check">
            <input class="form-check-input" type="radio" name="is_withholding_receivable" id="withholding_payable" value="0" {{ old('is_withholding_receivable', $item->is_withholding_receivable ?? false) == false ? 'checked' : '' }}>
            <label class="form-check-label" for="withholding_payable">
                Payable (We pay withholding tax)
            </label>
        </div>
        <div class="form-check">
            <input class="form-check-input" type="radio" name="is_withholding_receivable" id="withholding_receivable" value="1" {{ old('is_withholding_receivable', $item->is_withholding_receivable ?? false) == true ? 'checked' : '' }}>
            <label class="form-check-label" for="withholding_receivable">
                Receivable (We receive withholding tax)
            </label>
        </div>
        @error('is_withholding_receivable') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>

<!-- Options -->
<div class="row">
    <div class="col-12">
        <h6 class="text-uppercase">Options</h6>
        <hr>
    </div>
</div>

<div class="row">
    <!-- Is Active -->
    <div class="col-md-6 mb-3">
        <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" name="is_active" value="1" 
                   {{ old('is_active', $item->is_active ?? true) ? 'checked' : '' }} 
                   id="is_active">
            <label class="form-check-label" for="is_active">
                Active Item
            </label>
        </div>
    </div>

    <!-- Track Stock -->
    <div class="col-md-6 mb-3 field-product">
        <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" name="track_stock" value="1" 
                   {{ old('track_stock', $item->track_stock ?? true) ? 'checked' : '' }} 
                   id="track_stock">
            <label class="form-check-label" for="track_stock">
                Track Stock
            </label>
        </div>
    </div>

    <!-- Has Opening Balance -->
    <div class="col-md-6 mb-3 field-product">
        <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" name="has_opening_balance" value="1" 
                   {{ old('has_opening_balance', $item->has_opening_balance ?? false) ? 'checked' : '' }} 
                   id="has_opening_balance">
            <label class="form-check-label" for="has_opening_balance">
                Has Opening Balance
            </label>
        </div>
    </div>
</div>

<!-- Opening Balance Section -->
<div class="row field-product" id="opening_balance_section" style="display: none;">
    <div class="col-12">
        <h6 class="text-uppercase">Opening Balance</h6>
        <hr>
    </div>
</div>

<div class="row field-product" id="opening_balance_fields" style="display: none;">
    <!-- Opening Balance Quantity -->
    <div class="col-md-6 mb-3">
        <label class="form-label">Opening Balance Quantity <span class="text-danger">*</span></label>
        <input type="number" step="0.01" name="opening_balance_quantity" class="form-control @error('opening_balance_quantity') is-invalid @enderror"
            value="{{ old('opening_balance_quantity', $item->opening_balance_quantity ?? 0) }}" placeholder="0.00" min="0">
        @error('opening_balance_quantity') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <!-- Opening Balance Value -->
    <div class="col-md-6 mb-3">
        <label class="form-label">Opening Balance Value <span class="text-danger">*</span></label>
        <input type="number" step="0.01" name="opening_balance_value" id="opening_balance_value" class="form-control @error('opening_balance_value') is-invalid @enderror"
            value="{{ old('opening_balance_value', $item->opening_balance_value ?? 0) }}" placeholder="0.00" min="0" readonly>
        <small class="text-muted">Automatically calculated: Quantity × Cost Price</small>
        @error('opening_balance_value') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const itemTypeSelect = document.getElementById('item_type');
    const productFields = document.querySelectorAll('.field-product');
    const pricingSections = document.querySelectorAll('.pricing-section');
    const hasOpeningBalanceCheckbox = document.getElementById('has_opening_balance');
    const openingBalanceSection = document.getElementById('opening_balance_section');
    const openingBalanceFields = document.getElementById('opening_balance_fields');
    const costPriceInput = document.querySelector('input[name="cost_price"]');
    const openingBalanceQuantityInput = document.querySelector('input[name="opening_balance_quantity"]');
    const openingBalanceValueInput = document.getElementById('opening_balance_value');
    
    function toggleFields() {
        const isService = itemTypeSelect.value === 'service';
        
        if (isService) {
            // Hide product-only fields
            productFields.forEach(field => {
                field.style.display = 'none';
            });
            
            // Update required fields for service
            const costPriceInput = document.querySelector('input[name="cost_price"]');
            const inventoryAccountSelect = document.querySelector('select[name="inventory_account_id"]');
            const costAccountSelect = document.querySelector('select[name="cost_account_id"]');
            const minimumStockInput = document.querySelector('input[name="minimum_stock"]');
            
            if (costPriceInput) costPriceInput.removeAttribute('required');
            if (inventoryAccountSelect) inventoryAccountSelect.removeAttribute('required');
            if (costAccountSelect) costAccountSelect.removeAttribute('required');
            if (minimumStockInput) minimumStockInput.removeAttribute('required');
            
        } else {
            // Show all fields for non-service items
            productFields.forEach(field => {
                field.style.display = '';
            });
            
            // Restore required fields for products
            const costPriceInput = document.querySelector('input[name="cost_price"]');
            const inventoryAccountSelect = document.querySelector('select[name="inventory_account_id"]');
            const costAccountSelect = document.querySelector('select[name="cost_account_id"]');
            const minimumStockInput = document.querySelector('input[name="minimum_stock"]');
            
            if (costPriceInput) costPriceInput.setAttribute('required', 'required');
            if (inventoryAccountSelect) inventoryAccountSelect.setAttribute('required', 'required');
            if (costAccountSelect) costAccountSelect.setAttribute('required', 'required');
            if (minimumStockInput) minimumStockInput.setAttribute('required', 'required');
        }
    }
    
    function calculateOpeningBalanceValue() {
        if (hasOpeningBalanceCheckbox.checked && itemTypeSelect.value !== 'service') {
            const costPrice = parseFloat(costPriceInput.value) || 0;
            const quantity = parseFloat(openingBalanceQuantityInput.value) || 0;
            const calculatedValue = costPrice * quantity;
            
            openingBalanceValueInput.value = calculatedValue.toFixed(2);
        }
    }
    
    function toggleOpeningBalanceFields() {
        const hasOpeningBalance = hasOpeningBalanceCheckbox.checked;
        const isService = itemTypeSelect.value === 'service';
        
        if (hasOpeningBalance && !isService) {
            openingBalanceSection.style.display = '';
            openingBalanceFields.style.display = '';
            
            // Make opening balance fields required
            const openingBalanceQuantity = document.querySelector('input[name="opening_balance_quantity"]');
            const openingBalanceValue = document.querySelector('input[name="opening_balance_value"]');
            
            if (openingBalanceQuantity) openingBalanceQuantity.setAttribute('required', 'required');
            if (openingBalanceValue) openingBalanceValue.setAttribute('required', 'required');
            
            // Calculate initial value
            calculateOpeningBalanceValue();
        } else {
            openingBalanceSection.style.display = 'none';
            openingBalanceFields.style.display = 'none';
            
            // Remove required attribute from opening balance fields
            const openingBalanceQuantity = document.querySelector('input[name="opening_balance_quantity"]');
            const openingBalanceValue = document.querySelector('input[name="opening_balance_value"]');
            
            if (openingBalanceQuantity) openingBalanceQuantity.removeAttribute('required');
            if (openingBalanceValue) openingBalanceValue.removeAttribute('required');
        }
    }
    
    // Initial toggle on page load
    toggleFields();
    toggleOpeningBalanceFields();
    
    // Toggle fields when item type changes
    itemTypeSelect.addEventListener('change', function() {
        toggleFields();
        toggleOpeningBalanceFields();
    });
    
    // Toggle opening balance fields when checkbox changes
    hasOpeningBalanceCheckbox.addEventListener('change', toggleOpeningBalanceFields);
    
    // Calculate opening balance value when cost price or quantity changes
    if (costPriceInput) {
        costPriceInput.addEventListener('input', calculateOpeningBalanceValue);
    }
    
    if (openingBalanceQuantityInput) {
        openingBalanceQuantityInput.addEventListener('input', calculateOpeningBalanceValue);
    }
});
</script>
