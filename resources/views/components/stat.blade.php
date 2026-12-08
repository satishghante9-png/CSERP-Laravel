@props(['label', 'value', 'icon', 'color' => 'navy', 'href' => null, 'sub' => null])
<div class="stat-card">
    <div class="stat-icon bg-grad-{{ $color }}"><i class="bi bi-{{ $icon }}"></i></div>
    <div class="min-w-0">
        <div class="stat-value">{{ $value }}</div>
        <div class="stat-label">{{ $label }}</div>
        @if ($sub)<div class="small text-muted">{{ $sub }}</div>@endif
        @if ($href)<a href="{{ $href }}" class="small">View details <i class="bi bi-arrow-right"></i></a>@endif
    </div>
</div>
