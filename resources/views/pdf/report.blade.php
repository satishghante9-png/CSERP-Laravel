@extends('pdf.layout')
@section('title', $title)
@section('content')
<div class="title">{{ $title }}</div>
@if (! empty($subtitle))<p class="center small">{{ $subtitle }}</p>@endif
<table class="grid">
    <tr>@foreach ($columns as $c)<th>{{ $c }}</th>@endforeach</tr>
    @forelse ($rows as $row)
        <tr>@foreach (array_values((array) $row) as $v)<td>{{ $v }}</td>@endforeach</tr>
    @empty
        <tr><td colspan="{{ count($columns) }}" class="center muted">No records found.</td></tr>
    @endforelse
    @if (! empty($totals))<tr>@foreach ($totals as $t)<td class="bold">{{ $t }}</td>@endforeach</tr>@endif
</table>
@if (! empty($footer))<p class="bold">{{ $footer }}</p>@endif
<p class="small muted">Printed by {{ auth()->user()?->name }} on {{ now()->format('d-m-Y h:i A') }}</p>
@endsection
