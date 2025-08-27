<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Invoice #{{ $invoice->invoice_number }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #007bff;
            padding-bottom: 20px;
        }
        .invoice-details {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .invoice-details h3 {
            margin-top: 0;
            color: #007bff;
        }
        .customer-info {
            margin-bottom: 20px;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        .items-table th,
        .items-table td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        .items-table th {
            background-color: #f2f2f2;
        }
        .totals {
            text-align: right;
            margin-top: 20px;
        }
        .total-row {
            font-weight: bold;
            font-size: 1.1em;
        }
        .footer {
            margin-top: 30px;
            text-align: center;
            color: #666;
            font-size: 0.9em;
        }
        .payment-terms {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            padding: 15px;
            border-radius: 5px;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>INVOICE</h1>
        <h2>#{{ $invoice->invoice_number }}</h2>
    </div>

    <div class="invoice-details">
        <h3>Invoice Details</h3>
        <p><strong>Date:</strong> {{ $invoice->invoice_date->format('M d, Y') }}</p>
        <p><strong>Due Date:</strong> {{ $invoice->due_date->format('M d, Y') }}</p>
        <p><strong>Status:</strong> {{ ucfirst($invoice->status) }}</p>
    </div>

    <div class="customer-info">
        <h3>Bill To:</h3>
        <p><strong>{{ $invoice->customer->name }}</strong></p>
        <p>{{ $invoice->customer->phone }}</p>
        <p>{{ $invoice->customer->email }}</p>
        <p>{{ $invoice->customer->address }}</p>
    </div>

    <table class="items-table">
        <thead>
            <tr>
                <th>Item</th>
                <th>Quantity</th>
                <th>Unit Price</th>
                <th>VAT</th>
                <th>Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($invoice->items as $item)
            <tr>
                <td>{{ $item->item_name }}</td>
                <td>{{ $item->quantity }}</td>
                <td>{{ number_format($item->unit_price, 2) }}</td>
                <td>{{ $item->vat_type == 'no_vat' ? 'No VAT' : $item->vat_rate . '%' }}</td>
                <td>{{ number_format($item->line_total, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="totals">
        <p><strong>Subtotal:</strong> {{ number_format($invoice->subtotal, 2) }}</p>
        @if($invoice->vat_amount > 0)
        <p><strong>VAT Amount:</strong> {{ number_format($invoice->vat_amount, 2) }}</p>
        @endif
        @if($invoice->discount_amount > 0)
        <p><strong>Discount:</strong> -{{ number_format($invoice->discount_amount, 2) }}</p>
        @endif
        @if($invoice->withholding_tax_amount > 0)
        <p><strong>Withholding Tax:</strong> -{{ number_format($invoice->withholding_tax_amount, 2) }}</p>
        @endif
        <p class="total-row"><strong>Total Amount:</strong> {{ number_format($invoice->total_amount, 2) }}</p>
        <p><strong>Paid Amount:</strong> {{ number_format($invoice->paid_amount, 2) }}</p>
        <p class="total-row"><strong>Balance Due:</strong> {{ number_format($invoice->balance_due, 2) }}</p>
    </div>

    @if($invoice->early_payment_discount_enabled || $invoice->late_payment_fees_enabled)
    <div class="payment-terms">
        <h3>Payment Terms</h3>
        @if($invoice->early_payment_discount_enabled)
        <p><strong>Early Payment Discount:</strong> 
            {{ $invoice->early_payment_discount_type == 'percentage' ? $invoice->early_payment_discount_rate . '%' : number_format($invoice->early_payment_discount_rate, 2) }}
            if paid within {{ $invoice->early_payment_days }} days
        </p>
        @endif
        @if($invoice->late_payment_fees_enabled)
        <p><strong>Late Payment Fees:</strong> 
            {{ $invoice->late_payment_fees_rate }}% {{ $invoice->late_payment_fees_type == 'monthly' ? 'monthly' : 'one-time' }}
        </p>
        @endif
    </div>
    @endif

    @if($invoice->notes)
    <div style="margin-top: 20px;">
        <h3>Notes:</h3>
        <p>{{ $invoice->notes }}</p>
    </div>
    @endif

    @if($invoice->terms_conditions)
    <div style="margin-top: 20px;">
        <h3>Terms & Conditions:</h3>
        <p>{{ $invoice->terms_conditions }}</p>
    </div>
    @endif

    <div class="footer">
        <p>Thank you for your business!</p>
        <p>{{ config('app.name') }}</p>
        <p style="margin-top: 20px;">
            <a href="{{ route('sales.invoices.export-pdf', $invoice->encoded_id) }}" 
               style="background-color: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block;">
                📄 Print Invoice
            </a>
        </p>
    </div>
</body>
</html> 