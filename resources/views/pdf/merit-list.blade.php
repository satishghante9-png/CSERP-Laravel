@extends('pdf.layout')
@section('title', $list->name)
@section('content')
<div class="title">{{ $list->name }}</div>
<p class="center">{{ $list->course?->name }} · Academic Year {{ $list->academicYear?->name }} · Generated {{ $list->created_at->format('d-m-Y') }}</p>
<table class="grid"><tr><th>Rank</th><th>Application No</th><th>Name</th><th>Category</th><th>Gender</th><th class="right">%</th><th class="right">Score</th></tr>
@foreach ($list->entries as $e)<tr><td>{{ $e->rank }}</td><td>{{ $e->application?->application_no }}</td><td>{{ $e->application?->full_name }}</td><td>{{ $e->application?->category }}</td>
    <td>{{ ucfirst($e->application?->gender) }}</td><td class="right">{{ $e->application?->percentage }}</td><td class="right">{{ $e->score }}</td></tr>@endforeach
</table>
<table class="sign"><tr><td></td><td><span class="line">Admission Committee</span></td><td><span class="line">Principal</span></td></tr></table>
@endsection
