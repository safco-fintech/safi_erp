@php
$isEdit = isset($movement);
@endphp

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

<form action="{{ $isEdit ? route('inventory.movements.update', $movement) : route('inventory.movements.store') }}"
      method="POST">
    @csrf
    @if($isEdit) @method('PUT') @endif

    <!-- Movement Information -->
    <div class="row">
        <div class="col-12">
            <h6 class="text-uppercase">Movement Information</h6>
            <hr>
        </div>
    </div>

    <div class="row">
        <!-- Reference Number -->
        <div class="col-md-6 mb-3">
            <label class="form-label">Reference Number <span class="text-danger">*</span></label>
            <input type="text" name="reference_number" class="form-control @error('reference_number') is-invalid @enderror"
                value="{{ old('reference_number', $movement->reference_number ?? 'MV-' . date('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT)) }}" 
                placeholder="Enter reference number" required>
            @error('reference_number') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <!-- Movement Date -->
        <div class="col-md-6 mb-3">
            <label class="form-label">Movement Date <span class="text-danger">*</span></label>
            <input type="date" name="movement_date" class="form-control @error('movement_date') is-invalid @enderror"
                value="{{ old('movement_date', $movement->movement_date ?? date('Y-m-d')) }}" required>
            @error('movement_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <!-- Item -->
        <div class="col-md-6 mb-3">
            <label class="form-label">Item <span class="text-danger">*</span></label>
            <select name="item_id" class="form-control @error('item_id') is-invalid @enderror" required id="itemSelect">
                <option value="">Select Item</option>
                @foreach($items as $item)
                <option value="{{ $item->id }}" 
                        data-cost="{{ $item->cost_price }}"
                        data-unit="{{ $item->unit_of_measure }}"
                        {{ old('item_id', $movement->item_id ?? '') == $item->id ? 'selected' : '' }}>
                    {{ $item->code }} - {{ $item->name }}
                </option>
                @endforeach
            </select>
            @error('item_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <!-- Movement Type -->
        <div class="col-md-6 mb-3">
            <label class="form-label">Movement Type <span class="text-danger">*</span></label>
            <select name="type" class="form-control @error('type') is-invalid @enderror" required>
                <option value="">Select Type</option>
                <option value="in" {{ old('type', $movement->type ?? '') == 'in' ? 'selected' : '' }}>
                    Stock In
                </option>
                <option value="out" {{ old('type', $movement->type ?? '') == 'out' ? 'selected' : '' }}>
                    Stock Out
                </option>
                <option value="adjustment" {{ old('type', $movement->type ?? '') == 'adjustment' ? 'selected' : '' }}>
                    Adjustment
                </option>
            </select>
            @error('type') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    </div>

    <!-- Quantity and Cost -->
    <div class="row">
        <div class="col-12">
            <h6 class="text-uppercase">Quantity and Cost</h6>
            <hr>
        </div>
    </div>

    <div class="row">
        <!-- Quantity -->
        <div class="col-md-4 mb-3">
            <label class="form-label">Quantity <span class="text-danger">*</span></label>
            <div class="input-group">
                <input type="number" step="0.01" name="quantity" class="form-control @error('quantity') is-invalid @enderror"
                    value="{{ old('quantity', $movement->quantity ?? '') }}" placeholder="0.00" required id="quantityInput">
                <span class="input-group-text" id="unitDisplay">Unit</span>
            </div>
            @error('quantity') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <!-- Unit Cost -->
        <div class="col-md-4 mb-3">
            <label class="form-label">Unit Cost <span class="text-danger">*</span></label>
            <input type="number" step="0.01" name="unit_cost" class="form-control @error('unit_cost') is-invalid @enderror"
                value="{{ old('unit_cost', $movement->unit_cost ?? '') }}" placeholder="0.00" required id="unitCostInput">
            @error('unit_cost') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <!-- Total Cost (calculated) -->
        <div class="col-md-4 mb-3">
            <label class="form-label">Total Cost</label>
            <input type="number" step="0.01" name="total_cost" class="form-control" 
                value="{{ old('total_cost', $movement->total_cost ?? '') }}" readonly id="totalCostInput">
        </div>
    </div>

    <!-- Additional Information -->
    <div class="row">
        <div class="col-12">
            <h6 class="text-uppercase">Additional Information</h6>
            <hr>
        </div>
    </div>

    <div class="row">
        <!-- Reason -->
        <div class="col-md-12 mb-3">
            <label class="form-label">Reason <span class="text-danger">*</span></label>
            <textarea name="reason" class="form-control @error('reason') is-invalid @enderror"
                      rows="3" placeholder="Enter reason for this movement" required>{{ old('reason', $movement->reason ?? '') }}</textarea>
            @error('reason') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <!-- Notes -->
        <div class="col-md-12 mb-3">
            <label class="form-label">Notes</label>
            <textarea name="notes" class="form-control @error('notes') is-invalid @enderror"
                      rows="2" placeholder="Additional notes (optional)">{{ old('notes', $movement->notes ?? '') }}</textarea>
            @error('notes') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <button type="submit" class="btn btn-primary px-5">
                <i class="bx bx-save me-1"></i>{{ $isEdit ? 'Update' : 'Create' }} Movement
            </button>
            <a href="{{ route('inventory.movements.index') }}" class="btn btn-secondary px-5 ms-2">
                <i class="bx bx-x me-1"></i>Cancel
            </a>
        </div>
    </div>
</form>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const itemSelect = document.getElementById('itemSelect');
    const quantityInput = document.getElementById('quantityInput');
    const unitCostInput = document.getElementById('unitCostInput');
    const totalCostInput = document.getElementById('totalCostInput');
    const unitDisplay = document.getElementById('unitDisplay');

    // Update unit display and cost when item changes
    itemSelect.addEventListener('change', function() {
        const selectedOption = this.options[this.selectedIndex];
        if (selectedOption.value) {
            const unit = selectedOption.dataset.unit;
            const cost = selectedOption.dataset.cost;
            
            unitDisplay.textContent = unit;
            unitCostInput.value = cost;
            calculateTotal();
        } else {
            unitDisplay.textContent = 'Unit';
            unitCostInput.value = '';
            totalCostInput.value = '';
        }
    });

    // Calculate total when quantity or unit cost changes
    quantityInput.addEventListener('input', calculateTotal);
    unitCostInput.addEventListener('input', calculateTotal);

    function calculateTotal() {
        const quantity = parseFloat(quantityInput.value) || 0;
        const unitCost = parseFloat(unitCostInput.value) || 0;
        const total = quantity * unitCost;
        
        totalCostInput.value = total.toFixed(2);
    }

    // Initialize if editing
    @if($isEdit ?? false)
    const selectedOption = itemSelect.options[itemSelect.selectedIndex];
    if (selectedOption.value) {
        unitDisplay.textContent = selectedOption.dataset.unit;
    }
    @endif
});
</script>
@endpush
