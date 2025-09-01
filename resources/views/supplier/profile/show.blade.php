<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Supplier Profile - {{ $supplier->name }}</title>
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
                            <i class="bx bx-user me-2"></i>Supplier Profile
                        </h4>
                        <div>
                            <a href="{{ route('supplier.dashboard', ['token' => $supplier->access_token]) }}" 
                               class="btn btn-outline-light btn-sm me-2">
                                <i class="bx bx-home me-1"></i>Dashboard
                            </a>
                            <a href="{{ route('supplier.profile.edit', ['token' => $supplier->access_token]) }}" 
                               class="btn btn-outline-light btn-sm">
                                <i class="bx bx-edit me-1"></i>Edit Profile
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Company Information -->
                <div class="row mt-4">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header bg-info text-white">
                                <h5 class="mb-0"><i class="bx bx-building me-2"></i>Company Information</h5>
                            </div>
                            <div class="card-body">
                                <table class="table table-borderless">
                                    <tr>
                                        <td><strong>Company Name:</strong></td>
                                        <td>{{ $supplier->name }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Email:</strong></td>
                                        <td>{{ $supplier->email }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Phone:</strong></td>
                                        <td>{{ $supplier->phone }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Address:</strong></td>
                                        <td>{{ $supplier->address }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Region:</strong></td>
                                        <td>{{ $supplier->region }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Registration Name:</strong></td>
                                        <td>{{ $supplier->company_registration_name ?: 'Not provided' }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>TIN Number:</strong></td>
                                        <td>{{ $supplier->tin_number ?: 'Not provided' }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>VAT Number:</strong></td>
                                        <td>{{ $supplier->vat_number ?: 'Not provided' }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Products/Services:</strong></td>
                                        <td>{{ $supplier->products_or_services ?: 'Not specified' }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Status:</strong></td>
                                        <td>
                                            <span class="badge bg-{{ $supplier->status === 'active' ? 'success' : 'secondary' }}">
                                                {{ ucfirst($supplier->status) }}
                                            </span>
                                        </td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header bg-success text-white">
                                <h5 class="mb-0"><i class="bx bx-bank me-2"></i>Bank Information</h5>
                            </div>
                            <div class="card-body">
                                @if($bankAccounts->count() > 0)
                                    @foreach($bankAccounts as $bankAccount)
                                    <div class="border-bottom pb-3 mb-3">
                                        <h6>{{ $bankAccount->bank_name }}</h6>
                                        <p class="mb-1"><strong>Account Name:</strong> {{ $bankAccount->account_name }}</p>
                                        <p class="mb-1"><strong>Account Number:</strong> {{ $bankAccount->account_number }}</p>
                                        <p class="mb-1"><strong>Branch:</strong> {{ $bankAccount->branch_name ?: 'Not specified' }}</p>
                                        <p class="mb-0"><strong>Swift Code:</strong> {{ $bankAccount->swift_code ?: 'Not specified' }}</p>
                                    </div>
                                    @endforeach
                                @else
                                    <p class="text-muted">No bank accounts registered yet.</p>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Documents Section -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header bg-warning text-dark">
                                <h5 class="mb-0"><i class="bx bx-file me-2"></i>Company Documents</h5>
                            </div>
                            <div class="card-body">
                                @if($documents->count() > 0)
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Document Type</th>
                                                    <th>File Name</th>
                                                    <th>Status</th>
                                                    <th>Upload Date</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($documents as $document)
                                                <tr>
                                                    <td>{{ $document->document_type }}</td>
                                                    <td>{{ $document->file_name }}</td>
                                                    <td>
                                                        <span class="badge bg-{{ $document->status === 'verified' ? 'success' : ($document->status === 'pending_verification' ? 'warning' : 'danger') }}">
                                                            {{ ucfirst(str_replace('_', ' ', $document->status)) }}
                                                        </span>
                                                    </td>
                                                    <td>{{ $document->created_at->format('M d, Y') }}</td>
                                                    <td>
                                                        <a href="#" class="btn btn-sm btn-primary">
                                                            <i class="bx bx-download me-1"></i>Download
                                                        </a>
                                                    </td>
                                                </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @else
                                    <div class="text-center py-4">
                                        <i class="bx bx-file bx-lg text-muted mb-3"></i>
                                        <h6 class="text-muted">No documents uploaded yet</h6>
                                        <p class="text-muted">Upload your company documents to complete your profile</p>
                                        <a href="{{ route('supplier.profile.edit', ['token' => $supplier->access_token]) }}" 
                                           class="btn btn-primary">
                                            <i class="bx bx-upload me-1"></i>Upload Documents
                                        </a>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Contact Persons -->
                @if($contacts->count() > 0)
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header bg-secondary text-white">
                                <h5 class="mb-0"><i class="bx bx-group me-2"></i>Contact Persons</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    @foreach($contacts as $contact)
                                    <div class="col-md-4 mb-3">
                                        <div class="card border">
                                            <div class="card-body">
                                                <h6 class="card-title">{{ $contact->name }}</h6>
                                                <p class="card-text mb-1"><strong>Position:</strong> {{ $contact->position }}</p>
                                                <p class="card-text mb-1"><strong>Email:</strong> {{ $contact->email }}</p>
                                                <p class="card-text mb-1"><strong>Phone:</strong> {{ $contact->phone }}</p>
                                                <p class="card-text mb-0"><strong>Type:</strong> {{ ucfirst($contact->contact_type) }}</p>
                                            </div>
                                        </div>
                                    </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 