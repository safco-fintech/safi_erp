@extends('layouts.main')

@section('title', 'Purchases Settings')

@section('content')
<div class="page-wrapper">
    <div class="page-content">
        <x-breadcrumbs-with-icons :links="[
            ['label' => 'Dashboard', 'url' => route('dashboard'), 'icon' => 'bx bx-home'],
            ['label' => 'Settings', 'url' => route('settings.index'), 'icon' => 'bx bx-cog'],
            ['label' => 'Purchases Settings', 'url' => '#', 'icon' => 'bx bx-purchase-tag']
        ]" />
        <h6 class="mb-0 text-uppercase">PURCHASES SETTINGS</h6>
        <hr />

        @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bx bx-check-circle me-2"></i>
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        @endif

        @if(isset($errors) && $errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bx bx-error-circle me-2"></i>
            Please fix the following errors:
            <ul class="mb-0 mt-2">
                @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        @endif

        <form method="POST" action="{{ route('settings.purchases.update') }}" id="purchases-settings-form">
            @csrf
            @method('PUT')

            <!-- Navigation Tabs -->
            <ul class="nav nav-tabs nav-bordered" id="purchases-settings-tabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="general-tab" data-bs-toggle="tab" data-bs-target="#general" type="button" role="tab">
                        <i class="bx bx-cog me-1"></i>General
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="approval-tab" data-bs-toggle="tab" data-bs-target="#approval" type="button" role="tab">
                        <i class="bx bx-check-shield me-1"></i>Approval Workflow
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="budget-tab" data-bs-toggle="tab" data-bs-target="#budget" type="button" role="tab">
                        <i class="bx bx-money me-1"></i>Budget & Validation
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="rfq-tab" data-bs-toggle="tab" data-bs-target="#rfq" type="button" role="tab">
                        <i class="bx bx-envelope me-1"></i>RFQ & Quotation
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="tender-tab" data-bs-toggle="tab" data-bs-target="#tender" type="button" role="tab">
                        <i class="bx bx-gavel me-1"></i>Tender Management
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="receipt-tab" data-bs-toggle="tab" data-bs-target="#receipt" type="button" role="tab">
                        <i class="bx bx-package me-1"></i>Goods Receipt
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="invoice-tab" data-bs-toggle="tab" data-bs-target="#invoice" type="button" role="tab">
                        <i class="bx bx-receipt me-1"></i>Invoice & Payment
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="notifications-tab" data-bs-toggle="tab" data-bs-target="#notifications" type="button" role="tab">
                        <i class="bx bx-bell me-1"></i>Notifications
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="security-tab" data-bs-toggle="tab" data-bs-target="#security" type="button" role="tab">
                        <i class="bx bx-shield me-1"></i>Security & Audit
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="supplier-tab" data-bs-toggle="tab" data-bs-target="#supplier" type="button" role="tab">
                        <i class="bx bx-user me-1"></i>Supplier Management
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="reporting-tab" data-bs-toggle="tab" data-bs-target="#reporting" type="button" role="tab">
                        <i class="bx bx-chart me-1"></i>Reporting
                    </button>
                </li>
            </ul>

            <div class="tab-content" id="purchases-settings-content">
                <!-- General Settings Tab -->
                <div class="tab-pane fade show active" id="general" role="tabpanel">
                    <div class="card mt-3">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0"><i class="bx bx-cog me-2"></i>General Purchase Settings</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="approval_enabled" name="approval_enabled" value="1" {{ old('approval_enabled', $currentSettings['approval_enabled'] ?? true) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="approval_enabled">Enable Purchase Approval Workflow</label>
                                        <small class="text-muted d-block">Requires approval before purchase orders can be created</small>
                                    </div>
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="require_budget_validation" name="require_budget_validation" value="1" {{ old('require_budget_validation', $currentSettings['require_budget_validation'] ?? true) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="require_budget_validation">Require Budget Validation</label>
                                        <small class="text-muted d-block">Check budget availability before approval</small>
                                    </div>
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="auto_generate_numbers" name="auto_generate_numbers" value="1" {{ old('auto_generate_numbers', $currentSettings['auto_generate_numbers'] ?? true) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="auto_generate_numbers">Auto Generate PR/PO Numbers</label>
                                        <small class="text-muted d-block">Automatically assign sequential numbers</small>
                                    </div>
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="sequential_approval" name="sequential_approval" value="1" {{ old('sequential_approval', $currentSettings['sequential_approval'] ?? true) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="sequential_approval">Sequential Multi-Level Approval</label>
                                        <small class="text-muted d-block">Approvals must happen in order (Manager → Finance → Procurement)</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="pr_prefix" class="form-label">PR Number Prefix</label>
                                        <input type="text" class="form-control" id="pr_prefix" name="pr_prefix" value="{{ old('pr_prefix', $currentSettings['pr_prefix'] ?? 'PR') }}" maxlength="10" required>
                                        <small class="text-muted">Prefix for Purchase Requisition numbers</small>
                                    </div>
                                    <div class="mb-3">
                                        <label for="po_prefix" class="form-label">PO Number Prefix</label>
                                        <input type="text" class="form-control" id="po_prefix" name="po_prefix" value="{{ old('po_prefix', $currentSettings['po_prefix'] ?? 'PO') }}" maxlength="10" required>
                                        <small class="text-muted">Prefix for Purchase Order numbers</small>
                                    </div>
                                    <div class="mb-3">
                                        <label for="grn_prefix" class="form-label">GRN Number Prefix</label>
                                        <input type="text" class="form-control" id="grn_prefix" name="grn_prefix" value="{{ old('grn_prefix', $currentSettings['grn_prefix'] ?? 'GRN') }}" maxlength="10">
                                        <small class="text-muted">Prefix for Goods Receipt Note numbers</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Approval Workflow Tab -->
                <div class="tab-pane fade" id="approval" role="tabpanel">
                    <div class="card mt-3">
                        <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
                            <h5 class="mb-0"><i class="bx bx-check-shield me-2"></i>Approval Levels Configuration</h5>
                            <button type="button" class="btn btn-light btn-sm" onclick="addApprovalLevel()">
                                <i class="bx bx-plus me-1"></i>Add Level
                            </button>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-bordered" id="approval-levels-table">
                                    <thead class="table-light">
                                        <tr>
                                            <th style="width: 8%">Order</th>
                                            <th style="width: 20%">Name</th>
                                            <th style="width: 12%">Min Amount</th>
                                            <th style="width: 12%">Max Amount</th>
                                            <th style="width: 15%">Approver Type</th>
                                            <th style="width: 20%">Approver</th>
                                            <th style="width: 8%">Notify</th>
                                            <th style="width: 5%">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody id="approval-levels-tbody">
                                        @php $levels = old('approval_levels', $currentSettings['approval_levels'] ?? []); @endphp
                                        @foreach($levels as $idx => $level)
                                        <tr>
                                            <td>
                                                <input type="number" class="form-control" name="approval_levels[{{ $idx }}][order]" value="{{ $level['order'] ?? ($idx + 1) }}" min="1" required>
                                            </td>
                                            <td>
                                                <input type="text" class="form-control" name="approval_levels[{{ $idx }}][name]" value="{{ $level['name'] ?? '' }}" placeholder="e.g., Manager, Finance, Procurement" required>
                                            </td>
                                            <td>
                                                <input type="number" step="0.01" min="0" class="form-control" name="approval_levels[{{ $idx }}][min_amount]" value="{{ $level['min_amount'] ?? '' }}" placeholder="0.00">
                                            </td>
                                            <td>
                                                <input type="number" step="0.01" min="0" class="form-control" name="approval_levels[{{ $idx }}][max_amount]" value="{{ $level['max_amount'] ?? '' }}" placeholder="Leave empty for no limit">
                                            </td>
                                            <td>
                                                <select class="form-select approver-type" name="approval_levels[{{ $idx }}][approver_type]" onchange="toggleApproverSelect(this)" required>
                                                    <option value="role" {{ ($level['approver_type'] ?? '') === 'role' ? 'selected' : '' }}>Role</option>
                                                    <option value="user" {{ ($level['approver_type'] ?? '') === 'user' ? 'selected' : '' }}>User</option>
                                                </select>
                                            </td>
                                            <td>
                                                <select class="form-select approver-select role-select" name="approval_levels[{{ $idx }}][approver_id]" style="display: {{ ($level['approver_type'] ?? 'role') === 'role' ? 'block' : 'none' }}">
                                                    <option value="">Select Role</option>
                                                    @foreach($roles as $role)
                                                    <option value="{{ $role->id }}" {{ (string)($level['approver_id'] ?? '') === (string)$role->id ? 'selected' : '' }}>{{ $role->name }}</option>
                                                    @endforeach
                                                </select>
                                                <select class="form-select approver-select user-select" name="approval_levels[{{ $idx }}][approver_id]" style="display: {{ ($level['approver_type'] ?? '') === 'user' ? 'block' : 'none' }}">
                                                    <option value="">Select User</option>
                                                    @foreach($users as $user)
                                                    <option value="{{ $user->id }}" {{ (string)($level['approver_id'] ?? '') === (string)$user->id ? 'selected' : '' }}>{{ $user->name }} ({{ $user->email }})</option>
                                                    @endforeach
                                                </select>
                                            </td>
                                            <td class="text-center">
                                                <input type="checkbox" class="form-check-input" name="approval_levels[{{ $idx }}][notify]" value="1" {{ !empty($level['notify']) ? 'checked' : '' }}>
                                            </td>
                                            <td>
                                                <button type="button" class="btn btn-outline-danger btn-sm" onclick="removeApprovalLevel(this)">
                                                    <i class="bx bx-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <small class="text-muted">
                                <strong>Sequential Approval:</strong> When enabled, approvals must happen in order (1→2→3). 
                                <strong>Amount-based:</strong> When disabled, only the highest applicable level needs to approve.
                                Leave Max Amount empty for no upper limit.
                            </small>
                        </div>
                    </div>
                </div>

                <!-- Budget & Validation Tab -->
                <div class="tab-pane fade" id="budget" role="tabpanel">
                    <div class="card mt-3">
                        <div class="card-header bg-warning text-dark">
                            <h5 class="mb-0"><i class="bx bx-money me-2"></i>Budget & Validation Settings</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="budget_check_enabled" name="budget_check_enabled" value="1" {{ old('budget_check_enabled', $currentSettings['budget_check_enabled'] ?? true) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="budget_check_enabled">Enable Budget Checking</label>
                                        <small class="text-muted d-block">Validate budget availability before approval</small>
                                    </div>
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="allow_budget_override" name="allow_budget_override" value="1" {{ old('allow_budget_override', $currentSettings['allow_budget_override'] ?? false) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="allow_budget_override">Allow Budget Override</label>
                                        <small class="text-muted d-block">Allow approvers to override budget limits</small>
                                    </div>
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="require_cost_center" name="require_cost_center" value="1" {{ old('require_cost_center', $currentSettings['require_cost_center'] ?? true) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="require_cost_center">Require Cost Center</label>
                                        <small class="text-muted d-block">Mandatory cost center assignment</small>
                                    </div>
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="require_department" name="require_department" value="1" {{ old('require_department', $currentSettings['require_department'] ?? true) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="require_department">Require Department</label>
                                        <small class="text-muted d-block">Mandatory department assignment</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="budget_threshold" class="form-label">Budget Threshold (TZS)</label>
                                        <input type="number" class="form-control" id="budget_threshold" name="budget_threshold" value="{{ old('budget_threshold', $currentSettings['budget_threshold'] ?? 1000000) }}" min="0" step="1000">
                                        <small class="text-muted">Amount above which additional approval is required</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- RFQ & Quotation Tab -->
                <div class="tab-pane fade" id="rfq" role="tabpanel">
                    <div class="card mt-3">
                        <div class="card-header bg-info text-white">
                            <h5 class="mb-0"><i class="bx bx-envelope me-2"></i>RFQ & Quotation Settings</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="rfq_enabled" name="rfq_enabled" value="1" {{ old('rfq_enabled', $currentSettings['rfq_enabled'] ?? true) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="rfq_enabled">Enable RFQ Process</label>
                                        <small class="text-muted d-block">Allow Request for Quotation workflow</small>
                                    </div>
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="auto_send_rfq_email" name="auto_send_rfq_email" value="1" {{ old('auto_send_rfq_email', $currentSettings['auto_send_rfq_email'] ?? true) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="auto_send_rfq_email">Auto Send RFQ Emails</label>
                                        <small class="text-muted d-block">Automatically email RFQs to selected suppliers</small>
                                    </div>
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="quotation_evaluation_enabled" name="quotation_evaluation_enabled" value="1" {{ old('quotation_evaluation_enabled', $currentSettings['quotation_evaluation_enabled'] ?? true) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="quotation_evaluation_enabled">Enable Quotation Evaluation</label>
                                        <small class="text-muted d-block">Allow scoring and evaluation of quotations</small>
                                    </div>
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="auto_award_lowest_price" name="auto_award_lowest_price" value="1" {{ old('auto_award_lowest_price', $currentSettings['auto_award_lowest_price'] ?? false) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="auto_award_lowest_price">Auto Award to Lowest Price</label>
                                        <small class="text-muted d-block">Automatically award to lowest priced quotation</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="rfq_prefix" class="form-label">RFQ Number Prefix</label>
                                        <input type="text" class="form-control" id="rfq_prefix" name="rfq_prefix" value="{{ old('rfq_prefix', $currentSettings['rfq_prefix'] ?? 'RFQ') }}" maxlength="10">
                                    </div>
                                    <div class="mb-3">
                                        <label for="min_suppliers_rfq" class="form-label">Minimum Suppliers for RFQ</label>
                                        <input type="number" class="form-control" id="min_suppliers_rfq" name="min_suppliers_rfq" value="{{ old('min_suppliers_rfq', $currentSettings['min_suppliers_rfq'] ?? 3) }}" min="1" max="20">
                                    </div>
                                    <div class="mb-3">
                                        <label for="max_suppliers_rfq" class="form-label">Maximum Suppliers for RFQ</label>
                                        <input type="number" class="form-control" id="max_suppliers_rfq" name="max_suppliers_rfq" value="{{ old('max_suppliers_rfq', $currentSettings['max_suppliers_rfq'] ?? 10) }}" min="1" max="50">
                                    </div>
                                    <div class="mb-3">
                                        <label for="rfq_validity_days" class="form-label">RFQ Validity (Days)</label>
                                        <input type="number" class="form-control" id="rfq_validity_days" name="rfq_validity_days" value="{{ old('rfq_validity_days', $currentSettings['rfq_validity_days'] ?? 30) }}" min="1" max="365">
                                    </div>
                                    <div class="mb-3">
                                        <label for="quotation_scoring_method" class="form-label">Quotation Scoring Method</label>
                                        <select class="form-select" id="quotation_scoring_method" name="quotation_scoring_method">
                                            <option value="weighted" {{ (old('quotation_scoring_method', $currentSettings['quotation_scoring_method'] ?? 'weighted')) === 'weighted' ? 'selected' : '' }}>Weighted Scoring</option>
                                            <option value="lowest_price" {{ (old('quotation_scoring_method', $currentSettings['quotation_scoring_method'] ?? 'weighted')) === 'lowest_price' ? 'selected' : '' }}>Lowest Price</option>
                                            <option value="highest_score" {{ (old('quotation_scoring_method', $currentSettings['quotation_scoring_method'] ?? 'weighted')) === 'highest_score' ? 'selected' : '' }}>Highest Score</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tender Management Tab -->
                <div class="tab-pane fade" id="tender" role="tabpanel">
                    <div class="card mt-3">
                        <div class="card-header bg-dark text-white">
                            <h5 class="mb-0"><i class="bx bx-gavel me-2"></i>Tender Management Settings</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="tender_enabled" name="tender_enabled" value="1" {{ old('tender_enabled', $currentSettings['tender_enabled'] ?? true) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="tender_enabled">Enable Tender Management</label>
                                        <small class="text-muted d-block">Allow competitive tender processes</small>
                                    </div>
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="tender_two_envelope" name="tender_two_envelope" value="1" {{ old('tender_two_envelope', $currentSettings['tender_two_envelope'] ?? true) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="tender_two_envelope">Enable Two-Envelope System</label>
                                        <small class="text-muted d-block">Separate technical and financial evaluations</small>
                                    </div>
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="tender_blind_evaluation" name="tender_blind_evaluation" value="1" {{ old('tender_blind_evaluation', $currentSettings['tender_blind_evaluation'] ?? true) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="tender_blind_evaluation">Enable Blind Evaluation</label>
                                        <small class="text-muted d-block">Hide bidder identities during evaluation</small>
                                    </div>
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="tender_committee_required" name="tender_committee_required" value="1" {{ old('tender_committee_required', $currentSettings['tender_committee_required'] ?? true) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="tender_committee_required">Require Evaluation Committee</label>
                                        <small class="text-muted d-block">Mandatory committee for tender evaluation</small>
                                    </div>
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="tender_consensus_required" name="tender_consensus_required" value="1" {{ old('tender_consensus_required', $currentSettings['tender_consensus_required'] ?? true) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="tender_consensus_required">Require Consensus for Award</label>
                                        <small class="text-muted d-block">Committee must reach consensus for award</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="tender_prefix" class="form-label">Tender Number Prefix</label>
                                        <input type="text" class="form-control" id="tender_prefix" name="tender_prefix" value="{{ old('tender_prefix', $currentSettings['tender_prefix'] ?? 'TDR') }}" maxlength="10">
                                    </div>
                                    <div class="mb-3">
                                        <label for="tender_threshold" class="form-label">Tender Threshold (TZS)</label>
                                        <input type="number" class="form-control" id="tender_threshold" name="tender_threshold" value="{{ old('tender_threshold', $currentSettings['tender_threshold'] ?? 5000000) }}" min="0" step="100000">
                                        <small class="text-muted">Amount above which tender is mandatory</small>
                                    </div>
                                    <div class="mb-3">
                                        <label for="tender_default_method" class="form-label">Default Evaluation Method</label>
                                        <select class="form-select" id="tender_default_method" name="tender_default_method">
                                            <option value="meat" {{ (old('tender_default_method', $currentSettings['tender_default_method'] ?? 'meat')) === 'meat' ? 'selected' : '' }}>MEAT (Most Economically Advantageous Tender)</option>
                                            <option value="qcbs" {{ (old('tender_default_method', $currentSettings['tender_default_method'] ?? 'meat')) === 'qcbs' ? 'selected' : '' }}>QCBS (Quality and Cost-Based Selection)</option>
                                            <option value="lowest_price" {{ (old('tender_default_method', $currentSettings['tender_default_method'] ?? 'meat')) === 'lowest_price' ? 'selected' : '' }}>Lowest Price</option>
                                            <option value="lowest_evaluated_cost" {{ (old('tender_default_method', $currentSettings['tender_default_method'] ?? 'meat')) === 'lowest_evaluated_cost' ? 'selected' : '' }}>Lowest Evaluated Cost</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label for="tender_min_committee_size" class="form-label">Minimum Committee Size</label>
                                        <input type="number" class="form-control" id="tender_min_committee_size" name="tender_min_committee_size" value="{{ old('tender_min_committee_size', $currentSettings['tender_min_committee_size'] ?? 3) }}" min="1" max="10">
                                    </div>
                                    <div class="mb-3">
                                        <label for="tender_quorum_percentage" class="form-label">Committee Quorum (%)</label>
                                        <input type="number" class="form-control" id="tender_quorum_percentage" name="tender_quorum_percentage" value="{{ old('tender_quorum_percentage', $currentSettings['tender_quorum_percentage'] ?? 75) }}" min="50" max="100">
                                    </div>
                                    <div class="mb-3">
                                        <label for="tender_consensus_threshold" class="form-label">Consensus Threshold (%)</label>
                                        <input type="number" class="form-control" id="tender_consensus_threshold" name="tender_consensus_threshold" value="{{ old('tender_consensus_threshold', $currentSettings['tender_consensus_threshold'] ?? 80) }}" min="50" max="100">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Goods Receipt Tab -->
                <div class="tab-pane fade" id="receipt" role="tabpanel">
                    <div class="card mt-3">
                        <div class="card-header bg-secondary text-white">
                            <h5 class="mb-0"><i class="bx bx-package me-2"></i>Goods Receipt & Quality Control</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="grn_enabled" name="grn_enabled" value="1" {{ old('grn_enabled', $currentSettings['grn_enabled'] ?? true) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="grn_enabled">Enable Goods Receipt Notes (GRN)</label>
                                    </div>
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="quality_control_enabled" name="quality_control_enabled" value="1" {{ old('quality_control_enabled', $currentSettings['quality_control_enabled'] ?? true) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="quality_control_enabled">Enable Quality Control</label>
                                    </div>
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="quality_check_required" name="quality_check_required" value="1" {{ old('quality_check_required', $currentSettings['quality_check_required'] ?? false) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="quality_check_required">Require Quality Check</label>
                                    </div>
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="auto_update_inventory" name="auto_update_inventory" value="1" {{ old('auto_update_inventory', $currentSettings['auto_update_inventory'] ?? true) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="auto_update_inventory">Auto Update Inventory on Receipt</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="require_warehouse" name="require_warehouse" value="1" {{ old('require_warehouse', $currentSettings['require_warehouse'] ?? true) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="require_warehouse">Require Warehouse Assignment</label>
                                    </div>
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="allow_partial_receipt" name="allow_partial_receipt" value="1" {{ old('allow_partial_receipt', $currentSettings['allow_partial_receipt'] ?? true) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="allow_partial_receipt">Allow Partial Receipts</label>
                                    </div>
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="auto_close_po_on_complete" name="auto_close_po_on_complete" value="1" {{ old('auto_close_po_on_complete', $currentSettings['auto_close_po_on_complete'] ?? true) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="auto_close_po_on_complete">Auto Close PO on Complete Receipt</label>
                                    </div>
                                    <div class="mb-3">
                                        <label for="grn_prefix" class="form-label">GRN Number Prefix</label>
                                        <input type="text" class="form-control" id="grn_prefix" name="grn_prefix" value="{{ old('grn_prefix', $currentSettings['grn_prefix'] ?? 'GRN') }}" maxlength="10">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Invoice & Payment Tab -->
                <div class="tab-pane fade" id="invoice" role="tabpanel">
                    <div class="card mt-3">
                        <div class="card-header bg-info text-white">
                            <h5 class="mb-0"><i class="bx bx-receipt me-2"></i>Invoice & Payment Processing</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="invoice_matching_enabled" name="invoice_matching_enabled" value="1" {{ old('invoice_matching_enabled', $currentSettings['invoice_matching_enabled'] ?? true) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="invoice_matching_enabled">Enable Invoice Matching</label>
                                    </div>
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="three_way_matching" name="three_way_matching" value="1" {{ old('three_way_matching', $currentSettings['three_way_matching'] ?? true) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="three_way_matching">Enable Three-Way Matching</label>
                                        <small class="text-muted d-block">PO → GRN → Invoice</small>
                                    </div>
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="allow_price_variance" name="allow_price_variance" value="1" {{ old('allow_price_variance', $currentSettings['allow_price_variance'] ?? true) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="allow_price_variance">Allow Price Variance</label>
                                    </div>
                                    <div class="mb-3">
                                        <label for="price_variance_limit" class="form-label">Price Variance Limit (%)</label>
                                        <input type="number" class="form-control" id="price_variance_limit" name="price_variance_limit" value="{{ old('price_variance_limit', $currentSettings['price_variance_limit'] ?? 10) }}" min="0" max="100" step="0.1">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="allow_quantity_variance" name="allow_quantity_variance" value="1" {{ old('allow_quantity_variance', $currentSettings['allow_quantity_variance'] ?? true) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="allow_quantity_variance">Allow Quantity Variance</label>
                                    </div>
                                    <div class="mb-3">
                                        <label for="quantity_variance_limit" class="form-label">Quantity Variance Limit (%)</label>
                                        <input type="number" class="form-control" id="quantity_variance_limit" name="quantity_variance_limit" value="{{ old('quantity_variance_limit', $currentSettings['quantity_variance_limit'] ?? 5) }}" min="0" max="100" step="0.1">
                                    </div>
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="auto_post_to_accounting" name="auto_post_to_accounting" value="1" {{ old('auto_post_to_accounting', $currentSettings['auto_post_to_accounting'] ?? true) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="auto_post_to_accounting">Auto Post to Accounting</label>
                                    </div>
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="payment_approval_required" name="payment_approval_required" value="1" {{ old('payment_approval_required', $currentSettings['payment_approval_required'] ?? true) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="payment_approval_required">Require Payment Approval</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Notifications Tab -->
                <div class="tab-pane fade" id="notifications" role="tabpanel">
                    <div class="card mt-3">
                        <div class="card-header bg-warning text-dark">
                            <h5 class="mb-0"><i class="bx bx-bell me-2"></i>Notifications & Workflow</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="email_notifications" name="email_notifications" value="1" {{ old('email_notifications', $currentSettings['email_notifications'] ?? true) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="email_notifications">Enable Email Notifications</label>
                                    </div>
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="sms_notifications" name="sms_notifications" value="1" {{ old('sms_notifications', $currentSettings['sms_notifications'] ?? false) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="sms_notifications">Enable SMS Notifications</label>
                                    </div>
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="in_app_notifications" name="in_app_notifications" value="1" {{ old('in_app_notifications', $currentSettings['in_app_notifications'] ?? true) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="in_app_notifications">Enable In-App Notifications</label>
                                    </div>
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="auto_escalation_enabled" name="auto_escalation_enabled" value="1" {{ old('auto_escalation_enabled', $currentSettings['auto_escalation_enabled'] ?? true) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="auto_escalation_enabled">Enable Auto Escalation</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="escalation_days" class="form-label">Escalation After (Days)</label>
                                        <input type="number" class="form-control" id="escalation_days" name="escalation_days" value="{{ old('escalation_days', $currentSettings['escalation_days'] ?? 3) }}" min="1" max="30">
                                    </div>
                                    <div class="mb-3">
                                        <label for="reminder_frequency" class="form-label">Reminder Frequency</label>
                                        <select class="form-select" id="reminder_frequency" name="reminder_frequency">
                                            <option value="hourly" {{ old('reminder_frequency', $currentSettings['reminder_frequency'] ?? 'daily') === 'hourly' ? 'selected' : '' }}>Hourly</option>
                                            <option value="daily" {{ old('reminder_frequency', $currentSettings['reminder_frequency'] ?? 'daily') === 'daily' ? 'selected' : '' }}>Daily</option>
                                            <option value="weekly" {{ old('reminder_frequency', $currentSettings['reminder_frequency'] ?? 'daily') === 'weekly' ? 'selected' : '' }}>Weekly</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Security Tab -->
                <div class="tab-pane fade" id="security" role="tabpanel">
                    <div class="card mt-3">
                        <div class="card-header bg-danger text-white">
                            <h5 class="mb-0"><i class="bx bx-shield me-2"></i>Security & Audit</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="audit_trail_enabled" name="audit_trail_enabled" value="1" {{ old('audit_trail_enabled', $currentSettings['audit_trail_enabled'] ?? true) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="audit_trail_enabled">Enable Audit Trail</label>
                                    </div>
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="encrypt_bid_data" name="encrypt_bid_data" value="1" {{ old('encrypt_bid_data', $currentSettings['encrypt_bid_data'] ?? true) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="encrypt_bid_data">Encrypt Bid Data</label>
                                    </div>
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="require_digital_signature" name="require_digital_signature" value="1" {{ old('require_digital_signature', $currentSettings['require_digital_signature'] ?? false) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="require_digital_signature">Require Digital Signatures</label>
                                    </div>
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="conflict_of_interest_check" name="conflict_of_interest_check" value="1" {{ old('conflict_of_interest_check', $currentSettings['conflict_of_interest_check'] ?? true) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="conflict_of_interest_check">Enable Conflict of Interest Check</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="tamper_evidence_enabled" name="tamper_evidence_enabled" value="1" {{ old('tamper_evidence_enabled', $currentSettings['tamper_evidence_enabled'] ?? true) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="tamper_evidence_enabled">Enable Tamper Evidence</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Supplier Management Tab -->
                <div class="tab-pane fade" id="supplier" role="tabpanel">
                    <div class="card mt-3">
                        <div class="card-header bg-success text-white">
                            <h5 class="mb-0"><i class="bx bx-user-check me-2"></i>Supplier Management</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="supplier_portal_enabled" name="supplier_portal_enabled" value="1" {{ old('supplier_portal_enabled', $currentSettings['supplier_portal_enabled'] ?? false) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="supplier_portal_enabled">Enable Supplier Portal</label>
                                    </div>
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="supplier_registration_enabled" name="supplier_registration_enabled" value="1" {{ old('supplier_registration_enabled', $currentSettings['supplier_registration_enabled'] ?? false) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="supplier_registration_enabled">Allow Supplier Self-Registration</label>
                                    </div>
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="supplier_verification_required" name="supplier_verification_required" value="1" {{ old('supplier_verification_required', $currentSettings['supplier_verification_required'] ?? true) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="supplier_verification_required">Require Supplier Verification</label>
                                    </div>
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="supplier_performance_tracking" name="supplier_performance_tracking" value="1" {{ old('supplier_performance_tracking', $currentSettings['supplier_performance_tracking'] ?? true) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="supplier_performance_tracking">Enable Supplier Performance Tracking</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="supplier_blacklist_enabled" name="supplier_blacklist_enabled" value="1" {{ old('supplier_blacklist_enabled', $currentSettings['supplier_blacklist_enabled'] ?? true) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="supplier_blacklist_enabled">Enable Supplier Blacklist</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Reporting Tab -->
                <div class="tab-pane fade" id="reporting" role="tabpanel">
                    <div class="card mt-3">
                        <div class="card-header bg-dark text-white">
                            <h5 class="mb-0"><i class="bx bx-bar-chart me-2"></i>Reporting & Analytics</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="reporting_enabled" name="reporting_enabled" value="1" {{ old('reporting_enabled', $currentSettings['reporting_enabled'] ?? true) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="reporting_enabled">Enable Purchase Reporting</label>
                                    </div>
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="dashboard_enabled" name="dashboard_enabled" value="1" {{ old('dashboard_enabled', $currentSettings['dashboard_enabled'] ?? true) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="dashboard_enabled">Enable Purchase Dashboard</label>
                                    </div>
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="analytics_enabled" name="analytics_enabled" value="1" {{ old('analytics_enabled', $currentSettings['analytics_enabled'] ?? true) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="analytics_enabled">Enable Purchase Analytics</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="kpi_tracking" name="kpi_tracking" value="1" {{ old('kpi_tracking', $currentSettings['kpi_tracking'] ?? true) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="kpi_tracking">Enable KPI Tracking</label>
                                    </div>
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="cost_savings_tracking" name="cost_savings_tracking" value="1" {{ old('cost_savings_tracking', $currentSettings['cost_savings_tracking'] ?? true) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="cost_savings_tracking">Enable Cost Savings Tracking</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-between mt-4">
                <a href="{{ route('settings.index') }}" class="btn btn-secondary">
                    <i class="bx bx-arrow-back me-1"></i>Back to Settings
                </a>
                <button type="submit" class="btn btn-primary" id="save-settings-btn">
                    <i class="bx bx-check me-1"></i>Save Purchases Settings
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
$(document).ready(function() {
    // Handle form submission
    $('#purchases-settings-form').on('submit', function() {
        const submitBtn = $('#save-settings-btn');
        submitBtn.prop('disabled', true).html('<i class="spinner-border spinner-border-sm me-1"></i>Saving...');
    });

    // Tab navigation enhancement
    $('.nav-link').on('click', function() {
        $('.nav-link').removeClass('active');
        $(this).addClass('active');
    });

    // Auto-save functionality (optional)
    let autoSaveTimer;
    $('input, select, textarea').on('change', function() {
        clearTimeout(autoSaveTimer);
        autoSaveTimer = setTimeout(function() {
            // Optional: Auto-save functionality
            console.log('Settings changed - ready for auto-save');
        }, 2000);
    });

    // Validation for numeric fields
    $('input[type="number"]').on('input', function() {
        const value = parseFloat($(this).val());
        const min = parseFloat($(this).attr('min'));
        const max = parseFloat($(this).attr('max'));
        
        if (min !== undefined && value < min) {
            $(this).addClass('is-invalid');
        } else if (max !== undefined && value > max) {
            $(this).addClass('is-invalid');
        } else {
            $(this).removeClass('is-invalid');
        }
    });

    // Dynamic form validation
    function validateForm() {
        let isValid = true;
        
        // Check required fields
        $('input[required], select[required]').each(function() {
            if (!$(this).val()) {
                $(this).addClass('is-invalid');
                isValid = false;
            } else {
                $(this).removeClass('is-invalid');
            }
        });

        // Check numeric ranges
        $('input[type="number"]').each(function() {
            const value = parseFloat($(this).val());
            const min = parseFloat($(this).attr('min'));
            const max = parseFloat($(this).attr('max'));
            
            if (min !== undefined && value < min) {
                $(this).addClass('is-invalid');
                isValid = false;
            } else if (max !== undefined && value > max) {
                $(this).addClass('is-invalid');
                isValid = false;
            }
        });

        return isValid;
    }

    // Form submission validation
    $('#purchases-settings-form').on('submit', function(e) {
        if (!validateForm()) {
            e.preventDefault();
            Swal.fire({
                title: 'Validation Error',
                text: 'Please check the form for errors and try again.',
                icon: 'error',
                confirmButtonText: 'OK'
            });
            return false;
        }
    });

    // Success message handling
    @if(session('success'))
        Swal.fire({
            title: 'Success!',
            text: '{{ session('success') }}',
            icon: 'success',
            confirmButtonText: 'OK'
        });
    @endif

    // Error message handling
    @if(isset($errors) && $errors->any())
        Swal.fire({
            title: 'Error!',
            text: 'Please check the form for errors and try again.',
            icon: 'error',
            confirmButtonText: 'OK'
        });
    @endif
});

// Approval Level Management Functions
let approvalLevelCounter = {{ count(old('approval_levels', $currentSettings['approval_levels'] ?? [])) }};

function addApprovalLevel() {
    const tbody = $('#approval-levels-tbody');
    const newRow = `
        <tr>
            <td>
                <input type="number" class="form-control" name="approval_levels[${approvalLevelCounter}][order]" value="${approvalLevelCounter + 1}" min="1" required>
            </td>
            <td>
                <input type="text" class="form-control" name="approval_levels[${approvalLevelCounter}][name]" placeholder="e.g., Manager, Finance, Procurement" required>
            </td>
            <td>
                <input type="number" step="0.01" min="0" class="form-control" name="approval_levels[${approvalLevelCounter}][min_amount]" placeholder="0.00">
            </td>
            <td>
                <input type="number" step="0.01" min="0" class="form-control" name="approval_levels[${approvalLevelCounter}][max_amount]" placeholder="Leave empty for no limit">
            </td>
            <td>
                <select class="form-select approver-type" name="approval_levels[${approvalLevelCounter}][approver_type]" onchange="toggleApproverSelect(this)" required>
                    <option value="role">Role</option>
                    <option value="user">User</option>
                </select>
            </td>
            <td>
                <select class="form-select approver-select role-select" name="approval_levels[${approvalLevelCounter}][approver_id]">
                    <option value="">Select Role</option>
                    @foreach($roles as $role)
                    <option value="{{ $role->id }}">{{ $role->name }}</option>
                    @endforeach
                </select>
                <select class="form-select approver-select user-select" name="approval_levels[${approvalLevelCounter}][approver_id]" style="display: none;">
                    <option value="">Select User</option>
                    @foreach($users as $user)
                    <option value="{{ $user->id }}">{{ $user->name }} ({{ $user->email }})</option>
                    @endforeach
                </select>
            </td>
            <td class="text-center">
                <input type="checkbox" class="form-check-input" name="approval_levels[${approvalLevelCounter}][notify]" value="1">
            </td>
            <td>
                <button type="button" class="btn btn-outline-danger btn-sm" onclick="removeApprovalLevel(this)">
                    <i class="bx bx-trash"></i>
                </button>
            </td>
        </tr>
    `;
    
    tbody.append(newRow);
    approvalLevelCounter++;
    
    // Show success message
    Swal.fire({
        title: 'Level Added!',
        text: 'New approval level has been added successfully.',
        icon: 'success',
        timer: 1500,
        showConfirmButton: false
    });
}

function removeApprovalLevel(button) {
    const row = $(button).closest('tr');
    const levelName = row.find('input[name*="[name]"]').val() || 'this level';
    
    Swal.fire({
        title: 'Remove Approval Level?',
        text: `Are you sure you want to remove ${levelName}?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Yes, remove it!'
    }).then((result) => {
        if (result.isConfirmed) {
            row.remove();
            
            // Reorder the remaining levels
            $('#approval-levels-tbody tr').each(function(index) {
                $(this).find('input[name*="[order]"]').val(index + 1);
            });
            
            Swal.fire({
                title: 'Removed!',
                text: 'Approval level has been removed successfully.',
                icon: 'success',
                timer: 1500,
                showConfirmButton: false
            });
        }
    });
}

function toggleApproverSelect(select) {
    const row = $(select).closest('tr');
    const approverType = $(select).val();
    const roleSelect = row.find('.role-select');
    const userSelect = row.find('.user-select');
    
    if (approverType === 'role') {
        roleSelect.show();
        userSelect.hide();
        userSelect.val(''); // Clear user selection
    } else {
        roleSelect.hide();
        userSelect.show();
        roleSelect.val(''); // Clear role selection
    }
}

// Initialize approver selects for existing rows
$(document).ready(function() {
    $('.approver-type').each(function() {
        toggleApproverSelect(this);
    });
});
</script>
@endpush
@endsection
     