<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class SystemNotification extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['send_email' => 'boolean', 'send_sms' => 'boolean'];
    }

    public function college(): BelongsTo
    {
        return $this->belongsTo(College::class)->withoutGlobalScopes();
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function readers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'notification_reads')->withPivot('read_at');
    }

    /** Notifications visible to a user. */
    public function scopeVisibleTo(Builder $q, User $user): Builder
    {
        $roleIds = $user->roles->pluck('id')->all();
        $isStudent = (bool) $user->student_id;

        return $q->where(function ($w) use ($user) {
            $w->whereNull('college_id');
            if ($user->isSuperAdmin()) {
                $w->orWhereNotNull('college_id');
            } elseif ($ids = \App\Support\Tenancy::accessibleCollegeIds()) {
                $w->orWhereIn('college_id', $ids);
            }
        })->where(function ($w) use ($user, $roleIds, $isStudent) {
            $w->where('audience', 'all')
                ->orWhere(fn ($x) => $x->where('audience', $isStudent ? 'students' : 'staff'))
                ->orWhere(fn ($x) => $x->where('audience', 'role')->whereIn('role_id', $roleIds ?: [0]))
                ->orWhere(fn ($x) => $x->where('audience', 'user')->where('user_id', $user->id));
        });
    }

    public function scopeUnreadBy(Builder $q, User $user): Builder
    {
        return $q->whereDoesntHave('readers', fn ($r) => $r->where('users.id', $user->id));
    }
}
