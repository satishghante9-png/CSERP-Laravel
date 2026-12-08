@extends('layouts.app')
@section('title', 'Timetables')
@section('content')
<x-page-header title="Timetables" icon="table">@if (can_access('academic.manage'))<a href="{{ route('timetables.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>New Timetable</a>@endif</x-page-header>
<div class="card"><div class="table-responsive"><table class="table table-hover">
    <thead><tr><th>Name</th><th>Class</th><th>Division</th><th>Year</th><th>Periods</th><th>Effective</th><th class="text-end">Actions</th></tr></thead>
    <tbody>@forelse ($timetables as $t)
        <tr><td class="fw-semibold">{{ $t->name }}</td><td>{{ $t->schoolClass?->name }}</td><td>{{ $t->division?->name ?? 'All' }}</td><td>{{ $t->academicYear?->name }}</td><td>{{ $t->entries_count }}</td>
            <td>{{ $t->effective_from?->format('d-m-Y') }}</td><td class="table-actions"><a href="{{ route('timetables.show', $t) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-grid-3x3"></i></a>
            @if (can_access('academic.manage'))<x-delete-button :action="route('timetables.destroy', $t)" />@endif</td></tr>
    @empty <x-empty colspan="7" /> @endforelse</tbody></table></div><div class="card-footer bg-white">{{ $timetables->links() }}</div></div>
@endsection
