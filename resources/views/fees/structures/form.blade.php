@extends('layouts.app')
@section('title', $structure->exists ? 'Edit Fee Structure' : 'New Fee Structure')
@section('content')
<x-page-header :title="$structure->exists ? 'Edit Fee Structure' : 'New Fee Structure'" icon="diagram-3"><a href="{{ route('fees.structures.index') }}" class="btn btn-light">Back</a></x-page-header>
@if (! $structure->exists && ! active_college_id())<x-require-college />@endif
@php($itemAmounts = $structure->exists ? $structure->items->pluck('amount', 'fee_category_id') : collect())
@php($inst = old('installments', $structure->exists ? $structure->installments->map(fn ($i) => ['name' => $i->name, 'due_date' => $i->due_date?->format('Y-m-d'), 'amount' => $i->amount + 0])->all() : []))
<form method="POST" action="{{ $structure->exists ? route('fees.structures.update', $structure) : route('fees.structures.store') }}">@csrf @if ($structure->exists) @method('PUT') @endif
<div class="card mb-3"><div class="card-header">Structure Details</div><div class="card-body"><div class="row g-3">
    <x-input name="name" label="Structure Name" :value="$structure->name" required col="col-md-6" placeholder="e.g. B.Com First Year 2026-27" />
    <x-select name="academic_year_id" label="Academic Year" :options="$years" :value="$structure->academic_year_id" required col="col-md-3" />
    <x-select name="course_id" label="Course" :options="$courses" :value="$structure->course_id" required col="col-md-3" />
    <x-input name="year_no" label="Year of Study" type="number" min="1" max="6" :value="$structure->year_no" required col="col-md-2" />
    <x-select name="student_category" label="Student Category" :options="$studentCategories" :value="$structure->student_category" placeholder="All categories" col="col-md-3" />
    <div class="col-md-3 d-flex align-items-end"><div class="form-check form-switch"><input type="hidden" name="is_active" value="0"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" @checked(old('is_active', $structure->is_active))><label class="form-check-label" for="is_active">Active</label></div></div>
</div></div></div>
<div class="row g-3">
<div class="col-lg-6"><div class="card h-100"><div class="card-header">Fee Heads</div><div class="card-body">
    @if ($categories->isEmpty())<div class="alert alert-warning mb-0">No fee categories yet. Create them under <a href="{{ route('masters.index', 'fee-categories') }}">Masters › Fee Categories</a>.</div>@endif
    <table class="table table-sm align-middle mb-0">@foreach ($categories as $cat)
        <tr><td>{{ $cat->name }} <span class="text-muted small">({{ $cat->code }})</span></td>
            <td style="width:170px"><div class="input-group input-group-sm"><span class="input-group-text">₹</span><input type="number" step="0.01" min="0" name="items[{{ $cat->id }}]" value="{{ old('items.'.$cat->id, isset($itemAmounts[$cat->id]) ? $itemAmounts[$cat->id] + 0 : '') }}" class="form-control fee-item"></div></td></tr>
    @endforeach
    <tr class="table-light"><th>Total</th><th id="fee-total">₹ 0</th></tr></table>
    @error('items')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
</div></div></div>
<div class="col-lg-6"><div class="card h-100"><div class="card-header">Installments <span class="text-muted small">(optional – must add up to the total)</span></div><div class="card-body">
    <table class="table table-sm mb-0"><thead><tr><th>Name</th><th>Due Date</th><th>Amount</th></tr></thead><tbody>
    @for ($i = 0; $i < 4; $i++)
        <tr><td><input name="installments[{{ $i }}][name]" value="{{ $inst[$i]['name'] ?? '' }}" class="form-control form-control-sm" placeholder="Installment {{ $i + 1 }}"></td>
            <td><input type="date" name="installments[{{ $i }}][due_date]" value="{{ $inst[$i]['due_date'] ?? '' }}" class="form-control form-control-sm"></td>
            <td><input type="number" step="0.01" min="0" name="installments[{{ $i }}][amount]" value="{{ $inst[$i]['amount'] ?? '' }}" class="form-control form-control-sm"></td></tr>
    @endfor</tbody></table>
    @error('installments')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
</div></div></div>
</div>
<button class="btn btn-primary mt-3"><i class="bi bi-save me-1"></i>Save Structure</button>
</form>
@push('scripts')
<script>
(function () {
    const fmt = new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'INR' });
    const calc = () => { let t = 0; document.querySelectorAll('.fee-item').forEach(i => t += parseFloat(i.value) || 0); document.getElementById('fee-total').textContent = fmt.format(t); };
    document.querySelectorAll('.fee-item').forEach(i => i.addEventListener('input', calc)); calc();
})();
</script>
@endpush
@endsection
