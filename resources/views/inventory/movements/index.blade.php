@extends('layouts.main')

@section('title', 'Inventory Movements')

@section('content')
<div class="page-wrapper">
    <div class="page-content">
        <x-breadcrumbs-with-icons :links="[
            ['label' => 'Dashboard', 'url' => route('dashboard'), 'icon' => 'bx bx-home'],
            ['label' => 'Inventory', 'url' => '#', 'icon' => 'bx bx-package'],
            ['label' => 'Movements', 'url' => '#', 'icon' => 'bx bx-transfer']
        ]" />

        <div class="d-flex align-items-center justify-content-between mb-4">
            <div>
                <h6 class="mb-0 text-uppercase">Inventory Movements</h6>
                <p class="mb-0 text-muted">Track all stock movements and transactions</p>
            </div>
            @can('create movements')
            <a href="{{ route('inventory.movements.create') }}" class="btn btn-primary">
                <i class="bx bx-plus me-1"></i>Add Movement
            </a>
            @endcan
        </div>

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bx bx-check-circle me-2"></i>
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bx bx-error-circle me-2"></i>
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table id="movementsTable" class="table table-striped table-bordered" style="width:100%">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Reference</th>
                                <th>Item</th>
                                <th>Type</th>
                                <th>Quantity</th>
                                <th>Unit Cost</th>
                                <th>Total Value</th>
                                <th>Balance After</th>
                                <th>User</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
$(document).ready(function() {
    $('#movementsTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('inventory.movements.index') }}",
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            error: function(xhr, error, code) {
                console.log('DataTables Ajax Error:', error, code);
                console.log('Response:', xhr.responseText);
            }
        },
        columns: [
            { data: 'movement_date', name: 'movement_date' },
            { data: 'reference', name: 'reference' },
            { data: 'item_name', name: 'item.name' },
            { data: 'movement_type_badge', name: 'movement_type', orderable: false },
            { data: 'quantity_formatted', name: 'quantity' },
            { data: 'unit_cost_formatted', name: 'unit_cost' },
            { data: 'total_cost_formatted', name: 'total_cost' },
            { data: 'balance_after_formatted', name: 'balance_after' },
            { data: 'user_name', name: 'user.name' },
            { data: 'actions', name: 'actions', orderable: false, searchable: false }
        ],
        order: [[0, 'desc']],
        pageLength: 25,
        responsive: true,
        language: {
            processing: '<div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div>',
            emptyTable: '<div class="text-center p-4"><i class="bx bx-transfer font-24 text-muted"></i><p class="text-muted mt-2">No movements found.</p></div>'
        },
        columnDefs: [
            {
                targets: [3, 9], // movement_type_badge and actions columns
                className: 'text-center'
            },
            {
                targets: [4, 5, 6, 7], // quantity and cost columns
                className: 'text-end'
            }
        ]
    });

    // Handle delete with SweetAlert
    $(document).on('click', '.delete-movement', function(e) {
        e.preventDefault();
        const form = $(this).closest('form');
        const reference = $(this).data('reference');
        
        Swal.fire({
            title: 'Are you sure?',
            text: `You are about to delete the movement "${reference}". This action cannot be undone!`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                form.submit();
            }
        });
    });
});
</script>
@endpush
@endsection
