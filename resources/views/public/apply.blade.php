@extends('layouts.public')
@section('title', 'Online Admission Application')
@section('body')
@include('public._header')
<div class="container py-4" style="max-width:1100px">
    <h3 class="fw-bold text-navy">Online Admission Application</h3>
    @if ($instructions)<div class="alert alert-info small"><i class="bi bi-info-circle me-1"></i>{{ $instructions }}</div>@endif
    @if ($errors->any())<div class="alert alert-danger"><strong>Please correct the following:</strong><ul class="mb-0 small">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
    @if ($colleges->isEmpty())
        <div class="alert alert-warning">Online admissions are currently closed.</div>
    @else
    <form method="POST" action="{{ route('apply.submit') }}" enctype="multipart/form-data" class="card"><div class="card-body p-4">
        @csrf
        @php($app = new \App\Models\AdmissionApplication(old() ? [] : ['nationality' => 'Indian', 'state' => 'Maharashtra']))
        <div class="section-title mt-0">College &amp; Course</div>
        <div class="row g-3">
            <x-select name="college_id" label="College" :options="$colleges->mapWithKeys(fn ($c) => [$c->id => $c->name])" required col="col-md-6" id="college_id" />
            <div class="col-md-6"><label class="form-label required" for="course_id">Course</label>
                <select name="course_id" id="course_id" class="form-select @error('course_id') is-invalid @enderror" required data-selected="{{ old('course_id') }}"><option value="">Select college first</option></select>
                @error('course_id')<div class="invalid-feedback">{{ $message }}</div>@enderror<div class="form-text" id="yearInfo"></div></div>
        </div>
        @include('admissions._fields', ['public' => true])
        @include('admissions._documents')
        <div class="form-check mt-4"><input class="form-check-input @error('declaration') is-invalid @enderror" type="checkbox" name="declaration" value="1" id="declaration" required>
            <label class="form-check-label" for="declaration">I declare that the information given above is true and correct. I understand that admission may be cancelled if any information is found false.</label></div>
        <button class="btn btn-primary btn-lg mt-3"><i class="bi bi-send me-1"></i>Submit Application</button>
    </div></form>
    @endif
</div>
@include('public._footer')
@endsection
@push('scripts')
<script>
(function () {
    const college = document.getElementById('college_id'), course = document.getElementById('course_id'), info = document.getElementById('yearInfo');
    if (!college) return;
    const load = () => {
        course.innerHTML = '<option value="">Loading…</option>';
        if (!college.value) { course.innerHTML = '<option value="">Select college first</option>'; return; }
        fetch('{{ route('apply.courses') }}?college_id=' + college.value, { headers: { Accept: 'application/json' } }).then(r => r.json()).then(d => {
            course.innerHTML = '<option value="">-- Select course --</option>';
            d.courses.forEach(c => { const o = new Option(c.name + ' (min ' + c.min_eligibility_percent + '%)', c.id); if (String(c.id) === course.dataset.selected) o.selected = true; course.add(o); });
            info.textContent = d.year ? 'Academic year: ' + d.year.name : 'Admissions not open';
        });
    };
    college.addEventListener('change', load);
    if (college.value) load();
    document.querySelector('form').addEventListener('submit', e => { e.target.querySelector('button[type=submit],button:not([type])').disabled = true; document.getElementById('cs-loader').classList.add('show'); });
})();
</script>
@endpush
