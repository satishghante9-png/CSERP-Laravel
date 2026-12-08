@extends('layouts.app')
@section('title', $exam->exists ? 'Edit Examination' : 'New Examination')
@section('content')
<x-page-header :title="$exam->exists ? 'Edit Examination' : 'New Examination'" icon="journal-plus"><a href="{{ route('exams.index') }}" class="btn btn-light">Back</a></x-page-header>
@if (! $exam->exists && ! active_college_id())<x-require-college />@endif
<form method="POST" action="{{ $exam->exists ? route('exams.update', $exam) : route('exams.store') }}" class="card"><div class="card-body">@csrf @if ($exam->exists) @method('PUT') @endif
    <div class="row g-3">
        <x-input name="name" label="Examination Name" :value="$exam->name" required col="col-md-6" />
        <x-select name="exam_type" label="Type" :options="['internal' => 'Internal Assessment', 'semester' => 'Semester Exam', 'practical' => 'Practical Exam', 'final' => 'Final / Annual']" :value="$exam->exam_type" required col="col-md-3" />
        <x-select name="academic_year_id" label="Academic Year" :options="$years" :value="$exam->academic_year_id ?? $currentYear" required col="col-md-3" />
        <x-select name="course_id" label="Course" :options="$courses" :value="$exam->course_id" required col="col-md-4" id="exam_course" />
        <x-select name="semester_id" label="Semester" :options="[]" :value="$exam->semester_id" col="col-md-4" data-depends="#exam_course" :data-source="route('masters.options', 'semesters').'?parent='" />
        <x-select name="class_id" label="Class (blank = all classes of course)" :options="[]" :value="$exam->class_id" col="col-md-4" data-depends="#exam_course" :data-source="route('masters.options', 'classes').'?parent='" />
        <x-input name="start_date" label="Start Date" type="date" :value="$exam->start_date?->format('Y-m-d')" col="col-md-3" />
        <x-input name="end_date" label="End Date" type="date" :value="$exam->end_date?->format('Y-m-d')" col="col-md-3" />
    </div><button class="btn btn-primary mt-3">Save</button></div></form>
@endsection
