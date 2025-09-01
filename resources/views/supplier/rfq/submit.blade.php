<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit Quotation - RFQ #{{ $rfq->rfq_number }} - Supplier Portal</title>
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
        .btn-secondary {
            background: linear-gradient(135deg, #6c757d 0%, #495057 100%);
            border: none;
            border-radius: 10px;
            padding: 12px 30px;
            font-weight: 600;
        }
        .btn-secondary:hover {
            background: linear-gradient(135deg, #5a6268 0%, #343a40 100%);
            transform: translateY(-2px);
        }
        .form-control, .form-select {
            border-radius: 10px;
            border: 2px solid #e9ecef;
            padding: 12px 15px;
            transition: all 0.3s ease;
        }
        .form-control:focus, .form-select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        .table th {
            background-color: #f8f9fa;
            border-top: none;
            font-weight: 600;
            color: #495057;
        }
        .alert {
            border-radius: 10px;
            border: none;
        }
        .rfq-info {
            background: linear-gradient(135deg, #e3f2fd 0%, #f3e5f5 100%);
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }
        .item-row {
            background: white;
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 1rem;
            border: 1px solid #e9ecef;
        }
        .total-section {
            background: linear-gradient(135deg, #e8f5e8 0%, #f0f8f0 100%);
            border-radius: 15px;
            padding: 1.5rem;
            margin-top: 2rem;
        }
        .declaration-section {
            background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%);
            border-radius: 15px;
            padding: 1.5rem;
            margin-top: 2rem;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 class="mb-0">
                        <i class="bx bx-plus-circle me-3"></i>
                        Submit Quotation
                    </h1>
                    <p class="mb-0 mt-2">RFQ #{{ $rfq->rfq_number }} - {{ $rfq->title }}</p>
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

        <!-- RFQ Information Card -->
        <div class="card">
            <div class="card-header">
                <h4 class="mb-0">
                    <i class="bx bx-info-circle me-2"></i>
                    RFQ Information
                </h4>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>RFQ Number:</strong> {{ $rfq->rfq_number }}</p>
                        <p><strong>Title:</strong> {{ $rfq->title }}</p>
                        <p><strong>Deadline:</strong> {{ $rfq->submission_deadline ? $rfq->submission_deadline->format('M d, Y') : 'Not specified' }}</p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Estimated Value:</strong> {{ number_format($rfq->total_estimated_value, 2) }} TZS</p>
                        <p><strong>Items Count:</strong> {{ $rfq->items->count() }}</p>
                        <p><strong>Status:</strong> <span class="badge bg-info">{{ ucfirst($rfq->status) }}</span></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quotation Form -->
        <div class="card">
            <div class="card-header">
                <h4 class="mb-0">
                    <i class="bx bx-edit me-2"></i>
                    Quotation Details
                </h4>
            </div>
            <div class="card-body">
                <form action="{{ route('supplier.rfq.store', ['rfq' => $rfq->id, 'token' => $rfq->supplier->access_token]) }}" method="POST" id="quotationForm">
                    @csrf
                    
                    <!-- Items Section -->
                    <div class="mb-4">
                        <h5 class="mb-3">
                            <i class="bx bx-package me-2"></i>
                            Items & Pricing
                        </h5>
                        
                        @foreach($rfq->items as $item)
                            <div class="item-row">
                                <div class="row align-items-center">
                                    <div class="col-md-3">
                                        <h6 class="mb-1">{{ $item->item_name }}</h6>
                                        <small class="text-muted">Code: {{ $item->item_code ?: 'N/A' }}</small>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">Quantity</label>
                                        <input type="text" class="form-control" value="{{ $item->quantity }}" readonly>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">Unit</label>
                                        <input type="text" class="form-control" value="{{ $item->unit_of_measure }}" readonly>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">Unit Price (TZS) *</label>
                                        <input type="number" 
                                               class="form-control unit-price" 
                                               name="items[{{ $item->id }}][unit_price]" 
                                               step="0.01" 
                                               min="0" 
                                               required
                                               placeholder="0.00">
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">Total Price</label>
                                        <input type="text" 
                                               class="form-control total-price" 
                                               name="items[{{ $item->id }}][total_price]" 
                                               readonly>
                                    </div>
                                    <div class="col-md-1">
                                        <input type="hidden" name="items[{{ $item->id }}][quantity]" value="{{ $item->quantity }}">
                                        <input type="hidden" name="items[{{ $item->id }}][unit_of_measure]" value="{{ $item->unit_of_measure }}">
                                    </div>
                                </div>
                                @if($item->specifications)
                                    <div class="row mt-2">
                                        <div class="col-12">
                                            <small class="text-muted">
                                                <strong>Specifications:</strong> {{ $item->specifications }}
                                            </small>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    <!-- Terms & Conditions -->
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="delivery_terms" class="form-label">
                                    <i class="bx bx-truck me-1"></i>
                                    Delivery Terms *
                                </label>
                                <textarea class="form-control" id="delivery_terms" name="delivery_terms" rows="3" required
                                          placeholder="e.g., FOB, CIF, Ex-works, etc.">{{ old('delivery_terms') }}</textarea>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="payment_terms" class="form-label">
                                    <i class="bx bx-credit-card me-1"></i>
                                    Payment Terms *
                                </label>
                                <textarea class="form-control" id="payment_terms" name="payment_terms" rows="3" required
                                          placeholder="e.g., 30 days after delivery, advance payment, etc.">{{ old('payment_terms') }}</textarea>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="delivery_time" class="form-label">
                                    <i class="bx bx-time me-1"></i>
                                    Delivery Time *
                                </label>
                                <input type="text" class="form-control" id="delivery_time" name="delivery_time" required
                                       placeholder="e.g., 30 days, 2 weeks, etc." value="{{ old('delivery_time') }}">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="validity_period" class="form-label">
                                    <i class="bx bx-calendar-check me-1"></i>
                                    Quotation Validity *
                                </label>
                                <input type="text" class="form-control" id="validity_period" name="validity_period" required
                                       placeholder="e.g., 60 days, 3 months, etc." value="{{ old('validity_period') }}">
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="notes" class="form-label">
                            <i class="bx bx-note me-1"></i>
                            Additional Notes
                        </label>
                        <textarea class="form-control" id="notes" name="notes" rows="3"
                                  placeholder="Any additional information, clarifications, or special conditions...">{{ old('notes') }}</textarea>
                    </div>

                    <!-- Declaration Section -->
                    <div class="declaration-section">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="declaration" required>
                            <label class="form-check-label" for="declaration">
                                <strong>I declare that:</strong>
                            </label>
                        </div>
                        <ul class="mt-2 mb-0">
                            <li>All information provided in this quotation is accurate and complete</li>
                            <li>I have the authority to submit this quotation on behalf of my company</li>
                            <li>I understand that this quotation is binding and cannot be withdrawn after submission</li>
                            <li>I agree to the terms and conditions specified in the RFQ</li>
                        </ul>
                    </div>

                    <!-- Action Buttons -->
                    <div class="d-flex justify-content-between align-items-center mt-4">
                        <div>
                            <a href="{{ route('supplier.dashboard', ['token' => $rfq->supplier->access_token]) }}" 
                               class="btn btn-secondary btn-lg">
                                <i class="bx bx-arrow-back me-2"></i>
                                Return to Dashboard
                            </a>
                        </div>
                        <div>
                            <a href="{{ route('supplier.rfq.show', ['rfq' => $rfq->id, 'token' => $rfq->supplier->access_token]) }}" 
                               class="btn btn-outline-secondary btn-lg me-3">
                                <i class="bx bx-eye me-2"></i>
                                View RFQ Details
                            </a>
                            <button type="submit" class="btn btn-primary btn-lg" id="submitBtn">
                                <i class="bx bx-send me-2"></i>
                                Submit Quotation
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Calculate total price for each item
        document.querySelectorAll('.unit-price').forEach(input => {
            input.addEventListener('input', function() {
                const row = this.closest('.item-row');
                const quantity = parseFloat(row.querySelector('input[name*="[quantity]"]').value);
                const unitPrice = parseFloat(this.value) || 0;
                const totalPrice = quantity * unitPrice;
                
                row.querySelector('.total-price').value = totalPrice.toFixed(2);
            });
        });

        // Form validation with SweetAlert
        document.getElementById('quotationForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const declaration = document.getElementById('declaration');
            if (!declaration.checked) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Declaration Required',
                    text: 'Please check the declaration checkbox to confirm your submission.',
                    confirmButtonColor: '#667eea'
                });
                return;
            }

            const unitPrices = document.querySelectorAll('.unit-price');
            let hasPrices = false;
            let emptyPrices = [];
            
            unitPrices.forEach((input, index) => {
                if (!input.value || parseFloat(input.value) <= 0) {
                    emptyPrices.push(`Item ${index + 1}`);
                } else {
                    hasPrices = true;
                }
            });

            if (!hasPrices) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Unit Prices Required',
                    text: 'Please provide unit prices for all items.',
                    confirmButtonColor: '#667eea'
                });
                return;
            }

            if (emptyPrices.length > 0) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Missing Unit Prices',
                    text: `Please provide unit prices for: ${emptyPrices.join(', ')}`,
                    confirmButtonColor: '#667eea'
                });
                return;
            }

            // Calculate total quotation value
            let totalValue = 0;
            document.querySelectorAll('.total-price').forEach(input => {
                totalValue += parseFloat(input.value) || 0;
            });

            // Show SweetAlert confirmation
            Swal.fire({
                title: 'Submit Quotation?',
                html: `
                    <div class="text-start">
                        <p><strong>Total Quotation Value:</strong> ${totalValue.toLocaleString('en-US', {minimumFractionDigits: 2})} TZS</p>
                        <p><strong>Items Count:</strong> ${unitPrices.length}</p>
                        <p class="text-muted small">This action cannot be undone. Please review your quotation before submitting.</p>
                    </div>
                `,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#667eea',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, Submit Quotation',
                cancelButtonText: 'Review & Edit',
                showLoaderOnConfirm: true,
                preConfirm: () => {
                    return new Promise((resolve) => {
                        setTimeout(() => {
                            resolve();
                        }, 1000);
                    });
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    // Show loading state
                    Swal.fire({
                        title: 'Submitting Quotation...',
                        html: `
                            <div class="progress" style="height: 20px;">
                                <div class="progress-bar progress-bar-striped progress-bar-animated" 
                                     role="progressbar" style="width: 100%"></div>
                            </div>
                            <p class="mt-3">Please wait while we process your submission...</p>
                        `,
                        allowOutsideClick: false,
                        showConfirmButton: false
                    });
                    
                    // Submit the form
                    document.getElementById('quotationForm').submit();
                }
            });
        });

        // Show error message if there are validation errors
        @if($errors->any())
            Swal.fire({
                icon: 'error',
                title: 'Validation Errors',
                html: `
                    <div class="text-start">
                        <ul class="text-start">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                `,
                confirmButtonColor: '#667eea'
            });
        @endif

        // Show success message if redirected from successful submission
        @if(session('success'))
            Swal.fire({
                icon: 'success',
                title: 'Quotation Submitted Successfully!',
                text: '{{ session('success') }}',
                confirmButtonColor: '#667eea'
            });
        @endif
    </script>
</body>
</html> 