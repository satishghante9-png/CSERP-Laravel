@extends('layouts.app')
@section('title', $tt->name)
@section('content')
@php($edit = can_access('academic.manage'))
<x-page-header :title="$tt->name" icon="table" :subtitle="$tt->schoolClass?->name.($tt->division ? ' – Division '.$tt->division->name : '').' · '.$tt->academicYear?->name">
    <button onclick="window.print()" class="btn btn-light"><i class="bi bi-printer"></i> Print</button><a href="{{ route('timetables.index') }}" class="btn btn-light">Back</a>
</x-page-header>
<form method="POST" action="{{ route('timetables.update', $tt) }}">@csrf @method('PUT')
<div class="card"><div class="table-responsive"><table class="table table-bordered align-top mb-0">
    <thead><tr><th>Day</th>@for ($p = 1; $p <= $periods; $p++)<th class="text-center">Period {{ $p }}</th>@endfor</tr></thead>
    <tbody>@foreach ($days as $d => $dayName)
        <tr><th class="bg-light">{{ $dayName }}</th>
        @for ($p = 1; $p <= $periods; $p++)
            @php($e = $grid[$d.'-'.$p] ?? null)
            <td style="min-width:170px">
            @if ($edit)
                <select name="entries[{{ $d }}][{{ $p }}][subject_id]" class="form-select form-select-sm mb-1"><option value="">— Free —</option>@foreach ($subjects as $s)<option value="{{ $s->id }}" @selected($e?->subject_id === $s->id)>{{ $s->name }}</option>@endforeach</select>
                <select name="entries[{{ $d }}][{{ $p }}][employee_id]" class="form-select form-select-sm mb-1"><option value="">Teacher</option>@foreach ($teachers as $t)<option value="{{ $t->id }}" @selected($e?->employee_id === $t->id)>{{ $t->full_name }}</option>@endforeach</select>
                <div class="d-flex gap-1"><input type="time" name="entries[{{ $d }}][{{ $p }}][start_time]" value="{{ $e?->start_time ? substr($e->start_time, 0, 5) : '' }}" class="form-control form-control-sm">
                    <input type="time" name="entries[{{ $d }}][{{ $p }}][end_time]" value="{{ $e?->end_time ? substr($e->end_time, 0, 5) : '' }}" class="form-control form-control-sm"></div>
                <input name="entries[{{ $d }}][{{ $p }}][room]" value="{{ $e?->room }}" class="form-control form-control-sm mt-1" placeholder="Room">
            @elseif ($e)
                <div class="fw-semibold">{{ $e->subject?->name }}</div><div class="small">{{ $e->employee?->full_name }}</div><div class="small text-muted">{{ substr($e->start_time ?? '', 0, 5) }}-{{ substr($e->end_time ?? '', 0, 5) }} {{ $e->room }}</div>
            @endif
            </td>
        @endfor</tr>
    @endforeach</tbody></table></div></div>
@if ($edit)<button class="btn btn-primary mt-3"><i class="bi bi-check2 me-1"></i>Save Timetable</button>@endif
</form>
@endsection
