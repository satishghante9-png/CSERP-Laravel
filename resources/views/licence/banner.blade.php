{{-- Licence reminder for the Super Admin / Trust Admin only. It never blocks anything (P2). --}}
@php
    $licSvc = app(\App\Services\LicenceService::class);
    $licUser = auth()->user();
    $lic = null;
    if (! request()->routeIs('licence.*') && $licSvc->canManage($licUser)) {
        try { $lic = $licSvc->status(); } catch (\Throwable) { $lic = null; }
    }
@endphp
@if ($lic)
    @php
        $until = $lic['licence'] ? \Illuminate\Support\Carbon::parse($lic['licence']['valid_until'])->format('d-m-Y') : null;
        $msg = match (true) {
            $lic['state'] === 'unlicensed' => ['info', 'key', 'This installation has no licence key yet. Enter the key you received from SAISCOM.'],
            $lic['state'] === 'invalid' => ['danger', 'shield-x', 'The stored licence key is not valid any more. Enter a new key from SAISCOM.'],
            $lic['state'] === 'expired' => ['danger', 'exclamation-octagon', "The licence ended on {$until} and the grace period is over. Please renew with SAISCOM. All your data, backup, restore and export remain available."],
            $lic['state'] === 'grace' => ['warning', 'hourglass-split', "The licence ended on {$until}. Grace period: {$lic['days_left']} day(s) left. Please renew with SAISCOM; everything keeps working meanwhile."],
            $lic['expiring_soon'] => ['warning', 'calendar-event', "The licence ends on {$until} ({$lic['days_left']} day(s) left). Please renew with SAISCOM."],
            $lic['over_colleges'] => ['warning', 'building', "The licence covers {$lic['licence']['colleges']} college(s), but {$lic['college_count']} are active. Please contact SAISCOM."],
            default => null,
        };
    @endphp
    @if ($msg)
        <div class="alert alert-{{ $msg[0] }} d-flex align-items-center gap-2 py-2 small">
            <i class="bi bi-{{ $msg[1] }}"></i><span class="flex-grow-1">{{ $msg[2] }}</span>
            <a href="{{ route('licence.index') }}" class="btn btn-sm btn-outline-dark py-0">Licence</a>
        </div>
    @endif
@endif
