@extends('layouts.main')

@section('title', 'Inventory Settings')

@section('content')
<div class="page-wrapper">
    <div class="page-content">
        <x-breadcrumbs-with-icons :links="[
            ['label' => 'Dashboard', 'url' => route('dashboard'), 'icon' => 'bx bx-home'],
            ['label' => 'Settings', 'url' => route('settings.index'), 'icon' => 'bx bx-cog'],
            ['label' => 'Inventory Settings', 'url' => '#', 'icon' => 'bx bx-package']
        ]" />
        
        <h6 class="mb-0 text-uppercase">INVENTORY SETTINGS</h6>
        <hr />

        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <h4 class="card-title mb-4">Configure Inventory Management Settings</h4>

                        @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="bx bx-check-circle me-2"></i>
                            {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                        @endif

                        @if(isset($errors) && $errors->any())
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

                        <form method="POST" action="{{ route('settings.inventory.update') }}">
                            @csrf
                            @method('PUT')

                            <div class="row">
                                <!-- Stock Management Settings -->
                                <div class="col-lg-6">
                                    <div class="card border-primary">
                                        <div class="card-header bg-primary text-white">
                                            <h5 class="mb-0">
                                                <i class="bx bx-box me-2"></i>Stock Management
                                            </h5>
                                        </div>
                                        <div class="card-body">
                                            <div class="mb-3">
                                                <label for="low_stock_threshold" class="form-label">Low Stock Threshold</label>
                                                <input type="number" class="form-control" id="low_stock_threshold" 
                                                       name="low_stock_threshold" value="{{ old('low_stock_threshold', $currentSettings['low_stock_threshold']) }}" 
                                                       min="0" step="1" required>
                                                <small class="text-muted">Alert when stock quantity falls below this number</small>
                                            </div>

                                            <div class="mb-3">
                                                <label for="auto_reorder_point" class="form-label">Auto Reorder Point</label>
                                                <input type="number" class="form-control" id="auto_reorder_point" 
                                                       name="auto_reorder_point" value="{{ old('auto_reorder_point', $currentSettings['auto_reorder_point']) }}" 
                                                       min="0" step="1" required>
                                                <small class="text-muted">Automatically suggest reordering when stock reaches this level</small>
                                            </div>

                                            <div class="mb-3">
                                                <label for="default_unit" class="form-label">Default Unit of Measurement</label>
                                                <select class="form-select" id="default_unit" name="default_unit" required>
                                                    <option value="pieces" {{ old('default_unit', $currentSettings['default_unit']) == 'pieces' ? 'selected' : '' }}>Pieces</option>
                                                    <option value="kg" {{ old('default_unit', $currentSettings['default_unit']) == 'kg' ? 'selected' : '' }}>Kilograms</option>
                                                    <option value="g" {{ old('default_unit', $currentSettings['default_unit']) == 'g' ? 'selected' : '' }}>Grams</option>
                                                    <option value="liters" {{ old('default_unit', $currentSettings['default_unit']) == 'liters' ? 'selected' : '' }}>Liters</option>
                                                    <option value="ml" {{ old('default_unit', $currentSettings['default_unit']) == 'ml' ? 'selected' : '' }}>Milliliters</option>
                                                    <option value="meters" {{ old('default_unit', $currentSettings['default_unit']) == 'meters' ? 'selected' : '' }}>Meters</option>
                                                    <option value="cm" {{ old('default_unit', $currentSettings['default_unit']) == 'cm' ? 'selected' : '' }}>Centimeters</option>
                                                    <option value="boxes" {{ old('default_unit', $currentSettings['default_unit']) == 'boxes' ? 'selected' : '' }}>Boxes</option>
                                                    <option value="sets" {{ old('default_unit', $currentSettings['default_unit']) == 'sets' ? 'selected' : '' }}>Sets</option>
                                                </select>
                                            </div>

                                            <div class="mb-3">
                                                <label for="default_location" class="form-label">Default Storage Location</label>
                                                <input type="text" class="form-control" id="default_location" 
                                                       name="default_location" value="{{ old('default_location', $currentSettings['default_location']) }}" 
                                                       maxlength="100">
                                                <small class="text-muted">Default location for new inventory items</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Tracking Settings -->
                                <div class="col-lg-6">
                                    <div class="card border-success">
                                        <div class="card-header bg-success text-white">
                                            <h5 class="mb-0">
                                                <i class="bx bx-search-alt me-2"></i>Tracking Settings
                                            </h5>
                                        </div>
                                        <div class="card-body">
                                            <div class="mb-3">
                                                <label for="barcode_prefix" class="form-label">Barcode Prefix</label>
                                                <input type="text" class="form-control" id="barcode_prefix" 
                                                       name="barcode_prefix" value="{{ old('barcode_prefix', $currentSettings['barcode_prefix']) }}" 
                                                       maxlength="10">
                                                <small class="text-muted">Prefix for auto-generated barcodes (e.g., INV001, INV002)</small>
                                            </div>

                                            <div class="mb-3">
                                                <div class="form-check form-switch">
                                                    <input class="form-check-input" type="checkbox" id="enable_batch_tracking" 
                                                           name="enable_batch_tracking" value="1" 
                                                           {{ old('enable_batch_tracking', $currentSettings['enable_batch_tracking']) ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="enable_batch_tracking">
                                                        Enable Batch Tracking
                                                    </label>
                                                </div>
                                                <small class="text-muted">Track inventory items by production batches</small>
                                            </div>

                                            <div class="mb-3">
                                                <div class="form-check form-switch">
                                                    <input class="form-check-input" type="checkbox" id="enable_expiry_tracking" 
                                                           name="enable_expiry_tracking" value="1" 
                                                           {{ old('enable_expiry_tracking', $currentSettings['enable_expiry_tracking']) ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="enable_expiry_tracking">
                                                        Enable Expiry Date Tracking
                                                    </label>
                                                </div>
                                                <small class="text-muted">Track expiry dates for perishable items</small>
                                            </div>

                                            <div class="mb-3">
                                                <div class="form-check form-switch">
                                                    <input class="form-check-input" type="checkbox" id="enable_serial_tracking" 
                                                           name="enable_serial_tracking" value="1" 
                                                           {{ old('enable_serial_tracking', $currentSettings['enable_serial_tracking']) ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="enable_serial_tracking">
                                                        Enable Serial Number Tracking
                                                    </label>
                                                </div>
                                                <small class="text-muted">Track individual items by serial numbers</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Accounting Settings -->
                            <div class="row mt-4">
                                <div class="col-12">
                                    <div class="card border-warning">
                                        <div class="card-header bg-warning text-white">
                                            <h5 class="mb-0">
                                                <i class="bx bx-calculator me-2"></i>Default Accounting Settings
                                            </h5>
                                        </div>
                                        <div class="card-body">
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="mb-3">
                                                        <label for="default_inventory_account" class="form-label">Default Inventory Account</label>
                                                        <select class="form-select" id="default_inventory_account" name="default_inventory_account" required>
                                                            <option value="">Select Inventory Account (Assets)</option>
                                                            @foreach($inventoryAccounts as $account)
                                                            <option value="{{ $account->id }}" {{ old('default_inventory_account', $currentSettings['default_inventory_account']) == $account->id ? 'selected' : '' }}>
                                                                {{ $account->account_code }} - {{ $account->account_name }}
                                                            </option>
                                                            @endforeach
                                                        </select>
                                                        <small class="text-muted">Account used for inventory asset valuation</small>
                                                    </div>

                                                    <div class="mb-3">
                                                        <label for="default_sales_account" class="form-label">Default Sales Account</label>
                                                        <select class="form-select" id="default_sales_account" name="default_sales_account" required>
                                                            <option value="">Select Sales Account (Revenue)</option>
                                                            @foreach($salesAccounts as $account)
                                                            <option value="{{ $account->id }}" {{ old('default_sales_account', $currentSettings['default_sales_account']) == $account->id ? 'selected' : '' }}>
                                                                {{ $account->account_code }} - {{ $account->account_name }}
                                                            </option>
                                                            @endforeach
                                                        </select>
                                                        <small class="text-muted">Account used for recording sales transactions</small>
                                                    </div>
                                                </div>

                                                <div class="col-md-6">
                                                    <div class="mb-3">
                                                        <label for="default_cost_account" class="form-label">Default Cost Account</label>
                                                        <select class="form-select" id="default_cost_account" name="default_cost_account" required>
                                                            <option value="">Select Cost Account (Expenses)</option>
                                                            @foreach($costAccounts as $account)
                                                            <option value="{{ $account->id }}" {{ old('default_cost_account', $currentSettings['default_cost_account']) == $account->id ? 'selected' : '' }}>
                                                                {{ $account->account_code }} - {{ $account->account_name }}
                                                            </option>
                                                            @endforeach
                                                        </select>
                                                        <small class="text-muted">Account used for recording cost of goods sold</small>
                                                    </div>

                                                    <div class="mb-3">
                                                        <label for="default_opening_balance_account" class="form-label">Default Opening Balance Account</label>
                                                        <select class="form-select" id="default_opening_balance_account" name="default_opening_balance_account" required>
                                                            <option value="">Select Opening Balance Account (Equity)</option>
                                                            @foreach($openingBalanceAccounts as $account)
                                                            <option value="{{ $account->id }}" {{ old('default_opening_balance_account', $currentSettings['default_opening_balance_account']) == $account->id ? 'selected' : '' }}>
                                                                {{ $account->account_code }} - {{ $account->account_name }}
                                                            </option>
                                                            @endforeach
                                                        </select>
                                                        <small class="text-muted">Account used for recording opening inventory balances</small>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Quick Settings -->
                            <div class="row mt-4">
                                <div class="col-12">
                                    <div class="card border-info">
                                        <div class="card-header bg-info text-white">
                                            <h5 class="mb-0">
                                                <i class="bx bx-cog me-2"></i>Quick Configuration Options
                                            </h5>
                                        </div>
                                        <div class="card-body">
                                            <div class="row">
                                                <div class="col-md-4">
                                                    <button type="button" class="btn btn-outline-primary w-100 mb-2" 
                                                            onclick="setDefaults('retail')">
                                                        <i class="bx bx-store me-1"></i>
                                                        Retail Store Setup
                                                    </button>
                                                    <small class="text-muted">Basic settings for retail inventory</small>
                                                </div>
                                                <div class="col-md-4">
                                                    <button type="button" class="btn btn-outline-success w-100 mb-2" 
                                                            onclick="setDefaults('warehouse')">
                                                        <i class="bx bx-box me-1"></i>
                                                        Warehouse Setup
                                                    </button>
                                                    <small class="text-muted">Advanced tracking for large inventory</small>
                                                </div>
                                                <div class="col-md-4">
                                                    <button type="button" class="btn btn-outline-warning w-100 mb-2" 
                                                            onclick="setDefaults('manufacturing')">
                                                        <i class="bx bx-wrench me-1"></i>
                                                        Manufacturing Setup
                                                    </button>
                                                    <small class="text-muted">Full tracking with batch and serial numbers</small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Action Buttons -->
                            <div class="row mt-4">
                                <div class="col-12">
                                    <div class="d-flex justify-content-between">
                                        <a href="{{ route('settings.index') }}" class="btn btn-secondary">
                                            <i class="bx bx-arrow-back me-1"></i>Back to Settings
                                        </a>
                                        <div>
                                            <button type="button" class="btn btn-outline-primary me-2" onclick="resetForm()">
                                                <i class="bx bx-refresh me-1"></i>Reset
                                            </button>
                                            <button type="submit" class="btn btn-primary">
                                                <i class="bx bx-check me-1"></i>Save Inventory Settings
                                            </button>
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
function setDefaults(type) {
    switch(type) {
        case 'retail':
            document.getElementById('low_stock_threshold').value = 5;
            document.getElementById('auto_reorder_point').value = 2;
            document.getElementById('default_unit').value = 'pieces';
            document.getElementById('barcode_prefix').value = 'RTL';
            document.getElementById('enable_batch_tracking').checked = false;
            document.getElementById('enable_expiry_tracking').checked = true;
            document.getElementById('enable_serial_tracking').checked = false;
            document.getElementById('default_location').value = 'Store Floor';
            document.getElementById('default_inventory_account').value = '1301';
            document.getElementById('default_sales_account').value = '4001';
            document.getElementById('default_cost_account').value = '5001';
            document.getElementById('default_opening_balance_account').value = '3001';
            break;
        case 'warehouse':
            document.getElementById('low_stock_threshold').value = 20;
            document.getElementById('auto_reorder_point').value = 10;
            document.getElementById('default_unit').value = 'boxes';
            document.getElementById('barcode_prefix').value = 'WHS';
            document.getElementById('enable_batch_tracking').checked = true;
            document.getElementById('enable_expiry_tracking').checked = true;
            document.getElementById('enable_serial_tracking').checked = false;
            document.getElementById('default_location').value = 'Main Warehouse';
            document.getElementById('default_inventory_account').value = '1301';
            document.getElementById('default_sales_account').value = '4002';
            document.getElementById('default_cost_account').value = '5001';
            document.getElementById('default_opening_balance_account').value = '3001';
            break;
        case 'manufacturing':
            document.getElementById('low_stock_threshold').value = 50;
            document.getElementById('auto_reorder_point').value = 25;
            document.getElementById('default_unit').value = 'pieces';
            document.getElementById('barcode_prefix').value = 'MFG';
            document.getElementById('enable_batch_tracking').checked = true;
            document.getElementById('enable_expiry_tracking').checked = true;
            document.getElementById('enable_serial_tracking').checked = true;
            document.getElementById('default_location').value = 'Production Floor';
            document.getElementById('default_inventory_account').value = '1302';
            document.getElementById('default_sales_account').value = '4002';
            document.getElementById('default_cost_account').value = '5002';
            document.getElementById('default_opening_balance_account').value = '3001';
            break;
    }
    
    // Show success message
    Swal.fire({
        icon: 'success',
        title: 'Settings Applied!',
        text: `${type.charAt(0).toUpperCase() + type.slice(1)} defaults have been applied.`,
        timer: 2000,
        showConfirmButton: false
    });
}

function resetForm() {
    Swal.fire({
        title: 'Reset Form?',
        text: 'This will reset all fields to their default values.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Yes, reset it!'
    }).then((result) => {
        if (result.isConfirmed) {
            document.getElementById('low_stock_threshold').value = 10;
            document.getElementById('auto_reorder_point').value = 5;
            document.getElementById('default_unit').value = 'pieces';
            document.getElementById('barcode_prefix').value = 'INV';
            document.getElementById('enable_batch_tracking').checked = true;
            document.getElementById('enable_expiry_tracking').checked = true;
            document.getElementById('enable_serial_tracking').checked = false;
            document.getElementById('default_location').value = 'Main Warehouse';
            document.getElementById('default_inventory_account').value = '1301';
            document.getElementById('default_sales_account').value = '4001';
            document.getElementById('default_cost_account').value = '5001';
            document.getElementById('default_opening_balance_account').value = '3001';
            
            Swal.fire('Reset!', 'Form has been reset to default values.', 'success');
        }
    });
}
</script>
@endpush

@push('styles')
<style>
.card-header {
    font-weight: 600;
}

.form-check-input:checked {
    background-color: #0d6efd;
    border-color: #0d6efd;
}

.btn-outline-primary:hover,
.btn-outline-success:hover,
.btn-outline-warning:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}

.card {
    transition: all 0.3s ease;
}

.card:hover {
    box-shadow: 0 8px 25px rgba(0,0,0,0.1);
}

.alert {
    border-radius: 10px;
}

.form-control:focus,
.form-select:focus {
    border-color: #86b7fe;
    box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25);
}
</style>
@endpush
