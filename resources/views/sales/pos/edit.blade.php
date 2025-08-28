@extends('layouts.main')

@section('title', 'Edit POS Sale')

@section('content')
<div class="page-wrapper">
	<div class="page-content">
		<x-breadcrumbs-with-icons :links="[
			['label' => 'Dashboard', 'url' => route('dashboard'), 'icon' => 'bx bx-home'],
			['label' => 'Sales', 'url' => route('sales.index'), 'icon' => 'bx bx-store'],
			['label' => 'Sales POS List', 'url' => route('sales.pos.list'), 'icon' => 'bx bx-receipt'],
			['label' => 'Edit POS Sale', 'url' => '#', 'icon' => 'bx bx-edit']
		]" />

		<div class="row">
			<div class="col-12">
				<div class="card">
					<div class="card-header d-flex justify-content-between align-items-center">
						<h5 class="mb-0"><i class="bx bx-edit me-2"></i>Edit POS Sale</h5>
						<div>
							<a href="{{ route('sales.pos.show', $posSale->encoded_id) }}" class="btn btn-secondary"><i class="bx bx-show me-1"></i>View</a>
							<a href="{{ route('sales.pos.list') }}" class="btn btn-outline-primary"><i class="bx bx-list-ul me-1"></i>Back to List</a>
						</div>
					</div>
					<div class="card-body">
						<form action="{{ route('sales.pos.update', $posSale->encoded_id) }}" method="POST" id="posEditForm">
							@csrf
							@method('PUT')

							<div class="row g-3">
								<div class="col-md-4">
									<div class="border rounded p-3 h-100">
										<h6 class="text-primary mb-3">Sale Information</h6>
										<div class="mb-3">
											<label class="form-label">POS Number</label>
											<input type="text" class="form-control" value="{{ $posSale->pos_number }}" disabled>
										</div>
										<div class="mb-3">
											<label class="form-label">Date & Time</label>
											<input type="datetime-local" name="sale_date" class="form-control" value="{{ optional($posSale->sale_date)->format('Y-m-d\TH:i') }}" required>
										</div>
										<div class="mb-3">
											<label class="form-label">Currency</label>
											@php $currencies = app(\App\Services\ExchangeRateService::class)->getSupportedCurrencies(); @endphp
											<select name="currency" class="form-select">
												@foreach($currencies as $code => $label)
													<option value="{{ $code }}" {{ old('currency', $posSale->currency ?? 'TZS') == $code ? 'selected' : '' }}>{{ $label }} ({{ $code }})</option>
												@endforeach
											</select>
										</div>
										<div class="mb-3">
											<label class="form-label">Exchange Rate</label>
											<input type="number" name="exchange_rate" class="form-control" value="{{ old('exchange_rate', number_format($posSale->exchange_rate ?? 1, 6, '.', '')) }}" step="0.000001" min="0.000001">
											<small class="text-muted">Rate relative to TZS</small>
										</div>
										<div class="mb-3">
											<label class="form-label">Customer</label>
											@if($posSale->customer_id)
												<input type="hidden" name="customer_id" value="{{ $posSale->customer_id }}">
												<input type="text" class="form-control" value="{{ optional($posSale->customer)->name }}" disabled>
											@else
												<input type="hidden" name="customer_id" value="">
												<input type="text" name="customer_name" class="form-control" value="{{ $posSale->customer_name ?? 'Walk-in Customer' }}" placeholder="Customer name (optional)">
											@endif
										</div>
										<div class="mb-3">
											<label class="form-label">Notes</label>
											<textarea name="notes" class="form-control" rows="3" placeholder="Notes...">{{ $posSale->notes }}</textarea>
										</div>
									</div>
								</div>
								<div class="col-md-8">
									<div class="border rounded p-3 h-100">
										<h6 class="text-primary mb-3">Items</h6>
										<div class="table-responsive">
											<table class="table table-bordered align-middle" id="itemsTable">
												<thead>
													<tr>
														<th style="width:35%">Item</th>
														<th class="text-end" style="width:12%">Qty</th>
														<th class="text-end" style="width:18%">Unit Price</th>
														<th class="text-end" style="width:12%">VAT %</th>
														<th style="width:15%">VAT Type</th>
														<th style="width:8%"></th>
													</tr>
												</thead>
												<tbody>
													@foreach($posSale->items as $index => $item)
													<tr>
														<td>
															<select name="items[{{ $index }}][item_id]" class="form-select item-select" required>
																<option value="">Select item</option>
																													@foreach($inventoryItems as $inv)
														<option value="{{ $inv->id }}" 
															data-price="{{ $inv->unit_price }}" 
															data-vat-rate="{{ $inv->vat_rate ?? 18 }}" 
															data-vat-type="{{ $inv->vat_type ?? 'inclusive' }}"
															{{ $inv->id == $item->inventory_item_id ? 'selected' : '' }}>
															{{ $inv->name }} ({{ $inv->code }}) - TZS {{ number_format($inv->unit_price ?? 0, 2) }}
														</option>
													@endforeach
															</select>
														</td>
														<td>
															<input type="number" name="items[{{ $index }}][quantity]" class="form-control text-end" step="0.01" min="0.01" value="{{ number_format($item->quantity, 2, '.', '') }}" required>
														</td>
														<td>
															<input type="number" name="items[{{ $index }}][unit_price]" class="form-control text-end" step="0.01" min="0" value="{{ number_format($item->unit_price, 2, '.', '') }}" required>
														</td>
														<td>
															<input type="number" name="items[{{ $index }}][vat_rate]" class="form-control text-end" step="0.01" min="0" value="{{ number_format($item->vat_rate ?? 18, 2, '.', '') }}">
														</td>
														<td>
															<select name="items[{{ $index }}][vat_type]" class="form-select">
																<option value="inclusive" {{ ($item->vat_type ?? 'inclusive') == 'inclusive' ? 'selected' : '' }}>Inclusive</option>
																<option value="exclusive" {{ ($item->vat_type ?? '') == 'exclusive' ? 'selected' : '' }}>Exclusive</option>
																<option value="no_vat" {{ ($item->vat_type ?? '') == 'no_vat' ? 'selected' : '' }}>No VAT</option>
															</select>
														</td>
														<td class="text-center">
															<button type="button" class="btn btn-sm btn-outline-danger" onclick="removeItemRow(this)"><i class="bx bx-trash"></i></button>
														</td>
													</tr>
													@endforeach
												</tbody>
											</table>
										</div>
										<div class="d-flex justify-content-between">
											<button type="button" class="btn btn-outline-secondary" onclick="addItemRow()"><i class="bx bx-plus me-1"></i>Add Item</button>
										</div>

										<hr>
										<h6 class="text-primary mb-3">Payment & Totals</h6>
										<div class="row g-3">
											<div class="col-md-6">
												<label class="form-label">Paid From (Bank Account)</label>
												<select name="bank_account_id" class="form-select" required>
													<option value="">Select bank account</option>
													@foreach($bankAccounts as $bank)
														<option value="{{ $bank->id }}" {{ $posSale->bank_account_id == $bank->id ? 'selected' : '' }}>{{ $bank->name }}</option>
													@endforeach
												</select>
											</div>
											<div class="col-md-6">
												<label class="form-label">Amount Paid (TZS)</label>
												<input type="number" name="bank_amount" class="form-control text-end" step="0.01" min="0" value="{{ number_format($posSale->bank_amount ?? 0, 2, '.', '') }}" required>
											</div>
											<div class="col-md-6">
												<label class="form-label">Discount Type</label>
												<select name="discount_type" class="form-select" required>
													<option value="percentage" {{ ($posSale->discount_type ?? 'percentage') == 'percentage' ? 'selected' : '' }}>Percentage</option>
													<option value="fixed" {{ ($posSale->discount_type ?? '') == 'fixed' ? 'selected' : '' }}>Fixed</option>
												</select>
											</div>
											<div class="col-md-6">
												<label class="form-label">Discount Amount</label>
												<input type="number" name="discount_amount" class="form-control text-end" step="0.01" min="0" value="{{ number_format($posSale->discount_amount ?? 0, 2, '.', '') }}">
											</div>
										</div>

										<!-- Summary Section -->
										<div class="mt-4 border rounded p-3 bg-light">
											<h6 class="text-primary mb-3">Summary</h6>
											<div class="row">
												<div class="col-md-3">
													<div class="d-flex justify-content-between mb-2">
														<span>Subtotal:</span>
														<span id="subtotal">TZS 0.00</span>
													</div>
												</div>
												<div class="col-md-3">
													<div class="d-flex justify-content-between mb-2">
														<span>VAT:</span>
														<span id="vat-total">TZS 0.00</span>
													</div>
												</div>
												<div class="col-md-3">
													<div class="d-flex justify-content-between mb-2">
														<span>Discount:</span>
														<span id="discount-total">TZS 0.00</span>
													</div>
												</div>
												<div class="col-md-3">
													<div class="d-flex justify-content-between mb-2 fw-bold text-primary">
														<span>Total:</span>
														<span id="grand-total">TZS 0.00</span>
													</div>
												</div>
											</div>
										</div>

										<div class="mt-4 d-flex justify-content-end gap-2">
											<button type="submit" class="btn btn-primary"><i class="bx bx-save me-1"></i>Save Changes</button>
											<a href="{{ route('sales.pos.show', $posSale->encoded_id) }}" class="btn btn-light">Cancel</a>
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
	$(document).ready(function() {
		// Initialize Select2 for existing item dropdowns
		initializeSelect2();
		
		// Initialize Select2 for any new rows
		$(document).on('select2:open', function() {
			initializeSelect2();
		});

		// Add event listeners for quantity and price changes
		$(document).on('input', 'input[name*="[quantity]"], input[name*="[unit_price]"]', function() {
			updateTotalAmount();
		});

		// Add event listeners for VAT changes
		$(document).on('input', 'input[name*="[vat_rate]"]', function() {
			updateTotalAmount();
		});

		$(document).on('change', 'select[name*="[vat_type]"]', function() {
			updateTotalAmount();
		});

		// Add event listener for discount changes
		$(document).on('input', 'input[name="discount_amount"]', function() {
			updateTotalAmount();
		});

		// Add event listener for discount type changes
		$(document).on('change', 'select[name="discount_type"]', function() {
			updateTotalAmount();
		});

		// Initial calculation
		updateTotalAmount();

		// Handle form submission
		$('#posEditForm').on('submit', function(e) {
			e.preventDefault();
			
			// Show loading state
			const submitBtn = $(this).find('button[type="submit"]');
			const originalText = submitBtn.html();
			submitBtn.html('<i class="bx bx-loader bx-spin me-1"></i>Saving...').prop('disabled', true);

			$.ajax({
				url: $(this).attr('action'),
				method: 'POST',
				data: $(this).serialize(),
				success: function(response) {
					if (response.success) {
						Swal.fire({
							icon: 'success',
							title: 'Success!',
							text: response.message,
							showConfirmButton: true,
							confirmButtonText: 'OK'
						}).then((result) => {
							if (result.isConfirmed) {
								window.location.href = response.redirect_url;
							}
						});
					} else {
						Swal.fire({
							icon: 'error',
							title: 'Error!',
							text: response.message || 'Failed to update POS sale'
						});
					}
				},
				error: function(xhr) {
					let errorMessage = 'An error occurred while updating the POS sale';
					if (xhr.responseJSON && xhr.responseJSON.message) {
						errorMessage = xhr.responseJSON.message;
					}
					
					Swal.fire({
						icon: 'error',
						title: 'Error!',
						text: errorMessage
					});
				},
				complete: function() {
					// Restore button state
					submitBtn.html(originalText).prop('disabled', false);
				}
			});
		});
	});

	function initializeSelect2() {
		$('select[name*="[item_id]"]').each(function() {
			if (!$(this).hasClass('select2-hidden-accessible')) {
				$(this).select2({
					placeholder: 'Select item',
					allowClear: true,
					width: '100%'
				}).on('select2:select', function(e) {
					const itemId = e.params.data.id;
					const row = $(this).closest('tr');
					loadItemDetails(itemId, row);
				});
			}
		});
	}

	function loadItemDetails(itemId, row) {
		$.ajax({
			url: `{{ route('sales.pos.item-details') }}`,
			method: 'POST',
			data: {
				item_id: itemId,
				_token: '{{ csrf_token() }}'
			},
			success: function(response) {
				// Update unit price
				row.find('input[name*="[unit_price]"]').val(response.unit_price);
				
				// Update VAT rate if not already set
				const vatRateInput = row.find('input[name*="[vat_rate]"]');
				if (!vatRateInput.val() || vatRateInput.val() == '0.00') {
					vatRateInput.val(response.vat_rate);
				}
				
				// Update VAT type if not already set
				const vatTypeSelect = row.find('select[name*="[vat_type]"]');
				if (!vatTypeSelect.val()) {
					vatTypeSelect.val(response.vat_type);
				}

				// Update totals after loading item details
				setTimeout(function() {
					updateTotalAmount();
				}, 100);
			},
			error: function() {
				Swal.fire({
					icon: 'error',
					title: 'Error',
					text: 'Failed to load item details'
				});
			}
		});
	}

	function addItemRow() {
		const tableBody = document.querySelector('#itemsTable tbody');
		const index = tableBody.children.length;
		const tr = document.createElement('tr');
		tr.innerHTML = `
			<td>
				<select name="items[${index}][item_id]" class="form-select item-select" required>
					<option value="">Select item</option>
					@foreach($inventoryItems as $inv)
						<option value="{{ $inv->id }}" data-price="{{ $inv->unit_price }}" data-vat-rate="{{ $inv->vat_rate ?? 18 }}" data-vat-type="{{ $inv->vat_type ?? 'inclusive' }}">{{ $inv->name }} ({{ $inv->code }}) - TZS {{ number_format($inv->unit_price ?? 0, 2) }}</option>
					@endforeach
				</select>
			</td>
			<td><input type="number" name="items[${index}][quantity]" class="form-control text-end" step="0.01" min="0.01" value="1.00" required></td>
			<td><input type="number" name="items[${index}][unit_price]" class="form-control text-end" step="0.01" min="0" value="0.00" required></td>
			<td><input type="number" name="items[${index}][vat_rate]" class="form-control text-end" step="0.01" min="0" value="18.00"></td>
			<td>
				<select name="items[${index}][vat_type]" class="form-select">
					<option value="inclusive" selected>Inclusive</option>
					<option value="exclusive">Exclusive</option>
					<option value="no_vat">No VAT</option>
				</select>
			</td>
			<td class="text-center">
				<button type="button" class="btn btn-sm btn-outline-danger" onclick="removeItemRow(this)"><i class="bx bx-trash"></i></button>
			</td>
		`;
		tableBody.appendChild(tr);
		
		// Initialize Select2 for the new row
		$(tr).find('.item-select').select2({
			placeholder: 'Select item',
			allowClear: true,
			width: '100%'
		}).on('select2:select', function(e) {
			const itemId = e.params.data.id;
			const row = $(this).closest('tr');
			loadItemDetails(itemId, row);
		});

		// Update totals after adding new row
		updateTotalAmount();
	}

	function removeItemRow(btn) {
		const tr = $(btn).closest('tr');
		// Destroy Select2 before removing
		tr.find('select').select2('destroy');
		tr.remove();
		// Update totals after removing row
		updateTotalAmount();
	}

	function updateTotalAmount() {
		let subtotal = 0;
		let vatTotal = 0;
		let discountAmount = parseFloat($('input[name="discount_amount"]').val()) || 0;
		const discountType = $('select[name="discount_type"]').val();

		// Calculate subtotal and VAT for each item
		$('#itemsTable tbody tr').each(function() {
			const quantity = parseFloat($(this).find('input[name*="[quantity]"]').val()) || 0;
			const unitPrice = parseFloat($(this).find('input[name*="[unit_price]"]').val()) || 0;
			const vatRate = parseFloat($(this).find('input[name*="[vat_rate]"]').val()) || 0;
			const vatType = $(this).find('select[name*="[vat_type]"]').val();

			const lineTotal = quantity * unitPrice;
			subtotal += lineTotal;

			// Calculate VAT based on type
			let itemVat = 0;
			if (vatType === 'inclusive') {
				itemVat = lineTotal - (lineTotal / (1 + (vatRate / 100)));
			} else if (vatType === 'exclusive') {
				itemVat = lineTotal * (vatRate / 100);
			}
			// No VAT for 'no_vat' type
			vatTotal += itemVat;
		});

		// Calculate discount
		let discountTotal = 0;
		if (discountType === 'percentage') {
			discountTotal = subtotal * (discountAmount / 100);
		} else {
			discountTotal = discountAmount;
		}

		// Calculate grand total
		const grandTotal = subtotal + vatTotal - discountTotal;

		// Update summary display
		$('#subtotal').text('TZS ' + subtotal.toFixed(2));
		$('#vat-total').text('TZS ' + vatTotal.toFixed(2));
		$('#discount-total').text('TZS ' + discountTotal.toFixed(2));
		$('#grand-total').text('TZS ' + grandTotal.toFixed(2));

		// Update amount paid field
		$('input[name="bank_amount"]').val(grandTotal.toFixed(2));
	}
</script>
@endpush 