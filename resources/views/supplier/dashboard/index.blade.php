<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Supplier Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/boxicons@2.0.7/css/boxicons.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card mt-4">
                    <div class="card-header bg-primary text-white">
                        <h4>Welcome, {{ $supplier->name }}</h4>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3">
                                <div class="card text-center">
                                    <div class="card-body">
                                        <h3>{{ $stats['total_rfqs'] }}</h3>
                                        <p>Total RFQs</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card text-center">
                                    <div class="card-body">
                                        <h3>{{ $stats['active_rfqs'] }}</h3>
                                        <p>Active RFQs</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card text-center">
                                    <div class="card-body">
                                        <h3>{{ $stats['submitted_quotations'] }}</h3>
                                        <p>Submitted Quotations</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card text-center">
                                    <div class="card-body">
                                        <h3>{{ $stats['awarded_tenders'] }}</h3>
                                        <p>Awarded Tenders</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Recent RFQs Section -->
                        @if($recentRfqs->count() > 0)
                        <div class="row mt-4">
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-header bg-info text-white">
                                        <h5 class="mb-0"><i class="bx bx-list-ul me-2"></i>Recent RFQs</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="table-responsive">
                                            <table class="table table-hover">
                                                <thead>
                                                    <tr>
                                                        <th>RFQ Number</th>
                                                        <th>Title</th>
                                                        <th>Status</th>
                                                        <th>Deadline</th>
                                                        <th>Actions</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach($recentRfqs as $rfq)
                                                    <tr>
                                                        <td>
                                                            <strong>{{ $rfq->rfq_number }}</strong>
                                                        </td>
                                                        <td>{{ $rfq->title }}</td>
                                                        <td>
                                                            <span class="badge bg-{{ $rfq->status === 'sent' ? 'info' : ($rfq->status === 'responded' ? 'warning' : 'secondary') }}">
                                                                {{ ucfirst($rfq->status) }}
                                                            </span>
                                                        </td>
                                                        <td>{{ $rfq->submission_deadline->format('M d, Y') }}</td>
                                                        <td>
                                                            <a href="{{ route('supplier.rfq.show', ['rfq' => $rfq->id, 'token' => $supplier->access_token]) }}" 
                                                               class="btn btn-sm btn-primary">
                                                                <i class="bx bx-show me-1"></i>View
                                                            </a>
                                                            @if($rfq->status === 'sent')
                                                            <button type="button" class="btn btn-sm btn-success" 
                                                                    onclick="confirmQuotationSubmission({{ $rfq->id }}, '{{ $rfq->rfq_number }}', '{{ $rfq->title }}')">
                                                                <i class="bx bx-plus me-1"></i>Submit Quote
                                                            </button>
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
                        
                        <!-- Document Status -->
                        <div class="row mt-4">
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-header bg-warning text-dark">
                                        <h5 class="mb-0"><i class="bx bx-file me-2"></i>Document Status</h5>
                                    </div>
                                    <div class="card-body">
                                        @php
                                            $documents = $supplier->documents()->get();
                                            $requiredDocs = ['Business License', 'BRELA Certificate', 'TIN Certificate', 'VAT Certificate'];
                                            $uploadedDocs = $documents->pluck('document_type')->toArray();
                                        @endphp
                                        
                                        <div class="row">
                                            @foreach($requiredDocs as $docType)
                                                @php
                                                    $isUploaded = in_array($docType, $uploadedDocs);
                                                    $document = $documents->where('document_type', $docType)->first();
                                                    $status = $document ? $document->status : 'not_uploaded';
                                                @endphp
                                                <div class="col-md-3 mb-3">
                                                    <div class="card border-{{ $isUploaded ? 'success' : 'warning' }}">
                                                        <div class="card-body text-center">
                                                            <i class="bx bx-file bx-lg text-{{ $isUploaded ? 'success' : 'warning' }} mb-2"></i>
                                                            <h6 class="card-title">{{ $docType }}</h6>
                                                            <span class="badge bg-{{ $status === 'verified' ? 'success' : ($status === 'pending_verification' ? 'warning' : 'secondary') }}">
                                                                {{ ucfirst(str_replace('_', ' ', $status)) }}
                                                            </span>
                                                            @if(!$isUploaded)
                                                                <p class="text-muted small mt-2">Required for participation</p>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                        
                                        @if($documents->count() < 4)
                                            <div class="text-center mt-3">
                                                <p class="text-warning mb-2">
                                                    <i class="bx bx-info-circle me-1"></i>
                                                    Complete your profile by uploading all required documents
                                                </p>
                                                <a href="{{ route('supplier.profile.edit', ['token' => $supplier->access_token]) }}" 
                                                   class="btn btn-warning">
                                                    <i class="bx bx-upload me-1"></i>Upload Documents
                                                </a>
                                            </div>
                                                                @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Document Submission Guide -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0"><i class="bx bx-info-circle me-2"></i>Document Submission Guide</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h6 class="text-primary">📋 When to Submit Documents:</h6>
                                <ul class="list-unstyled">
                                    <li class="mb-2">
                                        <i class="bx bx-check-circle text-success me-2"></i>
                                        <strong>Initial Registration:</strong> Upload all documents when first registering
                                    </li>
                                    <li class="mb-2">
                                        <i class="bx bx-check-circle text-success me-2"></i>
                                        <strong>Before RFQ Participation:</strong> Complete profile before responding to RFQs
                                    </li>
                                    <li class="mb-2">
                                        <i class="bx bx-check-circle text-success me-2"></i>
                                        <strong>Document Renewal:</strong> Update expired certificates and licenses
                                    </li>
                                    <li class="mb-2">
                                        <i class="bx bx-check-circle text-success me-2"></i>
                                        <strong>Profile Updates:</strong> Keep information current for better opportunities
                                    </li>
                                </ul>
                            </div>
                            <div class="col-md-6">
                                <h6 class="text-primary">📄 Required Documents:</h6>
                                <ul class="list-unstyled">
                                    <li class="mb-2">
                                        <i class="bx bx-file text-info me-2"></i>
                                        <strong>Business License:</strong> Valid business registration certificate
                                    </li>
                                    <li class="mb-2">
                                        <i class="bx bx-file text-info me-2"></i>
                                        <strong>BRELA Certificate:</strong> Business Registration and Licensing Agency certificate
                                    </li>
                                    <li class="mb-2">
                                        <i class="bx bx-file text-info me-2"></i>
                                        <strong>TIN Certificate:</strong> Tax Identification Number certificate
                                    </li>
                                    <li class="mb-2">
                                        <i class="bx bx-file text-info me-2"></i>
                                        <strong>VAT Certificate:</strong> Value Added Tax registration certificate
                                    </li>
                                </ul>
                            </div>
                        </div>
                        <div class="alert alert-warning mt-3">
                            <i class="bx bx-exclamation-triangle me-2"></i>
                            <strong>Important:</strong> All documents must be in PDF, DOC, or DOCX format and not exceed 2MB each. 
                            Documents will be verified by our team within 3-5 business days.
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
                        <div class="row mt-4">
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-header bg-success text-white">
                                        <h5 class="mb-0"><i class="bx bx-bolt me-2"></i>Quick Actions</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col-md-3">
                                                <a href="{{ route('supplier.tenders.notices', ['token' => $supplier->access_token]) }}" 
                                                   class="btn btn-outline-primary w-100 mb-3">
                                                    <i class="bx bx-list-ul me-2"></i>View All RFQs
                                                </a>
                                            </div>
                                            <div class="col-md-3">
                                                <a href="{{ route('supplier.profile.show', ['token' => $supplier->access_token]) }}" 
                                                   class="btn btn-outline-info w-100 mb-3">
                                                    <i class="bx bx-user me-2"></i>My Profile
                                                </a>
                                            </div>
                                            <div class="col-md-3">
                                                <a href="#" class="btn btn-outline-warning w-100 mb-3">
                                                    <i class="bx bx-file me-2"></i>My Quotations
                                                </a>
                                            </div>
                                            <div class="col-md-3">
                                                <a href="{{ route('supplier.auth.logout', ['token' => $supplier->access_token]) }}" 
                                                   class="btn btn-outline-danger w-100 mb-3">
                                                    <i class="bx bx-log-out me-2"></i>Logout
                                                </a>
                                            </div>
                                        </div>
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