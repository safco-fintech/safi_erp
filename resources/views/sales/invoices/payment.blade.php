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
                                    <div class="mb-3">
                                        <label for="account_id" class="form-label">Account <span class="text-danger">*</span></label>
                                        <select class="form-select" id="account_id" name="account_id" required>
                                            <option value="">Select Payment Method First</option>
                                        </select>
                                        @error('account_id') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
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
    // Bank accounts data
    const bankAccounts = @json($bankAccounts);
    
    // Customer cash deposits data
    const customerCashDeposits = @json($invoice->customer->collaterals);
    
    // Validate amount doesn't exceed balance due
    $('#amount').on('change', function() {
        let amount = parseFloat($(this).val()) || 0;
        let balanceDue = parseFloat('{{ $invoice->balance_due }}');
        
        if (amount > balanceDue) {
            alert('Payment amount cannot exceed the balance due amount.');
            $(this).val(balanceDue);
        }
    });

    // Handle payment method selection
    $('#payment_method').on('change', function() {
        const method = $(this).val();
        const accountSelect = $('#account_id');
        
        // Clear current options
        accountSelect.empty();
        accountSelect.append('<option value="">Select Account</option>');
        
        if (method === 'bank') {
            // Show bank accounts
            bankAccounts.forEach(function(account) {
                accountSelect.append(`<option value="bank_${account.id}">${account.name} (${account.account_number})</option>`);
            });
        } else if (method === 'cash_deposit') {
            // Show customer's cash deposits
            if (customerCashDeposits.length > 0) {
                customerCashDeposits.forEach(function(deposit) {
                    const balance = parseFloat(deposit.amount || 0).toFixed(2);
                    accountSelect.append(`<option value="deposit_${deposit.id}">${deposit.type.name} - Balance: TSHS ${balance}</option>`);
                });
            } else {
                accountSelect.append('<option value="" disabled>No cash deposits available</option>');
            }
        }
    });

    // Trigger change event on page load if payment method is already selected
    if ($('#payment_method').val()) {
        $('#payment_method').trigger('change');
    }
});
</script>
@endpush 