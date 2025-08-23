@extends('layouts.main')
@section('title', 'Create Chart Account')

@section('content')
    <div class="page-wrapper">
        <div class="page-content">
            <x-breadcrumbs-with-icons :links="[
            ['label' => 'Dashboard', 'url' => route('dashboard'), 'icon' => 'bx bx-home'],
            ['label' => 'Chart of Accounts', 'url' => route('accounting.chart-accounts.index'), 'icon' => 'bx bx-spreadsheet'],
            ['label' => 'Create Account', 'url' => '#', 'icon' => 'bx bx-plus']
             ]" />
            <h6 class="mb-0 text-uppercase">CREATE NEW CHART ACCOUNT</h6>
            <hr />
            <div class="card">
                <div class="card-body">
                    @include('chart-accounts.form')
                </div>
            </div>
        </div>
    </div>
@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function() {
    // Build mapping of group_id => class_id
    const groupToClass = {};
    @foreach($accountClassGroups as $group)
        groupToClass[{{ $group->id }}] = {{ $group->class_id }};
    @endforeach
    // Build mapping of class_id => {from, to}
    const classRanges = @json($classRanges);

    // Function to update account code range hint
    function updateRangeHint() {
        const groupSelect = $('select[name="account_class_group_id"]');
        const selectedGroupId = groupSelect.val();
        const classId = groupToClass[selectedGroupId];
        const rangeHint = $('#range_hint');
        const rangeHintDisplay = $('#range_hint_display');
        
        if (classRanges[classId] && classRanges[classId].from !== null && classRanges[classId].from !== undefined &&
            classRanges[classId].to !== null && classRanges[classId].to !== undefined) {
            const rangeText = `Range: ${classRanges[classId].from} - ${classRanges[classId].to}`;
            rangeHint.text(rangeText);
            rangeHintDisplay.text(rangeText);
        } else {
            rangeHint.text('');
            rangeHintDisplay.text('');
        }
    }

    // Initialize Select2 for all select elements with select2 class
    $('.select2').select2({
        theme: 'bootstrap-5',
        width: '100%',
        placeholder: 'Select an option...',
        allowClear: true
    });

    // Add change event for account class group select
    $('select[name="account_class_group_id"]').on('select2:select', function() {
        updateRangeHint();
    });

    // Re-initialize Select2 when dynamic content is shown
    $('#has_cash_flow').change(function() {
        if ($(this).is(':checked')) {
            $('#cash_flow_category_div').show();
            $('#cash_flow_category_div .select2').select2({
                theme: 'bootstrap-5',
                width: '100%',
                placeholder: 'Select Cash Flow Category...',
                allowClear: true
            });
        } else {
            $('#cash_flow_category_div').hide();
        }
    });

    $('#has_equity').change(function() {
        if ($(this).is(':checked')) {
            $('#equity_category_div').show();
            $('#equity_category_div .select2').select2({
                theme: 'bootstrap-5',
                width: '100%',
                placeholder: 'Select Equity Category...',
                allowClear: true
            });
        } else {
            $('#equity_category_div').hide();
        }
    });

    // Initialize range hint on page load
    updateRangeHint();
});
</script>
@endpush

@endsection