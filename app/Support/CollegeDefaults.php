<?php

namespace App\Support;

use App\Models\AccountHead;
use App\Models\CertificateType;
use App\Models\FeeCategory;
use App\Models\Grade;
use App\Models\LeaveType;

/**
 * Standard starting data for a newly created college, so it can be used immediately.
 * Safe to run more than once (existing records are kept).
 */
class CollegeDefaults
{
    public const GRADES = [
        ['O', 90, 100, 10, 'Outstanding'], ['A+', 80, 89.99, 9, 'Excellent'], ['A', 70, 79.99, 8, 'Very Good'], ['B+', 60, 69.99, 7, 'Good'],
        ['B', 55, 59.99, 6, 'Above Average'], ['C', 50, 54.99, 5, 'Average'], ['P', 40, 49.99, 4, 'Pass'], ['F', 0, 39.99, 0, 'Fail'],
    ];

    public static function seed(int $collegeId): void
    {
        foreach (self::GRADES as [$g, $min, $max, $gp, $remark]) {
            Grade::withoutGlobalScopes()->firstOrCreate(['college_id' => $collegeId, 'name' => $g], ['min_percent' => $min, 'max_percent' => $max, 'grade_point' => $gp, 'remark' => $remark]);
        }
        foreach (CertificateTemplates::defaults() as $code => [$name, $template]) {
            CertificateType::withoutGlobalScopes()->firstOrCreate(['college_id' => $collegeId, 'code' => $code], ['name' => $name, 'template' => $template, 'is_active' => true]);
        }
        foreach ([['Casual Leave', 8, true], ['Sick Leave', 10, true], ['Earned Leave', 15, true], ['Leave Without Pay', 0, false]] as [$name, $days, $paid]) {
            LeaveType::withoutGlobalScopes()->firstOrCreate(['college_id' => $collegeId, 'name' => $name], ['days_per_year' => $days, 'is_paid' => $paid]);
        }
        foreach ([['TUI', 'Tuition Fee'], ['ADM', 'Admission Fee'], ['EXM', 'Examination Fee'], ['LIB', 'Library Fee'], ['DEV', 'Development Fee']] as [$code, $name]) {
            FeeCategory::withoutGlobalScopes()->firstOrCreate(['college_id' => $collegeId, 'code' => $code], ['name' => $name]);
        }
        foreach (['Donation', 'Interest', 'Other Income'] as $h) {
            AccountHead::withoutGlobalScopes()->firstOrCreate(['college_id' => $collegeId, 'name' => $h, 'type' => 'income']);
        }
        foreach (['Electricity', 'Stationery', 'Maintenance', 'Salary', 'Other Expense'] as $h) {
            AccountHead::withoutGlobalScopes()->firstOrCreate(['college_id' => $collegeId, 'name' => $h, 'type' => 'expense']);
        }
    }
}
