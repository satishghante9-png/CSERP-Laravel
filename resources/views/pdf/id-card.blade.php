<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>ID Card</title>
<style>
    @page { margin: 30px; }
    body { font-family: "DejaVu Sans", sans-serif; font-size: 9px; }
    .card { width: 240px; height: 380px; border: 1px solid #172554; border-radius: 10px; overflow: hidden; display: inline-block; margin-right: 20px; vertical-align: top; position: relative; }
    .top { background: #172554; color: #fff; text-align: center; padding: 8px 6px; height: 64px; }
    .top .n { font-size: 11px; font-weight: bold; }
    .top img { height: 30px; }
    .photo { text-align: center; margin-top: 10px; }
    .photo img, .photo .ph { width: 90px; height: 110px; border: 2px solid #0D9488; border-radius: 6px; }
    .name { text-align: center; font-size: 12px; font-weight: bold; color: #172554; margin-top: 6px; }
    .course { text-align: center; color: #164E63; font-size: 9.5px; }
    table { width: 92%; margin: 8px auto 0; } td { padding: 1.5px 2px; } td.k { color: #555; width: 42%; }
    .bottom { position: absolute; bottom: 0; left: 0; right: 0; background: #0D9488; color: #fff; text-align: center; padding: 5px; font-size: 8px; }
    .back { padding: 12px; }
    .back h4 { color: #172554; margin: 6px 0; font-size: 11px; }
</style></head>
<body>
@php($logo = $college?->logoPath())
<div class="card">
    <div class="top">@if ($logo)<img src="{{ 'data:image/'.pathinfo($logo, PATHINFO_EXTENSION).';base64,'.base64_encode(file_get_contents($logo)) }}"><br>@endif
        <div class="n">{{ $college?->name }}</div><div>STUDENT IDENTITY CARD · {{ $s->academicYear?->name }}</div></div>
    <div class="photo">
        @if ($s->photo && \Illuminate\Support\Facades\Storage::disk('local')->exists($s->photo))
            <img src="data:image/png;base64,{{ base64_encode(\Illuminate\Support\Facades\Storage::disk('local')->get($s->photo)) }}">
        @else <div class="ph" style="display:inline-block;background:#e2e8f0"></div> @endif
    </div>
    <div class="name">{{ $s->full_name }}</div>
    <div class="course">{{ $s->course?->name }}</div>
    <table>
        <tr><td class="k">Student ID</td><td><b>{{ $s->student_uid }}</b></td></tr>
        <tr><td class="k">Admission No</td><td>{{ $s->admission_no }}</td></tr>
        <tr><td class="k">Class / Roll</td><td>{{ $s->schoolClass?->name }} {{ $s->division ? '-'.$s->division->name : '' }} / {{ $s->roll_no ?? '-' }}</td></tr>
        <tr><td class="k">Date of Birth</td><td>{{ $s->dob?->format('d-m-Y') }}</td></tr>
        <tr><td class="k">Blood Group</td><td>{{ $s->blood_group ?? '-' }}</td></tr>
        <tr><td class="k">Mobile</td><td>{{ $s->phone ?? '-' }}</td></tr>
    </table>
    <div class="bottom">Valid till {{ $s->academicYear?->end_date?->format('d-m-Y') ?? '-' }}</div>
</div>
<div class="card">
    <div class="back">
        <h4>Address</h4><div>{{ $s->permanentAddress?->address_line }} {{ $s->permanentAddress?->city }} {{ $s->permanentAddress?->pincode }}</div>
        <h4>Parent / Guardian</h4><div>{{ $s->father?->name ?? '-' }} {{ $s->father?->phone ? '('.$s->father->phone.')' : '' }}</div>
        <h4>Instructions</h4>
        <div>1. This card must be carried in the college campus at all times.<br>2. The card is not transferable.<br>3. If found, please return to the college office.</div>
        <h4>College</h4><div>{{ $college?->address }}, {{ $college?->city }}<br>{{ $college?->phone }}</div>
        <div style="margin-top:50px;text-align:right">______________<br>Principal</div>
    </div>
    <div class="bottom">CampusSetuERP · saiscom.in</div>
</div>
</body></html>
