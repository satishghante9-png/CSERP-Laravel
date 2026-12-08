@extends('layouts.app')
@section('title', $student->exists ? 'Edit Student' : 'Add Student')
@section('content')
@php($father = $student->exists ? $student->parents->firstWhere('relation', 'father') : null)
@php($mother = $student->exists ? $student->parents->firstWhere('relation', 'mother') : null)
@php($guardian = $student->exists ? $student->parents->firstWhere('relation', 'guardian') : null)
@php($addr = $student->exists ? $student->addresses->firstWhere('type', 'permanent') : null)
<x-page-header :title="$student->exists ? 'Edit – '.$student->full_name : 'Add Student (Direct Registration)'" icon="person-plus">
    <a href="{{ $student->exists ? route('students.show', $student) : route('students.index') }}" class="btn btn-light"><i class="bi bi-arrow-left"></i> Back</a>
</x-page-header>
@if (! $student->exists)<div class="alert alert-info small"><i class="bi bi-info-circle me-1"></i>Use this form for students who do not go through the admission workflow (e.g. lateral entry / data migration). Normal admissions should use <a href="{{ route('admissions.create') }}">New Application</a>.</div>@endif
@if (! $student->exists && ! active_college_id())<x-require-college />@endif
<form method="POST" enctype="multipart/form-data" action="{{ $student->exists ? route('students.update', $student) : route('students.store') }}" class="card"><div class="card-body">
    @csrf @if ($student->exists) @method('PUT') @endif
    <div class="section-title mt-0">Academic Details</div>
    <div class="row g-3">
        <x-select name="course_id" label="Course" :options="$courses" :value="$student->course_id" required col="col-md-4" id="course_id" />
        <x-select name="academic_year_id" label="Academic Year" :options="$years" :value="$student->academic_year_id ?? $currentYear" required col="col-md-2" />
        <x-select name="class_id" label="Class" :options="[]" :value="$student->class_id" col="col-md-2" id="class_id" data-depends="#course_id" :data-source="route('masters.options', 'classes').'?parent='" />
        <x-select name="division_id" label="Division" :options="[]" :value="$student->division_id" col="col-md-2" data-depends="#class_id" :data-source="route('masters.options', 'divisions').'?parent='" />
        <x-input name="roll_no" label="Roll No" :value="$student->roll_no" col="col-md-2" />
        <x-select name="campus_id" label="Campus" :options="$campuses" :value="$student->campus_id" col="col-md-3" />
        <x-input name="admission_date" label="Admission Date" type="date" :value="$student->admission_date?->format('Y-m-d')" required col="col-md-3" />
    </div>
    <div class="section-title">Personal Information</div>
    <div class="row g-3">
        <x-input name="first_name" label="First Name" :value="$student->first_name" required col="col-md-4" />
        <x-input name="middle_name" label="Middle Name" :value="$student->middle_name" col="col-md-4" />
        <x-input name="last_name" label="Surname" :value="$student->last_name" col="col-md-4" />
        <x-select name="gender" label="Gender" :options="['male' => 'Male', 'female' => 'Female', 'other' => 'Other']" :value="$student->gender" required col="col-md-3" />
        <x-input name="dob" label="Date of Birth" type="date" :value="$student->dob?->format('Y-m-d')" required col="col-md-3" />
        <x-select name="category" label="Category" :options="array_combine(\App\Models\AdmissionApplication::CATEGORIES, \App\Models\AdmissionApplication::CATEGORIES)" :value="$student->category" required col="col-md-3" />
        <x-input name="blood_group" label="Blood Group" :value="$student->blood_group" col="col-md-3" />
        <x-input name="phone" label="Mobile" :value="$student->phone" col="col-md-3" />
        <x-input name="email" label="Email" type="email" :value="$student->email" col="col-md-3" />
        <x-input name="aadhaar_no" label="Aadhaar" :value="$student->aadhaar_no" col="col-md-3" />
        <x-input name="religion" label="Religion" :value="$student->religion" col="col-md-3" />
        <x-input name="nationality" label="Nationality" :value="$student->nationality" required col="col-md-3" />
        <div class="col-md-3"><label class="form-label">Photo</label><input type="file" name="photo" accept=".jpg,.jpeg,.png" class="form-control"></div>
    </div>
    <div class="section-title">Parents / Guardian</div>
    <div class="row g-3">
        <x-input name="father_name" label="Father's Name" :value="$father?->name" col="col-md-4" />
        <x-input name="father_phone" label="Father's Mobile" :value="$father?->phone" col="col-md-4" />
        <x-input name="father_occupation" label="Father's Occupation" :value="$father?->occupation" col="col-md-4" />
        <x-input name="mother_name" label="Mother's Name" :value="$mother?->name" col="col-md-4" />
        <x-input name="mother_phone" label="Mother's Mobile" :value="$mother?->phone" col="col-md-4" />
        <x-input name="annual_income" label="Annual Income (₹)" type="number" :value="$father?->annual_income" col="col-md-4" />
        <x-input name="guardian_name" label="Local Guardian" :value="$guardian?->name" col="col-md-4" />
        <x-input name="guardian_phone" label="Guardian Mobile" :value="$guardian?->phone" col="col-md-4" />
    </div>
    <div class="section-title">Permanent Address</div>
    <div class="row g-3">
        <x-textarea name="address" label="Address" :value="$addr?->address_line" col="col-md-6" rows="2" />
        <x-input name="city" label="City" :value="$addr?->city" col="col-md-2" />
        <x-input name="district" label="District" :value="$addr?->district" col="col-md-2" />
        <x-input name="state" label="State" :value="$addr?->state" col="col-md-2" />
        <x-input name="pincode" label="PIN" :value="$addr?->pincode" col="col-md-2" />
    </div>
    <button class="btn btn-primary mt-4"><i class="bi bi-check2 me-1"></i>Save Student</button>
</div></form>
@endsection
