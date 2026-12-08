@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
<x-page-header title="Dashboard" icon="speedometer2" :subtitle="'Welcome, '.auth()->user()->name.' — '.now()->format('l, d F Y')">
    @if (can_access('fees.collect'))<a href="{{ route('fees.collect.search') }}" class="btn btn-primary"><i class="bi bi-cash-coin me-1"></i>Collect Fee</a>@endif
    @if (can_access('admissions.manage'))<a href="{{ route('admissions.create') }}" class="btn btn-navy"><i class="bi bi-person-plus me-1"></i>New Admission</a>@endif
</x-page-header>

<div class="row g-3 mb-3">
    <div class="col-sm-6 col-xl-3"><x-stat label="Total Active Students" :value="number_format($stats['students'])" icon="people-fill" color="navy" :href="can_access('students.view') ? route('students.index') : null" /></div>
    <div class="col-sm-6 col-xl-3"><x-stat label="New Applications (this month)" :value="number_format($stats['new_admissions'])" icon="person-plus-fill" color="teal" :sub="$stats['admitted_month'].' admitted this month'" /></div>
    <div class="col-sm-6 col-xl-3"><x-stat label="Fee Collected (this month)" :value="money($stats['fee_month'])" icon="cash-stack" color="green" :sub="'Today: '.money($stats['fee_today'])" /></div>
    <div class="col-sm-6 col-xl-3"><x-stat label="Pending Fees" :value="money($stats['pending_fees'])" icon="hourglass-split" color="red" :href="can_access(['fees.view','fees.collect']) ? route('fees.outstanding') : null" /></div>
    <div class="col-sm-6 col-xl-3"><x-stat label="Colleges" :value="$stats['colleges']" icon="buildings" color="cyan" :sub="$stats['departments'].' departments · '.$stats['courses'].' courses'" /></div>
    <div class="col-sm-6 col-xl-3"><x-stat label="Staff" :value="$stats['staff']" icon="person-workspace" color="violet" :sub="$stats['teaching'].' teaching · '.($stats['staff'] - $stats['teaching']).' non-teaching'" /></div>
    <div class="col-sm-6 col-xl-3"><x-stat label="Student Attendance Today" :value="$stats['student_att_pct'] !== null ? $stats['student_att_pct'].'%' : 'Not marked'" icon="calendar-check" color="amber" /></div>
    <div class="col-sm-6 col-xl-3"><x-stat label="Staff Attendance Today" :value="$stats['staff_att_pct'] !== null ? $stats['staff_att_pct'].'%' : 'Not marked'" icon="person-check" color="teal" /></div>
</div>

@if ($stats['pending_docs'] || $stats['pending_eligibility'] || $stats['pending_principal'] || $stats['pending_leaves'])
<div class="card mb-3"><div class="card-body d-flex flex-wrap gap-3 align-items-center">
    <strong class="text-navy"><i class="bi bi-list-check me-1"></i>Pending work:</strong>
    @if (can_access('documents.verify') && $stats['pending_docs'])<a href="{{ route('verification.documents') }}" class="btn btn-sm btn-outline-warning">{{ $stats['pending_docs'] }} documents to verify</a>@endif
    @if (can_access('eligibility.verify') && $stats['pending_eligibility'])<a href="{{ route('verification.eligibility') }}" class="btn btn-sm btn-outline-info">{{ $stats['pending_eligibility'] }} eligibility checks</a>@endif
    @if (can_access('admissions.approve') && $stats['pending_principal'])<a href="{{ route('verification.principal') }}" class="btn btn-sm btn-outline-primary">{{ $stats['pending_principal'] }} awaiting principal approval</a>@endif
    @if (can_access('leaves.approve') && $stats['pending_leaves'])<a href="{{ route('leaves.index') }}" class="btn btn-sm btn-outline-secondary">{{ $stats['pending_leaves'] }} leave requests</a>@endif
</div></div>
@endif

<div class="row g-3 mb-3">
    <div class="col-lg-8"><div class="card h-100"><div class="card-header">Admissions &amp; Fee Collection – last 12 months</div>
        <div class="card-body"><canvas id="trendChart" height="110"></canvas></div></div></div>
    <div class="col-lg-4"><div class="card h-100"><div class="card-header">Students by Course</div>
        <div class="card-body">@if ($byCourse->isEmpty())<x-empty message="No students yet." />@else<canvas id="courseChart" height="220"></canvas>@endif</div></div></div>
</div>

<div class="row g-3">
    <div class="col-lg-4"><div class="card h-100"><div class="card-header">Application Status</div>
        <div class="card-body">@if ($byStatus->isEmpty())<x-empty message="No applications yet." />@else<canvas id="statusChart" height="220"></canvas>@endif</div></div></div>
    <div class="col-lg-4"><div class="card h-100"><div class="card-header d-flex justify-content-between">Recent Fee Payments
            @if (can_access('fees.view'))<a href="{{ route('fees.payments.index') }}" class="small">All</a>@endif</div>
        <ul class="list-group list-group-flush">
            @forelse ($recentPayments as $p)
                <li class="list-group-item d-flex justify-content-between"><div><div class="fw-semibold small">{{ $p->student?->full_name }}</div>
                    <div class="text-muted" style="font-size:.75rem">{{ $p->receipt?->receipt_no }} · {{ $p->payment_date->format('d-m-Y') }}</div></div>
                    <span class="fw-semibold text-success">{{ money($p->amount) }}</span></li>
            @empty <li class="list-group-item"><x-empty message="No payments yet." /></li> @endforelse
        </ul></div></div>
    <div class="col-lg-4"><div class="card h-100"><div class="card-header d-flex justify-content-between">Notifications
            <a href="{{ route('notifications.index') }}" class="small">All</a></div>
        <ul class="list-group list-group-flush">
            @forelse ($notifications as $n)
                <li class="list-group-item"><div class="fw-semibold small"><i class="bi bi-dot text-{{ $n->type }}"></i>{{ $n->title }}</div>
                    <div class="text-muted small text-truncate">{{ $n->message }}</div><div class="text-muted" style="font-size:.7rem">{{ $n->created_at->diffForHumans() }}</div></li>
            @empty <li class="list-group-item"><x-empty message="No notifications." icon="bell" /></li> @endforelse
        </ul></div></div>
</div>

@if (can_access('admissions.view') && $recentApplications->count())
<div class="card mt-3"><div class="card-header">Recent Applications</div>
    <div class="table-responsive"><table class="table table-hover">
        <thead><tr><th>Application No</th><th>Name</th><th>Course</th><th>Mode</th><th>Status</th><th></th></tr></thead>
        <tbody>@foreach ($recentApplications as $a)
            <tr><td>{{ $a->application_no }}</td><td>{{ $a->full_name }}</td><td>{{ $a->course?->name }}</td><td>{{ ucfirst($a->mode) }}</td>
                <td><span class="badge bg-{{ $a->statusColor() }}">{{ $a->statusLabel() }}</span></td>
                <td class="table-actions"><a href="{{ route('admissions.show', $a) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a></td></tr>
        @endforeach</tbody></table></div></div>
@endif
@endsection

@push('scripts')
<script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>
<script>
    const palette = ['#0D9488', '#172554', '#164E63', '#F59E0B', '#16A34A', '#DC2626', '#8b5cf6', '#0891b2', '#64748b', '#db2777'];
    new Chart(document.getElementById('trendChart'), {
        data: { labels: @json($charts['labels']), datasets: [
            { type: 'bar', label: 'Applications', data: @json($charts['admissions']), backgroundColor: '#172554', borderRadius: 4, yAxisID: 'y' },
            { type: 'line', label: 'Fee Collection (₹)', data: @json($charts['fees']), borderColor: '#0D9488', backgroundColor: 'rgba(13,148,136,.15)', fill: true, tension: .35, yAxisID: 'y1' }
        ] },
        options: { responsive: true, interaction: { mode: 'index', intersect: false },
            scales: { y: { beginAtZero: true, title: { display: true, text: 'Applications' }, ticks: { precision: 0 } },
                      y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false }, title: { display: true, text: '₹' } } } }
    });
    @if ($byCourse->isNotEmpty())
    new Chart(document.getElementById('courseChart'), { type: 'doughnut',
        data: { labels: @json($byCourse->pluck('label')), datasets: [{ data: @json($byCourse->pluck('value')), backgroundColor: palette }] },
        options: { plugins: { legend: { position: 'bottom' } } } });
    @endif
    @if ($byStatus->isNotEmpty())
    new Chart(document.getElementById('statusChart'), { type: 'bar',
        data: { labels: @json($byStatus->keys()->map(fn ($s) => ucwords(str_replace('_', ' ', $s)))), datasets: [{ label: 'Applications', data: @json($byStatus->values()), backgroundColor: palette }] },
        options: { indexAxis: 'y', plugins: { legend: { display: false } }, scales: { x: { ticks: { precision: 0 } } } } });
    @endif
</script>
@endpush
