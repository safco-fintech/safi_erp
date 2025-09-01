<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RFQ Notices - {{ $supplier->name }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/boxicons@2.0.7/css/boxicons.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <!-- Header -->
                <div class="card mt-4">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                        <h4 class="mb-0">
                            <i class="bx bx-list-ul me-2"></i>Request for Quotations (RFQs)
                        </h4>
                        <div>
                            <a href="{{ route('supplier.dashboard', ['token' => $supplier->access_token]) }}" 
                               class="btn btn-outline-light btn-sm me-2">
                                <i class="bx bx-home me-1"></i>Dashboard
                            </a>
                            <a href="{{ route('supplier.profile.show', ['token' => $supplier->access_token]) }}" 
                               class="btn btn-outline-light btn-sm">
                                <i class="bx bx-user me-1"></i>Profile
                            </a>
                        </div>
                    </div>
                </div>

                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show mt-3" role="alert">
                        <i class="bx bx-check-circle me-2"></i>{{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                <!-- Open RFQs -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header bg-success text-white">
                                <h5 class="mb-0">
                                    <i class="bx bx-time me-2"></i>Open RFQs
                                    <span class="badge bg-light text-success ms-2">{{ $openTenders->total() }}</span>
                                </h5>
                            </div>
                            <div class="card-body">
                                @if($openTenders->count() > 0)
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>RFQ Number</th>
                                                    <th>Title</th>
                                                    <th>Deadline</th>
                                                    <th>Estimated Value</th>
                                                    <th>Status</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($openTenders as $rfq)
                                                <tr>
                                                    <td>
                                                        <strong>{{ $rfq->rfq_number }}</strong>
                                                    </td>
                                                    <td>{{ $rfq->title }}</td>
                                                    <td>
                                                        <span class="text-{{ $rfq->submission_deadline->diffInDays(now()) <= 3 ? 'danger' : 'dark' }}">
                                                            {{ $rfq->submission_deadline->format('M d, Y H:i') }}
                                                        </span>
                                                        @if($rfq->submission_deadline->diffInDays(now()) <= 3)
                                                            <span class="badge bg-danger ms-1">Urgent</span>
                                                        @endif
                                                    </td>
                                                    <td>{{ number_format($rfq->total_estimated_value, 2) }} {{ $rfq->currency }}</td>
                                                    <td>
                                                        <span class="badge bg-success">Open</span>
                                                    </td>
                                                    <td>
                                                        <a href="{{ route('supplier.rfq.show', ['rfq' => $rfq->id, 'token' => $supplier->access_token]) }}" 
                                                           class="btn btn-sm btn-primary me-1">
                                                            <i class="bx bx-show me-1"></i>View
                                                        </a>
                                                        <button type="button" class="btn btn-sm btn-success" 
                                                                onclick="confirmQuotationSubmission({{ $rfq->id }}, '{{ $rfq->rfq_number }}', '{{ $rfq->title }}')">
                                                            <i class="bx bx-plus me-1"></i>Submit Quote
                                                        </button>
                                                    </td>
                                                </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                    {{ $openTenders->links() }}
                                @else
                                    <div class="text-center py-4">
                                        <i class="bx bx-time bx-lg text-muted mb-3"></i>
                                        <h6 class="text-muted">No open RFQs available</h6>
                                        <p class="text-muted">Check back later for new opportunities</p>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Closed RFQs -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header bg-secondary text-white">
                                <h5 class="mb-0">
                                    <i class="bx bx-x-circle me-2"></i>Closed RFQs
                                    <span class="badge bg-light text-secondary ms-2">{{ $closedTenders->total() }}</span>
                                </h5>
                            </div>
                            <div class="card-body">
                                @if($closedTenders->count() > 0)
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>RFQ Number</th>
                                                    <th>Title</th>
                                                    <th>Closed Date</th>
                                                    <th>Estimated Value</th>
                                                    <th>Status</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($closedTenders as $rfq)
                                                <tr>
                                                    <td>
                                                        <strong>{{ $rfq->rfq_number }}</strong>
                                                    </td>
                                                    <td>{{ $rfq->title }}</td>
                                                    <td>{{ $rfq->submission_deadline->format('M d, Y') }}</td>
                                                    <td>{{ number_format($rfq->total_estimated_value, 2) }} {{ $rfq->currency }}</td>
                                                    <td>
                                                        <span class="badge bg-secondary">Closed</span>
                                                    </td>
                                                    <td>
                                                        <a href="{{ route('supplier.rfq.show', ['rfq' => $rfq->id, 'token' => $supplier->access_token]) }}" 
                                                           class="btn btn-sm btn-secondary">
                                                            <i class="bx bx-show me-1"></i>View Details
                                                        </a>
                                                    </td>
                                                </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                    {{ $closedTenders->links() }}
                                @else
                                    <div class="text-center py-4">
                                        <i class="bx bx-x-circle bx-lg text-muted mb-3"></i>
                                        <h6 class="text-muted">No closed RFQs</h6>
                                        <p class="text-muted">No RFQs have been closed yet</p>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Awarded RFQs -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header bg-warning text-dark">
                                <h5 class="mb-0">
                                    <i class="bx bx-trophy me-2"></i>Awarded RFQs
                                    <span class="badge bg-light text-warning ms-2">{{ $awardedTenders->total() }}</span>
                                </h5>
                            </div>
                            <div class="card-body">
                                @if($awardedTenders->count() > 0)
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>RFQ Number</th>
                                                    <th>Title</th>
                                                    <th>Award Date</th>
                                                    <th>Estimated Value</th>
                                                    <th>Status</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($awardedTenders as $rfq)
                                                <tr>
                                                    <td>
                                                        <strong>{{ $rfq->rfq_number }}</strong>
                                                    </td>
                                                    <td>{{ $rfq->title }}</td>
                                                    <td>{{ $rfq->updated_at->format('M d, Y') }}</td>
                                                    <td>{{ number_format($rfq->total_estimated_value, 2) }} {{ $rfq->currency }}</td>
                                                    <td>
                                                        <span class="badge bg-warning">Awarded</span>
                                                    </td>
                                                    <td>
                                                        <a href="{{ route('supplier.rfq.show', ['rfq' => $rfq->id, 'token' => $supplier->access_token]) }}" 
                                                           class="btn btn-sm btn-warning">
                                                            <i class="bx bx-show me-1"></i>View Details
                                                        </a>
                                                    </td>
                                                </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                    {{ $awardedTenders->links() }}
                                @else
                                    <div class="text-center py-4">
                                        <i class="bx bx-trophy bx-lg text-muted mb-3"></i>
                                        <h6 class="text-muted">No awarded RFQs</h6>
                                        <p class="text-muted">No RFQs have been awarded yet</p>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Stats -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header bg-info text-white">
                                <h5 class="mb-0"><i class="bx bx-stats me-2"></i>RFQ Statistics</h5>
                            </div>
                            <div class="card-body">
                                <div class="row text-center">
                                    <div class="col-md-3">
                                        <div class="border-end">
                                            <h3 class="text-success">{{ $openTenders->total() }}</h3>
                                            <p class="text-muted">Open RFQs</p>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="border-end">
                                            <h3 class="text-secondary">{{ $closedTenders->total() }}</h3>
                                            <p class="text-muted">Closed RFQs</p>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="border-end">
                                            <h3 class="text-warning">{{ $awardedTenders->total() }}</h3>
                                            <p class="text-muted">Awarded RFQs</p>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <h3 class="text-primary">{{ $openTenders->total() + $closedTenders->total() + $awardedTenders->total() }}</h3>
                                        <p class="text-muted">Total RFQs</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        function confirmQuotationSubmission(rfqId, rfqNumber, rfqTitle) {
            Swal.fire({
                title: 'Submit Quotation?',
                html: `
                    <div class="text-center">
                        <i class="bx bx-plus-circle bx-lg text-success mb-3"></i>
                        <p><strong>You are about to submit a quotation for:</strong></p>
                        <div class="alert alert-info">
                            <strong>RFQ #${rfqNumber}</strong><br>
                            <span class="text-muted">${rfqTitle}</span>
                        </div>
                        <p class="text-muted">You will be redirected to the quotation form where you can provide your competitive pricing.</p>
                    </div>
                `,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '<i class="bx bx-arrow-right me-2"></i>Continue to Form',
                cancelButtonText: '<i class="bx bx-x me-2"></i>Cancel',
                reverseButtons: true,
                allowOutsideClick: false
            }).then((result) => {
                if (result.isConfirmed) {
                    // Redirect to quotation submission form
                    window.location.href = `{{ route('supplier.rfq.submit', ['rfq' => ':rfqId', 'token' => $supplier->access_token]) }}`.replace(':rfqId', rfqId);
                }
            });
        }

        // Show success message if redirected from successful submission
        @if(session('success'))
            Swal.fire({
                icon: 'success',
                title: 'Action Completed Successfully!',
                text: '{{ session("success") }}',
                confirmButtonColor: '#28a745',
                confirmButtonText: 'OK'
            });
        @endif

        // Show error message if there are any errors
        @if(session('error'))
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: '{{ session("error") }}',
                confirmButtonColor: '#dc3545',
                confirmButtonText: 'OK'
            });
        @endif
    </script>
</body>
</html> 