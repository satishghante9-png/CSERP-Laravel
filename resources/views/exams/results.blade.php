@extends('layouts.app')
@section('title', 'Results')
@section('content')
<x-page-header :title="'Results – '.$exam->name" icon="trophy" :subtitle="$results->count().' students · Pass: '.$results->where('result_status', 'pass')->count().' · ATKT: '.$results->where('result_status', 'atkt')->count().' · Fail: '.$results->where('result_status', 'fail')->count()">
    <a href="{{ route('exams.results', [$exam, 'format' => 'pdf']) }}" target="_blank" class="btn btn-outline-danger"><i class="bi bi-file-pdf"></i> PDF</a>
    <a href="{{ route('exams.results', [$exam, 'format' => 'xlsx']) }}" class="btn btn-outline-success"><i class="bi bi-file-excel"></i> Excel</a>
    <a href="{{ route('exams.show', $exam) }}" class="btn btn-light">Back</a>
</x-page-header>
<div class="card"><div class="table-responsive"><table class="table table-hover">
    <thead><tr><th>Rank</th><th>Roll</th><th>Student</th><th>Marks</th><th>%</th><th>Grade</th><th>SGPA</th><th>Result</th><th>Published</th><th></th></tr></thead>
    <tbody>@forelse ($results as $r)
        <tr><td class="fw-bold">{{ $r->rank ?? '-' }}</td><td>{{ $r->student?->roll_no }}</td><td>{{ $r->student?->full_name }}</td><td>{{ $r->total_marks + 0 }} / {{ $r->max_marks + 0 }}</td>
            <td>{{ $r->percentage }}</td><td>{{ $r->grade }}</td><td>{{ $r->sgpa }}</td>
            <td>{!! status_badge(strtoupper($r->result_status), $r->result_status === 'pass' ? 'success' : ($r->result_status === 'atkt' ? 'warning' : 'danger')) !!}</td>
            <td>{!! $r->is_published ? '<i class="bi bi-check-circle-fill text-success"></i>' : '-' !!}</td>
            <td class="table-actions"><a href="{{ route('exams.marksheet', [$exam, $r->student_id]) }}" target="_blank" class="btn btn-sm btn-outline-danger" title="Mark sheet"><i class="bi bi-file-pdf"></i></a></td></tr>
    @empty <x-empty colspan="10" message="Results not computed yet." /> @endforelse</tbody></table></div></div>
@endsection
