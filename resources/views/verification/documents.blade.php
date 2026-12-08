@extends('layouts.app')
@section('title', 'Document Verification')
@section('content')
<x-page-header title="Document Verification" icon="patch-check" subtitle="Approve or reject uploaded admission documents. Rejected documents can be re-uploaded by the applicant.">
    <a href="?show=pending" class="btn {{ request('show') === 'rejected' ? 'btn-light' : 'btn-navy' }}">Pending</a>
    <a href="?show=rejected" class="btn {{ request('show') === 'rejected' ? 'btn-navy' : 'btn-light' }}">Awaiting re-upload</a>
</x-page-header>
<form class="filter-bar row g-2"><input type="hidden" name="show" value="{{ request('show') }}"><div class="col-md-4"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Application no or name"></div><div class="col-auto"><button class="btn btn-navy">Search</button></div></form>
@forelse ($apps as $app)
    <div class="card mb-3"><div class="card-header d-flex justify-content-between flex-wrap gap-2">
        <span><a href="{{ route('admissions.show', $app) }}">{{ $app->application_no }}</a> · {{ $app->full_name }} · {{ $app->course?->code }} · {{ $app->percentage }}%</span>
        <span class="badge bg-{{ $app->statusColor() }}">{{ $app->statusLabel() }}</span></div>
        <div class="table-responsive"><table class="table mb-0">
            @foreach ($app->currentDocuments() as $d)
                <tr><td style="width:28%">{{ \App\Models\AdmissionApplication::DOCUMENT_TYPES[$d->document_type] ?? $d->document_type }} <span class="text-muted small">v{{ $d->version }}</span></td>
                    <td style="width:12%">{!! status_badge($d->status) !!}</td>
                    <td><a href="{{ route('files.admissionDocument', $d) }}" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye"></i> View</a> <span class="small text-muted">{{ $d->remarks }}</span></td>
                    <td class="text-end" style="width:45%">@if ($d->status === 'pending')
                        <form method="POST" action="{{ route('verification.documents.verify', $d) }}" class="d-flex gap-2 justify-content-end">@csrf
                            <input name="remarks" class="form-control form-control-sm" placeholder="Remarks (required to reject)" maxlength="500">
                            <button name="decision" value="approve" class="btn btn-sm btn-success text-nowrap"><i class="bi bi-check-lg"></i> Approve</button>
                            <button name="decision" value="reject" class="btn btn-sm btn-danger text-nowrap"><i class="bi bi-x-lg"></i> Reject</button></form>
                    @endif</td></tr>
            @endforeach
        </table></div></div>
@empty
    <div class="card"><x-empty message="No documents waiting for verification." icon="check2-all" /></div>
@endforelse
{{ $apps->links() }}
@endsection
