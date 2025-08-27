@extends('layouts.main')

@section('title', 'Sales Orders')

@section('content')
<div class="page-wrapper">
    <div class="page-content">
        <x-breadcrumbs-with-icons :links="[
            ['label' => 'Dashboard', 'url' => route('dashboard'), 'icon' => 'bx bx-home'],
            ['label' => 'Sales', 'url' => route('sales.index'), 'icon' => 'bx bx-shopping-bag'],
            ['label' => 'Sales Orders', 'url' => '#', 'icon' => 'bx bx-cart']
        ]" />
        
        <h6 class="mb-0 text-uppercase">SALES ORDERS</h6>
        <hr />
        
        <!-- Dashboard Stats -->
        <div class="row row-cols-1 row-cols-lg-4">
            <div class="col mb-4">
                <div class="card radius-10">
                    <div class="card-body d-flex align-items-center">
                        <div class="flex-grow-1">
                            <p class="text-muted mb-1">Total Orders</p>
                            <h4 class="mb-0" id="total-orders">{{ $stats['total'] }}</h4>
                        </div>
                        <div class="widgets-icons bg-gradient-cosmic text-white"><i class='bx bx-cart'></i></div>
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
                            <p class="text-muted mb-1">Pending Approval</p>
                            <h4 class="mb-0" id="pending-approval-count">{{ $stats['pending_approval'] }}</h4>
                        </div>
                        <div class="widgets-icons bg-gradient-orange text-white"><i class='bx bx-time'></i></div>
                    </div>
                </div>
            </div>
            <div class="col mb-4">
                <div class="card radius-10">
                    <div class="card-body d-flex align-items-center">
                        <div class="flex-grow-1">
                            <p class="text-muted mb-1">Approved</p>
                            <h4 class="mb-0" id="approved-count">{{ $stats['approved'] }}</h4>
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
                        <input type="text" class="form-control ps-5 radius-30" placeholder="Search Orders..." id="search-input">
                        <span class="position-absolute top-50 product-show translate-middle-y"><i class="bx bx-search"></i></span>
                    </div>
                    <div class="ms-auto">
                        <a href="{{ route('sales.orders.create') }}" class="btn btn-primary radius-30 mt-2 mt-lg-0">
                            <i class="bx bxs-plus-square"></i>Create Order
                        </a>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table mb-0" id="orders-table">
                        <thead class="table-light">
                            <tr>
                                <th>Order #</th>
                                <th>Customer</th>
                                <th>Order Date</th>
                                <th>Expected Delivery</th>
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

<!-- View Order Modal -->
<div class="modal fade" id="viewOrderModal" tabindex="-1" aria-labelledby="viewOrderModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="viewOrderModalLabel">View Order</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="order-details">
                <!-- Order details will be loaded here -->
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
    const table = $('#orders-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: '{{ route("sales.orders.index") }}',
            type: 'GET'
        },
        columns: [
            { 
                data: 'order_number',
                render: function(data, type, row) {
                    return '<a href="' + '{{ route("sales.orders.show", ":id") }}'.replace(':id', row.id) + '" class="text-primary fw-bold">' + data + '</a>';
                }
            },
            { data: 'customer_name' },
            { data: 'formatted_date' },
            { data: 'formatted_delivery_date' },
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
            search: "Search Orders:",
            lengthMenu: "Show _MENU_ orders per page",
            info: "Showing _START_ to _END_ of _TOTAL_ orders",
            infoEmpty: "Showing 0 to 0 of 0 orders",
            infoFiltered: "(filtered from _MAX_ total orders)",
            emptyTable: `
                <div class="text-center text-muted py-4">
                    <i class="bx bx-cart fs-1 d-block mb-2"></i>
                    <h6>No Sales Orders Found</h6>
                    <p class="mb-0">Get started by creating your first sales order</p>
                    <a href="{{ route('sales.orders.create') }}" class="btn btn-primary btn-sm mt-2">
                        <i class="bx bx-plus me-1"></i> Create Order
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
    window.refreshOrdersTable = refreshTable;
    
    function deleteOrder(id, name) {
        Swal.fire({
            title: 'Move to Trash?',
            text: `Are you sure you want to move order "${name}" to trash? You can restore it later.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, move to trash!',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (!result.isConfirmed) return;
            
            $.ajax({
                url: '{{ route("sales.orders.destroy", ":id") }}'.replace(':id', id),
                type: 'DELETE',
                data: {
                    _token: '{{ csrf_token() }}'
                },
                success: function(response) {
                    if (response.success) {
                        Swal.fire({
                            title: 'Moved to Trash!',
                            text: 'Order has been moved to trash successfully.',
                            icon: 'success',
                            timer: 2000,
                            showConfirmButton: false
                        }).then(() => {
                            table.ajax.reload(); // Reload DataTable
                        });
                    } else {
                        Swal.fire('Error', response.message || 'Failed to move order to trash', 'error');
                    }
                },
                error: function(xhr) {
                    console.error('AJAX Error:', xhr);
                    Swal.fire('Error', 'Error moving order to trash. Please try again.', 'error');
                }
            });
        });
    }

    function approveOrder(id) {
        Swal.fire({
            title: 'Are you sure?',
            text: 'Are you sure you want to approve this order?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Yes, approve it!',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (!result.isConfirmed) return;
            
            $.ajax({
                url: '{{ route("sales.orders.update-status", ":id") }}'.replace(':id', id),
                type: 'PATCH',
                data: {
                    _token: '{{ csrf_token() }}',
                    status: 'approved'
                },
                success: function(response) {
                    if (response.success) {
                        Swal.fire({
                            title: 'Approved!',
                            text: 'Order has been approved successfully.',
                            icon: 'success',
                            timer: 2000,
                            showConfirmButton: false
                        }).then(() => {
                            table.ajax.reload();
                        });
                    } else {
                        Swal.fire('Error', response.message || 'Failed to approve order', 'error');
                    }
                },
                error: function(xhr) {
                    console.error('AJAX Error:', xhr);
                    Swal.fire('Error', 'Error approving order. Please try again.', 'error');
                }
            });
        });
    }

    function convertToInvoice(id) {
        Swal.fire({
            title: 'Convert to Invoice',
            text: 'Are you sure you want to convert this order to an invoice?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Yes, convert it!',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (!result.isConfirmed) return;
            
            $.ajax({
                url: '{{ route("sales.orders.convert-to-invoice", ":id") }}'.replace(':id', id),
                type: 'POST',
                data: {
                    _token: '{{ csrf_token() }}'
                },
                success: function(response) {
                    if (response.success) {
                        Swal.fire({
                            title: 'Converted Successfully!',
                            text: 'Order has been converted to invoice successfully.',
                            icon: 'success',
                            showCancelButton: true,
                            confirmButtonText: 'View Invoice',
                            cancelButtonText: 'Stay Here'
                        }).then((result) => {
                            if (result.isConfirmed && response.invoice_url) {
                                window.open(response.invoice_url, '_blank');
                            }
                        });
                    } else {
                        Swal.fire('Error', response.message || 'Failed to convert order to invoice', 'error');
                    }
                },
                error: function(xhr) {
                    console.error('AJAX Error:', xhr);
                    Swal.fire('Error', 'Error converting order to invoice. Please try again.', 'error');
                }
            });
        });
    }

    function convertToDelivery(id) {
        Swal.fire({
            title: 'Convert to Delivery',
            text: 'Are you sure you want to convert this order to a delivery note?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Yes, convert it!',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (!result.isConfirmed) return;
            
            $.ajax({
                url: '{{ route("sales.orders.convert-to-delivery", ":id") }}'.replace(':id', id),
                type: 'POST',
                data: {
                    _token: '{{ csrf_token() }}'
                },
                success: function(response) {
                    if (response.success) {
                        Swal.fire({
                            title: 'Converted Successfully!',
                            text: 'Order has been converted to delivery successfully.',
                            icon: 'success',
                            showCancelButton: true,
                            confirmButtonText: 'View Delivery',
                            cancelButtonText: 'Stay Here'
                        }).then((result) => {
                            if (result.isConfirmed && response.delivery_url) {
                                window.open(response.delivery_url, '_blank');
                            }
                        });
                    } else {
                        Swal.fire('Error', response.message || 'Failed to convert order to delivery', 'error');
                    }
                },
                error: function(xhr) {
                    console.error('AJAX Error:', xhr);
                    Swal.fire('Error', 'Error converting order to delivery. Please try again.', 'error');
                }
            });
        });
    }

    // Make functions globally available
    window.deleteOrder = deleteOrder;
    window.approveOrder = approveOrder;
    window.convertToInvoice = convertToInvoice;
    window.convertToDelivery = convertToDelivery;
});
</script>
@endpush 