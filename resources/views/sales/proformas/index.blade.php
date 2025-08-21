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
    const table = $('#proformas-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: { url: '{{ route("sales.proformas.index") }}', type: 'GET' },
        columns: [
            { data: 'proforma_number', render: function(data, type, row){ return '<a href="' + '{{ route("sales.proformas.show", ":id") }}'.replace(':id', row.id) + '" class="text-primary fw-bold">' + data + '</a>'; } },
            { data: 'customer_name' },
            { data: 'formatted_date' },
            { data: 'formatted_valid_until' },
            { data: 'status_badge' },
            { data: 'formatted_total', className: 'text-end' },
            { data: 'actions', orderable: false, searchable: false },
        ],
        order: [[2, 'desc']],
        pageLength: 10,
        responsive: true,
    });

    $('#search-input').on('keyup', function(){ table.search(this.value).draw(); });

    const destroyUrlTmpl = '{{ route('sales.proformas.destroy', ':id') }}';
    const statusUrlTmpl = '{{ route('sales.proformas.update-status', ':id') }}';

    window.convertProforma = function(encodedId, proformaNumber){
        Swal.fire({
            title: 'Convert Proforma',
            text: `Choose what to convert ${proformaNumber} to:`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Convert',
            showDenyButton: true,
            denyButtonText: 'Cancel',
            html: `
                <div class="text-start">
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="radio" name="document_type" id="order" value="order" checked>
                        <label class="form-check-label" for="order">
                            <i class="bx bx-list-ul text-primary"></i> Sales Order
                        </label>
                    </div>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="radio" name="document_type" id="invoice" value="invoice" disabled>
                        <label class="form-check-label text-muted" for="invoice">
                            <i class="bx bx-receipt text-muted"></i> Sales Invoice <small>(Coming Soon)</small>
                        </label>
                    </div>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="radio" name="document_type" id="cash_sale" value="cash_sale" disabled>
                        <label class="form-check-label text-muted" for="cash_sale">
                            <i class="bx bx-money text-muted"></i> Cash Sale <small>(Coming Soon)</small>
                        </label>
                    </div>
                </div>
            `,
            preConfirm: () => {
                const selectedType = document.querySelector('input[name="document_type"]:checked').value;
                return selectedType;
            }
        }).then((result)=>{
            if(!result.isConfirmed) return;
            
            const documentType = result.value;
            $.ajax({
                url: '{{ route("sales.proformas.convert", ":id") }}'.replace(':id', encodedId),
                type: 'POST',
                data: { 
                    _token: '{{ csrf_token() }}', 
                    document_type: documentType 
                },
                success: function(resp){
                    if(resp.success){
                        Swal.fire({
                            title: 'Converted Successfully!',
                            text: resp.message,
                            icon: 'success',
                            showCancelButton: true,
                            confirmButtonText: 'View Document',
                            cancelButtonText: 'Stay Here'
                        }).then((result) => {
                            if(result.isConfirmed && resp.redirect_url){
                                window.location.href = resp.redirect_url;
                            } else {
                                table.ajax.reload(null, false);
                            }
                        });
                    } else {
                        Swal.fire('Error', resp.message || 'Failed to convert proforma', 'error');
                    }
                },
                error: function(xhr){
                    Swal.fire('Error', xhr.responseJSON?.message || 'Failed to convert proforma', 'error');
                }
            });
        });
    }

    window.deleteProforma = function(encodedId, proformaNumber){
        Swal.fire({
            title: 'Delete Proforma?',
            text: `This will soft-delete ${proformaNumber}. You can restore later if needed.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, delete',
        }).then((result)=>{
            if(!result.isConfirmed) return;
            $.ajax({
                url: destroyUrlTmpl.replace(':id', encodedId),
                type: 'DELETE',
                data: { _token: '{{ csrf_token() }}' },
                success: function(resp){
                    if(resp.success){
                        Swal.fire('Deleted', 'Proforma deleted successfully.', 'success');
                        table.ajax.reload(null, false);
                    } else {
                        Swal.fire('Error', resp.message || 'Failed to delete', 'error');
                    }
                },
                error: function(xhr){
                    if(xhr.status === 422){
                        Swal.fire('Not Allowed', 'Only draft proformas can be deleted.', 'info');
                    } else {
                        Swal.fire('Error', 'Failed to delete proforma', 'error');
                    }
                }
            });
        });
    }
});
</script>
@endpush
