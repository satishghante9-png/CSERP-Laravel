@extends('layouts.app')
@section('title', 'Admission Applications')
@section('content')
<x-page-header title="Admission Applications" icon="person-plus" :subtitle="$applications->total().' application(s)'">
    @if (can_access('admissions.manage'))<a href="{{ route('admissions.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>New Application</a>@endif
    @if (can_access('reports.view'))<a href="{{ route('reports.show', ['admissions'] + request()->query()) }}" class="btn btn-light"><i class="bi bi-file-earmark-bar-graph me-1"></i>Report</a>@endif
</x-page-header>
<div class="d-flex flex-wrap gap-2 mb-3">
    <a href="{{ route('admissions.index') }}" class="btn btn-sm {{ request('status') ? 'btn-light' : 'btn-navy' }}">All <span class="badge bg-white text-dark">{{ $counts->sum() }}</span></a>
    @foreach (\App\Models\AdmissionApplication::STATUSES as $s => [$label, $color])
        <a href="{{ route('admissions.index', ['status' => $s]) }}" class="btn btn-sm {{ request('status') === $s ? 'btn-'.$color : 'btn-light' }}">{{ $label }} <span class="badge bg-secondary">{{ $counts[$s] ?? 0 }}</span></a>
    @endforeach
</div>
<form class="filter-bar row g-2 align-items-end">
    <input type="hidden" name="status" value="{{ request('status') }}">
    <div class="col-md-3"><label class="form-label">Search</label><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="App no, name, mobile"></div>
    <div class="col-md-3"><label class="form-label">Course</label><select name="course_id" class="form-select" data-autosubmit><option value="">All</option>
        @foreach ($courses as $c)<option value="{{ $c->id }}" @selected(request('course_id') == $c->id)>{{ $c->code }} – {{ $c->name }}</option>@endforeach</select></div>
    <div class="col-md-2"><label class="form-label">Year</label><select name="academic_year_id" class="form-select" data-autosubmit><option value="">All</option>
        @foreach ($years as $y)<option value="{{ $y->id }}" @selected(request('academic_year_id') == $y->id)>{{ $y->name }}</option>@endforeach</select></div>
    <div class="col-md-2"><label class="form-label">Mode</label><select name="mode" class="form-select" data-autosubmit><option value="">All</option><option value="online" @selected(request('mode') === 'online')>Online</option><option value="offline" @selected(request('mode') === 'offline')>Offline</option></select></div>
    <div class="col-auto"><button class="btn btn-navy"><i class="bi bi-search"></i></button></div>
</form>
<div class="card"><div class="table-responsive"><table class="table table-hover">
    <thead><tr><th>Application No</th><th>Applicant</th><th>Course</th><th>Year</th><th>%</th><th>Mode</th><th>Date</th><th>Status</th><th></th></tr></thead>
    <tbody>@forelse ($applications as $a)
        <tr><td class="fw-semibold">{{ $a->application_no }}</td><td>{{ $a->full_name }}<div class="small text-muted">{{ $a->phone }}</div></td>
            <td>{{ $a->course?->code }}</td><td>{{ $a->academicYear?->name }}</td><td>{{ $a->percentage }}</td><td>{{ ucfirst($a->mode) }}</td>
            <td class="small">{{ $a->created_at->format('d-m-Y') }}</td><td><span class="badge bg-{{ $a->statusColor() }}">{{ $a->statusLabel() }}</span></td>
            <td class="table-actions"><a href="{{ route('admissions.show', $a) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a></td></tr>
    @empty <x-empty colspan="9" /> @endforelse</tbody></table></div>
    @if ($applications->hasPages())<div class="card-footer bg-white">{{ $applications->links() }}</div>@endif</div>
@endsection
