<?php

namespace App\Http\Controllers;

use App\Models\MessageLog;
use App\Models\Role;
use App\Models\SystemNotification;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\NotificationService;
use App\Support\Tenancy;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class NotificationController extends Controller
{
    public function __construct(protected NotificationService $service) {}

    public function index()
    {
        $user = auth()->user();
        $notifications = SystemNotification::visibleTo($user)->with('creator')
            ->withExists(['readers as is_read' => fn ($q) => $q->where('users.id', $user->id)])
            ->latest()->paginate(20);

        return view('notifications.index', compact('notifications'));
    }

    public function markRead(SystemNotification $notification)
    {
        $user = auth()->user();
        abort_unless(SystemNotification::visibleTo($user)->whereKey($notification->id)->exists(), 404);
        $notification->readers()->syncWithoutDetaching([$user->id => ['read_at' => now()]]);

        return request()->expectsJson() ? response()->json(['ok' => true]) : back();
    }

    public function markAllRead()
    {
        $user = auth()->user();
        $ids = SystemNotification::visibleTo($user)->unreadBy($user)->pluck('id');
        $user->belongsToMany(SystemNotification::class, 'notification_reads')->syncWithoutDetaching($ids->mapWithKeys(fn ($id) => [$id => ['read_at' => now()]])->all());

        return back()->with('success', 'All notifications marked as read.');
    }

    public function manage()
    {
        $ids = Tenancy::accessibleCollegeIds();
        $notifications = SystemNotification::with(['creator', 'college', 'role'])->withCount('readers')
            ->when($ids !== null, fn ($q) => $q->where(fn ($w) => $w->whereIn('college_id', $ids)->orWhere('created_by', auth()->id())))
            ->latest()->paginate(20);

        return view('notifications.manage', compact('notifications'));
    }

    public function create()
    {
        return view('notifications.create', [
            'roles' => Role::orderBy('level')->pluck('name', 'id'),
            'smsDriver' => config('campussetu.sms.driver', 'log'), 'mailer' => config('mail.default'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:191'],
            'message' => ['required', 'string', 'max:2000'],
            'type' => ['required', Rule::in(['info', 'success', 'warning', 'danger'])],
            'audience' => ['required', Rule::in(['all', 'students', 'staff', 'role', 'user'])],
            'role_id' => ['nullable', 'required_if:audience,role', 'exists:roles,id'],
            'user_email' => ['nullable', 'required_if:audience,user', 'email'],
            'send_email' => ['nullable', 'boolean'],
            'send_sms' => ['nullable', 'boolean'],
            'global' => ['nullable', 'boolean'],
        ]);
        $user = auth()->user();
        $collegeId = $user->isSuperAdmin() && $request->boolean('global') ? null : $this->collegeId();
        $targetUserId = null;
        if ($data['audience'] === 'user') {
            $target = User::where('email', $data['user_email'])->first();
            $allowed = $target && ($user->isSuperAdmin() || in_array($target->college_id, Tenancy::accessibleCollegeIds() ?? [], true));
            if (! $allowed) {
                return back()->withInput()->withErrors(['user_email' => 'No user with this email in your college(s).']);
            }
            $targetUserId = $target->id;
        }
        $n = $this->service->create([
            'college_id' => $collegeId, 'title' => $data['title'], 'message' => $data['message'], 'type' => $data['type'], 'audience' => $data['audience'],
            'role_id' => $data['audience'] === 'role' ? $data['role_id'] : null, 'user_id' => $targetUserId,
            'send_email' => $request->boolean('send_email'), 'send_sms' => $request->boolean('send_sms'),
        ]);
        $sent = MessageLog::where('system_notification_id', $n->id)->selectRaw('channel, status, COUNT(*) c')->groupBy('channel', 'status')->get()
            ->map(fn ($r) => "{$r->c} {$r->channel} {$r->status}")->implode(', ');

        return redirect()->route('notifications.manage')->with('success', 'Notification published.'.($sent ? " Messages: {$sent}." : ''));
    }

    public function destroy(SystemNotification $notification)
    {
        $ids = Tenancy::accessibleCollegeIds();
        abort_unless($ids === null || in_array($notification->college_id, $ids, true) || $notification->created_by === auth()->id(), 403);
        $notification->delete();
        ActivityLogger::log('notifications', 'delete', "Notification '{$notification->title}' deleted", $notification, [], $notification->college_id);

        return back()->with('success', 'Notification deleted.');
    }

    public function messageLogs(Request $request)
    {
        $ids = Tenancy::accessibleCollegeIds();
        $logs = MessageLog::query()
            ->when($ids !== null, fn ($q) => $q->whereIn('college_id', $ids))
            ->when($request->filled('channel'), fn ($q) => $q->where('channel', $request->channel))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest()->paginate(30)->withQueryString();

        return view('notifications.messages', compact('logs'));
    }
}
