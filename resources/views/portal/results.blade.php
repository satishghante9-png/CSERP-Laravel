@extends('layouts.app')
@section('title', 'My Results')
@section('content')
<x-page-header title="My Results" icon="trophy" />
<div class="card"><div class="table-responsive"><table class="table mb-0">
    <thead><tr><th>Examination</th><th>Marks</th><th>%</th><th>Grade</th><th>SGPA</th><th>Result</th><th>Rank</th><th></th></tr></thead>
    <tbody>@forelse ($results as $r)
        <tr><td class="fw-semibold">{{ $r->examination?->name }}</td><td>{{ $r->total_marks + 0 }} / {{ $r->max_marks + 0 }}</td><td>{{ $r->percentage }}</td><td>{{ $r->grade }}</td><td>{{ $r->sgpa }}</td>
            <td>{!! status_badge(strtoupper($r->result_status), $r->result_status === 'pass' ? 'success' : ($r->result_status === 'atkt' ? 'warning' : 'danger')) !!}</td><td>{{ $r->rank ?? '-' }}</td>
            <td><a href="{{ route('exams.marksheet', [$r->examination_id, $s->id]) }}" target="_blank" class="btn btn-sm btn-outline-danger"><i class="bi bi-file-pdf"></i> Mark Sheet</a></td></tr>
    @empty <x-empty colspan="8" message="No results have been published yet." /> @endforelse</tbody></table></div></div>
@endsection
