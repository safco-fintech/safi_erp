<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RFQ Details - {{ $tender->rfq_number }}</title>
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
                            <i class="bx bx-file me-2"></i>RFQ Details: {{ $tender->rfq_number }}
                        </h4>
                        <div>
                            <a href="{{ route('supplier.tenders.notices', ['token' => $supplier->access_token]) }}" 
                               class="btn btn-outline-light btn-sm me-2">
                                <i class="bx bx-list-ul me-1"></i>All RFQs
                            </a>
                            <a href="{{ route('supplier.dashboard', ['token' => $supplier->access_token]) }}" 
                               class="btn btn-outline-light btn-sm">
                                <i class="bx bx-home me-1"></i>Dashboard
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

                <!-- RFQ Information -->
                <div class="row mt-4">
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header bg-info text-white">
                                <h5 class="mb-0"><i class="bx bx-info-circle me-2"></i>RFQ Information</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <table class="table table-borderless">
                                            <tr>
                                                <td><strong>RFQ Number:</strong></td>
                                                <td>{{ $tender->rfq_number }}</td>
                                            </tr>
                                            <tr>
                                                <td><strong>Title:</strong></td>
                                                <td>{{ $tender->title }}</td>
                                            </tr>
                                            <tr>
                                                <td><strong>Status:</strong></td>
                                                <td>
                                                    <span class="badge bg-{{ $tender->status === 'sent' ? 'success' : ($tender->status === 'closed' ? 'secondary' : 'warning') }}">
                                                        {{ ucfirst($tender->status) }}
                                                    </span>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td><strong>Issue Date:</strong></td>
                                                <td>{{ $tender->created_at->format('M d, Y') }}</td>
                                            </tr>
                                        </table>
                                    </div>
                                    <div class="col-md-6">
                                        <table class="table table-borderless">
                                            <tr>
                                                <td><strong>Submission Deadline:</strong></td>
                                                <td>
                                                    <span class="text-{{ $tender->submission_deadline->diffInDays(now()) <= 3 ? 'danger' : 'dark' }}">
                                                        {{ $tender->submission_deadline->format('M d, Y H:i') }}
                                                    </span>
                                                    @if($tender->submission_deadline->diffInDays(now()) <= 3)
                                                        <span class="badge bg-danger ms-1">Urgent</span>
                                                    @endif
                                                </td>
                                            </tr>
                                            <tr>
                                                <td><strong>Valid Until:</strong></td>
                                                <td>{{ $tender->valid_until->format('M d, Y') }}</td>
                                            </tr>
                                            <tr>
                                                <td><strong>Estimated Value:</strong></td>
                                                <td>{{ number_format($tender->total_estimated_value, 2) }} {{ $tender->currency }}</td>
                                            </tr>
                                            <tr>
                                                <td><strong>Currency:</strong></td>
                                                <td>{{ $tender->currency }}</td>
                                            </tr>
                                        </table>
                                    </div>
                                </div>

                                @if($tender->description)
                                <div class="mt-3">
                                    <h6>Description:</h6>
                                    <p>{{ $tender->description }}</p>
                                </div>
                                @endif

                                @if($tender->special_instructions)
                                <div class="mt-3">
                                    <h6>Special Instructions:</h6>
                                    <p>{{ $tender->special_instructions }}</p>
                                </div>
                                @endif

                                @if($tender->terms_conditions)
                                <div class="mt-3">
                                    <h6>Terms & Conditions:</h6>
                                    <p>{{ $tender->terms_conditions }}</p>
                                </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <!-- Participation Status -->
                        <div class="card mb-4">
                            <div class="card-header bg-success text-white">
                                <h5 class="mb-0"><i class="bx bx-user-check me-2"></i>Participation Status</h5>
                            </div>
                            <div class="card-body text-center">
                                @if($participation)
                                    <i class="bx bx-check-circle bx-lg text-success mb-3"></i>
                                    <h6 class="text-success">Participation Declared</h6>
                                    <p class="text-muted small">Declared on {{ $participation->declared_at->format('M d, Y') }}</p>
                                    <span class="badge bg-success">{{ ucfirst($participation->status) }}</span>
                                @else
                                    <i class="bx bx-time bx-lg text-warning mb-3"></i>
                                    <h6 class="text-warning">Not Yet Participated</h6>
                                    <p class="text-muted small">Declare your intent to participate</p>
                                    <form action="{{ route('supplier.tenders.participate', ['token' => $supplier->access_token, 'tender' => $tender->id]) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="btn btn-warning btn-sm">
                                            <i class="bx bx-plus me-1"></i>Declare Participation
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>

                        <!-- Quick Actions -->
                        <div class="card">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0"><i class="bx bx-bolt me-2"></i>Quick Actions</h5>
                            </div>
                            <div class="card-body">
                                @if($tender->status === 'sent')
                                    <a href="{{ route('supplier.rfq.submit', ['rfq' => $tender->id, 'token' => $supplier->access_token]) }}" 
                                       class="btn btn-success w-100 mb-2">
                                        <i class="bx bx-plus me-1"></i>Submit Quotation
                                    </a>
                                @endif
                                
                                <button type="button" class="btn btn-info w-100 mb-2" data-bs-toggle="modal" data-bs-target="#clarificationModal">
                                    <i class="bx bx-question-mark me-1"></i>Request Clarification
                                </button>
                                
                                <a href="#" class="btn btn-secondary w-100">
                                    <i class="bx bx-download me-1"></i>Download Documents
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- RFQ Items -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header bg-warning text-dark">
                                <h5 class="mb-0"><i class="bx bx-list-ul me-2"></i>Requested Items</h5>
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
                                            @foreach($tender->items as $item)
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
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Clarifications -->
                @if($clarifications->count() > 0)
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header bg-secondary text-white">
                                <h5 class="mb-0"><i class="bx bx-message-square-dots me-2"></i>Clarification Requests</h5>
                            </div>
                            <div class="card-body">
                                @foreach($clarifications as $clarification)
                                <div class="border-bottom pb-3 mb-3">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <h6>Question:</h6>
                                            <p>{{ $clarification->question }}</p>
                                            <small class="text-muted">Submitted on {{ $clarification->created_at->format('M d, Y H:i') }}</small>
                                        </div>
                                        <span class="badge bg-{{ $clarification->status === 'answered' ? 'success' : 'warning' }}">
                                            {{ ucfirst($clarification->status) }}
                                        </span>
                                    </div>
                                    @if($clarification->answer)
                                    <div class="mt-2">
                                        <h6>Answer:</h6>
                                        <p>{{ $clarification->answer }}</p>
                                        <small class="text-muted">Answered on {{ $clarification->updated_at->format('M d, Y H:i') }}</small>
                                    </div>
                                    @endif
                                </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Clarification Modal -->
    <div class="modal fade" id="clarificationModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Request Clarification</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="{{ route('supplier.tenders.clarification', ['token' => $supplier->access_token, 'tender' => $tender->id]) }}" method="POST">
                    @csrf
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="question" class="form-label">Your Question *</label>
                            <textarea class="form-control" id="question" name="question" rows="4" required 
                                      placeholder="Please provide a clear and specific question about this RFQ..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Submit Question</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 