@props(['title', 'subtitle' => null, 'icon' => null])
<div class="page-header">
    <div>
        <h1>@if ($icon)<i class="bi bi-{{ $icon }} text-teal me-2"></i>@endif{{ $title }}</h1>
        @if ($subtitle)<div class="text-muted small mt-1">{{ $subtitle }}</div>@endif
    </div>
    <div class="d-flex flex-wrap gap-2">{{ $slot }}</div>
</div>
