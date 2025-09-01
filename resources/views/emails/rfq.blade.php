<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Request for Quotation #{{ $rfq->rfq_number }}</title>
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
            border-bottom: 2px solid #28a745;
            padding-bottom: 20px;
        }
        .rfq-details {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .rfq-details h3 {
            margin-top: 0;
            color: #28a745;
        }
        .supplier-info {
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
        .deadline-notice {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            padding: 15px;
            border-radius: 5px;
            margin-top: 20px;
        }
        .important {
            color: #dc3545;
            font-weight: bold;
        }
        .company-info {
            background: #e9ecef;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>REQUEST FOR QUOTATION</h1>
        <h2>#{{ $rfq->rfq_number }}</h2>
    </div>

    <div class="company-info">
        <h3>From: {{ config('app.name') }}</h3>
        <p>We are requesting your quotation for the following items.</p>
    </div>

    <div class="rfq-details">
        <h3>RFQ Details</h3>
        <p><strong>RFQ Number:</strong> {{ $rfq->rfq_number }}</p>
        <p><strong>Title:</strong> {{ $rfq->title }}</p>
        <p><strong>Issue Date:</strong> {{ $rfq->created_at->format('M d, Y') }}</p>
        <p><strong>Submission Deadline:</strong> <span class="important">{{ $rfq->submission_deadline->format('M d, Y') }}</span></p>
        <p><strong>Valid Until:</strong> {{ $rfq->valid_until->format('M d, Y') }}</p>
        <p><strong>Estimated Value:</strong> {{ number_format($rfq->total_estimated_value, 2) }} {{ $rfq->currency }}</p>
    </div>

    <div class="supplier-info">
        <h3>To:</h3>
        <p><strong>{{ $rfq->supplier->name }}</strong></p>
        <p>{{ $rfq->supplier->phone }}</p>
        <p>{{ $rfq->supplier->email }}</p>
        <p>{{ $rfq->supplier->address }}</p>
    </div>

    @if($rfq->description)
    <div class="description">
        <h3>Description</h3>
        <p>{{ $rfq->description }}</p>
    </div>
    @endif

    <table class="items-table">
        <thead>
            <tr>
                <th>Item</th>
                <th>Code</th>
                <th>Quantity</th>
                <th>Unit</th>
                <th>Specifications</th>
            </tr>
        </thead>
        <tbody>
            @foreach($rfq->items as $item)
            <tr>
                <td>
                    <strong>{{ $item->item_name }}</strong>
                </td>
                <td>{{ $item->item_code }}</td>
                <td>{{ number_format($item->quantity, 2) }}</td>
                <td>{{ $item->unit_of_measure }}</td>
                <td>
                    @if($item->specifications)
                        {{ $item->specifications }}
                    @else
                        <em>No specifications provided</em>
                    @endif
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="supplier-portal-section" style="background: #e3f2fd; padding: 20px; border-radius: 5px; margin: 20px 0; text-align: center;">
        <h3 style="color: #1976d2; margin-top: 0;">🚀 Access Your Supplier Portal</h3>
        <p style="margin-bottom: 20px;">Please use our supplier portal to view all your RFQs and submit quotations with your competitive pricing.</p>
        <a href="{{ route('supplier.dashboard', ['token' => $rfq->supplier->access_token]) }}" 
           style="background: #1976d2; color: white; padding: 12px 24px; text-decoration: none; border-radius: 5px; font-weight: bold; display: inline-block;">
            🏠 Go to Supplier Portal
        </a>
        <p style="margin-top: 15px; font-size: 0.9em; color: #666;">
            <strong>Portal Access:</strong> Use the link above to access your dedicated supplier portal where you can view all RFQs and manage your quotations.
        </p>
        <p style="margin-top: 10px; font-size: 0.9em; color: #666;">
            <strong>Direct RFQ Link:</strong> <a href="{{ route('supplier.rfq.show', ['rfq' => $rfq->id, 'token' => $rfq->supplier->access_token]) }}" style="color: #1976d2;">View RFQ #{{ $rfq->rfq_number }} Details</a>
        </p>
    </div>

    <div class="deadline-notice">
        <h4>⚠️ Important Notice</h4>
        <p><strong>Submission Deadline:</strong> <span class="important">{{ $rfq->submission_deadline->format('M d, Y') }}</span></p>
        <p>Please ensure your quotation is submitted before the deadline. Late submissions may not be considered.</p>
    </div>

    @if($rfq->special_instructions)
    <div class="special-instructions">
        <h3>Special Instructions</h3>
        <p>{{ $rfq->special_instructions }}</p>
    </div>
    @endif

    @if($rfq->terms_conditions)
    <div class="terms-conditions">
        <h3>Terms & Conditions</h3>
        <p>{{ $rfq->terms_conditions }}</p>
    </div>
    @endif

    <div class="footer">
        <p>Thank you for your interest in our business.</p>
        <p>For any questions regarding this RFQ, please contact us.</p>
        <hr>
        <p><strong>{{ config('app.name') }}</strong></p>
        <p>Generated on {{ now()->format('M d, Y H:i:s') }}</p>
    </div>
</body>
</html> 