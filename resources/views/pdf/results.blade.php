@extends('pdf.layout')
@section('title', 'Results')
@section('content')
<div class="title">Result Sheet – {{ $exam->name }}</div>
<p class="center">{{ $exam->course?->name }} · Academic Year {{ $exam->academicYear?->name }}</p>
<table class="grid"><tr><th>Rank</th><th>Adm No</th><th>Roll</th><th>Student</th><th class="right">Marks</th><th class="right">Max</th><th class="right">%</th><th>Grade</th><th>SGPA</th><th>Result</th></tr>
@foreach ($results as $r)<tr><td>{{ $r->rank ?? '-' }}</td><td>{{ $r->student?->admission_no }}</td><td>{{ $r->student?->roll_no }}</td><td>{{ $r->student?->full_name }}</td>
    <td class="right">{{ $r->total_marks + 0 }}</td><td class="right">{{ $r->max_marks + 0 }}</td><td class="right">{{ $r->percentage }}</td><td>{{ $r->grade }}</td><td>{{ $r->sgpa }}</td><td class="bold">{{ strtoupper($r->result_status) }}</td></tr>@endforeach
</table>
<p class="small">Total: {{ $results->count() }} · Pass: {{ $results->where('result_status', 'pass')->count() }} · ATKT: {{ $results->where('result_status', 'atkt')->count() }} · Fail: {{ $results->where('result_status', 'fail')->count() }}</p>
<table class="sign"><tr><td><span class="line">Examination Officer</span></td><td></td><td><span class="line">Principal</span></td></tr></table>
@endsection
