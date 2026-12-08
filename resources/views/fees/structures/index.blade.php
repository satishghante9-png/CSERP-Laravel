@extends('layouts.app')
@section('title', 'Fee Structures')
@section('content')
<x-page-header title="Fee Structures" icon="diagram-3" subtitle="Course-wise fee heads and installments">
    @if (can_access('fees.manage'))<a href="{{ route('fees.structures.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>New Structure</a>@endif
</x-page-header>
<form class="filter-bar row g-2 align-items-end">
    <div class="col-md-3"><label class="form-label">Course</label><select name="course_id" class="form-select" data-autosubmit><option value="">All</option>@foreach ($courses as $c)<option value="{{ $c->id }}" @selected(request('course_id') == $c->id)>{{ $c->code }} – {{ $c->name }}</option>@endforeach</select></div>
    <div class="col-md-3"><label class="form-label">Academic Year</label><select name="academic_year_id" class="form-select" data-autosubmit><option value="">All</option>@foreach ($years as $y)<option value="{{ $y->id }}" @selected(request('academic_year_id') == $y->id)>{{ $y->name }}</option>@endforeach</select></div>
</form>
<div class="card"><div class="table-responsive"><table class="table table-hover">
    <thead><tr><th>Name</th><th>Course</th><th>Year of Study</th><th>Category</th><th>Academic Year</th><th class="text-end">Total</th><th>Invoices</th><th>Status</th><th></th></tr></thead>
    <tbody>@forelse ($structures as $s)
        <tr><td class="fw-semibold">{{ $s->name }}</td><td>{{ $s->course?->code }}</td><td>Year {{ $s->year_no }}</td><td>{{ $s->student_category ?? 'All' }}</td><td>{{ $s->academicYear?->name }}</td>
            <td class="text-end">{{ money($s->total_amount) }}</td><td>{{ $s->invoices_count }}</td><td>{!! status_badge($s->is_active ? 'active' : 'inactive') !!}</td>
            <td class="table-actions"><a href="{{ route('fees.structures.show', $s) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a>
                @if (can_access('fees.manage'))<a href="{{ route('fees.structures.edit', $s) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a>
                    @unless ($s->invoices_count)<x-delete-button :action="route('fees.structures.destroy', $s)" />@endunless @endif</td></tr>
    @empty <x-empty colspan="9" /> @endforelse</tbody></table></div><div class="card-footer bg-white">{{ $structures->links() }}</div></div>
@endsection
