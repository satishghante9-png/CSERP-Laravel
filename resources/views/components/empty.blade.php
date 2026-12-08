@props(['message' => 'No records found.', 'icon' => 'inbox', 'colspan' => null])
@if ($colspan)
    <tr><td colspan="{{ $colspan }}"><div class="empty-state"><i class="bi bi-{{ $icon }}"></i>{{ $message }}</div></td></tr>
@else
    <div class="empty-state"><i class="bi bi-{{ $icon }}"></i>{{ $message }}</div>
@endif
