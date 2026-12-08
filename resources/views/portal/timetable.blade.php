@extends('layouts.app')
@section('title', 'My Timetable')
@section('content')
<x-page-header title="My Timetable" icon="table" :subtitle="$tt?->name"><button onclick="window.print()" class="btn btn-light"><i class="bi bi-printer"></i> Print</button></x-page-header>
@if (! $tt)
    <div class="card"><div class="card-body"><x-empty message="Your class timetable has not been published yet." /></div></div>
@else
<div class="card"><div class="table-responsive"><table class="table table-bordered mb-0">
    <thead><tr><th>Day</th>@for ($p = 1; $p <= $periods; $p++)<th class="text-center">Period {{ $p }}</th>@endfor</tr></thead>
    <tbody>@foreach ($days as $d => $dayName)
        <tr class="{{ now()->dayOfWeekIso === $d ? 'table-info' : '' }}"><th class="bg-light">{{ $dayName }}</th>
        @for ($p = 1; $p <= $periods; $p++)
            @php($e = $grid[$d.'-'.$p] ?? null)
            <td>@if ($e)<div class="fw-semibold">{{ $e->subject?->name }}</div><div class="small">{{ $e->employee?->full_name }}</div><div class="small text-muted">{{ substr($e->start_time ?? '', 0, 5) }}{{ $e->end_time ? '-'.substr($e->end_time, 0, 5) : '' }} {{ $e->room }}</div>@endif</td>
        @endfor</tr>
    @endforeach</tbody></table></div></div>
@endif
@endsection
