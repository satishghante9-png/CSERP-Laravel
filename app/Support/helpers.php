<?php

use App\Models\Setting;
use App\Support\Tenancy;

if (! function_exists('setting')) {
    function setting(string $key, $default = null, ?int $collegeId = null)
    {
        return Setting::get($key, $default, $collegeId ?? Tenancy::activeCollegeId());
    }
}

if (! function_exists('money')) {
    function money($amount, bool $symbol = true): string
    {
        $amount = (float) $amount;
        $neg = $amount < 0;
        $amount = abs($amount);
        [$int, $dec] = explode('.', number_format($amount, 2, '.', ''));
        // Indian digit grouping: 12,34,567.00
        $last3 = substr($int, -3);
        $rest = substr($int, 0, -3);
        if ($rest !== '' && $rest !== false) {
            $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
            $int = $rest.','.$last3;
        }

        return ($neg ? '-' : '').($symbol ? '₹ ' : '').$int.'.'.$dec;
    }
}

if (! function_exists('active_college_id')) {
    function active_college_id(): ?int
    {
        return Tenancy::activeCollegeId();
    }
}

if (! function_exists('can_access')) {
    function can_access(string|array $permission): bool
    {
        $u = auth()->user();

        return $u && $u->hasAnyPermission((array) $permission);
    }
}

if (! function_exists('status_badge')) {
    function status_badge(?string $status, ?string $color = null): string
    {
        $map = ['active' => 'success', 'approved' => 'success', 'paid' => 'success', 'present' => 'success', 'issued' => 'primary',
            'returned' => 'success', 'completed' => 'success', 'pending' => 'warning', 'partial' => 'warning', 'late' => 'warning',
            'unpaid' => 'danger', 'rejected' => 'danger', 'absent' => 'danger', 'cancelled' => 'dark', 'failed' => 'danger',
            'generated' => 'info', 'published' => 'success', 'scheduled' => 'info', 'success' => 'success', 'valid' => 'success',
            'received' => 'success', 'sanctioned' => 'info', 'applied' => 'secondary', 'leave' => 'info', 'half_day' => 'warning', 'waived' => 'secondary'];
        $color ??= $map[$status] ?? 'secondary';

        return '<span class="badge bg-'.e($color).'-subtle text-'.e($color).'-emphasis border border-'.e($color).'-subtle">'.e(ucwords(str_replace('_', ' ', (string) $status))).'</span>';
    }
}
