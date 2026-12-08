@extends('layouts.app')
@section('title', 'Staff')
@section('content')
<x-page-header title="Staff / Employees" icon="person-badge">
    @if (can_access('hr.manage'))<a href="{{ route('employees.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Add Employee</a>@endif
</x-page-header>
<form class="filter-bar row g-2 align-items-end">
    <div class="col-md-3"><label class="form-label">Search</label><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Code, name, phone"></div>
    <div class="col-md-3"><label class="form-label">Department</label><select name="department_id" class="form-select" data-autosubmit><option value="">All</option>@foreach ($departments as $id => $n)<option value="{{ $id }}" @selected(request('department_id') == $id)>{{ $n }}</option>@endforeach</select></div>
    <div class="col-md-2"><label class="form-label">Type</label><select name="staff_type" class="form-select" data-autosubmit><option value="">All</option><option value="teaching" @selected(request('staff_type') === 'teaching')>Teaching</option><option value="non-teaching" @selected(request('staff_type') === 'non-teaching')>Non-teaching</option></select></div>
    <div class="col-md-2"><label class="form-label">Status</label><select name="status" class="form-select" data-autosubmit>@foreach (['' => 'Active', 'resigned' => 'Resigned', 'retired' => 'Retired', 'terminated' => 'Terminated'] as $k => $v)<option value="{{ $k }}" @selected(request('status', '') === $k)>{{ $v }}</option>@endforeach</select></div>
    <div class="col-md-2"><button class="btn btn-primary w-100"><i class="bi bi-search"></i> Search</button></div>
</form>
<div class="card"><div class="table-responsive"><table class="table table-hover">
    <thead><tr><th>Code</th><th>Name</th><th>Department</th><th>Designation</th><th>Type</th><th>Phone</th><th>Login</th><th>Status</th><th></th></tr></thead>
    <tbody>@forelse ($employees as $e)
        <tr><td>{{ $e->employee_code }}</td><td class="fw-semibold">{{ $e->full_name }}</td><td>{{ $e->department?->name }}</td><td>{{ $e->designation?->name }}</td><td>{{ ucfirst($e->staff_type) }}</td><td>{{ $e->phone }}</td>
            <td>{!! $e->user ? '<i class="bi bi-check-circle-fill text-success"></i>' : '<span class="text-muted">-</span>' !!}</td><td>{!! status_badge($e->status) !!}</td>
            <td class="table-actions"><a href="{{ route('employees.show', $e) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a>
                @if (can_access('hr.manage'))<a href="{{ route('employees.edit', $e) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a>@endif</td></tr>
    @empty <x-empty colspan="9" /> @endforelse</tbody></table></div><div class="card-footer bg-white">{{ $employees->links() }}</div></div>
@endsection
