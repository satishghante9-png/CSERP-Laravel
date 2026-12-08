@extends('layouts.app')
@section('title', 'Backup and Restore')
@section('content')
<x-page-header title="Backup and Restore" icon="database-check" :subtitle="'Backup folder: '.$dir">
    <form method="POST" action="{{ route('backups.database') }}" data-confirm="Create a full database backup now?" data-confirm-color="primary">@csrf<button class="btn btn-primary"><i class="bi bi-database-down me-1"></i>Backup Database</button></form>
    <form method="POST" action="{{ route('backups.documents') }}" data-confirm="Create a zip backup of all uploaded documents and photos?" data-confirm-color="primary">@csrf<button class="btn btn-outline-primary"><i class="bi bi-file-zip me-1"></i>Backup Documents</button></form>
</x-page-header>
<div class="row g-3 mb-3">
    <div class="col-md-4"><x-stat label="Last scheduled backup" :value="$lastScheduled?->created_at?->format('d-m-Y H:i') ?? 'Never'" icon="clock-history" :color="$lastScheduled && $lastScheduled->created_at->gt(now()->subDays(2)) ? 'green' : 'amber'" sub="Runs daily at 11:00 PM when the scheduler is set up" /></div>
    <div class="col-md-4"><x-stat label="Kept for" :value="$keepDays.' days'" icon="trash" color="navy" sub="Older backups are removed automatically" /></div>
    <div class="col-md-4"><x-stat label="Free disk space" :value="$diskFree ? number_format($diskFree / 1073741824, 1).' GB' : '-'" icon="hdd" color="teal" /></div>
</div>
<div class="row g-3">
<div class="col-lg-8"><div class="card"><div class="card-header">Backup History</div><div class="table-responsive"><table class="table table-hover mb-0">
    <thead><tr><th>Date</th><th>Type</th><th>File</th><th>Size</th><th>Trigger</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
    <tbody>@forelse ($backups as $b)
        @php($exists = isset($onDisk[$b->filename]))
        <tr><td class="small">{{ $b->created_at?->format('d-m-Y H:i') }}<div class="text-muted">{{ $b->creator?->name ?? 'System' }}</div></td><td>{{ ucfirst($b->type) }}</td>
            <td class="small text-break">{{ $b->filename }} @unless ($exists)<span class="badge bg-warning text-dark">file missing</span>@endunless @if ($b->notes)<div class="text-muted">{{ Str::limit($b->notes, 80) }}</div>@endif</td>
            <td class="small">{{ $b->size ? number_format($b->size / 1048576, 2).' MB' : '-' }}</td><td>{{ ucfirst($b->trigger) }}</td>
            <td>{!! status_badge($b->status, ['completed' => 'success', 'failed' => 'danger', 'restored' => 'info'][$b->status] ?? 'secondary') !!} @if ($b->restored_at)<div class="small text-muted">restored {{ $b->restored_at->format('d-m-Y H:i') }}</div>@endif</td>
            <td class="table-actions">@if ($exists && $b->status !== 'failed')
                <a href="{{ route('backups.download', $b) }}" class="btn btn-sm btn-outline-primary" title="Download"><i class="bi bi-download"></i></a>
                <button class="btn btn-sm btn-outline-danger" title="Restore" data-bs-toggle="modal" data-bs-target="#restoreModal" data-action="{{ route('backups.restore', $b) }}" data-file="{{ $b->filename }}" data-type="{{ $b->type }}"><i class="bi bi-arrow-counterclockwise"></i></button>
            @endif <x-delete-button :action="route('backups.destroy', $b)" message="Delete this backup file permanently?" /></td></tr>
    @empty <x-empty colspan="7" message="No backups yet. Click 'Backup Database' to create the first one." /> @endforelse</tbody></table></div>
    <div class="card-footer bg-white">{{ $backups->links() }}</div></div></div>
<div class="col-lg-4">
    <div class="card mb-3"><div class="card-header">Upload a Backup File</div><div class="card-body">
        <form method="POST" action="{{ route('backups.upload') }}" enctype="multipart/form-data">@csrf
            <input type="file" name="file" accept=".sql,.zip" class="form-control mb-2" required>
            <div class="form-text mb-2">.sql = database backup, .zip = documents backup. Max 500 MB.</div>
            <button class="btn btn-outline-primary btn-sm"><i class="bi bi-upload me-1"></i>Upload</button></form></div></div>
    <div class="card"><div class="card-header"><i class="bi bi-info-circle me-1"></i>Restore Instructions</div><div class="card-body small">
        <ol class="ps-3 mb-2">
            <li>Restoring a <strong>database</strong> backup replaces <u>all</u> current data (all colleges) with the data in the backup.</li>
            <li>A safety backup of the current data is taken automatically before every restore.</li>
            <li>Ask all users to log out before restoring.</li>
            <li>Click <i class="bi bi-arrow-counterclockwise"></i>, type <strong>RESTORE</strong> and your password.</li>
            <li>Restoring a <strong>documents</strong> backup puts back uploaded documents / photos; existing files with the same name are overwritten.</li>
        </ol>
        <p class="mb-1">If the application itself does not start, use <strong>RESTORE-DATABASE.bat</strong> in the CampusSetuERP folder.</p>
        <p class="text-muted mb-0">Copy backups regularly to a pen drive or cloud drive – a backup on the same computer does not protect against disk failure.</p>
        <hr><div class="text-muted">MySQL tools: <code class="small">{{ $mysqldump }}</code></div>
    </div></div>
</div>
</div>

<div class="modal fade" id="restoreModal" tabindex="-1"><div class="modal-dialog"><form method="POST" class="modal-content" id="restoreForm">@csrf
    <div class="modal-header bg-danger text-white"><h5 class="modal-title"><i class="bi bi-exclamation-triangle me-2"></i>Restore Backup</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <p>You are about to restore <strong id="restoreFile"></strong>.</p>
        <p class="text-danger small" id="restoreWarn">All current data will be replaced by the backup. This cannot be undone (except by restoring the automatic safety backup).</p>
        <div class="mb-2"><label class="form-label required">Type RESTORE to confirm</label><input name="confirm" class="form-control" required autocomplete="off" pattern="RESTORE"></div>
        <div><label class="form-label required">Your password</label><input type="password" name="password" class="form-control" required autocomplete="current-password"></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-danger">Restore Now</button></div></form></div></div>
@push('scripts')
<script>
document.getElementById('restoreModal').addEventListener('show.bs.modal', e => {
    const b = e.relatedTarget;
    document.getElementById('restoreForm').action = b.dataset.action;
    document.getElementById('restoreFile').textContent = b.dataset.file;
    document.getElementById('restoreWarn').textContent = b.dataset.type === 'documents'
        ? 'Uploaded documents and photos in the backup will be written back; files with the same name are overwritten.'
        : 'All current data will be replaced by the backup. A safety backup is taken first.';
});
</script>
@endpush
@endsection
