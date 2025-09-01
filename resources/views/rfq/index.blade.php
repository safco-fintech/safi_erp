@extends('layouts.main')

@section('title', 'Request for Quotations (RFQ)')

@push('styles')
<style>
    .badge {
        font-size: 0.75rem;
    }
    .table th {
        font-weight: 600;
        background-color: #f8f9fa;
    }
    .btn-group .btn {
        margin-right: 2px;
    }
    .btn-group .btn:last-child {
        margin-right: 0;
    }
</style>
@endpush

@section('content')
<div class="page-wrapper">
    <div class="page-content">
        <x-breadcrumbs-with-icons :links="[
            ['label' => 'Dashboard', 'url' => route('dashboard'), 'icon' => 'bx bx-home'],
            ['label' => 'Purchases', 'url' => route('purchases.index'), 'icon' => 'bx bx-shopping-bag'],
            ['label' => 'Request for Quotations', 'url' => '#', 'icon' => 'bx bx-envelope']
        ]" />
        
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <h5 class="mb-0"><i class="bx bx-envelope me-2"></i>Request for Quotations (RFQ)</h5>
                                <small class="text-muted">Manage RFQs sent to suppliers</small>
                            </div>
                            <div class="d-flex gap-2">
                                <a href="{{ route('purchases.requisitions.index') }}?status=fully_approved" class="btn btn-success">
                                    <i class="bx bx-plus me-1"></i> Generate New RFQ
                                </a>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <!-- Statistics Cards -->
                        <div class="row mb-4">
                            <div class="col-md-3">
                                <div class="card bg-primary text-white">
                                    <div class="card-body">
                                        <div class="d-flex align-items-center">
                                            <div class="flex-grow-1">
                                                <h4 class="mb-1">{{ $stats['total_sent'] }}</h4>
                                                <p class="mb-0">Total Sent RFQs</p>
                                            </div>
                                            <div class="flex-shrink-0">
                                                <i class="bx bx-envelope fs-1"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card bg-info text-white">
                                    <div class="card-body">
                                        <div class="d-flex align-items-center">
                                            <div class="flex-grow-1">
                                                <h4 class="mb-1">{{ $stats['sent_count'] }}</h4>
                                                <p class="mb-0">Sent</p>
                                            </div>
                                            <div class="flex-shrink-0">
                                                <i class="bx bx-send fs-1"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card bg-warning text-white">
                                    <div class="card-body">
                                        <div class="d-flex align-items-center">
                                            <div class="flex-grow-1">
                                                <h4 class="mb-1">{{ $stats['responded_count'] }}</h4>
                                                <p class="mb-0">Responded</p>
                                            </div>
                                            <div class="flex-shrink-0">
                                                <i class="bx bx-message-square-detail fs-1"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card bg-success text-white">
                                    <div class="card-body">
                                        <div class="d-flex align-items-center">
                                            <div class="flex-grow-1">
                                                <h4 class="mb-1">{{ $stats['awarded_count'] }}</h4>
                                                <p class="mb-0">Awarded</p>
                                            </div>
                                            <div class="flex-shrink-0">
                                                <i class="bx bx-check-circle fs-1"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Filters -->
                        <div class="row mb-3">
                            <div class="col-md-4">
                                <label for="status_filter" class="form-label">Status</label>
                                <select class="form-select" id="status_filter">
                                    <option value="">All Statuses</option>
                                    <option value="sent" {{ $statusFilter === 'sent' ? 'selected' : '' }}>Sent</option>
                                    <option value="responded" {{ $statusFilter === 'responded' ? 'selected' : '' }}>Responded</option>
                                    <option value="awarded" {{ $statusFilter === 'awarded' ? 'selected' : '' }}>Awarded</option>
                                    <option value="closed" {{ $statusFilter === 'closed' ? 'selected' : '' }}>Closed</option>
                                    <option value="cancelled" {{ $statusFilter === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="supplier_filter" class="form-label">Supplier</label>
                                <select class="form-select" id="supplier_filter">
                                    <option value="">All Suppliers</option>
                                    @foreach($suppliers as $supplier)
                                        <option value="{{ $supplier->id }}" {{ $supplierFilter == $supplier->id ? 'selected' : '' }}>
                                            {{ $supplier->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4 d-flex align-items-end">
                                <button type="button" class="btn btn-outline-secondary me-2" onclick="clearFilters()">
                                    <i class="bx bx-reset me-1"></i> Clear
                                </button>
                                <button type="button" class="btn btn-primary" onclick="applyFilters()">
                                    <i class="bx bx-filter me-1"></i> Apply
                                </button>
                            </div>
                        </div>

                        <!-- RFQ Table -->
                        <div class="table-responsive">
                            <table id="rfq-table" class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>RFQ Number</th>
                                        <th>Supplier</th>
                                        <th>PR Number</th>
                                        <th>Title</th>
                                        <th>Total Value</th>
                                        <th>Status</th>
                                        <th>Sent Date</th>
                                        <th>Deadline</th>
                                        <th>Responses</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Wait for jQuery and DataTables to be fully loaded
function initializeRFQDataTable() {
    // Check if jQuery is available
    if (typeof $ === 'undefined') {
        console.error('jQuery is not loaded');
        setTimeout(initializeRFQDataTable, 100);
        return;
    }
    
    // Check if DataTable is available
    if (typeof $.fn.DataTable === 'undefined') {
        console.error('DataTable plugin is not loaded');
        setTimeout(initializeRFQDataTable, 100);
        return;
    }
    
    // Fix Highcharts error #13 if it occurs
    if (typeof Highcharts !== 'undefined') {
        Highcharts.error = function(code, stop) {
            if (code === 13) {
                console.warn('Highcharts error #13: Container not found, skipping chart rendering');
                return;
            }
            console.error('Highcharts error #' + code);
        };
    }
    
    // Initialize DataTable
    try {
        console.log('Initializing RFQ DataTable...');
        const table = $('#rfq-table').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: '{{ route("purchases.rfq.index") }}',
                type: 'GET',
                data: function(d) {
                    d.status = $('#status_filter').val();
                    d.supplier_id = $('#supplier_filter').val();
                },
                error: function(xhr, error, thrown) {
                    console.error('AJAX Error:', error, thrown);
                    console.log('Response:', xhr.responseText);
                }
            },
            columns: [
                {data: 'rfq_number', name: 'rfq_number'},
                {data: 'supplier_name', name: 'supplier_name'},
                {data: 'pr_number', name: 'pr_number'},
                {data: 'title', name: 'title'},
                {data: 'total_value', name: 'total_estimated_value'},
                {data: 'status_badge', name: 'status'},
                {data: 'sent_date', name: 'sent_at'},
                {data: 'deadline', name: 'submission_deadline'},
                {data: 'responses_count', name: 'responses_count'},
                {data: 'actions', name: 'actions', orderable: false, searchable: false}
            ],
            order: [[6, 'desc']], // Sort by sent date descending
            pageLength: 25,
            responsive: true,
            language: {
                processing: '<div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div>',
                search: "Search RFQs:",
                lengthMenu: "Show _MENU_ RFQs per page",
                info: "Showing _START_ to _END_ of _TOTAL_ RFQs",
                infoEmpty: "Showing 0 to 0 of 0 RFQs",
                infoFiltered: "(filtered from _MAX_ total RFQs)",
                emptyTable: "No RFQs found",
                zeroRecords: "No matching RFQs found"
            }
        });
        console.log('RFQ DataTable initialized successfully');
    } catch (error) {
        console.error('Error initializing RFQ DataTable:', error);
        return;
    }

    // Apply filters function
    window.applyFilters = function() {
        table.ajax.reload();
    };

    // Clear filters function
    window.clearFilters = function() {
        $('#status_filter').val('');
        $('#supplier_filter').val('');
        table.ajax.reload();
    };

    // Auto-apply filters when changed
    $('#status_filter, #supplier_filter').change(function() {
        applyFilters();
    });

    // Refresh table function
    window.refreshRFQTable = function() {
        table.ajax.reload(null, false);
    };

    // Handle form submissions for RFQ actions (close, cancel, award)
    $(document).on('submit', '.rfq-action-form', function(e) {
        e.preventDefault();
        const form = $(this);
        const action = form.data('action');
        const rfqNumber = form.data('rfq-number');
        
        Swal.fire({
            title: 'Are you sure?',
            text: `Do you want to ${action} RFQ "${rfqNumber}"?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes, proceed!',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: form.attr('action'),
                    type: 'POST',
                    data: form.serialize(),
                    success: function(response) {
                        if (response.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Success!',
                                text: response.message,
                                timer: 2000,
                                showConfirmButton: false
                            });
                            table.ajax.reload();
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                text: response.message || 'An error occurred'
                            });
                        }
                    },
                    error: function(xhr) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error!',
                            text: 'An error occurred while processing your request'
                        });
                    }
                });
            }
        });
    });
}

// Start initialization when DOM is ready using vanilla JavaScript
document.addEventListener('DOMContentLoaded', function() {
    // Small delay to ensure all scripts are loaded
    setTimeout(initializeRFQDataTable, 50);
});
</script>


@endsection 