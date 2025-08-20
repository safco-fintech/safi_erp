@extends('layouts.main')

@section('breadcrumb')
<x-breadcrumb>
    <x-breadcrumb-item href="{{ route('dashboard') }}">Dashboard</x-breadcrumb-item>
    <x-breadcrumb-item href="{{ route('inventory.items.index') }}">Items</x-breadcrumb-item>
    <x-breadcrumb-item>Edit</x-breadcrumb-item>
</x-breadcrumb>
@endsection

@section('content')
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center">
                    <div class="flex-grow-1">
                        <h5 class="card-title mb-0">Edit Item - {{ $item->name }}</h5>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <form action="{{ route('inventory.items.update', $item) }}" method="POST">
                    @csrf
                    @method('PUT')
                    
                    @include('inventory.items.form')

                    <div class="row mt-4">
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary">
                                <i class="bx bx-save me-1"></i> Update Item
                            </button>
                            <a href="{{ route('inventory.items.index') }}" class="btn btn-secondary ms-2">
                                <i class="bx bx-x me-1"></i> Cancel
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
