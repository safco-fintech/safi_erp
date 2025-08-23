@extends('layouts.main')

@section('title', 'Invoice Details')

@section('content')
<div class="page-wrapper">
    <div class="page-content">
        <x-breadcrumbs-with-icons :links="[
            ['label' => 'Dashboard', 'url' => route('dashboard'), 'icon' => 'bx bx-home'],
            ['label' => 'Sales', 'url' => route('sales.index'), 'icon' => 'bx bx-store'],
            ['label' => 'Sales Invoices', 'url' => route('sales.invoices.index'), 'icon' => 'bx bx-receipt'],
            ['label' => 'Invoice Details', 'url' => '#', 'icon' => 'bx bx-show']
        ]" />

        <div class="row">
            <div class="col-12">
                <div class="page-title-box d-flex align-items-center justify-content-between">
                    <h4 class="mb-0">Invoice Details</h4>
                    <div class="page-title-right">
                        @if($invoice->balance_due > 0)
                        <a href="{{ route('sales.invoices.payment-form', $invoice->encoded_id) }}" class="btn btn-success">
                            <i class="bx bx-money me-1"></i>Record Payment
                        </a>
                        @endif
                        <a href="{{ route('sales.invoices.edit', $invoice->encoded_id) }}" class="btn btn-primary">
                            <i class="bx bx-edit me-1"></i>Edit Invoice
                        </a>
                        <a href="{{ route('sales.invoices.index') }}" class="btn btn-secondary">
                            <i class="bx bx-arrow-back me-1"></i>Back to Invoices
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Invoice Header -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h5 class="text-primary mb-3">Invoice Information</h5>
                                <table class="table table-borderless">
                                    <tr>
                                        <td width="150"><strong>Invoice Number:</strong></td>
                                        <td>{{ $invoice->invoice_number }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Status:</strong></td>
                                        <td>{!! $invoice->status_badge !!}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Invoice Date:</strong></td>
                                        <td>{{ $invoice->invoice_date->format('d M Y') }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Due Date:</strong></td>
                                        <td>
                                            {{ $invoice->due_date->format('d M Y') }}
                                            @if($invoice->is_overdue)
                                                <span class="badge bg-danger ms-2">Overdue</span>
                                            @endif
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><strong>Payment Terms:</strong></td>
                                        <td>{{ $invoice->payment_terms_text }}</td>
                                    </tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <h5 class="text-primary mb-3">Customer Information</h5>
                                <table class="table table-borderless">
                                    <tr>
                                        <td width="150"><strong>Customer:</strong></td>
                                        <td>{{ $invoice->customer->name }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Phone:</strong></td>
                                        <td>{{ $invoice->customer->phone }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Email:</strong></td>
                                        <td>{{ $invoice->customer->email ?? 'N/A' }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Address:</strong></td>
                                        <td>{{ $invoice->customer->address ?? 'N/A' }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Credit Limit:</strong></td>
                                        <td>{{ number_format($invoice->customer->credit_limit ?? 0, 2) }}</td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Invoice Items -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="bx bx-list-ul me-2"></i>Invoice Items
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>Item</th>
                                        <th>Code</th>
                                        <th>Description</th>
                                        <th>Unit</th>
                                        <th class="text-end">Quantity</th>
                                        <th class="text-end">Unit Price</th>
                                        <th class="text-end">VAT Rate</th>
                                        <th class="text-end">VAT Amount</th>
                                        <th class="text-end">Line Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($invoice->items as $item)
                                    <tr>
                                        <td>
                                            <strong>{{ $item->item_name }}</strong>
                                            @if($item->notes)
                                                <br><small class="text-muted">{{ $item->notes }}</small>
                                            @endif
                                        </td>
                                        <td>{{ $item->item_code }}</td>
                                        <td>{{ $item->description ?? 'N/A' }}</td>
                                        <td>{{ $item->unit_of_measure ?? 'N/A' }}</td>
                                        <td class="text-end">{{ number_format($item->quantity, 2) }}</td>
                                        <td class="text-end">{{ number_format($item->unit_price, 2) }}</td>
                                        <td class="text-end">{{ $item->vat_rate }}%</td>
                                        <td class="text-end">{{ number_format($item->vat_amount, 2) }}</td>
                                        <td class="text-end"><strong>{{ number_format($item->line_total, 2) }}</strong></td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Invoice Summary -->
        <div class="row">
            <div class="col-md-8">
                @if($invoice->notes || $invoice->terms_conditions)
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="bx bx-note me-2"></i>Notes & Terms
                        </h5>
                    </div>
                    <div class="card-body">
                        @if($invoice->notes)
                        <div class="mb-3">
                            <h6>Notes:</h6>
                            <p class="mb-0">{{ $invoice->notes }}</p>
                        </div>
                        @endif
                        @if($invoice->terms_conditions)
                        <div>
                            <h6>Terms & Conditions:</h6>
                            <p class="mb-0">{{ $invoice->terms_conditions }}</p>
                        </div>
                        @endif
                    </div>
                </div>
                @endif
            </div>
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="bx bx-calculator me-2"></i>Invoice Summary
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-2">
                            <span>Subtotal:</span>
                            <span>{{ number_format($invoice->subtotal, 2) }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>VAT Amount:</span>
                            <span>{{ number_format($invoice->vat_amount, 2) }}</span>
                        </div>
                        @if($invoice->discount_amount > 0)
                        <div class="d-flex justify-content-between mb-2">
                            <span>Discount:</span>
                            <span>-{{ number_format($invoice->discount_amount, 2) }}</span>
                        </div>
                        @endif
                        @if($invoice->withholding_tax_amount > 0)
                        <div class="d-flex justify-content-between mb-2">
                            <span>Withholding Tax:</span>
                            <span>{{ number_format($invoice->withholding_tax_amount, 2) }}</span>
                        </div>
                        @endif
                        <hr>
                        <div class="d-flex justify-content-between fw-bold">
                            <span>Total Amount:</span>
                            <span>{{ number_format($invoice->total_amount, 2) }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Paid Amount:</span>
                            <span>{{ number_format($invoice->paid_amount, 2) }}</span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between fw-bold text-primary">
                            <span>Balance Due:</span>
                            <span>{{ number_format($invoice->balance_due, 2) }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- GL Transactions -->
        @if($invoice->glTransactions->count() > 0)
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="bx bx-book me-2"></i>General Ledger Transactions
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Account</th>
                                        <th>Description</th>
                                        <th class="text-end">Debit</th>
                                        <th class="text-end">Credit</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($invoice->glTransactions as $transaction)
                                    <tr>
                                        <td>{{ $transaction->date->format('d M Y') }}</td>
                                        <td>
                                            <strong>{{ $transaction->chartAccount->account_code }}</strong><br>
                                            <small class="text-muted">{{ $transaction->chartAccount->account_name }}</small>
                                        </td>
                                        <td>{{ $transaction->description }}</td>
                                        <td class="text-end">
                                            @if($transaction->nature === 'debit')
                                                {{ number_format($transaction->amount, 2) }}
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            @if($transaction->nature === 'credit')
                                                {{ number_format($transaction->amount, 2) }}
                                            @else
                                                -
                                            @endif
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endif

        <!-- Payment History -->
        @if($invoice->receipts()->count() > 0)
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="bx bx-history me-2"></i>Payment History
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Amount</th>
                                        <th>Payment Method</th>
                                        <th>Description</th>
                                        <th>Recorded By</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($invoice->receipts()->with(['user', 'bankAccount'])->orderBy('date', 'desc')->get() as $receipt)
                                    <tr>
                                        <td>{{ $receipt->date->format('M d, Y') }}</td>
                                        <td class="text-end">{{ number_format($receipt->amount, 2) }}</td>
                                        <td>
                                            @if($receipt->bankAccount)
                                                <span class="badge bg-primary">{{ $receipt->bankAccount->name }}</span>
                                            @else
                                                <span class="badge bg-success">Cash</span>
                                            @endif
                                        </td>
                                        <td>{{ $receipt->description ?? 'Payment for Invoice #' . $invoice->invoice_number }}</td>
                                        <td>{{ $receipt->user->name }}</td>
                                        <td>
                                            @if($receipt->approved)
                                            <button type="button" class="btn btn-sm btn-warning" 
                                                    onclick="reversePayment({{ $receipt->id }})" 
                                                    title="Reverse Payment">
                                                <i class="bx bx-undo"></i>
                                            </button>
                                            @else
                                            <span class="badge bg-danger">Reversed</span>
                                            @endif
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                                <tfoot>
                                    <tr class="table-info">
                                        <th colspan="1">Total Payments:</th>
                                        <th class="text-end">{{ number_format($invoice->paid_amount, 2) }}</th>
                                        <th colspan="4"></th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endif

        <!-- Invoice Actions -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="bx bx-cog me-2"></i>Actions
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="d-flex gap-2">
                            @if($invoice->status === 'draft')
                            <button type="button" class="btn btn-success" onclick="updateStatus('sent')">
                                <i class="bx bx-send me-1"></i>Mark as Sent
                            </button>
                            @endif
                            
                            @if($invoice->status === 'sent')
                            <button type="button" class="btn btn-success" onclick="updateStatus('paid')">
                                <i class="bx bx-check me-1"></i>Mark as Paid
                            </button>
                            @endif
                            
                            @if($invoice->status !== 'cancelled')
                            <button type="button" class="btn btn-warning" onclick="updateStatus('cancelled')">
                                <i class="bx bx-x me-1"></i>Cancel Invoice
                            </button>
                            @endif
                            
                            <button type="button" class="btn btn-danger" onclick="deleteInvoice()">
                                <i class="bx bx-trash me-1"></i>Delete Invoice
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
function updateStatus(status) {
    var statusText = status.charAt(0).toUpperCase() + status.slice(1);
    
    Swal.fire({
        title: 'Update Status',
        text: `Are you sure you want to mark this invoice as ${statusText}?`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Yes, update it!'
    }).then((result) => {
        if (result.isConfirmed) {
            // TODO: Implement status update functionality
            Swal.fire(
                'Updated!',
                `Invoice status has been updated to ${statusText}.`,
                'success'
            );
        }
    });
}

function deleteInvoice() {
    Swal.fire({
        title: 'Are you sure?',
        text: "You won't be able to revert this!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Yes, delete it!'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: '{{ route("sales.invoices.index") }}/{{ $invoice->encoded_id }}',
                type: 'DELETE',
                data: {
                    _token: '{{ csrf_token() }}'
                },
                success: function(response) {
                    if (response.success) {
                        Swal.fire(
                            'Deleted!',
                            response.message,
                            'success'
                        ).then(() => {
                            window.location.href = '{{ route("sales.invoices.index") }}';
                        });
                    } else {
                        Swal.fire(
                            'Error!',
                            response.message,
                            'error'
                        );
                    }
                },
                error: function(xhr) {
                    Swal.fire(
                        'Error!',
                        'An error occurred while deleting the invoice.',
                        'error'
                    );
                }
            });
        }
    });
}

function reversePayment(receiptId) {
    Swal.fire({
        title: 'Reverse Payment',
        text: 'Please provide a reason for reversing this payment:',
        input: 'text',
        inputPlaceholder: 'Enter reason for reversal...',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Reverse Payment',
        inputValidator: (value) => {
            if (!value) {
                return 'You need to provide a reason!'
            }
        }
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: '{{ route("sales.invoices.reverse-payment", $invoice->encoded_id) }}',
                type: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    receipt_id: receiptId,
                    reason: result.value
                },
                success: function(response) {
                    Swal.fire(
                        'Reversed!',
                        'Payment has been reversed successfully.',
                        'success'
                    ).then(() => {
                        location.reload();
                    });
                },
                error: function(xhr) {
                    Swal.fire(
                        'Error!',
                        'An error occurred while reversing the payment.',
                        'error'
                    );
                }
            });
        }
    });
}
</script>
@endpush
@endsection 