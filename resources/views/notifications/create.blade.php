@extends('layouts.app')
@section('title', 'New Notification')
@section('content')
<x-page-header title="New Notification" icon="send"><a href="{{ route('notifications.manage') }}" class="btn btn-light">Back</a></x-page-header>
<form method="POST" action="{{ route('notifications.store') }}" class="card" data-confirm="Publish this notification to the selected audience?" data-confirm-color="primary">@csrf<div class="card-body"><div class="row g-3">
    <x-input name="title" label="Title" required col="col-md-8" />
    <x-select name="type" label="Type" :options="['info' => 'Information', 'success' => 'Good news', 'warning' => 'Important', 'danger' => 'Urgent']" value="info" :placeholder="false" col="col-md-4" />
    <x-textarea name="message" label="Message" required rows="5" />
    <x-select name="audience" label="Send to" :options="['all' => 'Everyone', 'students' => 'All students', 'staff' => 'All staff', 'role' => 'A role', 'user' => 'One user']" value="all" :placeholder="false" required col="col-md-4" id="audience" />
    <x-select name="role_id" label="Role (if 'A role')" :options="$roles" col="col-md-4" />
    <x-input name="user_email" label="User email (if 'One user')" type="email" col="col-md-4" />
    <div class="col-12 d-flex flex-wrap gap-4">
        <div class="form-check"><input type="checkbox" class="form-check-input" name="send_email" value="1" id="se"><label for="se" class="form-check-label">Also send Email <span class="small text-muted">(mailer: {{ $mailer }})</span></label></div>
        <div class="form-check"><input type="checkbox" class="form-check-input" name="send_sms" value="1" id="ss"><label for="ss" class="form-check-label">Also send SMS <span class="small text-muted">(gateway: {{ $smsDriver }})</span></label></div>
        @if (auth()->user()->isSuperAdmin())<div class="form-check"><input type="checkbox" class="form-check-input" name="global" value="1" id="gl"><label for="gl" class="form-check-label">All colleges (global)</label></div>@endif
    </div>
    @if ($mailer === 'log' || $smsDriver === 'log')<div class="col-12"><div class="alert alert-info small mb-0"><i class="bi bi-info-circle me-1"></i>Email / SMS are in <strong>test (log) mode</strong>: messages are recorded in the Email / SMS log but not delivered. Configure the gateway in the .env file to deliver real messages (see Admin Manual).</div></div>@endif
</div><button class="btn btn-primary mt-3"><i class="bi bi-send me-1"></i>Publish</button></div></form>
@endsection
