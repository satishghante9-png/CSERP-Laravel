@extends('layouts.app')
@section('title', 'Certificate Preview')
@section('content')
<x-page-header :title="'Preview – '.$type->name" icon="eye" :subtitle="$student->full_name.' · '.$student->admission_no"><a href="{{ route('certificates.create', ['student_id' => $student->id]) }}" class="btn btn-light">Back</a></x-page-header>
<form method="POST" action="{{ route('certificates.store') }}" data-confirm="Issue this certificate? A certificate number will be generated." data-confirm-color="success">@csrf
    <input type="hidden" name="student_id" value="{{ $student->id }}"><input type="hidden" name="certificate_type_id" value="{{ $type->id }}">
    @foreach (['purpose', 'conduct', 'reason', 'remarks'] as $k)@isset($extra[$k])<input type="hidden" name="{{ $k }}" value="{{ $extra[$k] }}">@endisset @endforeach
    @isset($extra['leaving_date'])<input type="hidden" name="leaving_date" value="{{ \Illuminate\Support\Carbon::createFromFormat('d-m-Y', $extra['leaving_date'])->format('Y-m-d') }}">@endisset
    <div class="card mb-3"><div class="card-header">Certificate text <span class="text-muted small">(you may correct the wording before issuing)</span></div><div class="card-body">
        <textarea name="content" class="form-control" rows="14" style="font-family: Georgia, serif">{{ $content }}</textarea>
    </div></div>
    @if ($type->code === 'leaving' && $student->status === 'active')
        <div class="form-check mb-3"><input type="checkbox" name="mark_left" value="1" class="form-check-input" id="mark_left" checked><label for="mark_left" class="form-check-label">Mark the student as <strong>Left</strong> and disable the student login</label></div>
    @endif
    <button class="btn btn-success"><i class="bi bi-patch-check me-1"></i>Issue Certificate</button>
</form>
@endsection
