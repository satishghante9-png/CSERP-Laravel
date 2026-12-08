<?php

namespace App\Support;

use App\Models\College;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

/**
 * College / campus data isolation.
 *
 * - Super Admin: every college (may narrow to one "active" college).
 * - Trust Admin: every college of their trust (may narrow to one).
 * - Everyone else: only their own college.
 */
class Tenancy
{
    protected static ?array $accessibleCache = null;
    protected static ?int $cacheUserId = null;

    public static function user(): ?User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }

    /** College ids the user may access; null means "all colleges". */
    public static function accessibleCollegeIds(): ?array
    {
        $user = static::user();
        if (! $user) {
            return null;
        }
        if (static::$cacheUserId === $user->id && static::$accessibleCache !== null) {
            return static::$accessibleCache === ['*'] ? null : static::$accessibleCache;
        }
        static::$cacheUserId = $user->id;

        if ($user->isSuperAdmin()) {
            static::$accessibleCache = ['*'];

            return null;
        }
        if ($user->hasRole('trust-admin') && $user->trust_id) {
            $ids = College::withoutGlobalScopes()->where('trust_id', $user->trust_id)->pluck('id')->all();
        } else {
            $ids = $user->college_id ? [(int) $user->college_id] : [0];
        }

        return static::$accessibleCache = array_map('intval', $ids ?: [0]);
    }

    public static function canAccessCollege(?int $collegeId): bool
    {
        $ids = static::accessibleCollegeIds();

        return $ids === null || in_array((int) $collegeId, $ids, true);
    }

    /** The college currently being worked on (null = "All colleges" for multi-college users). */
    public static function activeCollegeId(): ?int
    {
        $user = static::user();
        if (! $user) {
            return null;
        }
        $ids = static::accessibleCollegeIds();
        if ($ids !== null && count($ids) === 1) {
            return $ids[0] ?: null;
        }
        $active = session('active_college_id');
        if ($active && static::canAccessCollege((int) $active)) {
            return (int) $active;
        }

        return null;
    }

    public static function setActiveCollege(?int $collegeId): bool
    {
        if ($collegeId === null) {
            session()->forget('active_college_id');

            return true;
        }
        if (! static::canAccessCollege($collegeId)) {
            return false;
        }
        session(['active_college_id' => $collegeId]);

        return true;
    }

    /** Ids used to filter queries; null means no restriction. */
    public static function scopeIds(): ?array
    {
        if (! static::user()) {
            return null;
        }
        $active = static::activeCollegeId();
        if ($active) {
            return [$active];
        }

        return static::accessibleCollegeIds();
    }

    public static function activeCollege(): ?College
    {
        $id = static::activeCollegeId();

        return $id ? College::withoutGlobalScopes()->find($id) : null;
    }

    public static function flush(): void
    {
        static::$accessibleCache = null;
        static::$cacheUserId = null;
    }
}
