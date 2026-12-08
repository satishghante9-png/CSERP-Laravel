<?php

namespace App\Services;

use App\Models\MessageLog;
use App\Models\Student;
use App\Models\SystemNotification;
use App\Models\User;
use App\Services\Messaging\SmsGateway;
use Illuminate\Support\Facades\Mail;

/**
 * System notifications with email and SMS integration-ready delivery.
 * Every outgoing message is recorded in message_logs (status queued / sent / failed).
 */
class NotificationService
{
    public function __construct(protected SmsGateway $sms) {}

    public function create(array $data): SystemNotification
    {
        $data['created_by'] = auth()->id();
        $n = SystemNotification::create($data);
        if ($n->send_email || $n->send_sms) {
            $this->dispatchExternal($n);
        }
        ActivityLogger::log('notifications', 'create', "Notification '{$n->title}' sent to {$n->audience}", $n, [], $n->college_id);

        return $n;
    }

    /** Users targeted by a notification. */
    public function recipients(SystemNotification $n)
    {
        $q = User::query()->where('is_active', true);
        if ($n->college_id) {
            $q->where(fn ($w) => $w->where('college_id', $n->college_id)->orWhereNull('college_id'));
        }

        return match ($n->audience) {
            'students' => $q->whereNotNull('student_id')->get(),
            'staff' => $q->whereNull('student_id')->get(),
            'role' => $q->whereHas('roles', fn ($r) => $r->where('roles.id', $n->role_id))->get(),
            'user' => $q->whereKey($n->user_id)->get(),
            default => $q->get(),
        };
    }

    public function dispatchExternal(SystemNotification $n): void
    {
        $users = $this->recipients($n);
        // Students without login accounts are reached through their profile contact details
        if (in_array($n->audience, ['all', 'students'], true)) {
            $studentUsers = $users->pluck('student_id')->filter()->all();
            $extra = Student::withoutGlobalScope('college')->when($n->college_id, fn ($q) => $q->where('college_id', $n->college_id))
                ->where('status', 'active')->whereNotIn('id', $studentUsers ?: [0])->get(['id', 'email', 'phone']);
        }
        $targets = $users->map(fn ($u) => ['email' => $u->email, 'phone' => $u->phone])
            ->merge(($extra ?? collect())->map(fn ($s) => ['email' => $s->email, 'phone' => $s->phone]));

        foreach ($targets as $t) {
            if ($n->send_email && ! empty($t['email'])) {
                $this->sendEmail($t['email'], $n->title, $n->message, $n);
            }
            if ($n->send_sms && ! empty($t['phone'])) {
                $this->sendSms($t['phone'], $n->title.': '.$n->message, $n);
            }
        }
    }

    public function sendEmail(string $to, string $subject, string $body, ?SystemNotification $n = null): MessageLog
    {
        $log = MessageLog::create(['college_id' => $n?->college_id, 'system_notification_id' => $n?->id, 'channel' => 'email',
            'recipient' => $to, 'subject' => $subject, 'body' => $body, 'status' => 'queued']);
        try {
            Mail::raw($body, fn ($m) => $m->to($to)->subject($subject));
            $log->update(['status' => 'sent', 'sent_at' => now(), 'provider_response' => 'mailer: '.config('mail.default')]);
        } catch (\Throwable $e) {
            $log->update(['status' => 'failed', 'provider_response' => mb_substr($e->getMessage(), 0, 1000)]);
        }

        return $log;
    }

    public function sendSms(string $to, string $body, ?SystemNotification $n = null): MessageLog
    {
        $log = MessageLog::create(['college_id' => $n?->college_id, 'system_notification_id' => $n?->id, 'channel' => 'sms',
            'recipient' => $to, 'body' => mb_substr($body, 0, 1000), 'status' => 'queued']);
        [$ok, $response] = $this->sms->send($to, $body);
        $log->update(['status' => $ok ? 'sent' : 'failed', 'sent_at' => $ok ? now() : null, 'provider_response' => mb_substr((string) $response, 0, 1000)]);

        return $log;
    }

    public function unreadCount(User $user): int
    {
        return SystemNotification::visibleTo($user)->unreadBy($user)->count();
    }
}
