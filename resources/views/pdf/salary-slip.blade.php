@extends('pdf.layout')
@section('title', 'Salary Slip')
@section('content')
@php($e = $r->employee)
<div class="title">Salary Slip – {{ $r->period_label }}</div>
<table class="kv" style="width:100%">
    <tr><td class="k">Employee</td><td class="bold">{{ $e?->full_name }}</td><td class="k">Employee Code</td><td>{{ $e?->employee_code }}</td></tr>
    <tr><td class="k">Designation</td><td>{{ $e?->designation?->name }}</td><td class="k">Department</td><td>{{ $e?->department?->name }}</td></tr>
    <tr><td class="k">PAN</td><td>{{ $e?->pan_no }}</td><td class="k">Bank A/c</td><td>{{ $e?->bank_name }} {{ $e?->bank_account_no ? 'XXXX'.substr($e->bank_account_no, -4) : '' }}</td></tr>
    <tr><td class="k">Working Days</td><td>{{ $r->working_days + 0 }}</td><td class="k">Paid Days</td><td>{{ $r->paid_days + 0 }}</td></tr>
</table><br>
<table class="grid"><tr><th>Earnings</th><th class="right">Amount</th><th>Deductions</th><th class="right">Amount</th></tr>
    <tr><td>Basic</td><td class="right">{{ money($r->basic) }}</td><td>Provident Fund</td><td class="right">{{ money($r->pf) }}</td></tr>
    <tr><td>Dearness Allowance</td><td class="right">{{ money($r->da) }}</td><td>Professional Tax</td><td class="right">{{ money($r->professional_tax) }}</td></tr>
    <tr><td>House Rent Allowance</td><td class="right">{{ money($r->hra) }}</td><td>TDS</td><td class="right">{{ money($r->tds) }}</td></tr>
    <tr><td>Travel Allowance</td><td class="right">{{ money($r->ta) }}</td><td>Other Deductions</td><td class="right">{{ money($r->other_deductions) }}</td></tr>
    <tr><td>Other Allowances</td><td class="right">{{ money($r->other_allowances) }}</td><td></td><td></td></tr>
    <tr><td class="bold">Gross Earnings</td><td class="right bold">{{ money($r->gross_salary) }}</td><td class="bold">Total Deductions</td><td class="right bold">{{ money($r->total_deductions) }}</td></tr>
</table>
<p style="font-size:13px" class="bold">Net Pay: {{ money($r->net_salary) }}</p>
<p>In words: {{ \App\Support\NumberToWords::rupees((float) $r->net_salary) }}</p>
<p class="small muted">Status: {{ strtoupper($r->status) }} @if ($r->paid_on) · Paid on {{ $r->paid_on->format('d-m-Y') }} by {{ $r->payment_mode }} @endif</p>
<table class="sign"><tr><td><span class="line">Employee</span></td><td></td><td><span class="line">Accounts / HR</span></td></tr></table>
<p class="small muted center">This is a computer generated salary slip.</p>
@endsection
