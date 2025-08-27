<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=80mm, initial-scale=1.0">
    <title>POS Receipt - {{ $posSale->sale_number }}</title>
    <style>
        /* Reset and base styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Courier New', 'Monaco', 'Menlo', monospace;
            font-size: 10px;
            line-height: 1.2;
            margin: 0;
            padding: 0;
            background: white;
            color: black;
        }
        
        /* 80mm thermal printer width (approximately 302px) */
        .receipt {
            width: 302px;
            max-width: 302px;
            margin: 0 auto;
            padding: 8px;
            background: white;
            overflow: hidden;
            word-wrap: break-word;
        }
        
        /* Ensure text doesn't overflow */
        .item-name, .company-name, .branch-name {
            word-wrap: break-word;
            overflow-wrap: break-word;
            max-width: 100%;
        }
        
        /* Header section */
        .header {
            text-align: center;
            border-bottom: 1px dashed #000;
            padding-bottom: 10px;
            margin-bottom: 10px;
        }
        
        .company-name {
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 4px;
            text-transform: uppercase;
        }
        
        .receipt-title {
            font-size: 12px;
            font-weight: bold;
            margin-bottom: 4px;
            text-transform: uppercase;
        }
        
        .branch-name {
            font-size: 10px;
            margin-bottom: 4px;
        }
        
        /* Receipt information */
        .receipt-info {
            margin-bottom: 10px;
            font-size: 9px;
            padding: 0 2px;
        }
        
        .receipt-info div {
            margin-bottom: 2px;
            display: flex;
            justify-content: space-between;
            padding: 1px 0;
        }
        
        .receipt-info .label {
            font-weight: bold;
        }
        
        /* Items section */
        .items {
            margin-bottom: 10px;
            padding: 0 2px;
        }
        
        .item {
            margin-bottom: 6px;
            border-bottom: 1px dotted #ccc;
            padding-bottom: 4px;
            padding-top: 2px;
        }
        
        .item-name {
            font-weight: bold;
            font-size: 9px;
            margin-bottom: 2px;
            word-wrap: break-word;
            padding: 0 1px;
        }
        
        .item-details {
            font-size: 8px;
            color: #666;
            margin-bottom: 2px;
            padding: 0 1px;
        }
        
        .item-total {
            text-align: right;
            font-weight: bold;
            font-size: 9px;
            padding: 0 1px;
        }
        
        /* Totals section */
        .totals {
            border-top: 1px dashed #000;
            padding-top: 10px;
            margin-top: 10px;
            font-size: 9px;
            padding: 0 2px;
        }
        
        .total-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 2px;
            padding: 1px 0;
        }
        
        .total-row.final {
            font-weight: bold;
            font-size: 12px;
            border-top: 1px solid #000;
            padding-top: 5px;
            margin-top: 5px;
        }
        
        /* Payment information */
        .payment-info {
            margin-top: 10px;
            border-top: 1px dashed #000;
            padding-top: 10px;
            font-size: 9px;
            padding: 0 2px;
        }
        
        .payment-info div {
            margin-bottom: 2px;
            display: flex;
            justify-content: space-between;
            padding: 1px 0;
        }
        
        /* Footer */
        .footer {
            text-align: center;
            margin-top: 15px;
            font-size: 8px;
            color: #666;
            border-top: 1px dashed #000;
            padding-top: 10px;
            padding: 0 2px;
        }
        
        .footer div {
            margin-bottom: 3px;
            padding: 1px 0;
        }
        
        /* Notes section */
        .notes {
            margin-top: 10px;
            border-top: 1px dashed #000;
            padding-top: 10px;
            font-size: 9px;
            padding: 0 2px;
        }
        
        .notes .label {
            font-weight: bold;
            margin-bottom: 3px;
            padding: 1px 0;
        }
        
        .notes div:last-child {
            padding: 1px 0;
        }
        
        /* Print media query */
        @media print {
            /* Reset all margins and padding */
            * {
                margin: 0 !important;
                padding: 0 !important;
                box-sizing: border-box !important;
            }
            
            body {
                margin: 0 !important;
                padding: 0 !important;
                width: 80mm !important;
                max-width: 80mm !important;
                font-size: 9px !important;
                line-height: 1.1 !important;
                background: white !important;
                color: black !important;
            }
            
            .receipt {
                width: 80mm !important;
                max-width: 80mm !important;
                margin: 0 !important;
                padding: 2mm !important;
                background: white !important;
            }
            
            /* Ensure all text fits within 80mm */
            .company-name {
                font-size: 12px !important;
            }
            
            .receipt-title {
                font-size: 10px !important;
            }
            
            .branch-name {
                font-size: 8px !important;
            }
            
            .receipt-info {
                font-size: 8px !important;
            }
            
            .item-name {
                font-size: 8px !important;
            }
            
            .item-details {
                font-size: 7px !important;
            }
            
            .item-total {
                font-size: 8px !important;
            }
            
            .totals {
                font-size: 8px !important;
            }
            
            .total-row.final {
                font-size: 10px !important;
            }
            
            .payment-info {
                font-size: 8px !important;
            }
            
            .notes {
                font-size: 8px !important;
            }
            
            .footer {
                font-size: 7px !important;
            }
            
            /* Page settings for 80mm thermal printer */
            @page {
                margin: 0 !important;
                padding: 0 !important;
                size: 80mm auto !important;
                width: 80mm !important;
            }
            
            /* Hide any browser UI elements */
            html, body {
                overflow: hidden !important;
                height: auto !important;
            }
            
            /* Ensure no page breaks within sections */
            .header, .receipt-info, .items, .totals, .payment-info, .notes, .footer {
                page-break-inside: avoid !important;
            }
        }
        
        /* Utility classes */
        .text-center {
            text-align: center;
        }
        
        .text-right {
            text-align: right;
        }
        
        .text-bold {
            font-weight: bold;
        }
        
        .text-uppercase {
            text-transform: uppercase;
        }
    </style>
</head>
<body>
    <div class="receipt">
        <!-- Header -->
        <div class="header">
            <div class="company-name">{{ $posSale->company->name ?? 'COMPANY NAME' }}</div>
            <div class="receipt-title">POS RECEIPT</div>
            <div class="branch-name">{{ $posSale->branch->name ?? 'BRANCH NAME' }}</div>
        </div>

        <!-- Receipt Information -->
        <div class="receipt-info">
            <div>
                <span class="label">Receipt No:</span>
                <span>{{ $posSale->sale_number }}</span>
            </div>
            <div>
                <span class="label">Date:</span>
                <span>{{ $posSale->sale_date ? $posSale->sale_date->format('d/m/Y H:i') : 'N/A' }}</span>
            </div>
            <div>
                <span class="label">Customer:</span>
                <span>{{ $posSale->customer_name ?? 'Walk-in Customer' }}</span>
            </div>
            <div>
                <span class="label">Operator:</span>
                <span>{{ $posSale->operator->name ?? 'N/A' }}</span>
            </div>
        </div>

        <!-- Items -->
        <div class="items">
            @foreach($posSale->items as $item)
            <div class="item">
                <div class="item-name">{{ $item->inventoryItem->name ?? 'N/A' }}</div>
                <div class="item-details">
                    {{ $item->quantity }} x {{ number_format($item->unit_price, 2) }} TZS
                    @if($item->vat_amount > 0)
                        | VAT: {{ number_format($item->vat_amount, 2) }} TZS
                    @endif
                </div>
                <div class="item-total">
                    {{ number_format($item->line_total, 2) }} TZS
                </div>
            </div>
            @endforeach
        </div>

        <!-- Totals -->
        <div class="totals">
            <div class="total-row">
                <span>Subtotal:</span>
                <span>{{ number_format($posSale->subtotal, 2) }} TZS</span>
            </div>
            @if($posSale->vat_amount > 0)
            <div class="total-row">
                <span>VAT:</span>
                <span>{{ number_format($posSale->vat_amount, 2) }} TZS</span>
            </div>
            @endif
            @if($posSale->discount_amount > 0)
            <div class="total-row">
                <span>Discount:</span>
                <span>-{{ number_format($posSale->discount_amount, 2) }} TZS</span>
            </div>
            @endif
            @if($posSale->withholding_tax_amount > 0)
            <div class="total-row">
                <span>WHT:</span>
                <span>{{ number_format($posSale->withholding_tax_amount, 2) }} TZS</span>
            </div>
            @endif
            <div class="total-row final">
                <span>TOTAL:</span>
                <span>{{ number_format($posSale->total_amount, 2) }} TZS</span>
            </div>
        </div>

        <!-- Payment Information -->
        <div class="payment-info">
            <div>
                <span class="label">Payment Method:</span>
                <span>{{ ucfirst(str_replace('_', ' ', $posSale->payment_method)) }}</span>
            </div>
            @if($posSale->bank_account)
            <div>
                <span class="label">Bank Account:</span>
                <span>{{ $posSale->bank_account->name ?? 'N/A' }}</span>
            </div>
            @endif
            <div>
                <span class="label">Amount Paid:</span>
                <span class="text-bold">{{ number_format($posSale->total_amount, 2) }} TZS</span>
            </div>
        </div>

        <!-- Notes -->
        @if($posSale->notes)
        <div class="notes">
            <div class="label">Notes:</div>
            <div>{{ $posSale->notes }}</div>
        </div>
        @endif

        <!-- Footer -->
        <div class="footer">
            <div>Thank you for your purchase!</div>
            <div>Please keep this receipt for your records</div>
            <div>Printed: {{ now()->format('d/m/Y H:i:s') }}</div>
        </div>
    </div>

    <script>
        // Auto print when page loads
        window.onload = function() {
            window.print();
        };
    </script>
</body>
</html> 