@extends('layouts.app')
@section('title', 'Students')
@section('content')
<x-page-header title="Students" icon="people" :subtitle="$students->total().' student(s)'">
    @if (can_access('students.manage'))<a href="{{ route('students.create') }}" class="btn btn-primary"><i class="bi bi-person-plus me-1"></i>Add Student</a>@endif
    @if (can_access('reports.view'))<a href="{{ route('reports.show', ['student-register'] + request()->query()) }}" class="btn btn-light"><i class="bi bi-file-earmark-spreadsheet me-1"></i>Student Register</a>@endif
</x-page-header>
<form class="filter-bar row g-2 align-items-end">
    <div class="col-md-3"><label class="form-label">Search</label><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Name, admission no, ID, mobile"></div>
    <div class="col-md-2"><label class="form-label">Course</label><select name="course_id" class="form-select" data-autosubmit><option value="">All</option>
        @foreach ($courses as $c)<option value="{{ $c->id }}" @selected(request('course_id') == $c->id)>{{ $c->code }}</option>@endforeach</select></div>
    <div class="col-md-2"><label class="form-label">Class</label><select name="class_id" class="form-select" data-autosubmit><option value="">All</option>
        @foreach ($classes as $c)<option value="{{ $c->id }}" @selected(request('class_id') == $c->id)>{{ $c->name }} ({{ $c->academicYear?->name }})</option>@endforeach</select></div>
    <div class="col-md-2"><label class="form-label">Category</label><select name="category" class="form-select" data-autosubmit><option value="">All</option>
        @foreach (\App\Models\AdmissionApplication::CATEGORIES as $c)<option @selected(request('category') === $c)>{{ $c }}</option>@endforeach</select></div>
    <div class="col-md-2"><label class="form-label">Status</label><select name="status" class="form-select" data-autosubmit>
        @foreach (array_keys(\App\Models\Student::STATUSES) as $s)<option value="{{ $s }}" @selected(request('status', 'active') === $s)>{{ ucwords(str_replace('_', ' ', $s)) }}</option>@endforeach</select></div>
    <div class="col-auto"><button class="btn btn-navy"><i class="bi bi-search"></i></button></div>
</form>
<div class="card"><div class="table-responsive"><table class="table table-hover">
    <thead><tr><th>Admission No</th><th>Student ID</th><th>Name</th><th>Course / Class</th><th>Roll</th><th>Mobile</th><th>Category</th><th>Status</th><th></th></tr></thead>
    <tbody>@forelse ($students as $s)
        <tr><td class="fw-semibold">{{ $s->admission_no }}</td><td class="small">{{ $s->student_uid }}</td><td>{{ $s->full_name }}</td>
            <td>{{ $s->course?->code }}<div class="small text-muted">{{ $s->schoolClass?->name }} {{ $s->division ? '- '.$s->division->name : '' }}</div></td>
            <td>{{ $s->roll_no }}</td><td>{{ $s->phone }}</td><td>{{ $s->category }}</td><td>{!! status_badge($s->status, $s->statusColor()) !!}</td>
            <td class="table-actions"><a href="{{ route('students.show', $s) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a>
                @if (can_access('students.manage'))<a href="{{ route('students.edit', $s) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a>@endif</td></tr>
    @empty <x-empty colspan="9" /> @endforelse</tbody></table></div>
    @if ($students->hasPages())<div class="card-footer bg-white">{{ $students->links() }}</div>@endif</div>
@endsection
