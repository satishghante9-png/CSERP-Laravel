@extends('layouts.app')
@section('title', 'Reports')
@section('content')
<x-page-header title="Reports" icon="bar-chart-line" subtitle="Every report can be viewed on screen, printed as PDF or downloaded as Excel" />
@foreach ($groups as $group => $reports)
    <h6 class="text-uppercase text-muted small fw-bold mt-3 mb-2">{{ $group }}</h6>
    <div class="row g-3">
    @foreach ($reports as $key => $r)
        <div class="col-md-6 col-xl-4"><a href="{{ route('reports.show', $key) }}" class="card report-card text-decoration-none h-100"><div class="card-body d-flex align-items-center gap-3">
            <div class="stat-icon bg-grad-{{ $r[2] === 'reports.financial' ? 'teal' : 'navy' }}"><i class="bi bi-{{ $r[4] }}"></i></div>
            <div><div class="fw-semibold text-dark">{{ $r[0] }}</div><div class="small text-muted"><i class="bi bi-file-pdf"></i> PDF · <i class="bi bi-file-excel"></i> Excel</div></div>
        </div></a></div>
    @endforeach
    </div>
@endforeach
@endsection
