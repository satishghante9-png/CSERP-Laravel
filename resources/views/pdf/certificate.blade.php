@extends('pdf.layout')
@section('title', $c->type?->name)
@push('pdf-styles')
<style>
    .cert-body { font-family: "DejaVu Serif", serif; font-size: 13px; line-height: 1.9; margin: 18px 14px; text-align: justify; }
    .cert-meta { width: 100%; font-size: 10.5px; }
    .cert-border { border: 3px double #172554; padding: 14px 18px; min-height: 560px; position: relative; }
    .void { position: absolute; top: 220px; left: 90px; font-size: 80px; color: rgba(220, 38, 38, .25); transform: rotate(-25deg); font-weight: bold; }
</style>
@endpush
@section('content')
<div class="cert-border">
    @if ($c->status === 'cancelled')<div class="void">CANCELLED</div>@endif
    <table class="cert-meta"><tr><td>No: <strong>{{ $c->certificate_no }}</strong></td><td class="right">Date: <strong>{{ $c->issue_date?->format('d-m-Y') }}</strong></td></tr></table>
    <div class="title" style="font-size:18px; margin-top:16px">{{ $c->type?->name }}</div>
    <div class="cert-body">{!! nl2br(e($c->content)) !!}</div>
    <table class="sign"><tr><td><span class="line">Prepared by</span></td><td><span class="line">Office Seal</span></td><td><span class="line">{{ setting('certificate_signatory', 'Principal', $c->college_id) }}</span></td></tr></table>
</div>
@endsection
