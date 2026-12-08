@extends('layouts.app')
@section('title', 'My Profile')
@section('content')
<x-page-header :title="'Welcome, '.$s->first_name" icon="person-circle" :subtitle="$s->college?->name" />
<div class="row g-3 mb-3">
    <div class="col-md-4"><x-stat label="Fees Due" :value="money($due)" icon="cash-coin" :color="$due > 0 ? 'red' : 'green'" :href="route('portal.fees')" /></div>
    <div class="col-md-4"><x-stat label="Attendance" :value="$attendance !== null ? $attendance.'%' : 'N/A'" icon="calendar-check" :color="$attendance !== null && $attendance < 75 ? 'amber' : 'teal'" :href="route('portal.attendance')" /></div>
    <div class="col-md-4"><x-stat label="Latest Result" :value="$latestResult ? strtoupper($latestResult->result_status).' · '.$latestResult->percentage.'%' : 'Not published'" icon="trophy" color="navy" :sub="$latestResult?->examination?->name" :href="route('portal.results')" /></div>
</div>
<div class="row g-3">
<div class="col-lg-4"><div class="card"><div class="card-body text-center">
    @if ($s->photo)<img src="{{ route('files.studentPhoto', $s) }}" class="rounded-circle mb-2" style="width:120px;height:120px;object-fit:cover" alt="">@endif
    <h5 class="mb-0">{{ $s->full_name }}</h5><div class="text-muted">{{ $s->course?->name }}</div><div class="small">{{ $s->schoolClass?->name }} {{ $s->division ? '· Div '.$s->division->name : '' }} {{ $s->roll_no ? '· Roll '.$s->roll_no : '' }}</div>
    <div class="mt-2">{!! status_badge($s->status, $s->statusColor()) !!}</div>
</div></div></div>
<div class="col-lg-8"><div class="card"><div class="card-header">My Details</div><table class="table mb-0">
    <tr><td class="text-muted w-25">Admission No</td><td>{{ $s->admission_no }}</td><td class="text-muted w-25">Student ID</td><td>{{ $s->student_uid }}</td></tr>
    <tr><td class="text-muted">Date of Birth</td><td>{{ $s->dob?->format('d-m-Y') }}</td><td class="text-muted">Gender</td><td>{{ ucfirst($s->gender) }}</td></tr>
    <tr><td class="text-muted">Email</td><td>{{ $s->email }}</td><td class="text-muted">Mobile</td><td>{{ $s->phone }}</td></tr>
    <tr><td class="text-muted">Category</td><td>{{ $s->category }}</td><td class="text-muted">Blood Group</td><td>{{ $s->blood_group }}</td></tr>
    <tr><td class="text-muted">Father</td><td>{{ $s->father?->name }}</td><td class="text-muted">Mother</td><td>{{ $s->mother?->name }}</td></tr>
    <tr><td class="text-muted">Academic Year</td><td>{{ $s->academicYear?->name }}</td><td class="text-muted">Admitted on</td><td>{{ $s->admission_date?->format('d-m-Y') }}</td></tr>
    <tr><td class="text-muted">Address</td><td colspan="3">{{ $s->permanentAddress?->address_line }} {{ $s->permanentAddress?->city }} {{ $s->permanentAddress?->pincode }}</td></tr>
</table><div class="card-footer bg-white small text-muted">To correct any detail, please contact the college office.</div></div></div>
</div>
@endsection
