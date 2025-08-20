@extends('layouts.main')

@section('title', 'Sales Dashboard')

@section('content')
<div class="page-wrapper">
    <div class="page-content">
        <x-breadcrumbs-with-icons :links="[
            ['label' => 'Dashboard', 'url' => route('dashboard'), 'icon' => 'bx bx-home'],
            ['label' => 'Sales', 'url' => '#', 'icon' => 'bx bx-shopping-bag']
        ]" />
        <h6 class="mb-0 text-uppercase">SALES DASHBOARD</h6>
        <hr />

        <!-- Sales Overview Cards -->
        <div class="row row-cols-1 row-cols-lg-4">
            <div class="col mb-4">
                <div class="card radius-10">
                    <div class="card-body d-flex align-items-center">
                        <div class="flex-grow-1">
                            <p class="text-muted mb-1">Total Proformas</p>
                            <h4 class="mb-0">{{ \App\Models\Sales\SalesProforma::forBranch(auth()->user()->branch_id)->count() }}</h4>
                        </div>
                        <div class="widgets-icons bg-gradient-cosmic text-white"><i class='bx bx-file-blank'></i></div>
                    </div>
                </div>
            </div>
            <div class="col mb-4">
                <div class="card radius-10">
                    <div class="card-body d-flex align-items-center">
                        <div class="flex-grow-1">
                            <p class="text-muted mb-1">Draft Proformas</p>
                            <h4 class="mb-0">{{ \App\Models\Sales\SalesProforma::forBranch(auth()->user()->branch_id)->where('status', 'draft')->count() }}</h4>
                        </div>
                        <div class="widgets-icons bg-gradient-burning text-white"><i class='bx bx-edit'></i></div>
                    </div>
                </div>
            </div>
            <div class="col mb-4">
                <div class="card radius-10">
                    <div class="card-body d-flex align-items-center">
                        <div class="flex-grow-1">
                            <p class="text-muted mb-1">Total Sales Value</p>
                            <h4 class="mb-0">{{ number_format(\App\Models\Sales\SalesProforma::forBranch(auth()->user()->branch_id)->where('status', 'accepted')->sum('total_amount'), 2) }}</h4>
                        </div>
                        <div class="widgets-icons bg-gradient-blooker text-white"><i class='bx bx-money'></i></div>
                    </div>
                </div>
            </div>
            <div class="col mb-4">
                <div class="card radius-10">
                    <div class="card-body d-flex align-items-center">
                        <div class="flex-grow-1">
                            <p class="text-muted mb-1">This Month</p>
                            <h4 class="mb-0">{{ \App\Models\Sales\SalesProforma::forBranch(auth()->user()->branch_id)->whereMonth('proforma_date', now()->month)->count() }}</h4>
                        </div>
                        <div class="widgets-icons bg-gradient-orange text-white"><i class='bx bx-calendar'></i></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="row">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Recent Proformas</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Proforma #</th>
                                        <th>Customer</th>
                                        <th>Date</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @php
                                        $recentProformas = \App\Models\Sales\SalesProforma::with('customer')
                                            ->forBranch(auth()->user()->branch_id)
                                            ->orderBy('created_at', 'desc')
                                            ->limit(5)
                                            ->get();
                                    @endphp
                                    @forelse($recentProformas as $proforma)
                                        <tr>
                                            <td>{{ $proforma->proforma_number }}</td>
                                            <td>{{ $proforma->customer->name ?? 'N/A' }}</td>
                                            <td>{{ $proforma->proforma_date->format('M d, Y') }}</td>
                                            <td>{{ number_format($proforma->total_amount, 2) }}</td>
                                            <td>
                                                <span class="badge bg-{{ $proforma->status_badge_class }}">
                                                    {{ ucfirst($proforma->status) }}
                                                </span>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center text-muted">No proformas found</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Quick Actions</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-3">
                            <a href="{{ route('sales.proformas.create') }}" class="btn btn-primary">
                                <i class="bx bx-plus me-2"></i>Create New Proforma
                            </a>
                            <a href="{{ route('sales.proformas.index') }}" class="btn btn-outline-primary">
                                <i class="bx bx-list-ul me-2"></i>View All Proformas
                            </a>
                            <a href="{{ route('customers.index') }}" class="btn btn-outline-secondary">
                                <i class="bx bx-group me-2"></i>Manage Customers
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
