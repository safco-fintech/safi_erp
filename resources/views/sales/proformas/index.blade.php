@extends('layouts.main')

@section('title', 'Sales Proformas')

@section('content')
<div class="page-wrapper">
    <div class="page-content">
        <x-breadcrumbs-with-icons :links="[
            ['label' => 'Dashboard', 'url' => route('dashboard'), 'icon' => 'bx bx-home'],
            ['label' => 'Sales', 'url' => route('sales.index'), 'icon' => 'bx bx-shopping-bag'],
            ['label' => 'Proformas', 'url' => '#', 'icon' => 'bx bx-file-blank']
        ]" />
        <h6 class="mb-0 text-uppercase">SALES PROFORMAS</h6>
        <hr />
        
        <!-- Debug Authentication -->
        <div class="alert alert-info">
            <strong>Debug Info:</strong> 
            User: {{ auth()->check() ? auth()->user()->name : 'Not authenticated' }} | 
            Branch: {{ auth()->check() ? auth()->user()->branch_id : 'N/A' }} |
            Proformas Count: {{ auth()->check() ? \App\Models\Sales\SalesProforma::forBranch(auth()->user()->branch_id)->count() : 'N/A' }}
        </div>

        <!-- Dashboard Stats -->
        <div class="row row-cols-1 row-cols-lg-4">
            <div class="col mb-4">
                <div class="card radius-10">
                    <div class="card-body d-flex align-items-center">
                        <div class="flex-grow-1">
                            <p class="text-muted mb-1">Total Proformas</p>
                            <h4 class="mb-0" id="total-proformas">0</h4>
                        </div>
                        <div class="widgets-icons bg-gradient-cosmic text-white"><i class='bx bx-file-blank'></i></div>
                    </div>
                </div>
            </div>
            <div class="col mb-4">
                <div class="card radius-10">
                    <div class="card-body d-flex align-items-center">
                        <div class="flex-grow-1">
                            <p class="text-muted mb-1">Draft</p>
                            <h4 class="mb-0" id="draft-count">0</h4>
                        </div>
                        <div class="widgets-icons bg-gradient-burning text-white"><i class='bx bx-edit'></i></div>
                    </div>
                </div>
            </div>
            <div class="col mb-4">
                <div class="card radius-10">
                    <div class="card-body d-flex align-items-center">
                        <div class="flex-grow-1">
                            <p class="text-muted mb-1">Sent</p>
                            <h4 class="mb-0" id="sent-count">0</h4>
                        </div>
                        <div class="widgets-icons bg-gradient-orange text-white"><i class='bx bx-send'></i></div>
                    </div>
                </div>
            </div>
            <div class="col mb-4">
                <div class="card radius-10">
                    <div class="card-body d-flex align-items-center">
                        <div class="flex-grow-1">
                            <p class="text-muted mb-1">Accepted</p>
                            <h4 class="mb-0" id="accepted-count">0</h4>
                        </div>
                        <div class="widgets-icons bg-gradient-blooker text-white"><i class='bx bx-check-circle'></i></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <div class="d-lg-flex align-items-center mb-4 gap-3">
                    <div class="position-relative">
                        <input type="text" class="form-control ps-5 radius-30" placeholder="Search Proformas..." id="search-input">
                        <span class="position-absolute top-50 product-show translate-middle-y"><i class="bx bx-search"></i></span>
                    </div>
                    <div class="ms-auto">
                        <a href="{{ route('sales.proformas.create') }}" class="btn btn-primary radius-30 mt-2 mt-lg-0">
                            <i class="bx bxs-plus-square"></i>Create Proforma
                        </a>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table mb-0" id="proformas-table">
                        <thead class="table-light">
                            <tr>
                                <th>Proforma #</th>
                                <th>Customer</th>
                                <th>Date</th>
                                <th>Valid Until</th>
                                <th>Status</th>
                                <th>Total Amount</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- View Proforma Modal -->
<div class="modal fade" id="viewProformaModal" tabindex="-1" aria-labelledby="viewProformaModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="viewProformaModalLabel">View Proforma</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="proforma-details">
                <!-- Proforma details will be loaded here -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // Initialize DataTable
    console.log('Initializing DataTable...');
    
    // First test if we can reach the server
    $.ajax({
        url: "{{ route('sales.test-auth') }}",
        type: "GET",
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
            'X-Requested-With': 'XMLHttpRequest'
        },
        success: function(data) {
            console.log('Auth test success:', data);
        },
        error: function(xhr, error, code) {
            console.log('Auth test failed:', xhr.status, xhr.responseText);
        }
    });
    
    let table = $('#proformas-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('sales.proformas.index') }}",
            type: "GET",
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                'X-Requested-With': 'XMLHttpRequest'
            },
            data: function(d) {
                console.log('DataTables request data:', d);
                return d;
            },
            error: function(xhr, error, code) {
                console.log('DataTables AJAX Error:', error);
                console.log('Status:', xhr.status);
                console.log('Response:', xhr.responseText);
                if (xhr.status === 401) {
                    Swal.fire('Authentication Error', 'Please login and try again.', 'error').then(() => {
                        window.location.reload();
                    });
                } else {
                    Swal.fire('Error', 'Failed to load data: ' + error + '. Check browser console for details.', 'error');
                }
            },
            success: function(data) {
                console.log('DataTables AJAX Success:', data);
            }
        },
        columns: [
            { data: 'proforma_number', name: 'proforma_number' },
            { data: 'customer_name', name: 'customer.name' },
            { data: 'formatted_date', name: 'proforma_date' },
            { data: 'formatted_valid_until', name: 'valid_until' },
            { data: 'status_badge', name: 'status', orderable: false, searchable: false },
            { data: 'formatted_total', name: 'total_amount' },
            { data: 'actions', name: 'actions', orderable: false, searchable: false }
        ],
        order: [[2, 'desc']],
        pageLength: 25,
        responsive: true,
        drawCallback: function(settings) {
            console.log('DataTables draw callback:', settings);
            updateStats();
        }
    });

    // Custom search
    $('#search-input').on('keyup', function() {
        table.search(this.value).draw();
    });

    // Edit Proforma
    $(document).on('click', '.edit-proforma', function() {
        const id = $(this).data('id');
        window.location.href = `/sales/proformas/${id}/edit`;
    });

    // View Proforma
    $(document).on('click', '.view-proforma', function() {
        const id = $(this).data('id');
        
        $.ajax({
            url: `/sales/proformas/${id}`,
            type: 'GET',
            success: function(response) {
                if (response.success) {
                    displayProformaDetails(response.proforma);
                    $('#viewProformaModal').modal('show');
                } else {
                    Swal.fire('Error', response.message, 'error');
                }
            },
            error: function() {
                Swal.fire('Error', 'Failed to load proforma details', 'error');
            }
        });
    });

    // Delete Proforma
    $(document).on('click', '.delete-proforma', function() {
        const id = $(this).data('id');
        const name = $(this).data('name');
        
        Swal.fire({
            title: `Delete "${name}"?`,
            text: "This action cannot be undone!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: `/sales/proformas/${id}`,
                    type: 'DELETE',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        if (response.success) {
                            Swal.fire('Deleted!', response.message, 'success');
                            table.ajax.reload();
                        } else {
                            Swal.fire('Error', response.message, 'error');
                        }
                    },
                    error: function() {
                        Swal.fire('Error', 'Failed to delete proforma', 'error');
                    }
                });
            }
        });
    });

    function displayProformaDetails(proforma) {
        let html = `
            <div class="row">
                <div class="col-md-6">
                    <h6 class="mb-3">Proforma Information</h6>
                    <table class="table table-borderless">
                        <tr><td><strong>Proforma #:</strong></td><td>${proforma.proforma_number}</td></tr>
                        <tr><td><strong>Customer:</strong></td><td>${proforma.customer.name}</td></tr>
                        <tr><td><strong>Date:</strong></td><td>${new Date(proforma.proforma_date).toLocaleDateString()}</td></tr>
                        <tr><td><strong>Valid Until:</strong></td><td>${new Date(proforma.valid_until).toLocaleDateString()}</td></tr>
                        <tr><td><strong>Status:</strong></td><td><span class="badge bg-${getStatusColor(proforma.status)}">${proforma.status.toUpperCase()}</span></td></tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <h6 class="mb-3">Amounts</h6>
                    <table class="table table-borderless">
                        <tr><td><strong>Subtotal:</strong></td><td>${parseFloat(proforma.subtotal || 0).toFixed(2)}</td></tr>`;
                        
        if (proforma.vat_type && proforma.vat_type !== 'no_vat' && proforma.vat_amount > 0) {
            html += `<tr><td><strong>VAT (${parseFloat(proforma.vat_rate || 0).toFixed(0)}%):</strong></td><td>${parseFloat(proforma.vat_amount || 0).toFixed(2)}</td></tr>`;
        }
        
        html += `<tr><td><strong>Additional Tax:</strong></td><td>${parseFloat(proforma.tax_amount || 0).toFixed(2)}</td></tr>
                        <tr><td><strong>Discount:</strong></td><td>${parseFloat(proforma.discount_amount || 0).toFixed(2)}</td></tr>
                        <tr><td><strong>Total:</strong></td><td><strong>${parseFloat(proforma.total_amount || 0).toFixed(2)}</strong></td></tr>
                    </table>
                </div>
            </div>
            <hr>
            <h6 class="mb-3">Items</h6>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th>Quantity</th>
                            <th>Unit Price</th>
                            <th>Discount</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>`;
        
        proforma.items.forEach(item => {
            html += `
                <tr>
                    <td>
                        <strong>${item.item_name || 'N/A'}</strong><br>
                        <small class="text-muted">${item.item_code || 'N/A'}</small>
                    </td>
                    <td>${parseFloat(item.quantity || 0).toFixed(2)}</td>
                    <td>${parseFloat(item.unit_price || 0).toFixed(2)}</td>
                    <td>${parseFloat(item.discount_amount || 0).toFixed(2)}</td>
                    <td>${parseFloat(item.line_total || 0).toFixed(2)}</td>
                </tr>`;
        });
        
        html += `
                    </tbody>
                </table>
            </div>`;
            
        if (proforma.notes) {
            html += `<hr><h6>Notes</h6><p>${proforma.notes}</p>`;
        }
        
        if (proforma.terms_conditions) {
            html += `<hr><h6>Terms & Conditions</h6><p>${proforma.terms_conditions}</p>`;
        }
        
        $('#proforma-details').html(html);
    }

    function getStatusColor(status) {
        const colors = {
            'draft': 'secondary',
            'sent': 'info',
            'accepted': 'success',
            'rejected': 'danger',
            'expired': 'warning'
        };
        return colors[status] || 'secondary';
    }

    function updateStats() {
        // This would typically come from the server
        // For now, we'll count from the current table data
        const tableData = table.rows().data();
        let stats = { total: 0, draft: 0, sent: 0, accepted: 0 };
        
        for (let i = 0; i < tableData.length; i++) {
            stats.total++;
            const status = tableData[i].status;
            if (stats[status] !== undefined) {
                stats[status]++;
            }
        }
        
        $('#total-proformas').text(stats.total);
        $('#draft-count').text(stats.draft);
        $('#sent-count').text(stats.sent);
        $('#accepted-count').text(stats.accepted);
    }
});
</script>
@endpush
