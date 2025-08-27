<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice #{{ $invoice->invoice_number }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 10px;
            color: #333;
            font-size: 11px;
        }
        .header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 2px solid #007bff;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }
        .header-left {
            display: flex;
            align-items: center;
        }
        .logo {
            width: 50px;
            height: 50px;
            object-fit: contain;
            margin-right: 12px;
        }
        .company-info {
            flex: 1;
        }
        .company-name {
            font-size: 18px;
            font-weight: bold;
            color: #007bff;
            margin-bottom: 2px;
        }
        .document-title {
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 2px;
        }
        .header-right {
            text-align: right;
            font-size: 10px;
            color: #666;
        }
        .invoice-info {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 10px;
            margin-bottom: 15px;
            font-size: 10px;
        }
        .info-section {
            background-color: #ffffff;
            border: 1px solid #e9ecef;
            border-radius: 4px;
            padding: 8px;
            box-shadow: 0 1px 2px rgba(0,0,0,0.1);
        }
        .info-label {
            font-weight: bold;
            color: #666;
            font-size: 10px;
            text-transform: uppercase;
            margin-bottom: 2px;
        }
        .section-title {
            font-size: 11px;
            font-weight: bold;
            color: #007bff;
            margin-bottom: 6px;
            padding-bottom: 3px;
            border-bottom: 1px solid #007bff;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .info-value {
            font-size: 11px;
            margin-bottom: 8px;
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 6px;
            padding: 4px 8px;
            background-color: #f8f9fa;
            border-radius: 3px;
            border-left: 3px solid #007bff;
        }
        .info-row:last-child {
            margin-bottom: 0;
        }
        .info-row .info-label {
            flex: 0 0 35%;
            margin-bottom: 0;
            font-weight: bold;
            color: #495057;
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        .info-row .info-value {
            flex: 0 0 63%;
            margin-bottom: 0;
            text-align: right;
            font-size: 10px;
            font-weight: 500;
            color: #212529;
        }
        .amount-section {
            text-align: right;
            background-color: #f8f9fa;
            padding: 8px;
            border-radius: 4px;
            margin-bottom: 15px;
        }
        .amount-label {
            font-size: 12px;
            font-weight: bold;
            color: #007bff;
        }
        .amount-value {
            font-size: 18px;
            font-weight: bold;
            color: #007bff;
        }
        .line-items {
            margin-bottom: 15px;
        }
        .line-items h3 {
            color: #007bff;
            border-bottom: 1px solid #ddd;
            padding-bottom: 3px;
            margin-bottom: 8px;
            font-size: 12px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            font-size: 9px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 4px;
            text-align: left;
        }
        th {
            background-color: #f8f9fa;
            font-weight: bold;
            color: #333;
            font-size: 10px;
        }
        .total-row {
            background-color: #f8f9fa;
            font-weight: bold;
        }
        .subtotal-row {
            background-color: #f8f9fa;
        }
        .vat-row {
            background-color: #f8f9fa;
        }
        .discount-row {
            background-color: #f8f9fa;
        }
        .footer {
            margin-top: 15px;
            border-top: 1px solid #ddd;
            padding-top: 10px;
        }
        .signature-section {
            display: flex;
            justify-content: space-between;
            margin-top: 15px;
        }
        .signature-box {
            text-align: center;
            width: 120px;
        }
        .signature-line {
            border-top: 1px solid #333;
            margin-top: 20px;
            padding-top: 2px;
        }
        .page-break {
            page-break-before: always;
        }
        .status-badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .status-sent {
            background-color: #d1ecf1;
            color: #0c5460;
        }
        .status-paid {
            background-color: #d4edda;
            color: #155724;
        }
        .status-draft {
            background-color: #fff3cd;
            color: #856404;
        }
        .status-cancelled {
            background-color: #f8d7da;
            color: #721c24;
        }
        .notes-section {
            margin-bottom: 10px;
        }
        .notes-section h3 {
            color: #007bff;
            border-bottom: 1px solid #ddd;
            padding-bottom: 3px;
            margin-bottom: 6px;
            font-size: 11px;
        }
        .notes-content {
            background-color: #f8f9fa;
            padding: 6px;
            border-radius: 3px;
            font-size: 9px;
        }
        .payment-summary {
            background-color: #f8f9fa;
            padding: 8px;
            border-radius: 4px;
            margin-bottom: 15px;
        }
        .payment-summary h3 {
            color: #007bff;
            margin-bottom: 6px;
            font-size: 11px;
        }
        .payment-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 4px;
            font-size: 10px;
        }
        .payment-row:last-child {
            margin-bottom: 0;
            font-weight: bold;
            border-top: 1px solid #ddd;
            padding-top: 4px;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-left">
            @if($invoice->company && $invoice->company->logo)
                <img src="{{ asset('storage/' . $invoice->company->logo) }}" alt="Company Logo" class="logo">
            @endif
            <div class="company-info">
                <div class="company-name">{{ $invoice->company->name ?? 'SmartFinance' }}</div>
                <div class="document-title">INVOICE</div>
            </div>
        </div>
        <div class="header-right">
            <div>Generated on {{ date('F d, Y \a\t g:i A') }}</div>
            <div>Invoice #{{ $invoice->invoice_number }}</div>
        </div>
    </div>

    <div class="invoice-info">
        <div class="info-section">
            <div class="section-title">Invoice Details</div>
            <div class="info-row">
                <div class="info-label">Invoice Number</div>
                <div class="info-value">{{ $invoice->invoice_number }}</div>
            </div>
            
            <div class="info-row">
                <div class="info-label">Invoice Date</div>
                <div class="info-value">{{ $invoice->invoice_date->format('M d, Y') }}</div>
            </div>
            
            <div class="info-row">
                <div class="info-label">Due Date</div>
                <div class="info-value">
                    {{ $invoice->due_date->format('M d, Y') }}
                    @if($invoice->isOverdue())
                        <br><span class="status-badge status-cancelled">Overdue</span>
                    @endif
                </div>
            </div>

            <div class="info-row">
                <div class="info-label">Status</div>
                <div class="info-value">
                    @if($invoice->status === 'sent')
                        <span class="status-badge status-sent">Sent</span>
                    @elseif($invoice->status === 'paid')
                        <span class="status-badge status-paid">Paid</span>
                    @elseif($invoice->status === 'draft')
                        <span class="status-badge status-draft">Draft</span>
                    @elseif($invoice->status === 'cancelled')
                        <span class="status-badge status-cancelled">Cancelled</span>
                    @endif
                </div>
            </div>
        </div>
        
        <div class="info-section">
            <div class="section-title">Customer Information</div>
            <div class="info-row">
                <div class="info-label">Customer Name</div>
                <div class="info-value">
                    {{ $invoice->customer->name ?? 'N/A' }}<br>
                    <small>{{ $invoice->customer->customerNo ?? 'N/A' }}</small>
                </div>
            </div>
            
            <div class="info-row">
                <div class="info-label">Phone</div>
                <div class="info-value">{{ $invoice->customer->phone ?? 'N/A' }}</div>
            </div>
            
            <div class="info-row">
                <div class="info-label">Email</div>
                <div class="info-value">{{ $invoice->customer->email ?? 'N/A' }}</div>
            </div>

            <div class="info-row">
                <div class="info-label">Address</div>
                <div class="info-value">{{ $invoice->customer->address ?? 'N/A' }}</div>
            </div>
        </div>
        
        <div class="info-section">
            <div class="section-title">Company Information</div>
            
            <div class="info-row">
                <div class="info-label">Branch</div>
                <div class="info-value">{{ $invoice->branch->name ?? 'N/A' }}</div>
            </div>
            
            <div class="info-row">
                <div class="info-label">Created By</div>
                <div class="info-value">{{ $invoice->createdBy->name ?? 'N/A' }}</div>
            </div>

            <div class="info-row">
                <div class="info-label">Payment Terms</div>
                <div class="info-value">{{ $invoice->payment_terms_text }}</div>
            </div>
        </div>
    </div>

    <div class="amount-section">
        <div class="amount-label">Total Amount</div>
        <div class="amount-value">TZS {{ number_format($invoice->total_amount, 2) }}</div>
    </div>

    <div class="line-items">
        <h3>Invoice Items</h3>
        <table>
            <thead>
                <tr>
                    <th width="5%">#</th>
                    <th width="35%">Item</th>
                    <th width="10%">Qty</th>
                    <th width="15%">Unit Price</th>
                    <th width="10%">VAT</th>
                    <th width="10%">Discount</th>
                    <th width="15%">Total</th>
                </tr>
            </thead>
            <tbody>
                @forelse($invoice->items as $index => $item)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td>
                            <strong>{{ $item->inventoryItem->name ?? 'N/A' }}</strong><br>
                            <small>{{ $item->inventoryItem->sku ?? 'N/A' }}</small>
                            @if($item->notes)
                                <br><small style="color: #666;">{{ $item->notes }}</small>
                            @endif
                        </td>
                        <td style="text-align: center;">{{ number_format($item->quantity, 2) }}</td>
                        <td style="text-align: right;">TZS {{ number_format($item->unit_price, 2) }}</td>
                        <td style="text-align: right;">
                            @if($item->vat_amount > 0)
                                TZS {{ number_format($item->vat_amount, 2) }}
                            @else
                                -
                            @endif
                        </td>
                        <td style="text-align: right;">
                            @if($item->discount_amount > 0)
                                TZS {{ number_format($item->discount_amount, 2) }}
                            @else
                                -
                            @endif
                        </td>
                        <td style="text-align: right;">TZS {{ number_format($item->total_amount, 2) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align: center; color: #999;">
                            No items found
                        </td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr class="subtotal-row">
                    <td colspan="6" style="text-align: right;"><strong>Subtotal:</strong></td>
                    <td style="text-align: right;"><strong>TZS {{ number_format($invoice->subtotal, 2) }}</strong></td>
                </tr>
                @if($invoice->discount_amount > 0)
                <tr class="discount-row">
                    <td colspan="6" style="text-align: right;"><strong>Discount:</strong></td>
                    <td style="text-align: right;"><strong>-TZS {{ number_format($invoice->discount_amount, 2) }}</strong></td>
                </tr>
                @endif
                @if($invoice->vat_amount > 0)
                <tr class="vat-row">
                    <td colspan="6" style="text-align: right;"><strong>VAT ({{ $invoice->vat_rate }}%):</strong></td>
                    <td style="text-align: right;"><strong>TZS {{ number_format($invoice->vat_amount, 2) }}</strong></td>
                </tr>
                @endif
                @if($invoice->withholding_tax_amount > 0)
                <tr class="vat-row">
                    <td colspan="6" style="text-align: right;"><strong>Withholding Tax:</strong></td>
                    <td style="text-align: right;"><strong>TZS {{ number_format($invoice->withholding_tax_amount, 2) }}</strong></td>
                </tr>
                @endif
                <tr class="total-row">
                    <td colspan="6" style="text-align: right;"><strong>Total:</strong></td>
                    <td style="text-align: right;"><strong>TZS {{ number_format($invoice->total_amount, 2) }}</strong></td>
                </tr>
            </tfoot>
        </table>
    </div>

    @if($invoice->paid_amount > 0)
        <div class="payment-summary">
            <h3>Payment Summary</h3>
            <div class="payment-row">
                <span>Total Amount:</span>
                <span>TZS {{ number_format($invoice->total_amount, 2) }}</span>
            </div>
            <div class="payment-row">
                <span>Paid Amount:</span>
                <span>TZS {{ number_format($invoice->paid_amount, 2) }}</span>
            </div>
            <div class="payment-row">
                <span>Balance Due:</span>
                <span>TZS {{ number_format($invoice->balance_due, 2) }}</span>
            </div>
        </div>
    @endif

    @if($invoice->notes)
        <div class="notes-section">
            <h3>Notes</h3>
            <div class="notes-content">
                {{ $invoice->notes }}
            </div>
        </div>
    @endif

    @if($invoice->terms_conditions)
        <div class="notes-section">
            <h3>Terms & Conditions</h3>
            <div class="notes-content">
                {{ $invoice->terms_conditions }}
            </div>
        </div>
    @endif

    <div class="footer">
        <div style="text-align: center; font-size: 12px; color: #666;">
            <hr style="border: none; border-top: 1px solid #ddd; margin: 20px 0;">
            <p>This is a computer generated document. No signature is required.</p>
            <p>Invoice #{{ $invoice->invoice_number }} | Generated on {{ date('F d, Y \a\t g:i A') }}</p>
        </div>
    </div>
</body>
</html> 