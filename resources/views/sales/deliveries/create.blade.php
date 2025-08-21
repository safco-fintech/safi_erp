@extends('layouts.main')

@section('title', 'Create Delivery')

@section('content')
<div class="page-wrapper">
    <div class="page-content">
        <x-breadcrumbs-with-icons :links="[
            ['label' => 'Dashboard', 'url' => route('dashboard'), 'icon' => 'bx bx-home'],
            ['label' => 'Sales', 'url' => route('sales.index'), 'icon' => 'bx bx-shopping-bag'],
            ['label' => 'Deliveries', 'url' => route('sales.deliveries.index'), 'icon' => 'bx bx-truck'],
            ['label' => 'Create', 'url' => '#', 'icon' => 'bx bx-plus']
        ]" />
        <h6 class="mb-0 text-uppercase">CREATE DELIVERY</h6>
        <hr />

        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="bx bx-truck me-2"></i>New Delivery</h5>
            </div>
            <div class="card-body">
                <form id="delivery-form">
                    @csrf
                    <div class="row">
                        <!-- Customer Information -->
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="customer_id" class="form-label">Customer <span class="text-danger">*</span></label>
                                <select class="form-select select2-single" id="customer_id" name="customer_id" required>
                                    <option value="">Select Customer</option>
                                    @foreach($customers as $customer)
                                        <option value="{{ $customer->id }}">{{ $customer->name }}</option>
                                    @endforeach
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="delivery_date" class="form-label">Delivery Date <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="delivery_date" name="delivery_date" 
                                       value="{{ date('Y-m-d') }}" required>
                                <div class="invalid-feedback"></div>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="delivery_time" class="form-label">Delivery Time</label>
                                <input type="time" class="form-control" id="delivery_time" name="delivery_time">
                                <div class="invalid-feedback"></div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="delivery_type" class="form-label">Delivery Type <span class="text-danger">*</span></label>
                                <select class="form-select" id="delivery_type" name="delivery_type" required>
                                    <option value="delivery">Delivery</option>
                                    <option value="pickup">Customer Pickup</option>
                                    <option value="shipping">Shipping</option>
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="contact_person" class="form-label">Contact Person</label>
                                <input type="text" class="form-control" id="contact_person" name="contact_person" 
                                       placeholder="Name of contact person">
                                <div class="invalid-feedback"></div>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="contact_phone" class="form-label">Contact Phone</label>
                                <input type="text" class="form-control" id="contact_phone" name="contact_phone" 
                                       placeholder="Contact phone number">
                                <div class="invalid-feedback"></div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="delivery_address" class="form-label">Delivery Address</label>
                                <textarea class="form-control" id="delivery_address" name="delivery_address" rows="3" 
                                          placeholder="Full delivery address..."></textarea>
                                <div class="invalid-feedback"></div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="delivery_instructions" class="form-label">Delivery Instructions</label>
                                <textarea class="form-control" id="delivery_instructions" name="delivery_instructions" rows="3" 
                                          placeholder="Special delivery instructions..."></textarea>
                                <div class="invalid-feedback"></div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="vehicle_number" class="form-label">Vehicle Number</label>
                                <input type="text" class="form-control" id="vehicle_number" name="vehicle_number" 
                                       placeholder="Vehicle registration number">
                                <div class="invalid-feedback"></div>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="driver_name" class="form-label">Driver Name</label>
                                <input type="text" class="form-control" id="driver_name" name="driver_name" 
                                       placeholder="Driver's name">
                                <div class="invalid-feedback"></div>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="driver_phone" class="form-label">Driver Phone</label>
                                <input type="text" class="form-control" id="driver_phone" name="driver_phone" 
                                       placeholder="Driver's phone number">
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
                                            <th width="10%">Unit Weight</th>
                                            <th width="10%">Location</th>
                                            <th width="10%">Batch #</th>
                                            <th width="10%">Expiry Date</th>
                                            <th width="8%">Action</th>
                                            <th width="4%"></th>
                                        </tr>
                                    </thead>
                                    <tbody id="items-tbody">
                                        <!-- Items will be added here dynamically -->
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <td colspan="5" class="text-end"><strong>Total Quantity:</strong></td>
                                            <td><strong id="total-quantity">0.00</strong></td>
                                            <td></td>
                                            <td></td>
                                        </tr>
                                        <tr>
                                            <td colspan="5" class="text-end"><strong>Total Weight:</strong></td>
                                            <td><strong id="total-weight">0.00 kg</strong></td>
                                            <td></td>
                                            <td></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Notes -->
                    <div class="row mt-4">
                        <div class="col-md-12">
                            <div class="mb-3">
                                <label for="notes" class="form-label">Notes</label>
                                <textarea class="form-control" id="notes" name="notes" rows="4" 
                                          placeholder="Additional notes for this delivery..."></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="d-flex gap-2 justify-content-end">
                        <a href="{{ route('sales.deliveries.index') }}" class="btn btn-outline-secondary">
                            <i class="bx bx-x me-1"></i>Cancel
                        </a>
                        <button type="submit" class="btn btn-primary" id="submit-btn">
                            <i class="bx bx-check me-1"></i>Create Delivery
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
                                    data-stock="{{ $item->current_stock }}"
                                    data-unit="{{ $item->unit_of_measure }}"
                                    data-weight="{{ $item->unit_weight ?? 0 }}">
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
                            <label for="modal_unit_weight" class="form-label">Unit Weight (kg)</label>
                            <input type="number" class="form-control" id="modal_unit_weight" step="0.01" min="0">
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="modal_location" class="form-label">Location</label>
                            <input type="text" class="form-control" id="modal_location" placeholder="Warehouse location">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="modal_batch_number" class="form-label">Batch Number</label>
                            <input type="text" class="form-control" id="modal_batch_number" placeholder="Batch number">
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="modal_expiry_date" class="form-label">Expiry Date</label>
                            <input type="date" class="form-control" id="modal_expiry_date">
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="add-item-to-table">Add Item</button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
$(document).ready(function() {
    let itemCounter = 0;
    const selectedItems = {}; // To keep track of items already added

    // Initialize Select2 for customer and item selection
    $('.select2-single').select2({
        theme: 'bootstrap-5',
        width: $(this).data('width') ? $(this).data('width') : $(this).hasClass('w-100') ? '100%' : 'style',
        placeholder: $(this).data('placeholder'),
    });

    $('.select2-modal').select2({
        dropdownParent: $('#itemModal'),
        theme: 'bootstrap-5',
        width: $(this).data('width') ? $(this).data('width') : $(this).hasClass('w-100') ? '100%' : 'style',
        placeholder: $(this).data('placeholder'),
    });

    // Populate form if order data is available (for conversion)
    @if(isset($order) && $order)
        $('#customer_id').val('{{ $order->customer_id }}').trigger('change');
        $('#delivery_date').val('{{ date('Y-m-d') }}'); // Set current date for delivery
        $('#delivery_address').val('{{ $order->customer->address ?? '' }}');
        $('#contact_person').val('{{ $order->customer->contact_person ?? '' }}');
        $('#contact_phone').val('{{ $order->customer->phone ?? '' }}');
        $('#notes').val('Delivery for Order: {{ $order->order_number }}');
        // Add order ID to form data
        $('<input>').attr({
            type: 'hidden',
            id: 'sales_order_id',
            name: 'sales_order_id',
            value: '{{ $order->id }}'
        }).appendTo('#delivery-form');

        @foreach($order->items as $item)
            addItemToTable({
                id: '{{ $item->inventory_item_id }}',
                name: '{{ $item->item_name }}',
                code: '{{ $item->item_code }}',
                quantity: '{{ $item->quantity }}',
                unit_of_measure: '{{ $item->inventoryItem->unit_of_measure ?? 'N/A' }}',
                unit_weight: '{{ $item->inventoryItem->unit_weight ?? 0 }}',
                sales_order_item_id: '{{ $item->id }}'
            });
        @endforeach
    @endif

    // Add Item button click
    $('#add-item').click(function() {
        $('#itemModal').modal('show');
        // Reset modal fields
        $('#modal_item_id').val('').trigger('change');
        $('#modal_quantity').val(1);
        $('#modal_unit_weight').val('');
        $('#modal_location').val('');
        $('#modal_batch_number').val('');
        $('#modal_expiry_date').val('');
    });

    // When an item is selected in the modal
    $('#modal_item_id').change(function() {
        const selectedOption = $(this).find(':selected');
        const unitWeight = selectedOption.data('weight');
        $('#modal_unit_weight').val(unitWeight);
    });

    // Add Item to Table button click
    $('#add-item-to-table').click(function() {
        const itemId = $('#modal_item_id').val();
        const itemName = $('#modal_item_id option:selected').data('name');
        const itemCode = $('#modal_item_id option:selected').data('code');
        const unitOfMeasure = $('#modal_item_id option:selected').data('unit');
        const quantity = parseFloat($('#modal_quantity').val());
        const unitWeight = parseFloat($('#modal_unit_weight').val()) || 0;
        const location = $('#modal_location').val();
        const batchNumber = $('#modal_batch_number').val();
        const expiryDate = $('#modal_expiry_date').val();

        if (!itemId || isNaN(quantity) || quantity <= 0) {
            alert('Please select an item and enter valid quantity.');
            return;
        }

        if (selectedItems[itemId]) {
            alert('This item has already been added.');
            return;
        }

        addItemToTable({
            id: itemId,
            name: itemName,
            code: itemCode,
            unit_of_measure: unitOfMeasure,
            quantity: quantity,
            unit_weight: unitWeight,
            location: location,
            batch_number: batchNumber,
            expiry_date: expiryDate
        });

        selectedItems[itemId] = true; // Mark item as added
        $('#itemModal').modal('hide');
    });

    function addItemToTable(item) {
        itemCounter++;
        const rowId = `item-row-${itemCounter}`;
        const totalWeight = item.quantity * item.unit_weight;

        const newRow = `
            <tr id="${rowId}">
                <td>
                    <strong>${item.name}</strong><br>
                    <small class="text-muted">${item.code} (${item.unit_of_measure})</small>
                    <input type="hidden" name="items[${itemCounter}][inventory_item_id]" value="${item.id}">
                    <input type="hidden" name="items[${itemCounter}][item_name]" value="${item.name}">
                    <input type="hidden" name="items[${itemCounter}][item_code]" value="${item.code}">
                    <input type="hidden" name="items[${itemCounter}][unit_of_measure]" value="${item.unit_of_measure}">
                    ${item.sales_order_item_id ? `<input type="hidden" name="items[${itemCounter}][sales_order_item_id]" value="${item.sales_order_item_id}">` : ''}
                </td>
                <td><input type="number" class="form-control item-quantity" name="items[${itemCounter}][quantity]" value="${item.quantity}" step="0.01" min="0.01" data-row-id="${rowId}"></td>
                <td><input type="number" class="form-control item-unit-weight" name="items[${itemCounter}][unit_weight]" value="${item.unit_weight}" step="0.01" min="0" data-row-id="${rowId}"></td>
                <td><input type="text" class="form-control" name="items[${itemCounter}][location]" value="${item.location || ''}" placeholder="Location"></td>
                <td><input type="text" class="form-control" name="items[${itemCounter}][batch_number]" value="${item.batch_number || ''}" placeholder="Batch #"></td>
                <td><input type="date" class="form-control" name="items[${itemCounter}][expiry_date]" value="${item.expiry_date || ''}"></td>
                <td>
                    <button type="button" class="btn btn-danger btn-sm remove-item" data-row-id="${rowId}" data-item-id="${item.id}">
                        <i class="bx bx-trash"></i>
                    </button>
                </td>
            </tr>
        `;
        $('#items-tbody').append(newRow);
        calculateTotals();
    }

    // Remove item from table
    $(document).on('click', '.remove-item', function() {
        const rowId = $(this).data('row-id');
        const itemId = $(this).data('item-id');
        $(`#${rowId}`).remove();
        delete selectedItems[itemId]; // Remove from tracking
        calculateTotals();
    });

    // Recalculate totals on input change
    $(document).on('input', '.item-quantity, .item-unit-weight', function() {
        calculateTotals();
    });

    function calculateTotals() {
        let totalQuantity = 0;
        let totalWeight = 0;

        $('#items-tbody tr').each(function() {
            const quantity = parseFloat($(this).find('.item-quantity').val()) || 0;
            const unitWeight = parseFloat($(this).find('.item-unit-weight').val()) || 0;
            
            totalQuantity += quantity;
            totalWeight += (quantity * unitWeight);
        });

        $('#total-quantity').text(totalQuantity.toFixed(2));
        $('#total-weight').text(totalWeight.toFixed(2) + ' kg');
    }

    // Initial calculation
    calculateTotals();

    // Form submission
    $('#delivery-form').submit(function(e) {
        e.preventDefault();
        
        const formData = $(this).serializeArray();

        $.ajax({
            url: '{{ route("sales.deliveries.store") }}',
            type: 'POST',
            data: formData,
            success: function(response) {
                if (response.success) {
                    Swal.fire('Success', response.message, 'success').then(() => {
                        window.location.href = response.redirect_url;
                    });
                } else {
                    let errorMessage = response.message || 'An unknown error occurred.';
                    if (response.errors) {
                        errorMessage += '<br><ul>';
                        $.each(response.errors, function(key, value) {
                            errorMessage += `<li>${value}</li>`;
                            // Highlight invalid fields
                            const input = $(`[name="${key}"]`);
                            if (input.length) {
                                input.addClass('is-invalid');
                                input.next('.invalid-feedback').text(value);
                            }
                            // Handle nested item errors
                            if (key.startsWith('items.')) {
                                const parts = key.split('.');
                                const itemIndex = parts[1];
                                const fieldName = parts[2];
                                const itemInput = $(`[name="items[${itemIndex}][${fieldName}]"]`);
                                if (itemInput.length) {
                                    itemInput.addClass('is-invalid');
                                    itemInput.next('.invalid-feedback').text(value);
                                }
                            }
                        });
                        errorMessage += '</ul>';
                    }
                    Swal.fire('Error', errorMessage, 'error');
                }
            },
            error: function(xhr) {
                let errorMessage = 'An error occurred. Please try again.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMessage = xhr.responseJSON.message;
                }
                Swal.fire('Error', errorMessage, 'error');
            }
        });
    });
});
</script>
@endpush
@endsection 