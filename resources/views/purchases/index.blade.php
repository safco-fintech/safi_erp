@extends('layouts.main')

@section('title', 'Purchases Management')

@section('content')
<div class="page-wrapper">
    <div class="page-content">
        <!-- Breadcrumb -->
        <div class="row">
            <div class="col-12">
                <div class="page-breadcrumb d-flex align-items-center">
                    <div class="me-auto">
                        <x-breadcrumbs-with-icons :links="[
                            ['label' => 'Dashboard', 'url' => route('dashboard'), 'icon' => 'bx bx-home'],
                            ['label' => 'Purchases Management', 'url' => '#', 'icon' => 'bx bx-shopping-bag']
                        ]" />
                    </div>
                    <div class="ms-auto">
                        <a href="{{ route('accounting.bill-purchases.create') }}" class="btn btn-primary">
                            <i class="bx bx-plus"></i> New Bill Purchase
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <h6 class="mb-0 text-uppercase">PURCHASES MANAGEMENT</h6>
        <hr />

        <!-- Page Header -->
        <div class="row">
            <div class="col-12 col-lg-8">
                <div class="card border-top border-0 border-4 border-primary">
                    <div class="card-body p-5">
                        <div class="card-title d-flex align-items-center">
                            <div><i class="bx bx-shopping-bag me-1 font-22 text-primary"></i></div>
                            <h5 class="mb-0 text-primary">Purchase Statistics</h5>
                        </div>
                        <hr>
                        <div class="row">
                            <div class="col-md-3">
                                <div class="card radius-10 bg-primary">
                                    <div class="card-body">
                                        <div class="d-flex align-items-center">
                                            <div class="">
                                                <p class="mb-1 text-white">Total Bills</p>
                                                <h4 class="text-white">{{ $stats['total_bills'] }}</h4>
                                            </div>
                                            <div class="ms-auto fs-1 text-white"><i class="bx bx-receipt"></i></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card radius-10 bg-success">
                                    <div class="card-body">
                                        <div class="d-flex align-items-center">
                                            <div class="">
                                                <p class="mb-1 text-white">Paid</p>
                                                <h4 class="text-white">{{ $stats['paid_bills'] }}</h4>
                                            </div>
                                            <div class="ms-auto fs-1 text-white"><i class="bx bx-check-circle"></i></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card radius-10 bg-warning">
                                    <div class="card-body">
                                        <div class="d-flex align-items-center">
                                            <div class="">
                                                <p class="mb-1 text-white">Pending</p>
                                                <h4 class="text-white">{{ $stats['pending_bills'] }}</h4>
                                            </div>
                                            <div class="ms-auto fs-1 text-white"><i class="bx bx-time"></i></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card radius-10 bg-danger">
                                    <div class="card-body">
                                        <div class="d-flex align-items-center">
                                            <div class="">
                                                <p class="mb-1 text-white">Overdue</p>
                                                <h4 class="text-white">{{ $stats['overdue_bills'] }}</h4>
                                            </div>
                                            <div class="ms-auto fs-1 text-white"><i class="bx bx-error-circle"></i></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-lg-4">
                <div class="card border-top border-0 border-4 border-primary">
                    <div class="card-body p-5">
                        <div class="card-title d-flex align-items-center">
                            <div><i class="bx bx-plus me-1 font-22 text-primary"></i></div>
                            <h5 class="mb-0 text-primary">Quick Actions</h5>
                        </div>
                        <hr>
                        <div class="d-grid gap-2">
                            <a href="{{ route('accounting.bill-purchases.create') }}" class="btn btn-primary">
                                <i class="bx bx-plus me-1"></i> Create New Bill
                            </a>
                            <a href="{{ route('accounting.bill-purchases') }}" class="btn btn-outline-primary">
                                <i class="bx bx-list-ul me-1"></i> View All Bills
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Purchase Modules -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <div class="card-title d-flex align-items-center">
                            <div><i class="bx bx-grid me-1 font-22 text-primary"></i></div>
                            <h5 class="mb-0 text-primary">Purchase Modules</h5>
                        </div>
                        <hr>
                        <div class="row">
                            <!-- Bill Purchases -->
                            <div class="col-md-6 col-lg-4 mb-4">
                                <div class="card border-primary position-relative">
                                    <div class="card-body text-center">
                                        <!-- Count Badge -->
                                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-primary">
                                            {{ $stats['total_bills'] }}
                                            <span class="visually-hidden">bills count</span>
                                        </span>
                                        <div class="mb-3">
                                            <i class="bx bx-receipt fs-1 text-primary"></i>
                                        </div>
                                        <h5 class="card-title">Bill Purchases</h5>
                                        <p class="card-text">Manage supplier bills and payments</p>
                                        <a href="{{ route('accounting.bill-purchases') }}" class="btn btn-primary">
                                            <i class="bx bx-list-ul me-1"></i> Manage Bills
                                        </a>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Purchase Quotations -->
                            <div class="col-md-6 col-lg-4 mb-4">
                                <div class="card border-success position-relative">
                                    <div class="card-body text-center">
                                        <!-- Count Badge -->
                                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-success">
                                            {{ $stats['total_quotations'] }}
                                            <span class="visually-hidden">quotations count</span>
                                        </span>
                                        <div class="mb-3">
                                            <i class="bx bx-file fs-1 text-success"></i>
                                        </div>
                                        <h5 class="card-title">Purchase Quotations</h5>
                                        <p class="card-text">Request and manage supplier quotations</p>
                                        <a href="#" class="btn btn-success disabled">
                                            <i class="bx bx-time me-1"></i> Coming Soon
                                        </a>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Purchase Orders -->
                            <div class="col-md-6 col-lg-4 mb-4">
                                <div class="card border-info position-relative">
                                    <div class="card-body text-center">
                                        <!-- Count Badge -->
                                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-info">
                                            <i class="bx bx-time"></i>
                                            <span class="visually-hidden">coming soon</span>
                                        </span>
                                        <div class="mb-3">
                                            <i class="bx bx-shopping-bag fs-1 text-info"></i>
                                        </div>
                                        <h5 class="card-title">Purchase Orders</h5>
                                        <p class="card-text">Create and track purchase orders</p>
                                        <a href="#" class="btn btn-info disabled">
                                            <i class="bx bx-time me-1"></i> Coming Soon
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Bills -->
        @if($bills->count() > 0)
        <div class="card">
            <div class="card-body">
                <div class="card-title d-flex align-items-center justify-content-between">
                    <div>
                        <i class="bx bx-time-five me-1 font-22 text-primary"></i>
                        <h5 class="mb-0 text-primary">Recent Bills</h5>
                    </div>
                    <a href="{{ route('accounting.bill-purchases') }}" class="btn btn-primary btn-sm">
                        <i class="bx bx-list-ul me-1"></i> View All Bills
                    </a>
                </div>
                <hr>
                <div class="table-responsive">
                    <table id="recent-bills-table" class="table table-striped table-bordered" style="width:100%">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Reference</th>
                                <th>Supplier</th>
                                <th>Date</th>
                                <th>Total Amount</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($bills->take(10) as $index => $bill)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td>
                                        <a href="{{ route('accounting.bill-purchases.show', $bill) }}" class="text-primary fw-bold">
                                            {{ $bill->reference }}
                                        </a>
                                    </td>
                                    <td>{{ $bill->supplier->name ?? 'N/A' }}</td>
                                    <td>{{ $bill->date->format('M d, Y') }}</td>
                                    <td class="text-end">TZS {{ number_format($bill->total_amount, 2) }}</td>
                                    <td>
                                        @if($bill->status == 'paid')
                                            <span class="badge bg-success">Paid</span>
                                        @elseif($bill->status == 'pending')
                                            <span class="badge bg-warning">Pending</span>
                                        @elseif($bill->status == 'overdue')
                                            <span class="badge bg-danger">Overdue</span>
                                        @else
                                            <span class="badge bg-secondary">{{ ucfirst($bill->status) }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="d-flex gap-2">
                                            <a href="{{ route('accounting.bill-purchases.show', $bill) }}" 
                                               class="btn btn-sm btn-outline-primary" 
                                               title="View">
                                                <i class="bx bx-show"></i>
                                            </a>
                                            @if($bill->status != 'paid')
                                                <a href="{{ route('accounting.bill-purchases.payment', $bill) }}" 
                                                   class="btn btn-sm btn-outline-success" 
                                                   title="Make Payment">
                                                    <i class="bx bx-money"></i>
                                                </a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        @else
        <div class="card">
            <div class="card-body text-center py-5">
                <div class="text-muted">
                    <i class="bx bx-receipt fs-1"></i>
                    <h5 class="mt-3">No Bills Found</h5>
                    <p class="mb-4">Get started by creating your first bill purchase</p>
                    <a href="{{ route('accounting.bill-purchases.create') }}" class="btn btn-primary">
                        <i class="bx bx-plus me-1"></i> Create Your First Bill
                    </a>
                </div>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection

@push('styles')
<style>
    .card {
        transition: transform 0.2s ease-in-out, box-shadow 0.2s ease-in-out;
    }

    .card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
    }

    .badge {
        font-size: 0.75rem;
        padding: 0.5em 0.75em;
    }

    .fs-1 {
        font-size: 3rem !important;
    }

    /* Notification badge positioning */
    .position-relative .badge {
        z-index: 10;
        font-size: 0.7rem;
        min-width: 1.5rem;
        height: 1.5rem;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 2px solid white;
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
    }

    .border-primary { border-color: #0d6efd !important; }
    .border-success { border-color: #198754 !important; }
    .border-info { border-color: #0dcaf0 !important; }
</style>
@endpush

@push('scripts')
<script>
    $(document).ready(function() {
        // Initialize DataTable for recent bills
        if ($('#recent-bills-table').length) {
            $('#recent-bills-table').DataTable({
                responsive: true,
                order: [[3, 'desc']], // Sort by date descending
                pageLength: 5,
                searching: false,
                lengthChange: false,
                info: false,
                language: {
                    paginate: {
                        first: "First",
                        last: "Last",
                        next: "Next",
                        previous: "Previous"
                    }
                }
            });
        }
    });
</script>
@endpush
