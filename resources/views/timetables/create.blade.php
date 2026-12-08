@extends('layouts.app')
@section('title', 'New Timetable')
@section('content')
<x-page-header title="New Timetable" icon="table"><a href="{{ route('timetables.index') }}" class="btn btn-light">Back</a></x-page-header>
@if (! active_college_id())<x-require-college />@endif
<form method="POST" action="{{ route('timetables.store') }}" class="card"><div class="card-body">@csrf
    <div class="row g-3">
        <x-input name="name" label="Timetable Name" value="Regular Timetable" required />
        <x-select name="academic_year_id" label="Academic Year" :options="$years->pluck('name', 'id')" :value="$years->firstWhere('is_current', true)?->id" required />
        <x-select name="class_id" label="Class" :options="$classes->mapWithKeys(fn ($c) => [$c->id => $c->name.' ('.$c->academicYear?->name.')'])" required id="tt_class" />
        <x-select name="division_id" label="Division" :options="[]" data-depends="#tt_class" :data-source="route('masters.options', 'divisions').'?parent='" placeholder="All divisions" />
        <x-input name="effective_from" label="Effective From" type="date" :value="now()->toDateString()" />
    </div><button class="btn btn-primary mt-3">Create &amp; Add Periods</button></div></form>
@endsection
