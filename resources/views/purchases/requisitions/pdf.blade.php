<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Purchase Requisition - {{ $pr->pr_number }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 12px;
            line-height: 1.4;
            color: #333;
            background: #fff;
        }
        
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #007bff;
            padding-bottom: 20px;
        }
        
        .company-name {
            font-size: 24px;
            font-weight: bold;
            color: #007bff;
            margin-bottom: 5px;
        }
        
        .document-title {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 10px;
        }
        
        .pr-number {
            font-size: 16px;
            color: #666;
        }
        
        .section {
            margin-bottom: 25px;
        }
        
        .section-title {
            font-size: 14px;
            font-weight: bold;
            color: #007bff;
            border-bottom: 1px solid #ddd;
            padding-bottom: 5px;
            margin-bottom: 15px;
        }
        
        .info-grid {
            display: table;
            width: 100%;
            margin-bottom: 15px;
        }
        
        .info-row {
            display: table-row;
        }
        
        .info-label {
            display: table-cell;
            width: 30%;
            font-weight: bold;
            padding: 5px 10px 5px 0;
            color: #666;
        }
        
        .info-value {
            display: table-cell;
            width: 70%;
            padding: 5px 0;
        }
        
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        
        .items-table th {
            background-color: #f8f9fa;
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
            font-weight: bold;
            font-size: 11px;
        }
        
        .items-table td {
            border: 1px solid #ddd;
            padding: 8px;
            font-size: 11px;
        }
        
        .items-table tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        
        .total-row {
            background-color: #e9ecef !important;
            font-weight: bold;
        }
        
        .approval-section {
            margin-top: 30px;
        }
        
        .approval-grid {
            display: table;
            width: 100%;
        }
        
        .approval-row {
            display: table-row;
        }
        
        .approval-cell {
            display: table-cell;
            width: 33.33%;
            padding: 10px;
            text-align: center;
            border: 1px solid #ddd;
            vertical-align: top;
        }
        
        .approval-label {
            font-weight: bold;
            margin-bottom: 5px;
            color: #007bff;
        }
        
        .approval-line {
            border-top: 1px solid #ddd;
            margin-top: 40px;
            padding-top: 5px;
        }
        
        .footer {
            margin-top: 40px;
            text-align: center;
            font-size: 10px;
            color: #666;
            border-top: 1px solid #ddd;
            padding-top: 10px;
        }
        
        .status-badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
        }
        
        .status-draft { background-color: #6c757d; color: white; }
        .status-pending { background-color: #ffc107; color: black; }
        .status-approved { background-color: #28a745; color: white; }
        .status-rejected { background-color: #dc3545; color: white; }
        
        .priority-badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
        }
        
        .priority-low { background-color: #28a745; color: white; }
        .priority-medium { background-color: #ffc107; color: black; }
        .priority-high { background-color: #dc3545; color: white; }
        .priority-urgent { background-color: #6f42c1; color: white; }
        
        .page-break {
            page-break-before: always;
        }
        
        @media print {
            .page-break {
                page-break-before: always;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="header">
        <div class="company-name">SMART ACCOUNTING</div>
        <div class="document-title">PURCHASE REQUISITION</div>
        <div class="pr-number">PR Number: {{ $pr->pr_number }}</div>
    </div>

    <!-- Requisition Information -->
    <div class="section">
        <div class="section-title">REQUISITION INFORMATION</div>
        <div class="info-grid">
            <div class="info-row">
                <div class="info-label">Requisition Title:</div>
                <div class="info-value">{{ $pr->title }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Department:</div>
                <div class="info-value">{{ $pr->department->name ?? 'N/A' }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Budget Center:</div>
                <div class="info-value">{{ $pr->budget_center ?? 'N/A' }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Expected Delivery:</div>
                <div class="info-value">{{ $pr->expected_delivery_date ? $pr->expected_delivery_date->format('M d, Y') : 'Not specified' }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Currency:</div>
                <div class="info-value">{{ $pr->currency }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Status:</div>
                <div class="info-value">
                    <span class="status-badge status-{{ $pr->status }}">{{ $pr->getStatusLabel() }}</span>
                </div>
            </div>
            <div class="info-row">
                <div class="info-label">Priority:</div>
                <div class="info-value">
                    <span class="priority-badge priority-{{ $pr->priority }}">{{ ucfirst($pr->priority) }}</span>
                </div>
            </div>
            @if($pr->description)
            <div class="info-row">
                <div class="info-label">Description:</div>
                <div class="info-value">{{ $pr->description }}</div>
            </div>
            @endif
        </div>
    </div>

    <!-- Requester Information -->
    <div class="section">
        <div class="section-title">REQUESTER INFORMATION</div>
        <div class="info-grid">
            <div class="info-row">
                <div class="info-label">Requester Name:</div>
                <div class="info-value">{{ $pr->requester->name ?? 'N/A' }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Email:</div>
                <div class="info-value">{{ $pr->requester->email ?? 'N/A' }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Created Date:</div>
                <div class="info-value">{{ $pr->created_at->format('M d, Y H:i') }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Last Updated:</div>
                <div class="info-value">{{ $pr->updated_at->format('M d, Y H:i') }}</div>
            </div>
        </div>
    </div>

    <!-- Requested Items -->
    <div class="section">
        <div class="section-title">REQUESTED ITEMS</div>
        <table class="items-table">
            <thead>
                <tr>
                    <th width="5%">#</th>
                    <th width="35%">Item Name</th>
                    <th width="15%">Item Code</th>
                    <th width="10%">Quantity</th>
                    <th width="10%">Unit</th>
                    <th width="12%">Unit Price</th>
                    <th width="13%">Total Amount</th>
                </tr>
            </thead>
            <tbody>
                @forelse($pr->items as $index => $item)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>
                        <strong>{{ $item->item_name }}</strong>
                        @if($item->specifications)
                        <br><small>{{ $item->specifications }}</small>
                        @endif
                    </td>
                    <td>{{ $item->item_code }}</td>
                    <td>{{ $item->quantity }}</td>
                    <td>{{ $item->unit_of_measure }}</td>
                    <td>{{ number_format($item->unit_price, 2) }}</td>
                    <td>{{ number_format($item->total_amount, 2) }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" style="text-align: center; padding: 20px;">No items found</td>
                </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr class="total-row">
                    <td colspan="6" style="text-align: right;"><strong>Total Amount:</strong></td>
                    <td><strong>{{ number_format($pr->total_amount, 2) }} {{ $pr->currency }}</strong></td>
                </tr>
            </tfoot>
        </table>
    </div>

    <!-- Approval Status -->
    @if($approvalStatus['total_levels'] > 0)
    <div class="section">
        <div class="section-title">APPROVAL STATUS</div>
        <div class="info-grid">
            <div class="info-row">
                <div class="info-label">Overall Progress:</div>
                <div class="info-value">{{ $approvalStatus['completed_levels'] }}/{{ $approvalStatus['total_levels'] }} levels completed</div>
            </div>
            <div class="info-row">
                <div class="info-label">Completion:</div>
                <div class="info-value">{{ $approvalStatus['percentage'] }}%</div>
            </div>
        </div>
        
        <table class="items-table" style="margin-top: 15px;">
            <thead>
                <tr>
                    <th width="40%">Approval Level</th>
                    <th width="30%">Approver</th>
                    <th width="15%">Status</th>
                    <th width="15%">Date</th>
                </tr>
            </thead>
            <tbody>
                @foreach($approvalStatus['levels'] as $level)
                <tr>
                    <td><strong>{{ $level['name'] }}</strong></td>
                    <td>{{ $level['approver'] }}</td>
                    <td>
                        @if($level['status'] === 'completed')
                            <span class="status-badge status-approved">Approved</span>
                        @elseif($level['status'] === 'current')
                            <span class="status-badge status-pending">Pending</span>
                        @else
                            <span class="status-badge status-draft">Waiting</span>
                        @endif
                    </td>
                    <td>
                        @if($level['approved_at'])
                            {{ \Carbon\Carbon::parse($level['approved_at'])->format('M d, Y') }}
                        @else
                            -
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    <!-- Generated RFQs -->
    @if($pr->rfqs->count() > 0)
    <div class="section">
        <div class="section-title">GENERATED RFQs</div>
        <table class="items-table">
            <thead>
                <tr>
                    <th width="30%">RFQ Number</th>
                    <th width="40%">Supplier</th>
                    <th width="15%">Status</th>
                    <th width="15%">Created Date</th>
                </tr>
            </thead>
            <tbody>
                @foreach($pr->rfqs as $rfq)
                <tr>
                    <td><strong>{{ $rfq->rfq_number }}</strong></td>
                    <td>{{ $rfq->supplier->name ?? 'N/A' }}</td>
                    <td>
                        <span class="status-badge status-{{ $rfq->status }}">{{ ucfirst($rfq->status) }}</span>
                    </td>
                    <td>{{ $rfq->created_at->format('M d, Y') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    <!-- Approval Section -->
    <div class="approval-section">
        <div class="section-title">APPROVAL SIGNATURES</div>
        <div class="approval-grid">
            <div class="approval-cell">
                <div class="approval-label">Requester</div>
                <div class="approval-line"></div>
                <div style="margin-top: 5px; font-size: 10px;">{{ $pr->requester->name ?? 'N/A' }}</div>
                <div style="font-size: 9px; color: #666;">Date: {{ $pr->created_at->format('M d, Y') }}</div>
            </div>
            <div class="approval-cell">
                <div class="approval-label">Department Manager</div>
                <div class="approval-line"></div>
                <div style="margin-top: 5px; font-size: 10px;">Signature</div>
                <div style="font-size: 9px; color: #666;">Date: _____________</div>
            </div>
            <div class="approval-cell">
                <div class="approval-label">Finance Manager</div>
                <div class="approval-line"></div>
                <div style="margin-top: 5px; font-size: 10px;">Signature</div>
                <div style="font-size: 9px; color: #666;">Date: _____________</div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <div class="footer">
        <p>This document was generated on {{ now()->format('M d, Y H:i:s') }}</p>
        <p>Smart Accounting System - Purchase Requisition Management</p>
    </div>
</body>
</html> 