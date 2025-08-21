@extends('layouts.main')
@section('title', 'Edit Cash Deposit')

@section('content')
<div class="page-wrapper">
    <div class="page-content">
        <x-breadcrumbs-with-icons :links="[
            ['label' => 'Dashboard', 'url' => route('dashboard'), 'icon' => 'bx bx-home'],
            ['label' => 'Cash Deposits', 'url' => route('cash_deposits.index'), 'icon' => 'bx bx-credit-card'],
            ['label' => 'Edit Cash Deposit', 'url' => '#', 'icon' => 'bx bx-edit']
        ]" />        
        <h6 class="mb-0 text-uppercase">EDIT CASH COLLATERAL</h6>
        <hr/>
        <div class="card">
            <div class="card-body">
                @include('cash_deposits.form')
            </div>
        </div>       
    </div>
</div>
@endsection