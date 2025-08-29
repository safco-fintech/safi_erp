@extends('layouts.main')

@section('title', 'Purchases Management')

@section('content')
<div class="page-wrapper">
    <div class="page-content">
                        <x-breadcrumbs-with-icons :links="[
                            ['label' => 'Dashboard', 'url' => route('dashboard'), 'icon' => 'bx bx-home'],
            ['label' => 'Purchases Management', 'url' => '#', 'icon' => 'bx bx-purchase-tag']
                        ]" />
        <h6 class="mb-0 text-uppercase">PURCHASES MANAGEMENT</h6>
        <hr />

        <!-- Purchases Statistics -->
        <div class="row">
            <div class="col-12 col-lg-8">
                <div class="card border-top border-0 border-4 border-primary">
                    <div class="card-body p-5">
                        <div class="card-title d-flex align-items-center">
                            <div><i class="bx bx-purchase-tag me-1 font-22 text-primary"></i></div>
                            <h5 class="mb-0 text-primary">Purchases Statistics</h5>
                        </div>
                        <hr>
                        <div class="row">
                            <div class="col-md-3">
                                <div class="card radius-10 bg-primary">
                                    <div class="card-body">
                                        <div class="d-flex align-items-center">
                                            <div class="">
                                                <p class="mb-1 text-white">Requisitions</p>
                                                <h4 class="text-white">{{ $stats['total_requisitions'] ?? 0 }}</h4>
                                            </div>
                                            <div class="ms-auto fs-1 text-white"><i class="bx bx-file"></i></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card radius-10 bg-warning">
                                    <div class="card-body">
                                        <div class="d-flex align-items-center">
                                            <div class="">
                                                <p class="mb-1 text-white">Pending Approval</p>
                                                <h4 class="text-white">{{ $stats['pending_approvals'] ?? 0 }}</h4>
                                            </div>
                                            <div class="ms-auto fs-1 text-white"><i class="bx bx-time"></i></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card radius-10 bg-success">
                                    <div class="card-body">
                                        <div class="d-flex align-items-center">
                                            <div class="">
                                                <p class="mb-1 text-white">Approved</p>
                                                <h4 class="text-white">{{ $stats['approved_requisitions'] ?? 0 }}</h4>
                                            </div>
                                            <div class="ms-auto fs-1 text-white"><i class="bx bx-check-circle"></i></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card radius-10 bg-info">
                                    <div class="card-body">
                                        <div class="d-flex align-items-center">
                                            <div class="">
                                                <p class="mb-1 text-white">Active RFQs</p>
                                                <h4 class="text-white">{{ $stats['active_rfqs'] ?? 0 }}</h4>
                                            </div>
                                            <div class="ms-auto fs-1 text-white"><i class="bx bx-envelope"></i></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-lg-4">
                <div class="card border-top border-0 border-4 border-success">
                    <div class="card-body p-5">
                        <div class="card-title d-flex align-items-center">
                            <div><i class="bx bx-cog me-1 font-22 text-success"></i></div>
                            <h5 class="mb-0 text-success">Quick Actions</h5>
                        </div>
                        <hr>
                        <div class="d-grid gap-2">
                            <a href="{{ route('purchases.requisitions.create') }}" class="btn btn-primary">
                                <i class="bx bx-plus me-1"></i> New Purchase Requisition
                            </a>
                            <a href="{{ route('purchases.requisitions.index') }}" class="btn btn-outline-primary">
                                <i class="bx bx-list-ul me-1"></i> View All Requisitions
                            </a>
                            <a href="{{ route('purchases.requisitions.pending-approvals') }}" class="btn btn-outline-warning">
                                <i class="bx bx-time me-1"></i> Pending Approvals
                            </a>
                            <a href="{{ route('settings.purchases') }}" class="btn btn-outline-secondary">
                                <i class="bx bx-cog me-1"></i> Purchase Settings
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Purchases Flow Modules -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <div class="card-title d-flex align-items-center">
                            <div><i class="bx bx-grid me-1 font-22 text-primary"></i></div>
                            <h5 class="mb-0 text-primary">Purchases Flow Management</h5>
                        </div>
                        <hr>
                        <div class="row">
                            <!-- 1. Purchase Requisitions -->
                            <div class="col-md-6 col-lg-4 mb-4">
                                <div class="card border-primary position-relative">
                                    <div class="card-body text-center">
                                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-primary">
                                            {{ $stats['total_requisitions'] ?? 0 }}
                                            <span class="visually-hidden">requisitions count</span>
                                        </span>
                                        <div class="mb-3">
                                            <i class="bx bx-file fs-1 text-primary"></i>
                                        </div>
                                        <h5 class="card-title">Purchase Requisitions</h5>
                                        <p class="card-text">Create and manage PRs with multi-level approvals.</p>
                                        <a href="{{ route('purchases.requisitions.index') }}" class="btn btn-primary">
                                            <i class="bx bx-list-ul me-1"></i> Manage Requisitions
                                        </a>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 2. Request for Quotation (RFQ) -->
                            <div class="col-md-6 col-lg-4 mb-4">
                                <div class="card border-success position-relative">
                                    <div class="card-body text-center">
                                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-success">
                                            {{ $stats['active_rfqs'] ?? 0 }}
                                            <span class="visually-hidden">rfqs count</span>
                                        </span>
                                        <div class="mb-3">
                                            <i class="bx bx-envelope fs-1 text-success"></i>
                                        </div>
                                        <h5 class="card-title">Request for Quotation (RFQ)</h5>
                                        <p class="card-text">Generate and send RFQs to selected suppliers from approved PRs.</p>
                                        <a href="{{ route('purchases.requisitions.index') }}?status=fully_approved" class="btn btn-success">
                                            <i class="bx bx-envelope me-1"></i> Generate RFQs
                                        </a>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- 3. Tender Management -->
                            <div class="col-md-6 col-lg-4 mb-4">
                                <div class="card border-info position-relative">
                                    <div class="card-body text-center">
                                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-info">
                                            {{ $stats['active_tenders'] ?? 0 }}
                                            <span class="visually-hidden">tenders count</span>
                                        </span>
                                        <div class="mb-3">
                                            <i class="bx bx-gavel fs-1 text-info"></i>
                                        </div>
                                        <h5 class="card-title">Tender Management</h5>
                                        <p class="card-text">Manage competitive tendering for high-value purchases.</p>
                                        <a href="#" class="btn btn-info">
                                            <i class="bx bx-gavel me-1"></i> Manage Tenders
                                        </a>
                                    </div>
                                </div>
                            </div>

                            <!-- 4. Purchase Orders -->
                            <div class="col-md-6 col-lg-4 mb-4">
                                <div class="card border-warning position-relative">
                                    <div class="card-body text-center">
                                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-warning">
                                            {{ $stats['active_pos'] ?? 0 }}
                                            <span class="visually-hidden">purchase orders count</span>
                                        </span>
                                        <div class="mb-3">
                                            <i class="bx bx-shopping-bag fs-1 text-warning"></i>
                                        </div>
                                        <h5 class="card-title">Purchase Orders</h5>
                                        <p class="card-text">Create and manage purchase orders from approved RFQs.</p>
                                        <a href="#" class="btn btn-warning">
                                            <i class="bx bx-shopping-bag me-1"></i> Manage POs
                                        </a>
                                    </div>
                                </div>
                            </div>

                            <!-- 5. Purchase Invoice -->
                            <div class="col-md-6 col-lg-4 mb-4">
                                <div class="card border-purple position-relative">
                                    <div class="card-body text-center">
                                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-purple">
                                            {{ $stats['pending_invoices'] ?? 0 }}
                                            <span class="visually-hidden">purchase invoices count</span>
                                        </span>
                                        <div class="mb-3">
                                            <i class="bx bx-receipt fs-1 text-purple"></i>
                                        </div>
                                        <h5 class="card-title">Purchase Invoice</h5>
                                        <p class="card-text">Create and manage purchase invoices from suppliers.</p>
                                        <a href="#" class="btn btn-purple">
                                            <i class="bx bx-receipt me-1"></i> Manage Invoices
                                        </a>
                                    </div>
                                </div>
                            </div>

                            <!-- 6. Cash Purchase -->
                            <div class="col-md-6 col-lg-4 mb-4">
                                <div class="card border-teal position-relative">
                                    <div class="card-body text-center">
                                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-teal">
                                            {{ $stats['cash_purchases'] ?? 0 }}
                                            <span class="visually-hidden">cash purchases count</span>
                                        </span>
                                        <div class="mb-3">
                                            <i class="bx bx-money fs-1 text-teal"></i>
                                        </div>
                                        <h5 class="card-title">Cash Purchase</h5>
                                        <p class="card-text">Record immediate cash purchases without credit terms.</p>
                                        <a href="#" class="btn btn-teal">
                                            <i class="bx bx-money me-1"></i> Manage Cash Purchases
                                        </a>
                                    </div>
                                </div>
                            </div>

                            <!-- 7. Goods Receipt -->
                            <div class="col-md-6 col-lg-4 mb-4">
                                <div class="card border-secondary position-relative">
                                    <div class="card-body text-center">
                                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-secondary">
                                            {{ $stats['pending_receipts'] ?? 0 }}
                                            <span class="visually-hidden">goods receipts count</span>
                                        </span>
                                        <div class="mb-3">
                                            <i class="bx bx-package fs-1 text-secondary"></i>
                                        </div>
                                        <h5 class="card-title">Goods Receipt</h5>
                                        <p class="card-text">Record and manage goods received from suppliers.</p>
                                        <a href="#" class="btn btn-secondary">
                                            <i class="bx bx-package me-1"></i> Manage Receipts
                                        </a>
                                    </div>
                                </div>
                            </div>

                            <!-- 8. Supplier Bills (AP) -->
                            <div class="col-md-6 col-lg-4 mb-4">
                                <div class="card border-danger position-relative">
                                    <div class="card-body text-center">
                                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                            {{ $stats['pending_bills'] ?? 0 }}
                                            <span class="visually-hidden">bills count</span>
                                        </span>
                                        <div class="mb-3">
                                            <i class="bx bx-receipt fs-1 text-danger"></i>
                                        </div>
                                        <h5 class="card-title">Supplier Bills (AP)</h5>
                                        <p class="card-text">Record supplier invoices and manage payments in AP.</p>
                                        <a href="{{ route('accounting.bill-purchases') }}" class="btn btn-danger">
                                            <i class="bx bx-receipt me-1"></i> Manage Bills
                                        </a>
                                    </div>
                                </div>
                            </div>

                            <!-- 9. Supplier Management -->
                            <div class="col-md-6 col-lg-4 mb-4">
                                <div class="card border-dark position-relative">
                                    <div class="card-body text-center">
                                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-dark">
                                            {{ $stats['total_suppliers'] ?? 0 }}
                                            <span class="visually-hidden">suppliers count</span>
                                        </span>
                                        <div class="mb-3">
                                            <i class="bx bx-building fs-1 text-dark"></i>
                                        </div>
                                        <h5 class="card-title">Supplier Management</h5>
                                        <p class="card-text">Manage supplier information and performance.</p>
                                        <a href="{{ route('accounting.suppliers.index') }}" class="btn btn-dark">
                                            <i class="bx bx-building me-1"></i> Manage Suppliers
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pending Approvals -->
        <div class="row">
            <div class="col-12">
        <div class="card">
            <div class="card-body">
                <div class="card-title d-flex align-items-center justify-content-between">
                    <div>
                        <i class="bx bx-time-five me-1 font-22 text-primary"></i>
                                <h5 class="mb-0 text-primary">Pending Requisition Approvals</h5>
                    </div>
                            <a href="{{ route('purchases.requisitions.pending-approvals') }}" class="btn btn-primary btn-sm">
                                <i class="bx bx-list-ul me-1"></i> View All Pending
                    </a>
                </div>
                <hr>
                        @if(isset($pendingApprovals) && $pendingApprovals->count() > 0)
                <div class="table-responsive">
                                <table class="table table-striped table-bordered" style="width:100%">
                        <thead>
                            <tr>
                                <th>#</th>
                                            <th>PR #</th>
                                            <th>Title</th>
                                            <th>Requester</th>
                                            <th>Amount</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                                        @foreach($pendingApprovals as $index => $pr)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                                <td><span class="fw-bold">{{ $pr->pr_number ?? ('PR-' . $pr->id) }}</span></td>
                                                <td>{{ Str::limit($pr->title, 40) }}</td>
                                                <td>{{ $pr->requester->name ?? 'N/A' }}</td>
                                                <td class="text-end">{{ $pr->currency }} {{ number_format($pr->total_amount, 2) }}</td>
                                                <td>{{ optional($pr->created_at)->format('M d, Y') }}</td>
                                    <td>
                                        <div class="d-flex gap-2">
                                                        <a href="{{ route('purchases.requisitions.show', $pr) }}" class="btn btn-sm btn-outline-primary" title="View">
                                                <i class="bx bx-show"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                        @else
                            <div class="text-center py-4">
                                <i class="bx bx-check-circle fs-1 text-success mb-3"></i>
                                <p class="text-muted">No pending approvals!</p>
            </div>
                        @endif
        </div>
                </div>
            </div>
        </div>

    </div>
</div>
@endsection

@push('styles')
<style>
    .card { transition: transform 0.2s ease-in-out, box-shadow 0.2s ease-in-out; }
    .card:hover { transform: translateY(-2px); box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
    .badge { font-size: 0.75rem; padding: 0.5em 0.75em; }
    .fs-1 { font-size: 3rem !important; }
.border-purple {
    border-color: #6f42c1 !important;
}

.border-teal {
    border-color: #20c997 !important;
}

.text-purple {
    color: #6f42c1 !important;
}

.text-teal {
    color: #20c997 !important;
}

.btn-purple {
    background-color: #6f42c1;
    border-color: #6f42c1;
    color: white;
}

.btn-purple:hover {
    background-color: #5a32a3;
    border-color: #5a32a3;
    color: white;
}

.btn-teal {
    background-color: #20c997;
    border-color: #20c997;
    color: white;
}

.btn-teal:hover {
    background-color: #1ba37e;
    border-color: #1ba37e;
    color: white;
}
</style>
@endpush
