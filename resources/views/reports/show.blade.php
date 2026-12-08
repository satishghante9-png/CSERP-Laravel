@extends('layouts.app')
@section('title', $title)
@section('content')
<x-page-header :title="$title" icon="file-earmark-bar-graph" :subtitle="$subtitle">
    <a href="{{ request()->fullUrlWithQuery(['format' => 'pdf']) }}" target="_blank" class="btn btn-outline-danger"><i class="bi bi-file-pdf"></i> PDF</a>
    <a href="{{ request()->fullUrlWithQuery(['format' => 'xlsx']) }}" class="btn btn-outline-success"><i class="bi bi-file-excel"></i> Excel</a>
    <a href="{{ route('reports.index') }}" class="btn btn-light">All Reports</a>
</x-page-header>
@if ($filters)
<form class="filter-bar row g-2 align-items-end">
    @foreach ($filters as $f)
        @switch($f)
            @case('from')<div class="col-md-2"><label class="form-label">From</label><input type="date" name="from" value="{{ request('from', now()->startOfMonth()->format('Y-m-d')) }}" class="form-control"></div>@break
            @case('to')<div class="col-md-2"><label class="form-label">To</label><input type="date" name="to" value="{{ request('to', now()->format('Y-m-d')) }}" class="form-control"></div>@break
            @case('month')<div class="col-md-2"><label class="form-label">Month</label><input type="month" name="month" value="{{ request('month', now()->format('Y-m')) }}" class="form-control"></div>@break
            @case('overdue')<div class="col-md-2"><div class="form-check mt-4"><input type="checkbox" name="overdue" value="1" id="f_overdue" class="form-check-input" @checked(request('overdue'))><label for="f_overdue" class="form-check-label">Overdue only</label></div></div>@break
            @case('status')
                @php($statuses = $key === 'admissions' ? collect(\App\Models\AdmissionApplication::STATUSES)->mapWithKeys(fn ($v, $k) => [is_int($k) ? $v : $k => is_array($v) ? ($v[0] ?? $k) : ucwords(str_replace('_', ' ', is_int($k) ? $v : $k))]) : ($key === 'staff' ? collect(['active' => 'Active', 'resigned' => 'Resigned', 'retired' => 'Retired', 'terminated' => 'Terminated']) : collect(\App\Models\Student::STATUSES)->mapWithKeys(fn ($v, $k) => [is_int($k) ? $v : $k => ucwords(str_replace('_', ' ', is_int($k) ? $v : $k))])))
                <div class="col-md-2"><label class="form-label">Status</label><select name="status" class="form-select"><option value="">All</option>@foreach ($statuses as $k => $v)<option value="{{ $k }}" @selected(request('status') === (string) $k)>{{ $v }}</option>@endforeach</select></div>@break
            @default
                @php($labels = ['academic_year_id' => 'Academic Year', 'course_id' => 'Course', 'class_id' => 'Class', 'department_id' => 'Department', 'examination_id' => 'Examination', 'mode' => 'Payment Mode'])
                <div class="col-md-3"><label class="form-label">{{ $labels[$f] ?? $f }}</label><select name="{{ $f }}" class="form-select"><option value="">{{ in_array($f, ['class_id', 'examination_id']) ? '-- Select --' : 'All' }}</option>@foreach ($options[$f] ?? [] as $id => $n)<option value="{{ $id }}" @selected(request($f) == $id)>{{ $n }}</option>@endforeach</select></div>
        @endswitch
    @endforeach
    <div class="col-md-2"><button class="btn btn-primary w-100"><i class="bi bi-funnel"></i> Show</button></div>
</form>
@endif
<div class="card"><div class="table-responsive"><table class="table table-sm table-hover mb-0">
    <thead><tr>@foreach ($columns as $i => $c)<th class="{{ in_array($i, $money) ? 'text-end' : '' }}">{{ $c }}</th>@endforeach</tr></thead>
    <tbody>@forelse ($rows as $row)
        <tr>@foreach ($row as $i => $v)<td class="{{ in_array($i, $money) ? 'text-end' : '' }}">{{ $v }}</td>@endforeach</tr>
    @empty <x-empty :colspan="count($columns)" /> @endforelse
    @if ($totals)<tr class="table-light fw-bold">@foreach ($totals as $i => $v)<td class="{{ in_array($i, $money) ? 'text-end' : '' }}">{{ $v }}</td>@endforeach</tr>@endif
    </tbody></table></div>
    <div class="card-footer bg-white small text-muted">{{ count($rows) }} rows</div></div>
@endsection
