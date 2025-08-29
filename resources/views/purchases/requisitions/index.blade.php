@extends('layouts.main')

@section('title', 'Purchase Requisitions')

@section('content')
<div class="page-wrapper">
    <div class="page-content">
        <x-breadcrumbs-with-icons :links="[
            ['label' => 'Dashboard', 'url' => route('dashboard'), 'icon' => 'bx bx-home'],
            ['label' => 'Purchases', 'url' => route('purchases.index'), 'icon' => 'bx bx-shopping-bag'],
            ['label' => 'Purchase Requisitions', 'url' => '#', 'icon' => 'bx bx-list-ul']
        ]" />
        
        <!-- Page Header -->
        <div class="row">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <div class="row align-items-center">
                            <div class="col-md-6">
                                <h4 class="mb-1 fw-bold text-dark">
                                    <i class="bx bx-file-doc text-primary me-2"></i>Purchase Requisitions
                                </h4>
                                <p class="text-muted mb-0">Manage purchase requisitions and approvals</p>
                            </div>
                            <div class="col-md-6 text-md-end">
                                <a href="{{ route('purchases.requisitions.create') }}" class="btn btn-primary">
                                    <i class="bx bx-plus me-2"></i>New Requisition
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <div class="row">
                            <div class="col-md-4">
                                <label for="status_filter" class="form-label">Filter by Status</label>
                                <select class="form-select" id="status_filter">
                                    <option value="">All Statuses</option>
                                    <option value="draft" {{ $statusFilter === 'draft' ? 'selected' : '' }}>Draft</option>
                                    <option value="pending_approval" {{ $statusFilter === 'pending_approval' ? 'selected' : '' }}>Pending Approval</option>
                                    <option value="fully_approved" {{ $statusFilter === 'fully_approved' ? 'selected' : '' }}>Fully Approved</option>
                                    <option value="rejected" {{ $statusFilter === 'rejected' ? 'selected' : '' }}>Rejected</option>
                                </select>
                            </div>
                            <div class="col-md-4 d-flex align-items-end">
                                <button type="button" class="btn btn-outline-secondary" id="clear_filters">
                                    <i class="bx bx-refresh me-2"></i>Clear Filters
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Purchase Requisitions Table -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bx bx-list-ul me-2"></i>Purchase Requisitions</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table id="purchase-requisitions-table" class="table table-striped table-bordered dt-responsive nowrap" style="border-collapse: collapse; border-spacing: 0; width: 100%;">
                        <thead>
                            <tr>
                                <th>PR Number</th>
                                <th>Title</th>
                                <th>Department</th>
                                <th>Requester</th>
                                <th>Purchase Type</th>
                                <th>Total Amount</th>
                                <th>Priority</th>
                                <th>Status</th>
                                <th>Created Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Data will be loaded via AJAX -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // Initialize DataTable
    var table = $('#purchase-requisitions-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: '{{ route("purchases.requisitions.index") }}',
            data: function(d) {
                d.status = $('#status_filter').val();
            }
        },
        columns: [
            {data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false},
            {data: 'pr_number_formatted', name: 'pr_number'},
            {data: 'title', name: 'title'},
            {data: 'requester_name', name: 'requester.name'},
            {data: 'status_badge', name: 'status'},
            {data: 'priority_badge', name: 'priority'},
            {data: 'purchase_type_badge', name: 'purchase_type'},
            {data: 'formatted_total', name: 'total_amount'},
            {data: 'formatted_date', name: 'created_at'},
            {data: 'actions', name: 'actions', orderable: false, searchable: false}
        ],
        order: [[8, 'desc']], // Sort by date descending
        pageLength: 25,
        responsive: true
    });

    // Handle status filter change
    $('#status_filter').on('change', function() {
        table.ajax.reload();
    });

    // Handle clear filters
    $('#clear_filters').on('click', function() {
        $('#status_filter').val('');
        table.ajax.reload();
    });

    // Auto-filter if status is provided in URL
    @if($statusFilter)
        $('#status_filter').val('{{ $statusFilter }}');
        table.ajax.reload();
    @endif
});
</script>
@endpush