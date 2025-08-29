@extends('layouts.main')

@section('title', 'Record Payment - Invoice #' . $invoice->invoice_number)

@section('content')
<div class="page-wrapper">
    <div class="page-content">
        <x-breadcrumbs-with-icons :links="[
            ['label' => 'Dashboard', 'url' => route('dashboard'), 'icon' => 'bx bx-home'],
            ['label' => 'Sales', 'url' => route('sales.index'), 'icon' => 'bx bx-store'],
            ['label' => 'Sales Invoices', 'url' => route('sales.invoices.index'), 'icon' => 'bx bx-receipt'],
            ['label' => 'Invoice #' . $invoice->invoice_number, 'url' => route('sales.invoices.show', $invoice->encoded_id), 'icon' => 'bx bx-file'],
            ['label' => 'Record Payment', 'url' => '#', 'icon' => 'bx bx-money']
        ]" />
        
        <h6 class="mb-0 text-uppercase">RECORD PAYMENT</h6>
        <hr />

        <div class="row">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="bx bx-money me-2"></i>Payment Details</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('sales.invoices.record-payment', $invoice->encoded_id) }}">
                            @csrf
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="amount" class="form-label">Payment Amount <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <span class="input-group-text">TSHS</span>
                                            <input type="number" class="form-control" id="amount" name="amount" 
                                                   value="{{ old('amount', $invoice->balance_due) }}" 
                                                   min="0.01" max="{{ $invoice->balance_due }}" step="0.01" required>
                                        </div>
                                        <small class="text-muted">Maximum amount: {{ number_format($invoice->balance_due, 2) }}</small>
                                        @if($invoice->early_payment_discount_enabled && $invoice->isEarlyPaymentDiscountValid() && $invoice->calculateEarlyPaymentDiscount() > 0)
                                        <div class="alert alert-success py-2 mt-2">
                                            <small><i class="bx bx-check-circle me-1"></i>Suggested payment with early discount: <strong>{{ number_format($invoice->getAmountDueWithEarlyDiscount(), 2) }}</strong></small>
                                        </div>
                                        @endif
                                        @if($invoice->late_payment_fees_enabled && $invoice->isOverdue() && $invoice->calculateLatePaymentFees() > 0)
                                        <div class="alert alert-warning py-2 mt-2">
                                            <small><i class="bx bx-exclamation-triangle me-1"></i>Amount with late fees: <strong>{{ number_format($invoice->getAmountDueWithLateFees(), 2) }}</strong></small>
                                        </div>
                                        @endif
                                        @error('amount') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="payment_date" class="form-label">Payment Date <span class="text-danger">*</span></label>
                                        <input type="date" class="form-control" id="payment_date" name="payment_date" 
                                               value="{{ old('payment_date', now()->toDateString()) }}" required>
                                        @error('payment_date') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="payment_method" class="form-label">Payment Method <span class="text-danger">*</span></label>
                                        <select class="form-select" id="payment_method" name="payment_method" required>
                                            <option value="">Select Payment Method</option>
                                            <option value="bank" {{ old('payment_method') == 'bank' ? 'selected' : '' }}>Bank Payment</option>
                                            <option value="cash_deposit" {{ old('payment_method') == 'cash_deposit' ? 'selected' : '' }}>Cash Deposit</option>
                                        </select>
                                        @error('payment_method') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3" id="bank_account_section" style="display: none;">
                                        <label for="bank_account_id" class="form-label">Bank Account <span class="text-danger">*</span></label>
                                        <select class="form-select select2-single" id="bank_account_id" name="bank_account_id">
                                            <option value="">Select Bank Account</option>
                                            @foreach($bankAccounts as $account)
                                                <option value="{{ $account->chart_account_id }}">{{ $account->name }} ({{ $account->account_number }})</option>
                                            @endforeach
                                        </select>
                                        @error('bank_account_id') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                    </div>
                                    
                                    <div class="mb-3" id="cash_deposit_section" style="display: none;">
                                        <label for="cash_deposit_id" class="form-label">Customer Account</label>
                                        <select class="form-select select2-single" id="cash_deposit_id" name="cash_deposit_id">
                                            <option value="">Select Customer Account</option>
                                        </select>
                                        <small class="text-muted">Select a customer first to see their account and balance</small>
                                        <div class="invalid-feedback"></div>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-12">
                                    <div class="mb-3">
                                        <label for="description" class="form-label">Description</label>
                                        <textarea class="form-control" id="description" name="description" rows="3" 
                                                  placeholder="Optional payment description">{{ old('description') }}</textarea>
                                        @error('description') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                    </div>
                                </div>
                            </div>

                            <div class="row mt-4">
                                <div class="col-md-6">
                                    <a href="{{ route('sales.invoices.show', $invoice->encoded_id) }}" class="btn btn-secondary">
                                        <i class="bx bx-arrow-back me-1"></i>Cancel
                                    </a>
                                </div>
                                <div class="col-md-6 text-end">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bx bx-save me-1"></i>Record Payment
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0"><i class="bx bx-info-circle me-2"></i>Invoice Summary</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-2">
                            <span>Invoice Number:</span>
                            <span class="fw-bold">{{ $invoice->invoice_number }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Customer:</span>
                            <span>{{ $invoice->customer->name }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Invoice Date:</span>
                            <span>{{ $invoice->invoice_date->format('M d, Y') }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Due Date:</span>
                            <span class="{{ $invoice->isOverdue() ? 'text-danger' : '' }}">
                                {{ $invoice->due_date->format('M d, Y') }}
                            </span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Total Amount:</span>
                            <span class="fw-bold">{{ number_format($invoice->total_amount, 2) }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Paid Amount:</span>
                            <span class="text-success">{{ number_format($invoice->paid_amount, 2) }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Balance Due:</span>
                            <span class="text-danger fw-bold">{{ number_format($invoice->balance_due, 2) }}</span>
                        </div>

                        <!-- Early Payment Discount Information -->
                        @if($invoice->early_payment_discount_enabled && $invoice->isEarlyPaymentDiscountValid() && $invoice->calculateEarlyPaymentDiscount() > 0)
                        <div class="d-flex justify-content-between mb-2">
                            <span>Early Payment Discount:</span>
                            <span class="text-success fw-bold">-{{ number_format($invoice->calculateEarlyPaymentDiscount(), 2) }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Amount with Early Discount:</span>
                            <span class="text-success fw-bold">{{ number_format($invoice->getAmountDueWithEarlyDiscount(), 2) }}</span>
                        </div>
                        <div class="alert alert-success py-2 mb-2">
                            <small><i class="bx bx-time me-1"></i>Early payment valid until: {{ $invoice->getEarlyPaymentDiscountExpiryDate()->format('M d, Y') }}</small>
                        </div>
                        @endif

                        <!-- Late Payment Fees Information -->
                        @if($invoice->late_payment_fees_enabled && $invoice->isOverdue() && $invoice->calculateLatePaymentFees() > 0)
                        <div class="d-flex justify-content-between mb-2">
                            <span>Late Payment Fees:</span>
                            <span class="text-danger fw-bold">+{{ number_format($invoice->calculateLatePaymentFees(), 2) }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Amount with Late Fees:</span>
                            <span class="text-danger fw-bold">{{ number_format($invoice->getAmountDueWithLateFees(), 2) }}</span>
                        </div>
                        <div class="alert alert-danger py-2 mb-2">
                            <small><i class="bx bx-error me-1"></i>Overdue by {{ $invoice->getOverdueDays() }} days</small>
                        </div>
                        @endif

                        <hr>
                        <div class="d-flex justify-content-between">
                            <span>Status:</span>
                            <span>{!! $invoice->status_badge !!}</span>
                        </div>
                        @if($invoice->isOverdue())
                        <div class="mt-2">
                            <span class="badge bg-danger">
                                Overdue by {{ $invoice->getOverdueDays() }} days
                            </span>
                        </div>
                        @endif
                    </div>
                </div>

                @if($invoice->receipts()->count() > 0)
                <div class="card mt-3">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="mb-0"><i class="bx bx-history me-2"></i>Payment History</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Amount</th>
                                        <th>Type</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($invoice->receipts()->orderBy('date', 'desc')->limit(5)->get() as $receipt)
                                    <tr>
                                        <td>{{ $receipt->date->format('M d, Y') }}</td>
                                        <td class="text-success">{{ number_format($receipt->amount, 2) }}</td>
                                        <td>
                                            @if($receipt->bank_account_id)
                                                <span class="badge bg-info">Bank</span>
                                            @else
                                                <span class="badge bg-secondary">Cash</span>
                                            @endif
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // Initialize Select2
    $('.select2-single').select2({
        theme: 'bootstrap-5',
        width: '100%'
    });

    // Validate amount doesn't exceed balance due
    $('#amount').on('change', function() {
        let amount = parseFloat($(this).val()) || 0;
        let balanceDue = parseFloat('{{ $invoice->balance_due }}');
        
        if (amount > balanceDue) {
            alert('Payment amount cannot exceed the balance due amount.');
            $(this).val(balanceDue);
        }
    });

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
            
            // Load customer account since we already have the customer
            const customerId = '{{ $invoice->customer->encoded_id }}';
            if (customerId) {
                loadCustomerCashDeposits(customerId);
            }
        }
    });

    // Load customer cash deposits
    function loadCustomerCashDeposits(customerId) {
        console.log('Loading cash deposits for customer:', customerId);
        
        $.ajax({
            url: `/sales/invoices/customer/${customerId}/cash-deposits`,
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

    // Trigger change event on page load if payment method is already selected
    if ($('#payment_method').val()) {
        $('#payment_method').trigger('change');
    }
});
</script>
@endpush 