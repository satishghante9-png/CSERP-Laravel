@extends('layouts.app')
@section('title', $cfg['title'])
@section('content')
@php($canManage = auth()->user()->hasPermission($cfg['manage']))
@php($me = auth()->user())
@php($canAddRemove = $canManage && ($me->isSuperAdmin() || ! in_array($type, ['trusts', 'colleges'], true) || ($type === 'colleges' && $me->isTrustLevelAdmin())))
@php($trustExists = $type === 'trusts' && \App\Http\Controllers\MasterController::existingTrust() !== null)
@php($canAdd = $canAddRemove && ! $trustExists)
<x-page-header :title="$cfg['title']" :icon="$cfg['icon']" :subtitle="$records->total().' record(s)'">
    @if ($canAdd)<a href="{{ route('masters.create', $type) }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Add New</a>@endif
</x-page-header>

@if ($cfg['scoped'] && ! active_college_id() && $canManage)<x-require-college />@endif
@if ($trustExists)<div class="alert alert-info small"><i class="bi bi-info-circle me-1"></i>One Trust per installation: this installation already has its trust. Add more colleges under it from <a href="{{ route('masters.index', 'colleges') }}">Colleges</a>. A different Trust or organisation needs its own separate installation.</div>@endif

<form class="filter-bar row g-2 align-items-end" method="GET">
    @if (! empty($cfg['search']))
        <div class="col-md-4"><label class="form-label">Search</label>
            <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Search {{ implode(', ', $cfg['search']) }}"></div>
    @endif
    @foreach ($filterOptions as $col => [$label, $opts])
        <div class="col-md-3"><label class="form-label">{{ $label }}</label>
            <select name="{{ $col }}" class="form-select" data-autosubmit><option value="">All</option>
                @foreach ($opts as $k => $v)<option value="{{ $k }}" @selected(request($col) == $k)>{{ $v }}</option>@endforeach
            </select></div>
    @endforeach
    <div class="col-auto"><button class="btn btn-navy"><i class="bi bi-search"></i> Filter</button>
        <a href="{{ route('masters.index', $type) }}" class="btn btn-light">Reset</a></div>
</form>

<div class="card"><div class="table-responsive">
    <table class="table table-hover">
        <thead><tr><th>#</th>
            @foreach ($cfg['columns'] as $col => $def)<th>{{ is_array($def) ? $def[0] : $def }}</th>@endforeach
            @if ($canManage)<th class="text-end">Actions</th>@endif
        </tr></thead>
        <tbody>
        @forelse ($records as $r)
            <tr>
                <td class="text-muted">{{ $records->firstItem() + $loop->index }}</td>
                @foreach ($cfg['columns'] as $col => $def)
                    @php($val = data_get($r, $col))
                    @php($fmt = is_array($def) ? $def[1] : 'text')
                    <td>
                        @switch($fmt)
                            @case('bool') {!! $val ? '<i class="bi bi-check-circle-fill text-success"></i>' : '<i class="bi bi-x-circle text-muted"></i>' !!} @break
                            @case('date') {{ $val ? \Illuminate\Support\Carbon::parse($val)->format('d-m-Y') : '-' }} @break
                            @case('money') {{ money($val) }} @break
                            @case('badge') {!! status_badge($val, 'info') !!} @break
                            @case('image') @if ($val)<img src="{{ asset($val) }}" alt="" style="height:34px;max-width:60px;object-fit:contain">@else - @endif @break
                            @default {{ $val ?? '-' }}
                        @endswitch
                    </td>
                @endforeach
                @if ($canManage)
                    <td class="table-actions">
                        <a href="{{ route('masters.edit', [$type, $r->id]) }}" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                        @if ($canAddRemove)<x-delete-button :action="route('masters.destroy', [$type, $r->id])" />@endif
                    </td>
                @endif
            </tr>
        @empty
            <x-empty :colspan="count($cfg['columns']) + 2" />
        @endforelse
        </tbody>
    </table>
</div>
@if ($records->hasPages())<div class="card-footer bg-white">{{ $records->links() }}</div>@endif
</div>
@endsection
