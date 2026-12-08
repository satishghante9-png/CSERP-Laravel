<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Support\Tenancy;
use Illuminate\Database\Eloquent\Model;

/** Writes the audit trail (who did what, when, from where). */
class ActivityLogger
{
    public static function log(string $module, string $action, string $description, ?Model $subject = null, array $properties = [], ?int $collegeId = null): void
    {
        try {
            $req = request();
            ActivityLog::create([
                'user_id' => auth()->id(),
                'college_id' => $collegeId ?? ($subject?->college_id ?? Tenancy::activeCollegeId() ?? auth()->user()?->college_id),
                'module' => $module,
                'action' => $action,
                'subject_type' => $subject ? $subject::class : null,
                'subject_id' => $subject?->getKey(),
                'description' => mb_substr($description, 0, 500),
                'properties' => $properties ?: null,
                'ip_address' => $req?->ip(),
                'user_agent' => mb_substr((string) $req?->userAgent(), 0, 255),
            ]);
        } catch (\Throwable $e) {
            report($e); // never break a business action because the audit insert failed
        }
    }
}
