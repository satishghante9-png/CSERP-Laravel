@extends('pdf.layout')
@section('title', 'Application '.$app->application_no)
@section('content')
<div class="title">Admission Application Form</div>
<table class="kv" style="width:100%">
    <tr><td class="k">Application No</td><td class="bold">{{ $app->application_no }}</td><td class="k">Date</td><td>{{ $app->created_at->format('d-m-Y') }}</td></tr>
    <tr><td class="k">Course</td><td>{{ $app->course?->name }}</td><td class="k">Academic Year</td><td>{{ $app->academicYear?->name }}</td></tr>
    <tr><td class="k">Name</td><td class="bold">{{ $app->full_name }}</td><td class="k">Gender / DOB</td><td>{{ ucfirst($app->gender) }} / {{ $app->dob?->format('d-m-Y') }}</td></tr>
    <tr><td class="k">Category</td><td>{{ $app->category }}</td><td class="k">Mobile</td><td>{{ $app->phone }}</td></tr>
    <tr><td class="k">Email</td><td>{{ $app->email }}</td><td class="k">Nationality</td><td>{{ $app->nationality }}</td></tr>
    <tr><td class="k">Father's Name</td><td>{{ $app->father_name }}</td><td class="k">Mother's Name</td><td>{{ $app->mother_name }}</td></tr>
    <tr><td class="k">Address</td><td colspan="3">{{ $app->address }}, {{ $app->city }}, {{ $app->state }} - {{ $app->pincode }}</td></tr>
    <tr><td class="k">Qualification</td><td>{{ $app->previous_qualification }} ({{ $app->passing_year }})</td><td class="k">Percentage</td><td class="bold">{{ $app->percentage }}%</td></tr>
    <tr><td class="k">Institution / Board</td><td colspan="3">{{ $app->previous_institution }} / {{ $app->board_university }}</td></tr>
    <tr><td class="k">Status</td><td colspan="3" class="bold">{{ $app->statusLabel() }}</td></tr>
</table>
<p class="bold" style="margin-top:12px">Documents submitted</p>
<table class="grid"><tr><th>Document</th><th>Version</th><th>Status</th></tr>
    @foreach ($app->currentDocuments() as $d)<tr><td>{{ \App\Models\AdmissionApplication::DOCUMENT_TYPES[$d->document_type] ?? $d->document_type }}</td><td>v{{ $d->version }}</td><td>{{ ucfirst($d->status) }}</td></tr>@endforeach</table>
<table class="sign"><tr><td><span class="line">Applicant</span></td><td><span class="line">Admission Officer</span></td><td><span class="line">Principal</span></td></tr></table>
@endsection
