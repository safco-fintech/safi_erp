<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Trial Balance Report</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            line-height: 1.4;
            color: #333;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        th {
            background-color: #f8f9fa;
            font-weight: bold;
        }
        .account-code {
            font-family: monospace;
            font-size: 0.9em;
        }
        .balance {
            text-align: right;
            font-family: monospace;
        }
    </style>
</head>
<body>
    <div class="panel-body" style="background: #fff">
        <div id="printingArea">
            <table id="myTable">
                <tr>
                    <td colspan="{{ $trialBalanceData['layout'] === 'multi_column' ? 9 : ($trialBalanceData['layout'] === 'double_column' ? 4 : 3) }}"
                    style="text-align: center; font-weight:bold">
                    {{ $company->name ?? 'PCCB SACCOS' }}
                </td>
                </tr>
                <tr>
                    <td colspan="{{ $trialBalanceData['layout'] === 'multi_column' ? 9 : ($trialBalanceData['layout'] === 'double_column' ? 4 : 3) }}"
                        style="text-align: center; font-weight:bold">{{ get_phrase('Trial Balance') }}</td>
                </tr>
                <tr>
                    <td colspan="{{ $trialBalanceData['layout'] === 'multi_column' ? 9 : ($trialBalanceData['layout'] === 'double_column' ? 4 : 3) }}"
                        style="text-align: center; font-weight:bold">AS At {{ date('d-m-Y', strtotime($trialBalanceData['end_date'])) }}
                        </td>
                </tr>

                @if($trialBalanceData['layout'] === 'double_column')
                    <tr style="font-weight:bold">
                        <th>ACCOUNT NAME</th>
                        <th>ACCOUNT CODE</th>
                        <th>DEBIT</th>
                        <th>CREDIT</th>
                    </tr>
                    @php
                        $totalDebit = 0;
                        $totalCredit = 0;
                    @endphp
                    @foreach($trialBalanceData['data'] as $class => $accounts)
                        @foreach($accounts as $account)
                            @if(floatval($account->sum) != 0)
                                <tr>
                                    <td>{{ $account->account }}</td>
                                    <td class="account-code">{{ $account->account_code }}</td>
                                    <td class="balance">
                                        @if($account->nature === 'credit')
                                            ({{ number_format(abs(floatval($account->sum)), 2) }})
                                            @php $totalDebit += abs(floatval($account->sum)); @endphp
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="balance">
                                        @if($account->nature === 'debit')
                                            {{ number_format(abs(floatval($account->sum)), 2) }}
                                            @php $totalCredit += abs(floatval($account->sum)); @endphp
                                        @else
                                            -
                                        @endif
                                    </td>
                                </tr>
                            @endif
                        @endforeach
                    @endforeach
                    <tr style="font-weight: bold">
                        <td colspan="2" style="text-align: right;">TOTAL</td>
                        <td class="balance">({{ number_format($totalDebit, 2) }})</td>
                        <td class="balance">{{ number_format($totalCredit, 2) }}</td>
                    </tr>
                    <tr style="font-weight: bold">
                        <td colspan="2" style="text-align: right;">Net Balance (Debit - Credit)</td>
                        <td colspan="2" class="balance"
                            style="color: {{ ($totalCredit - $totalDebit) == 0 ? 'green' : 'red' }};">
                            {{ number_format($totalCredit - $totalDebit, 2) }}
                        </td>
                    </tr>
                @elseif($trialBalanceData['layout'] === 'single_column')
                    <tr style="font-weight:bold">
                        <th>ACCOUNT NAME</th>
                        <th>ACCOUNT CODE</th>
                        <th style="text-align: right">BALANCE</th>
                    </tr>
                    @php
                        $totalDebit = 0;
                        $totalCredit = 0;
                    @endphp
                    @foreach($trialBalanceData['data'] as $class => $accounts)
                        @foreach($accounts as $account)
                            @if(floatval($account->sum) != 0)
                                <tr>
                                    <td>{{ $account->account }}</td>
                                    <td class="account-code">{{ $account->account_code }}</td>
                                    <td class="balance">
                                        @if($account->nature === 'credit')
                                            ({{ number_format(abs(floatval($account->sum)), 2) }})
                                            @php $totalCredit += abs(floatval($account->sum)); @endphp
                                        @else
                                            {{ number_format(abs(floatval($account->sum)), 2) }}
                                            @php $totalDebit += abs(floatval($account->sum)); @endphp
                                        @endif
                                    </td>
                                </tr>
                            @endif
                        @endforeach
                    @endforeach
                    <tr style="font-weight: bold">
                        <td colspan="2" style="text-align: right;">Net Balance (Debit - Credit)</td>
                        <td class="balance"
                            style="color: {{ ($totalDebit - $totalCredit) == 0 ? 'green' : 'red' }};">
                            {{ number_format($totalDebit - $totalCredit, 2) }}
                        </td>
                    </tr>
                @else
                    <tr style="font-weight:bold">
                        <th rowspan="2">ACCOUNT NAME</th>
                        <th rowspan="2">ACCOUNT CODE</th>
                        <th colspan="2">OPENING BALANCES</th>
                        <th colspan="2">CURRENT YEAR CHANGES</th>
                        <th colspan="2">CLOSING BALANCES</th>
                        <th rowspan="2">DIFFERENCE</th>
                    </tr>
                    <tr style="font-weight:bold">
                        <th>DR</th>
                        <th>CR</th>
                        <th>DR</th>
                        <th>CR</th>
                        <th>DR</th>
                        <th>CR</th>
                    </tr>
                    
                    @php
                        $totalOpeningDr = 0;
                        $totalOpeningCr = 0;
                        $totalChangeDr = 0;
                        $totalChangeCr = 0;
                        $totalClosingDr = 0;
                        $totalClosingCr = 0;
                        $totalDiff = 0;
                    @endphp
                    
                    @foreach($trialBalanceData['data'] as $class => $accounts)
                        @foreach($accounts as $account)
                            @php
                                $openingDr = floatval($account->opening_debit);
                                $openingCr = floatval($account->opening_credit);
                                $changeDr  = floatval($account->change_debit);
                                $changeCr  = floatval($account->change_credit);
                                $closingDr = floatval($account->closing_debit);
                                $closingCr = floatval($account->closing_credit);
                
                                $openingDiff = $openingDr - $openingCr;
                                $changeDiff = $changeDr - $changeCr;
                                $closingDiff = $closingDr - $closingCr;
                                $difference = $closingDiff;
                
                                $totalOpeningDr += $openingDiff > 0 ? $openingDiff : 0;
                                $totalOpeningCr += $openingDiff < 0 ? abs($openingDiff) : 0;
                
                                $totalChangeDr += $changeDiff > 0 ? $changeDiff : 0;
                                $totalChangeCr += $changeDiff < 0 ? abs($changeDiff) : 0;
                
                                $totalClosingDr += $closingDiff > 0 ? $closingDiff : 0;
                                $totalClosingCr += $closingDiff < 0 ? abs($closingDiff) : 0;
                
                                $totalDiff += $difference;
                            @endphp
                
                            @if($openingDiff != 0 || $changeDiff != 0 || $closingDiff != 0)
                                <tr>
                                    <td>{{ $account->account }}</td>
                                    <td class="account-code">{{ $account->account_code }}</td>
                
                                    <td class="balance">{{ $openingDiff > 0 ? number_format(abs($openingDiff), 2) : '-' }}</td>
                                    <td class="balance">{{ $openingDiff < 0 ? number_format(abs($openingDiff), 2) : '-' }}</td>
                
                                    <td class="balance">{{ $changeDiff > 0 ? number_format(abs($changeDiff), 2) : '-' }}</td>
                                    <td class="balance">{{ $changeDiff < 0 ? number_format(abs($changeDiff), 2) : '-' }}</td>
                
                                    <td class="balance">{{ $closingDiff > 0 ? number_format(abs($closingDiff), 2) : '-' }}</td>
                                    <td class="balance">{{ $closingDiff < 0 ? number_format(abs($closingDiff), 2) : '-' }}</td>
                
                                    <td class="balance">
                                        {{ $difference != 0 ? number_format(abs($difference), 2) : '-' }}
                                    </td>
                                </tr>
                            @endif
                        @endforeach
                    @endforeach
                    
                    <tr style="font-weight: bold">
                        <td colspan="2" style="text-align: right;">TOTAL</td>
                        <td class="balance">{{ number_format($totalOpeningDr, 2) }}</td>
                        <td class="balance">{{ number_format($totalOpeningCr, 2) }}</td>
                        <td class="balance">{{ number_format($totalChangeDr, 2) }}</td>
                        <td class="balance">{{ number_format($totalChangeCr, 2) }}</td>
                        <td class="balance">{{ number_format($totalClosingDr, 2) }}</td>
                        <td class="balance">{{ number_format($totalClosingCr, 2) }}</td>
                        <td class="balance">
                            {{ $totalDiff != 0 ? number_format(abs($totalDiff), 2) : '-' }}
                        </td>
                    </tr>
                @endif
            </table>
        </div>
    </div>
</body>
</html> 