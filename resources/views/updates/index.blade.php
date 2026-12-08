@extends('layouts.app')
@section('title', 'Software Updates')
@section('content')
@php
    $statusBadge = fn ($s) => [
        'awaiting-approval' => '<span class="badge bg-warning text-dark">Waiting for approval</span>',
        'approved' => '<span class="badge bg-success">Approved – ready to install</span>',
        'installed' => '<span class="badge bg-primary">Installed</span>',
        'withdrawn' => '<span class="badge bg-secondary">Withdrawn</span>',
        'replaced' => '<span class="badge bg-secondary">Replaced by a newer upload</span>',
    ][$s] ?? '<span class="badge bg-secondary">'.e($s).'</span>';
    $resultBadge = fn ($r) => [
        'SUCCESS' => 'success', 'RECOVERED' => 'info', 'FAILED-NO-CHANGE' => 'warning', 'FAILED-NEEDS-RECOVERY' => 'danger', 'RECOVERY-FAILED' => 'danger',
    ][$r] ?? 'secondary';
@endphp
<x-page-header title="Software Updates" icon="cloud-arrow-down" :subtitle="'Installed version: CampusSetuERP v'.$version" />

<div class="row g-3">
<div class="col-lg-8">

    @if ($rejected)
        <div class="alert alert-danger"><strong><i class="bi bi-shield-x me-1"></i>The file was refused and not stored:</strong> {{ $rejected['file'] }}
            <ul class="mb-0 mt-1">@foreach ($rejected['errors'] as $e)<li>{{ $e }}</li>@endforeach</ul>
            <div class="small mt-1">Nothing on this installation was changed. Do not use this file; contact SAISCOM support.</div></div>
    @endif

    {{-- Open updates: waiting for approval / approved --}}
    @forelse ($open as $r)
        <div class="card mb-3 border-{{ $r['status'] === 'approved' ? 'success' : 'warning' }}">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-box-seam me-1"></i>Update <strong>v{{ $r['from_version'] }} → v{{ $r['version'] }}</strong> @if ($r['release_date'])<span class="text-muted small">(released {{ $r['release_date'] }})</span>@endif</span>
                {!! $statusBadge($r['status']) !!}
            </div>
            <div class="card-body">
                <div class="mb-2"><i class="bi bi-patch-check-fill text-success me-1"></i><strong>Genuine SAISCOM update:</strong> signature verified (key {{ $r['key_id'] }}). All {{ count($r['files']) }} files match the signed list. No database change.</div>
                @foreach ($r['warnings'] ?? [] as $w)<div class="alert alert-warning py-1 px-2 small mb-2"><i class="bi bi-exclamation-triangle me-1"></i>{{ $w }}</div>@endforeach
                <div class="small text-muted mb-2">Uploaded by {{ $r['uploaded_by']['name'] ?? '-' }} on {{ \Illuminate\Support\Carbon::parse($r['uploaded_at'])->format('d-m-Y H:i') }} · Package SHA-256 <code class="small">{{ $r['package_sha256'] }}</code></div>
                <details class="mb-3"><summary class="small">Program files that will change ({{ count($r['files']) }})</summary>
                    <table class="table table-sm small mb-0 mt-1"><thead><tr><th>File</th><th>On this installation</th></tr></thead><tbody>
                    @foreach ($r['files'] as $f)<tr><td><code>{{ $f['path'] }}</code></td><td>{{ $f['status'] }}</td></tr>@endforeach
                    </tbody></table>
                    <div class="small text-muted mt-1">Your settings file (.env), database, uploaded documents and backups are not part of the update and are not changed.</div>
                </details>

                @if ($r['status'] === 'awaiting-approval')
                    @if ($approverRole)
                        <form method="POST" action="{{ route('updates.approve', $r['id']) }}" class="border rounded p-3 bg-light">@csrf
                            <div class="fw-semibold mb-2"><i class="bi bi-pen me-1"></i>Approve this update ({{ $approverRole === 'trust-admin' ? 'Trust Admin' : 'Local Super Admin' }})</div>
                            <div class="row g-2">
                                <div class="col-md-6"><label class="form-label small mb-0">Approval reference</label>
                                    <input name="reference" class="form-control form-control-sm" maxlength="100" required placeholder="e.g. resolution / letter number" value="{{ old('reference') }}"></div>
                                <div class="col-md-6"><label class="form-label small mb-0">Your password</label>
                                    <input name="password" type="password" class="form-control form-control-sm" required autocomplete="current-password"></div>
                            </div>
                            <div class="form-check mt-2"><input class="form-check-input" type="checkbox" name="confirm" value="1" id="confirm{{ $r['id'] }}" required>
                                <label class="form-check-label small" for="confirm{{ $r['id'] }}">I approve installing CampusSetuERP v{{ $r['version'] }} on this installation. I understand that CampusSetuERP will be unavailable for about 15 minutes while the computer administrator installs it.</label></div>
                            <button class="btn btn-success btn-sm mt-2"><i class="bi bi-check2-circle me-1"></i>Approve update</button>
                        </form>
                    @else
                        <div class="alert alert-info small mb-0"><i class="bi bi-info-circle me-1"></i>
                            {{ $trustAdmins > 0 ? 'Waiting for the Trust Admin to approve this update (Q1).' : 'Waiting for the Local Super Admin to approve this update.' }}</div>
                    @endif
                @else
                    @php($a = $r['approval'])
                    <div class="alert alert-success small mb-2"><i class="bi bi-check2-circle me-1"></i>Approved by <strong>{{ $a['name'] }}</strong> ({{ $a['role'] === 'trust-admin' ? 'Trust Admin' : 'Local Super Admin' }}, user ID {{ $a['user_id'] }})
                        on {{ \Illuminate\Support\Carbon::parse($a['approved_at'])->format('d-m-Y H:i') }} · reference <strong>{{ $a['reference'] }}</strong> · target version {{ $a['target_version'] }}</div>
                    <div class="border rounded p-3 small"><div class="fw-semibold mb-1"><i class="bi bi-pc-display me-1"></i>Next step: the computer administrator installs the update</div>
                        <ol class="mb-0 ps-3">
                            <li>Tell all users that CampusSetuERP will be unavailable for about 15 minutes.</li>
                            <li>On the CampusSetuERP {{ $serviceMode ? 'server' : 'computer' }}, open the update kit folder <strong>CampusSetuERP-UpdateKit-v{{ $r['version'] }}</strong> (from SAISCOM).</li>
                            <li>Right-click <strong>UPDATE-CAMPUSSETUERP.bat</strong> → <strong>Run as administrator</strong>. It finds this approval automatically.</li>
                            <li>Type <strong>UPDATE</strong> and wait for <strong>UPDATE COMPLETED</strong>. The result then appears below under "Update history".</li>
                        </ol></div>
                @endif
                <form method="POST" action="{{ route('updates.withdraw', $r['id']) }}" class="mt-2" data-confirm="Withdraw this update? It will not be installed." data-confirm-color="danger">@csrf
                    <button class="btn btn-link btn-sm text-danger p-0"><i class="bi bi-x-circle me-1"></i>Withdraw</button></form>
            </div>
        </div>
    @empty
        <div class="card mb-3"><div class="card-body text-muted"><i class="bi bi-check-circle me-1"></i>No update is waiting. CampusSetuERP v{{ $version }} is installed.</div></div>
    @endforelse

    {{-- Update history written by the Windows updater --}}
    <div class="card mb-3"><div class="card-header"><i class="bi bi-clock-history me-1"></i>Update history</div><div class="table-responsive"><table class="table table-sm mb-0">
        <thead><tr><th>Date</th><th>Action</th><th>Version</th><th>Approved by</th><th>Result</th></tr></thead><tbody>
        @forelse ($history as $h)
            <tr><td class="small">{{ isset($h['started_at']) ? \Illuminate\Support\Carbon::parse($h['started_at'])->format('d-m-Y H:i') : '-' }}</td>
                <td class="small">{{ ($h['action'] ?? '') === 'recover' ? 'Recovery' : 'Update' }}</td>
                <td class="small">{{ $h['from_version'] ?? '?' }} → {{ $h['to_version'] ?? '?' }}</td>
                <td class="small">@if (! empty($h['approval']))user ID {{ $h['approval']['user_id'] ?? '?' }} ({{ $h['approval']['role'] ?? '?' }})<div class="text-muted">ref. {{ $h['approval']['reference'] ?? '' }}</div>@else - @endif</td>
                <td><span class="badge bg-{{ $resultBadge($h['result'] ?? '') }}">{{ $h['result'] ?? 'unknown' }}</span>@if (! empty($h['error']))<div class="small text-muted">{{ \Illuminate\Support\Str::limit($h['error'], 120) }}</div>@endif</td></tr>
        @empty <tr><td colspan="5" class="text-muted small">No updates have been installed with the update kit yet.</td></tr> @endforelse
        </tbody></table></div></div>

    @if ($closed)
        <div class="card"><div class="card-header small">Earlier uploads</div><div class="table-responsive"><table class="table table-sm small mb-0">
            <thead><tr><th>Uploaded</th><th>Version</th><th>Status</th></tr></thead><tbody>
            @foreach ($closed as $r)<tr><td>{{ \Illuminate\Support\Carbon::parse($r['uploaded_at'])->format('d-m-Y H:i') }} · {{ $r['uploaded_by']['name'] ?? '-' }}</td><td>v{{ $r['version'] }}</td><td>{!! $statusBadge($r['status']) !!}</td></tr>@endforeach
            </tbody></table></div></div>
    @endif
</div>

<div class="col-lg-4">
    <div class="card mb-3"><div class="card-header"><i class="bi bi-upload me-1"></i>Upload an update</div><div class="card-body">
        <form method="POST" action="{{ route('updates.upload') }}" enctype="multipart/form-data">@csrf
            <input type="file" name="package" accept=".zip" class="form-control mb-2" required>
            <div class="form-text mb-2">The update kit <strong>CampusSetuERP-UpdateKit-v….zip</strong> or the update package from SAISCOM. Max {{ $maxMb }} MB.
                The SAISCOM signature is checked; a damaged or changed file is refused. Uploading does not install anything.</div>
            <button class="btn btn-primary btn-sm"><i class="bi bi-shield-check me-1"></i>Upload and check</button></form></div></div>

    <div class="card mb-3"><div class="card-header"><i class="bi bi-cloud-arrow-down me-1"></i>Download an update</div><div class="card-body small">
        @if ($downloadUrl)
            <p class="mb-2">Updates are published on the SAISCOM download page. You need your Tenant ID and the download code from the SAISCOM update notice.</p>
            <a href="{{ $downloadUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-primary btn-sm"><i class="bi bi-box-arrow-up-right me-1"></i>Open SAISCOM download page</a>
        @else
            <p class="mb-0">SAISCOM sends each update kit with an update notice (download link or file from SAISCOM support). Check its SHA-256 number with SAISCOM by phone before uploading it here.</p>
        @endif
    </div></div>

    <div class="card"><div class="card-header"><i class="bi bi-info-circle me-1"></i>How updates work</div><div class="card-body small">
        <ol class="ps-3 mb-2">
            <li><strong>Upload</strong> the update file here. CampusSetuERP checks that it is genuine and fits this installation.</li>
            <li><strong>Approve</strong>: {{ $trustAdmins > 0 ? 'the Trust Admin' : 'the Local Super Admin (this installation has no Trust Admin)' }} approves with an approval reference and password.</li>
            <li><strong>Install</strong>: the computer administrator runs the update kit on the {{ $serviceMode ? 'server' : 'CampusSetuERP computer' }}. It makes and checks a fresh backup first and keeps the old program files.</li>
        </ol>
        <p class="text-muted mb-0">Nothing is installed from the browser or automatically. Your data, documents and settings file are never part of an update.</p>
    </div></div>
</div>
</div>
@endsection
