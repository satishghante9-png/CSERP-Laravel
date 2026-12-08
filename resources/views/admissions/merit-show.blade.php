@extends('layouts.app')
@section('title', $list->name)
@section('content')
<x-page-header :title="$list->name" icon="list-ol" :subtitle="$list->course?->name.' · '.$list->academicYear?->name.' · '.$list->entries->count().' applicants'">
    <a href="{{ route('admissions.merit.show', [$list, 'format' => 'pdf']) }}" target="_blank" class="btn btn-outline-danger"><i class="bi bi-file-pdf me-1"></i>PDF</a>
    <a href="{{ route('admissions.merit.show', [$list, 'format' => 'xlsx']) }}" class="btn btn-outline-success"><i class="bi bi-file-excel me-1"></i>Excel</a>
    <a href="{{ route('admissions.merit.index') }}" class="btn btn-light">Back</a>
</x-page-header>
<div class="card"><div class="table-responsive"><table class="table table-hover">
    <thead><tr><th>Rank</th><th>Application No</th><th>Name</th><th>Category</th><th>Gender</th><th>Percentage</th><th>Merit Score</th><th>Status</th></tr></thead>
    <tbody>@foreach ($list->entries as $e)
        <tr><td class="fw-bold">{{ $e->rank }}</td><td><a href="{{ route('admissions.show', $e->application_id) }}">{{ $e->application?->application_no }}</a></td>
            <td>{{ $e->application?->full_name }}</td><td>{{ $e->application?->category }}</td><td>{{ ucfirst($e->application?->gender) }}</td>
            <td>{{ $e->application?->percentage }}</td><td>{{ $e->score }}</td><td><span class="badge bg-{{ $e->application?->statusColor() }}">{{ $e->application?->statusLabel() }}</span></td></tr>
    @endforeach</tbody></table></div></div>
@endsection
