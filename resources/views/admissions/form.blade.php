@extends('layouts.app')
@section('title', $app->exists ? 'Edit Application' : 'New Admission Application')
@section('content')
<x-page-header :title="$app->exists ? 'Edit Application '.$app->application_no : 'New Admission Application (Offline)'" icon="person-plus">
    <a href="{{ $app->exists ? route('admissions.show', $app) : route('admissions.index') }}" class="btn btn-light"><i class="bi bi-arrow-left"></i> Back</a>
</x-page-header>
@if (! $app->exists && ! active_college_id())<x-require-college />@endif
<form method="POST" enctype="multipart/form-data" action="{{ $app->exists ? route('admissions.update', $app) : route('admissions.store') }}" class="card"><div class="card-body">
    @csrf @if ($app->exists) @method('PUT') @endif
    <div class="section-title mt-0">Course Applied For</div>
    <div class="row g-3">
        <x-select name="course_id" label="Course" :options="$courses" :value="$app->course_id" required col="col-md-5" />
        <x-select name="academic_year_id" label="Academic Year" :options="$years" :value="$app->academic_year_id ?? $currentYear" required col="col-md-4" />
        <x-select name="campus_id" label="Campus" :options="$campuses" :value="$app->campus_id" col="col-md-3" />
    </div>
    @include('admissions._fields', ['public' => false])
    @unless ($app->exists) @include('admissions._documents') @endunless
    <div class="mt-4"><button class="btn btn-primary"><i class="bi bi-check2 me-1"></i>{{ $app->exists ? 'Update Application' : 'Submit Application' }}</button></div>
</div></form>
@endsection
