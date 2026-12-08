@extends('layouts.app')
@section('title', 'Licence')
@section('content')
@php
    $d = fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v)->format('d-m-Y') : '-';
    $badge = [
        'active' => '<span class="badge bg-success">Active</span>',
        'grace' => '<span class="badge bg-warning text-dark">Grace period</span>',
        'expired' => '<span class="badge bg-danger">Expired</span>',
        'invalid' => '<span class="badge bg-danger">Not valid</span>',
        'unlicensed' => '<span class="badge bg-secondary">Not activated</span>',
    ][$status['state']] ?? '';
    $L = $status['licence'];
@endphp
<x-page-header title="Licence" icon="key" subtitle="Activate CampusSetuERP with the licence key from SAISCOM" />

<div class="row g-3">
<div class="col-lg-8">

    {{-- Current licence --}}
    <div class="card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="bi bi-patch-check me-1"></i>Current licence</span>{!! $badge !!}
        </div>
        <div class="card-body">
            @if ($status['state'] === 'unlicensed')
                <p class="mb-0 text-muted">No licence key has been entered on this installation yet. Enter it below.</p>
            @elseif ($status['state'] === 'invalid')
                <div class="alert alert-danger mb-0"><i class="bi bi-shield-x me-1"></i>The stored licence key is not valid: {{ $status['error'] }} Enter a new key below.</div>
            @else
                <table class="table table-sm mb-2">
                    <tr><th style="width:35%">Licensed to</th><td>{{ $L['licensee'] ?: '-' }}</td></tr>
                    <tr><th>Tenant ID</th><td><code>{{ $L['tenant_id'] }}</code></td></tr>
                    @if ($L['licence_no'])<tr><th>Licence number</th><td>{{ $L['licence_no'] }}</td></tr>@endif
                    <tr><th>Plan</th><td>{{ $L['plan'] }}</td></tr>
                    <tr><th>Colleges covered</th><td>{{ $L['colleges'] ?? 'No limit' }} <span class="text-muted small">({{ $status['college_count'] }} active on this installation)</span>
                        @if ($status['over_colleges'])<span class="badge bg-warning text-dark ms-1">More than licensed</span>@endif</td></tr>
                    <tr><th>Issued on</th><td>{{ $d($L['issued_at']) }}</td></tr>
                    <tr><th>Valid until</th><td><strong>{{ $d($L['valid_until']) }}</strong>
                        @if ($status['state'] === 'active') <span class="text-muted small">({{ $status['days_left'] }} day(s) left)</span>@endif</td></tr>
                    <tr><th>Grace period ends</th><td>{{ $d($status['grace_ends']) }} <span class="text-muted small">({{ $L['grace_days'] }} days after the end date)</span></td></tr>
                    <tr><th>Bound to this computer</th><td>{{ $L['installation_id'] ? 'Yes' : 'No' }}</td></tr>
                    <tr><th>Activated</th><td>{{ $status['activated_at'] ? $d($status['activated_at']) : '-' }} by {{ $status['activated_by']['name'] ?? '-' }}</td></tr>
                </table>
                @if ($status['state'] === 'grace')
                    <div class="alert alert-warning small mb-2"><i class="bi bi-hourglass-split me-1"></i>The licence period is over. During the grace period ({{ $status['days_left'] }} day(s) left) everything keeps working. Please renew with SAISCOM.</div>
                @elseif ($status['state'] === 'expired')
                    <div class="alert alert-danger small mb-2"><i class="bi bi-exclamation-octagon me-1"></i>The licence and the grace period are over. Please renew with SAISCOM. Login, all records, backup, restore and export remain available.</div>
                @elseif ($status['expiring_soon'])
                    <div class="alert alert-warning small mb-2"><i class="bi bi-calendar-event me-1"></i>The licence ends soon. Ask SAISCOM for the renewed key and enter it below.</div>
                @endif
                @if ($status['clock_warning'])
                    <div class="alert alert-warning small mb-2"><i class="bi bi-clock-history me-1"></i>This computer's date looks wrong (it is earlier than a date already seen). Please correct the Windows date and time.</div>
                @endif
                @if ($L['test'])<div class="alert alert-secondary small mb-0"><i class="bi bi-cone-striped me-1"></i>TEST licence: for SAISCOM test installations only.</div>@endif
            @endif
        </div>
    </div>

    @if (session('licence_error'))
        <div class="alert alert-danger"><strong><i class="bi bi-shield-x me-1"></i>The licence key was not accepted.</strong><div>{{ session('licence_error') }}</div>
            <div class="small mt-1">Nothing was changed on this installation.</div></div>
    @endif

    @if ($pending)
        {{-- Step 2: confirm what the key contains, then activate --}}
        @php $P = $pending['licence']; @endphp
        <div class="card mb-3 border-success">
            <div class="card-header"><i class="bi bi-patch-check-fill text-success me-1"></i><strong>Genuine SAISCOM licence key.</strong> Please check the details and activate.</div>
            <div class="card-body">
                <table class="table table-sm mb-2">
                    <tr><th style="width:35%">Licensed to</th><td><strong>{{ $P['licensee'] ?: '-' }}</strong></td></tr>
                    <tr><th>Tenant ID</th><td><code>{{ $P['tenant_id'] }}</code></td></tr>
                    @if ($P['licence_no'])<tr><th>Licence number</th><td>{{ $P['licence_no'] }}</td></tr>@endif
                    <tr><th>Plan</th><td>{{ $P['plan'] }}</td></tr>
                    <tr><th>Colleges covered</th><td>{{ $P['colleges'] ?? 'No limit' }}</td></tr>
                    <tr><th>Valid</th><td>{{ $d($P['issued_at']) }} to <strong>{{ $d($P['valid_until']) }}</strong> (+{{ $P['grace_days'] }} days grace)</td></tr>
                </table>
                @foreach ($pending['warnings'] as $w)<div class="alert alert-warning py-1 px-2 small mb-2"><i class="bi bi-exclamation-triangle me-1"></i>{{ $w }}</div>@endforeach
                <form method="POST" action="{{ route('licence.activate') }}" class="border rounded p-3 bg-light">@csrf
                    <div class="row g-2 align-items-end">
                        <div class="col-md-6"><label class="form-label small mb-0">Your password</label>
                            <input name="password" type="password" class="form-control form-control-sm @error('password') is-invalid @enderror" required autocomplete="current-password">
                            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                    </div>
                    <div class="form-check mt-2"><input class="form-check-input" type="checkbox" name="confirm" value="1" id="licConfirm" required>
                        <label class="form-check-label small" for="licConfirm">The details above are correct for our institution. Activate this licence{{ $L ? ' (it replaces the current licence)' : '' }}.</label></div>
                    <div class="d-flex gap-2 mt-2">
                        <button class="btn btn-success btn-sm"><i class="bi bi-check2-circle me-1"></i>Activate licence</button>
                    </div>
                </form>
                <form method="POST" action="{{ route('licence.cancel') }}" class="mt-2">@csrf<button class="btn btn-link btn-sm p-0">Cancel – enter a different key</button></form>
            </div>
        </div>
    @else
        {{-- Step 1: enter the key --}}
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-key me-1"></i>{{ $L ? 'Enter a new or renewed licence key' : 'Enter licence key' }}</div>
            <div class="card-body">
                <form method="POST" action="{{ route('licence.check') }}" enctype="multipart/form-data">@csrf
                    <label class="form-label small mb-1" for="licence_key">Paste the licence key from the SAISCOM licence letter or e-mail (it starts with <code>CSELIC1.</code>)</label>
                    <textarea name="licence_key" id="licence_key" rows="5" class="form-control font-monospace small @error('licence_key') is-invalid @enderror" spellcheck="false" autocomplete="off" placeholder="CSELIC1.xxxxxxxx...">{{ old('licence_key') }}</textarea>
                    @error('licence_key')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="small text-muted my-2">— or —</div>
                    <label class="form-label small mb-1" for="licence_file">Choose the licence file (.lic)</label>
                    <input type="file" name="licence_file" id="licence_file" accept=".lic,.txt" class="form-control form-control-sm">
                    <button class="btn btn-primary btn-sm mt-3"><i class="bi bi-search me-1"></i>Check licence key</button>
                    <div class="small text-muted mt-2">Checking only reads the key. It is activated in the next step, after you confirm the details.</div>
                </form>
            </div>
        </div>
    @endif

    @if (count($status['history']))
        <details class="mb-3"><summary class="small">Earlier licence keys ({{ count($status['history']) }})</summary>
            <table class="table table-sm small mt-1"><thead><tr><th>Tenant ID</th><th>Valid until</th><th>Activated</th><th>Replaced</th></tr></thead><tbody>
            @foreach ($status['history'] as $h)
                <tr><td>{{ $h['tenant_id'] ?? '-' }}</td><td>{{ $d($h['valid_until'] ?? null) }}</td>
                    <td>{{ $d($h['activated_at'] ?? null) }} {{ $h['activated_by']['name'] ?? '' }}</td><td>{{ $d($h['replaced_at'] ?? null) }}</td></tr>
            @endforeach
            </tbody></table></details>
    @endif
</div>

<div class="col-lg-4">
    <div class="card mb-3">
        <div class="card-header"><i class="bi bi-pc-display me-1"></i>Installation ID</div>
        <div class="card-body">
            <code class="d-block user-select-all mb-2">{{ $installationId }}</code>
            <div class="small text-muted">If SAISCOM asks for it, send this ID so the licence key can be made for this computer.</div>
        </div>
    </div>
    <div class="card">
        <div class="card-header"><i class="bi bi-info-circle me-1"></i>Good to know</div>
        <div class="card-body small">
            <ul class="ps-3 mb-0">
                <li>Activation works without internet. Nothing is sent to SAISCOM.</li>
                <li>The key is checked with SAISCOM's digital signature, so a changed or invented key is refused.</li>
                <li>After the end date there are {{ config('campussetu.licence.grace_days') }} days of grace with everything working.</li>
                <li><strong>Your data is never locked or deleted.</strong> Login, records, backup, restore and export always keep working.</li>
                <li>To renew, simply enter the new key here.</li>
            </ul>
        </div>
    </div>
</div>
</div>
@endsection
