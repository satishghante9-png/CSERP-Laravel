@extends('pdf.layout')
@section('title', 'Mark Sheet')
@section('content')
<div class="title">Statement of Marks</div>
<table class="kv" style="width:100%">
    <tr><td class="k">Name of Student</td><td class="bold">{{ $s->full_name }}</td><td class="k">Examination</td><td>{{ $exam->name }}</td></tr>
    <tr><td class="k">Admission No / Student ID</td><td>{{ $s->admission_no }} / {{ $s->student_uid }}</td><td class="k">Course</td><td>{{ $exam->course?->name }}</td></tr>
    <tr><td class="k">Class / Roll No</td><td>{{ $s->schoolClass?->name }} / {{ $s->roll_no }}</td><td class="k">Academic Year</td><td>{{ $exam->academicYear?->name }} {{ $exam->semester ? '· '.$exam->semester->name : '' }}</td></tr>
</table><br>
<table class="grid"><tr><th>Code</th><th>Subject</th><th class="right">Theory</th><th class="right">Internal</th><th class="right">Practical</th><th class="right">Total</th><th class="right">Max</th><th>Grade</th><th>Result</th></tr>
@foreach ($exam->examSubjects as $es)
    @php($m = $marks[$es->id] ?? null)
    <tr><td>{{ $es->subject?->code }}</td><td>{{ $es->subject?->name }}</td>
        <td class="right">{{ $m?->is_absent ? 'AB' : ($m ? $m->theory_marks + 0 : '-') }}</td><td class="right">{{ $m ? $m->internal_marks + 0 : '-' }}</td><td class="right">{{ $m ? $m->practical_marks + 0 : '-' }}</td>
        <td class="right bold">{{ $m ? $m->total_marks + 0 : '-' }}</td><td class="right">{{ $es->maxTotal() }}</td><td>{{ $m?->grade }}</td><td>{{ $m ? ($m->is_pass ? 'Pass' : 'Fail') : '-' }}</td></tr>
@endforeach
</table><br>
@if ($result)
<table class="grid"><tr><th>Grand Total</th><th>Percentage</th><th>Grade</th><th>SGPA</th><th>Result</th><th>Rank</th></tr>
    <tr><td class="bold">{{ $result->total_marks + 0 }} / {{ $result->max_marks + 0 }}</td><td>{{ $result->percentage }}%</td><td>{{ $result->grade }}</td><td>{{ $result->sgpa }}</td><td class="bold">{{ strtoupper($result->result_status) }}</td><td>{{ $result->rank ?? '-' }}</td></tr></table>
@endif
<p class="small muted">AB = Absent. ATKT = Allowed to keep term (failed in a limited number of subjects).</p>
<table class="sign"><tr><td><span class="line">Checked by</span></td><td><span class="line">Examination Officer</span></td><td><span class="line">Principal</span></td></tr></table>
@endsection
