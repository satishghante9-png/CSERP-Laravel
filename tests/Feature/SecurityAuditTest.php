<?php

namespace Tests\Feature;

use App\Models;
use App\Models\User;
use App\Support\Tenancy;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Pre-delivery audit sweeps:
 *  1. every role x every permission-protected page (no hand-picked samples)
 *  2. every record page opened by College A's admin with College B's record ids
 */
class SecurityAuditTest extends TestCase
{
    public function test_every_role_is_allowed_or_denied_exactly_per_its_permissions(): void
    {
        $routes = collect(Route::getRoutes()->getRoutes())->filter(function ($r) {
            return in_array('GET', $r->methods()) && ! str_contains($r->uri(), '{')
                && collect($r->gatherMiddleware())->contains(fn ($m) => is_string($m) && str_starts_with($m, 'permission:'));
        });
        $this->assertGreaterThan(40, $routes->count(), 'Too few protected routes found');

        $users = ['collegeadmin', 'principal', 'admission', 'documents', 'eligibility', 'accountant', 'hod', 'faculty', 'exam', 'librarian', 'hr', 'student'];
        $violations = [];
        $checked = 0;
        foreach ($users as $who) {
            $user = $this->loginAs($who);
            foreach ($routes as $r) {
                $perms = explode('|', substr(collect($r->gatherMiddleware())->first(fn ($m) => is_string($m) && str_starts_with($m, 'permission:')), 11));
                $allowed = $user->fresh()->hasAnyPermission($perms);
                Tenancy::flush();
                $status = $this->get('/'.ltrim($r->uri(), '/'))->getStatusCode();
                $checked++;
                if ($allowed && ($status === 403 || $status >= 500)) {
                    $violations[] = "{$who} SHOULD open /{$r->uri()} but got {$status}";
                }
                if (! $allowed && $status !== 403) {
                    $violations[] = "{$who} must NOT open /{$r->uri()} but got {$status}";
                }
            }
        }
        $this->assertSame([], $violations, implode("\n", $violations));
        $this->assertGreaterThan(500, $checked);
    }

    public function test_college_a_admin_cannot_open_any_college_b_record(): void
    {
        $b = Models\College::withoutGlobalScopes()->where('code', '!=', null)->orderByDesc('id')->first();
        // Demo data has no exams / timetables in college B: copy one from college A so those pages are covered too.
        $courseB = Models\Course::withoutGlobalScope('college')->where('college_id', $b->id)->value('id');
        foreach ([Models\Examination::class, Models\Timetable::class] as $class) {
            $src = $class::withoutGlobalScope('college')->where('college_id', '!=', $b->id)->first();
            if ($src && ! $class::withoutGlobalScope('college')->where('college_id', $b->id)->exists()) {
                $copy = $src->replicate();
                $copy->college_id = $b->id;
                if (array_key_exists('course_id', $copy->getAttributes())) {
                    $copy->course_id = $courseB;
                }
                foreach (['name', 'title'] as $col) {
                    if (array_key_exists($col, $copy->getAttributes())) {
                        $copy->{$col} .= ' (college B audit copy)';
                    }
                }
                $copy->save();
                if ($class === Models\Examination::class && ($es = Models\ExamSubject::where('examination_id', $src->id)->first())) {
                    $esCopy = $es->replicate();
                    $esCopy->examination_id = $copy->id;
                    $esCopy->save();
                }
            }
        }

        $other = function (string $class) use ($b) {
            if ($class === Models\ExamSubject::class) { // no college_id column: go through its examination
                $examIds = Models\Examination::withoutGlobalScope('college')->where('college_id', $b->id)->pluck('id');

                return Models\ExamSubject::whereIn('examination_id', $examIds)->value('id');
            }

            return $class::withoutGlobalScope('college')->where('college_id', $b->id)->value('id');
        };
        $map = [
            'admissions/merit-lists/{meritList}' => Models\MeritList::class,
            'admissions/{admission}' => Models\AdmissionApplication::class,
            'admissions/{admission}/edit' => Models\AdmissionApplication::class,
            'admissions/{admission}/print' => Models\AdmissionApplication::class,
            'certificates/{certificate}/pdf' => Models\Certificate::class,
            'employees/{employee}' => Models\Employee::class,
            'employees/{employee}/edit' => Models\Employee::class,
            'exams/exam-subjects/{examSubject}/marks' => Models\ExamSubject::class,
            'exams/{exam}' => Models\Examination::class,
            'exams/{exam}/edit' => Models\Examination::class,
            'exams/{exam}/results' => Models\Examination::class,
            'fees/invoices/{invoice}' => Models\StudentInvoice::class,
            'fees/receipts/{payment}' => Models\Payment::class,
            'fees/structures/{structure}' => Models\FeeStructure::class,
            'fees/structures/{structure}/edit' => Models\FeeStructure::class,
            'files/admission-document/{document}' => Models\AdmissionDocument::class,
            'files/application-photo/{admission}' => Models\AdmissionApplication::class,
            'files/employee-photo/{employee}' => Models\Employee::class,
            'files/student-document/{document}' => Models\StudentDocument::class,
            'files/student-photo/{student}' => Models\Student::class,
            'payroll/{payroll}/slip' => Models\PayrollRecord::class,
            'students/{student}' => Models\Student::class,
            'students/{student}/edit' => Models\Student::class,
            'students/{student}/id-card' => Models\Student::class,
            'timetables/{timetable}' => Models\Timetable::class,
        ];
        $this->loginAs('collegeadmin');
        $violations = [];
        $skipped = [];
        $tested = 0;
        foreach ($map as $uri => $class) {
            $id = $other($class);
            if (! $id) {
                $skipped[] = $uri; // no record of that kind in college B demo data

                continue;
            }
            $url = '/'.preg_replace('/\{[^}]+\}/', (string) $id, $uri);
            Tenancy::flush();
            $status = $this->get($url)->getStatusCode();
            $tested++;
            if (! in_array($status, [403, 404], true)) {
                $violations[] = "{$url} returned {$status}";
            }
        }
        // marksheet of a college B student for a college B exam
        $examB = $other(Models\Examination::class);
        $studentB = $other(Models\Student::class);
        if ($examB && $studentB) {
            $status = $this->get("/exams/{$examB}/marksheet/{$studentB}")->getStatusCode();
            $tested++;
            if (! in_array($status, [403, 404], true)) {
                $violations[] = "marksheet returned {$status}";
            }
        }
        // user account of the other college
        $userB = User::where('email', 'sitadmin@campussetu.local')->value('id');
        $status = $this->get("/users/{$userB}/edit")->getStatusCode();
        $tested++;
        if (! in_array($status, [403, 404], true)) {
            $violations[] = "users/{$userB}/edit returned {$status}";
        }

        $this->assertSame([], $violations, implode("\n", $violations));
        $this->assertGreaterThanOrEqual(15, $tested, "Only {$tested} cross-college URLs could be tested");
        fwrite(STDERR, "\n[audit] cross-college URLs tested: {$tested}; skipped (no data): ".implode(', ', $skipped)."\n");
    }
}
