<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RFQ #{{ $rfq->rfq_number }} - Supplier Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/boxicons@2.0.7/css/boxicons.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
        }
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
            margin-bottom: 2rem;
        }
        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px 15px 0 0 !important;
            padding: 1.5rem;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 10px;
            padding: 12px 30px;
            font-weight: 600;
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, #5a6fd8 0%, #6a4190 100%);
            transform: translateY(-2px);
        }
        .table th {
            background-color: #f8f9fa;
            border-top: none;
            font-weight: 600;
            color: #495057;
        }
        .status-badge {
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 0.875rem;
            font-weight: 600;
        }
        .status-submitted {
            background-color: #d4edda;
            color: #155724;
        }
        .alert {
            border-radius: 10px;
            border: none;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 class="mb-0">
                        <i class="bx bx-envelope me-3"></i>
                        Supplier Portal
                    </h1>
                    <p class="mb-0 mt-2">RFQ #{{ $rfq->rfq_number }}</p>
                </div>
                <div class="col-md-4 text-end">
                    <h5>{{ $rfq->supplier->name }}</h5>
                    <small>{{ $rfq->supplier->email }}</small>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bx bx-check-circle me-2"></i>
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bx bx-error-circle me-2"></i>
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        <!-- RFQ Details -->
        <div class="card">
            <div class="card-header">
                <h4 class="mb-0">
                    <i class="bx bx-info-circle me-2"></i>
                    RFQ Details
                </h4>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>RFQ Number:</strong> {{ $rfq->rfq_number }}</p>
                        <p><strong>Title:</strong> {{ $rfq->title }}</p>
                        <p><strong>Issue Date:</strong> {{ $rfq->created_at->format('M d, Y') }}</p>
                        <p><strong>Valid Until:</strong> {{ $rfq->valid_until->format('M d, Y') }}</p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Submission Deadline:</strong> 
                            <span class="text-danger fw-bold">{{ $rfq->submission_deadline->format('M d, Y') }}</span>
                        </p>
                        <p><strong>Currency:</strong> {{ $rfq->currency }}</p>
                        <p><strong>Status:</strong> 
                            <span class="status-badge status-{{ $rfq->status }}">
                                {{ ucfirst($rfq->status) }}
                            </span>
                        </p>
                    </div>
                </div>

                @if($rfq->description)
                    <div class="mt-3">
                        <h6>Description:</h6>
                        <p class="text-muted">{{ $rfq->description }}</p>
                    </div>
                @endif
            </div>
        </div>

        <!-- Items Table -->
        <div class="card">
            <div class="card-header">
                <h4 class="mb-0">
                    <i class="bx bx-list-ul me-2"></i>
                    Requested Items
                </h4>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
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
                                            <em class="text-muted">No specifications provided</em>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Special Instructions & Terms -->
        @if($rfq->special_instructions || $rfq->terms_conditions)
            <div class="card">
                <div class="card-header">
                    <h4 class="mb-0">
                        <i class="bx bx-file-text me-2"></i>
                        Additional Information
                    </h4>
                </div>
                <div class="card-body">
                    @if($rfq->special_instructions)
                        <div class="mb-3">
                            <h6>Special Instructions:</h6>
                            <p class="text-muted">{{ $rfq->special_instructions }}</p>
                        </div>
                    @endif

                    @if($rfq->terms_conditions)
                        <div>
                            <h6>Terms & Conditions:</h6>
                            <p class="text-muted">{{ $rfq->terms_conditions }}</p>
                        </div>
                    @endif
                </div>
            </div>
        @endif

        <!-- Quotation Status -->
        @if($existingQuotation)
            <div class="card">
                <div class="card-header bg-success text-white">
                    <h4 class="mb-0">
                        <i class="bx bx-check-circle me-2"></i>
                        Quotation Submitted
                    </h4>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Quotation Number:</strong> {{ $existingQuotation->quotation_number }}</p>
                            <p><strong>Submitted Date:</strong> {{ $existingQuotation->submitted_at->format('M d, Y H:i') }}</p>
                            <p><strong>Total Amount:</strong> {{ number_format($existingQuotation->total_amount, 2) }} {{ $rfq->currency }}</p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Delivery Time:</strong> {{ $existingQuotation->delivery_time }}</p>
                            <p><strong>Validity Period:</strong> {{ $existingQuotation->validity_period }}</p>
                            <p><strong>Status:</strong> 
                                <span class="status-badge status-submitted">
                                    {{ ucfirst($existingQuotation->status) }}
                                </span>
                            </p>
                        </div>
                    </div>
                    
                    @if($existingQuotation->notes)
                        <div class="mt-3">
                            <h6>Your Notes:</h6>
                            <p class="text-muted">{{ $existingQuotation->notes }}</p>
                        </div>
                    @endif
                </div>
            </div>
        @else
            <!-- Submit Quotation Button -->
            <div class="card">
                <div class="card-body text-center">
                    <h5 class="mb-3">Ready to submit your quotation?</h5>
                    <p class="text-muted mb-4">Please provide your competitive pricing and terms for the requested items.</p>
                    <button type="button" class="btn btn-primary btn-lg" onclick="confirmQuotationSubmission()">
                        <i class="bx bx-plus-circle me-2"></i>
                        Submit Quotation
                    </button>
                </div>
            </div>
        @endif

        <!-- Deadline Notice -->
        <div class="alert alert-warning">
            <div class="d-flex align-items-center">
                <i class="bx bx-time me-3 fs-4"></i>
                <div>
                    <strong>Important:</strong> Please ensure your quotation is submitted before 
                    <strong>{{ $rfq->submission_deadline->format('M d, Y H:i') }}</strong>. 
                    Late submissions may not be considered.
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        function confirmQuotationSubmission() {
            Swal.fire({
                title: 'Start Quotation Submission?',
                html: `
                    <div class="text-center">
                        <i class="bx bx-plus-circle bx-lg text-primary mb-3"></i>
                        <p><strong>You are about to start the quotation submission process.</strong></p>
                        <p class="text-muted">You will be redirected to the quotation form where you can:</p>
                        <ul class="text-left">
                            <li>Provide unit prices for all items</li>
                            <li>Set delivery terms and conditions</li>
                            <li>Add any additional notes</li>
                            <li>Review and submit your quotation</li>
                        </ul>
                    </div>
                `,
                icon: 'info',
                showCancelButton: true,
                confirmButtonColor: '#667eea',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '<i class="bx bx-arrow-right me-2"></i>Continue to Form',
                cancelButtonText: '<i class="bx bx-x me-2"></i>Cancel',
                reverseButtons: true,
                allowOutsideClick: false
            }).then((result) => {
                if (result.isConfirmed) {
                    // Redirect to quotation submission form
                    window.location.href = '{{ route("supplier.rfq.submit", ["rfq" => $rfq->id, "token" => $rfq->supplier->access_token]) }}';
                }
            });
        }

        // Show success message if redirected from successful submission
        @if(session('success'))
            Swal.fire({
                icon: 'success',
                title: 'Quotation Submitted Successfully!',
                html: `
                    <div class="text-center">
                        <i class="bx bx-check-circle bx-lg text-success mb-3"></i>
                        <p>Your quotation has been submitted successfully.</p>
                        <p class="text-muted">You will receive a confirmation email shortly.</p>
                    </div>
                `,
                confirmButtonColor: '#28a745',
                confirmButtonText: 'OK'
            });
        @endif

        // Show error message if there are any errors
        @if(session('error'))
            Swal.fire({
                icon: 'error',
                title: 'Submission Error',
                text: '{{ session("error") }}',
                confirmButtonColor: '#dc3545',
                confirmButtonText: 'OK'
            });
        @endif
    </script>
</body>
</html> 