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
        


        <!-- Dashboard Stats -->
        <div class="row row-cols-1 row-cols-lg-4">
            <div class="col mb-4">
                <div class="card radius-10">
                    <div class="card-body d-flex align-items-center">
                        <div class="flex-grow-1">
                            <p class="text-muted mb-1">Total Proformas</p>
                            <h4 class="mb-0" id="total-proformas">{{ $stats['total'] }}</h4>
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
                            <h4 class="mb-0" id="draft-count">{{ $stats['draft'] }}</h4>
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
                            <h4 class="mb-0" id="sent-count">{{ $stats['sent'] }}</h4>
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
                            <h4 class="mb-0" id="accepted-count">{{ $stats['accepted'] }}</h4>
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
    const table = $('#proformas-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: '{{ route("sales.proformas.index") }}',
            type: 'GET'
        },
        columns: [
            { 
                data: 'proforma_number',
                render: function(data, type, row) {
                    return '<a href="' + '{{ route("sales.proformas.show", ":id") }}'.replace(':id', row.id) + '" class="text-primary fw-bold">' + data + '</a>';
            }
        },
            { data: 'customer_name' },
            { data: 'formatted_date' },
            { data: 'formatted_valid_until' },
            { data: 'status_badge' },
            { 
                data: 'formatted_total',
                className: 'text-end'
            },
            { 
                data: 'actions',
                orderable: false,
                searchable: false
            }
        ],
        order: [[2, 'desc']], // Sort by date descending
        pageLength: 10,
        responsive: true,
        language: {
            processing: '<div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div>',
            search: "Search Proformas:",
            lengthMenu: "Show _MENU_ proformas per page",
            info: "Showing _START_ to _END_ of _TOTAL_ proformas",
            infoEmpty: "Showing 0 to 0 of 0 proformas",
            infoFiltered: "(filtered from _MAX_ total proformas)",
            emptyTable: `
                <div class="text-center text-muted py-4">
                    <i class="bx bx-file-blank fs-1 d-block mb-2"></i>
                    <h6>No Proformas Found</h6>
                    <p class="mb-0">Get started by creating your first proforma</p>
                    <a href="{{ route('sales.proformas.create') }}" class="btn btn-primary btn-sm mt-2">
                        <i class="bx bx-plus me-1"></i> Create Proforma
                    </a>
                </div>
            `
        }
    });

    // Search functionality
    $('#search-input').on('keyup', function() {
        table.search(this.value).draw();
    });

    // Refresh table when needed
    function refreshTable() {
        table.ajax.reload(null, false);
    }

    // Global function to be called from other scripts
    window.refreshProformasTable = refreshTable;

    // Delete Proforma function (called from action buttons)
    window.deleteProforma = function(id, name) {
        if (!confirm(`Are you sure you want to delete proforma "${name}"? This action cannot be undone.`)) {
            return;
        }
        
        $.ajax({
            url: `/proformas/${id}`,
                    type: 'DELETE',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        if (response.success) {
                            table.ajax.reload();
                    alert('Proforma deleted successfully');
                        } else {
                    alert('Error: ' + response.message);
                        }
                    },
            error: function(xhr) {
                alert('Error deleting proforma. Please try again.');
    }
        });
    };




});
</script>
@endpush
