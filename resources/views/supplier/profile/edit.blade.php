<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile - {{ $supplier->name }}</title>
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
                            <i class="bx bx-edit me-2"></i>Edit Profile
                        </h4>
                        <div>
                            <a href="{{ route('supplier.dashboard', ['token' => $supplier->access_token]) }}" 
                               class="btn btn-outline-light btn-sm me-2">
                                <i class="bx bx-home me-1"></i>Dashboard
                            </a>
                            <a href="{{ route('supplier.profile.show', ['token' => $supplier->access_token]) }}" 
                               class="btn btn-outline-light btn-sm">
                                <i class="bx bx-user me-1"></i>View Profile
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

                @if($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show mt-3" role="alert">
                        <i class="bx bx-error-circle me-2"></i>Please fix the following errors:
                        <ul class="mb-0 mt-2">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                <form action="{{ route('supplier.profile.update', ['token' => $supplier->access_token]) }}" 
                      method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    <!-- Company Information -->
                    <div class="row mt-4">
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header bg-info text-white">
                                    <h5 class="mb-0"><i class="bx bx-building me-2"></i>Company Information</h5>
                                </div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <label for="name" class="form-label">Company Name *</label>
                                        <input type="text" class="form-control" id="name" name="name" 
                                               value="{{ old('name', $supplier->name) }}" required>
                                    </div>

                                    <div class="mb-3">
                                        <label for="email" class="form-label">Email Address *</label>
                                        <input type="email" class="form-control" id="email" name="email" 
                                               value="{{ old('email', $supplier->email) }}" required>
                                    </div>

                                    <div class="mb-3">
                                        <label for="phone" class="form-label">Phone Number *</label>
                                        <input type="text" class="form-control" id="phone" name="phone" 
                                               value="{{ old('phone', $supplier->phone) }}" required>
                                    </div>

                                    <div class="mb-3">
                                        <label for="address" class="form-label">Address *</label>
                                        <textarea class="form-control" id="address" name="address" rows="3" required>{{ old('address', $supplier->address) }}</textarea>
                                    </div>

                                    <div class="mb-3">
                                        <label for="region" class="form-label">Region *</label>
                                        <select class="form-select" id="region" name="region" required>
                                            <option value="">Select Region</option>
                                            @foreach(\App\Models\Region::all() as $region)
                                                <option value="{{ $region->name }}" {{ old('region', $supplier->region) == $region->name ? 'selected' : '' }}>
                                                    {{ $region->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="mb-3">
                                        <label for="company_registration_name" class="form-label">Company Registration Name</label>
                                        <input type="text" class="form-control" id="company_registration_name" name="company_registration_name" 
                                               value="{{ old('company_registration_name', $supplier->company_registration_name) }}">
                                    </div>

                                    <div class="mb-3">
                                        <label for="tin_number" class="form-label">TIN Number</label>
                                        <input type="text" class="form-control" id="tin_number" name="tin_number" 
                                               value="{{ old('tin_number', $supplier->tin_number) }}">
                                    </div>

                                    <div class="mb-3">
                                        <label for="vat_number" class="form-label">VAT Number</label>
                                        <input type="text" class="form-control" id="vat_number" name="vat_number" 
                                               value="{{ old('vat_number', $supplier->vat_number) }}">
                                    </div>

                                    <div class="mb-3">
                                        <label for="products_or_services" class="form-label">Products/Services</label>
                                        <textarea class="form-control" id="products_or_services" name="products_or_services" rows="3">{{ old('products_or_services', $supplier->products_or_services) }}</textarea>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <!-- Document Upload -->
                            <div class="card mb-4">
                                <div class="card-header bg-warning text-dark">
                                    <h5 class="mb-0"><i class="bx bx-upload me-2"></i>Company Documents</h5>
                                </div>
                                <div class="card-body">
                                    <p class="text-muted mb-3">Upload your company documents for verification. All documents should be in PDF format.</p>
                                    
                                    <div class="mb-3">
                                        <label for="business_license" class="form-label">Business License</label>
                                        <input type="file" class="form-control" id="business_license" name="business_license" accept=".pdf,.doc,.docx">
                                        <div class="form-text">Upload your business license or registration certificate</div>
                                    </div>

                                    <div class="mb-3">
                                        <label for="brela_certificate" class="form-label">BRELA Certificate</label>
                                        <input type="file" class="form-control" id="brela_certificate" name="brela_certificate" accept=".pdf,.doc,.docx">
                                        <div class="form-text">Upload your BRELA (Business Registration and Licensing Agency) certificate</div>
                                    </div>

                                    <div class="mb-3">
                                        <label for="tin_certificate" class="form-label">TIN Certificate</label>
                                        <input type="file" class="form-control" id="tin_certificate" name="tin_certificate" accept=".pdf,.doc,.docx">
                                        <div class="form-text">Upload your Tax Identification Number certificate</div>
                                    </div>

                                    <div class="mb-3">
                                        <label for="vat_certificate" class="form-label">VAT Certificate</label>
                                        <input type="file" class="form-control" id="vat_certificate" name="vat_certificate" accept=".pdf,.doc,.docx">
                                        <div class="form-text">Upload your Value Added Tax registration certificate</div>
                                    </div>
                                </div>
                            </div>

                            <!-- Bank Information -->
                            <div class="card">
                                <div class="card-header bg-success text-white">
                                    <h5 class="mb-0"><i class="bx bx-bank me-2"></i>Bank Information</h5>
                                </div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <label for="bank_name" class="form-label">Bank Name</label>
                                        <input type="text" class="form-control" id="bank_name" name="bank_name" 
                                               value="{{ old('bank_name', $supplier->bank_name) }}">
                                    </div>

                                    <div class="mb-3">
                                        <label for="bank_account_number" class="form-label">Account Number</label>
                                        <input type="text" class="form-control" id="bank_account_number" name="bank_account_number" 
                                               value="{{ old('bank_account_number', $supplier->bank_account_number) }}">
                                    </div>

                                    <div class="mb-3">
                                        <label for="account_name" class="form-label">Account Name</label>
                                        <input type="text" class="form-control" id="account_name" name="account_name" 
                                               value="{{ old('account_name', $supplier->account_name) }}">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Submit Buttons -->
                    <div class="row mt-4">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-body text-center">
                                    <button type="submit" class="btn btn-primary btn-lg me-3">
                                        <i class="bx bx-save me-2"></i>Update Profile
                                    </button>
                                    <a href="{{ route('supplier.profile.show', ['token' => $supplier->access_token]) }}" 
                                       class="btn btn-secondary btn-lg">
                                        <i class="bx bx-x me-2"></i>Cancel
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 