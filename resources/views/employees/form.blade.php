@extends('layouts.app')
@section('title', $e->exists ? 'Edit Employee' : 'Add Employee')
@section('content')
<x-page-header :title="$e->exists ? 'Edit Employee – '.$e->full_name : 'Add Employee'" icon="person-badge"><a href="{{ $e->exists ? route('employees.show', $e) : route('employees.index') }}" class="btn btn-light">Back</a></x-page-header>
@if (! $e->exists && ! active_college_id())<x-require-college />@endif
<form method="POST" action="{{ $e->exists ? route('employees.update', $e) : route('employees.store') }}" enctype="multipart/form-data">@csrf @if ($e->exists) @method('PUT') @endif
<div class="card mb-3"><div class="card-header">Personal Details</div><div class="card-body"><div class="row g-3">
    <x-input name="employee_code" label="Employee Code" :value="$e->employee_code" col="col-md-3" help="Leave blank to auto-generate" />
    <x-input name="first_name" label="First Name" :value="$e->first_name" required col="col-md-3" />
    <x-input name="last_name" label="Last Name" :value="$e->last_name" col="col-md-3" />
    <x-select name="gender" label="Gender" :options="['male' => 'Male', 'female' => 'Female', 'other' => 'Other']" :value="$e->gender" col="col-md-3" />
    <x-input name="dob" label="Date of Birth" type="date" :value="$e->dob?->format('Y-m-d')" col="col-md-3" />
    <x-input name="phone" label="Mobile" :value="$e->phone" col="col-md-3" />
    <x-input name="email" label="Email" type="email" :value="$e->email" col="col-md-3" />
    <x-input name="qualification" label="Qualification" :value="$e->qualification" col="col-md-3" />
    <x-input name="address" label="Address" :value="$e->address" col="col-md-9" />
    <div class="col-md-3"><label class="form-label">Photo (JPG/PNG)</label><input type="file" name="photo" accept="image/jpeg,image/png" class="form-control @error('photo') is-invalid @enderror">@error('photo')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
</div></div></div>
<div class="card mb-3"><div class="card-header">Employment</div><div class="card-body"><div class="row g-3">
    <x-select name="department_id" label="Department" :options="$departments" :value="$e->department_id" col="col-md-3" />
    <x-select name="designation_id" label="Designation" :options="$designations" :value="$e->designation_id" col="col-md-3" />
    <x-select name="campus_id" label="Campus" :options="$campuses" :value="$e->campus_id" col="col-md-3" />
    <x-input name="joining_date" label="Joining Date" type="date" :value="$e->joining_date?->format('Y-m-d')" col="col-md-3" />
    <x-select name="staff_type" label="Staff Type" :options="['teaching' => 'Teaching', 'non-teaching' => 'Non-teaching']" :value="$e->staff_type" :placeholder="false" required col="col-md-3" />
    <x-select name="employment_type" label="Employment Type" :options="['permanent' => 'Permanent', 'contract' => 'Contract', 'visiting' => 'Visiting']" :value="$e->employment_type" :placeholder="false" required col="col-md-3" />
    <x-input name="experience_years" label="Experience (years)" type="number" step="0.5" :value="$e->experience_years + 0" col="col-md-3" />
    <x-select name="status" label="Status" :options="['active' => 'Active', 'resigned' => 'Resigned', 'retired' => 'Retired', 'terminated' => 'Terminated']" :value="$e->status" :placeholder="false" required col="col-md-3" />
</div></div></div>
<div class="card mb-3"><div class="card-header">Bank &amp; Tax</div><div class="card-body"><div class="row g-3">
    <x-input name="pan_no" label="PAN" :value="$e->pan_no" col="col-md-3" />
    <x-input name="bank_name" label="Bank Name" :value="$e->bank_name" col="col-md-3" />
    <x-input name="bank_account_no" label="Account No" :value="$e->bank_account_no" col="col-md-3" />
    <x-input name="ifsc_code" label="IFSC" :value="$e->ifsc_code" col="col-md-3" />
</div></div></div>
<button class="btn btn-primary"><i class="bi bi-save me-1"></i>Save Employee</button>
</form>
@endsection
