<?php

namespace App\Services;

use App\Models\Examination;
use App\Models\ExamSubject;
use App\Models\Grade;
use App\Models\Mark;
use App\Models\Result;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExamService
{
    protected array $grades = [];

    public function gradeFor(int $collegeId, float $percent): ?string
    {
        $this->grades[$collegeId] ??= Grade::withoutGlobalScopes()->where('college_id', $collegeId)->orderByDesc('min_percent')->get();
        foreach ($this->grades[$collegeId] as $g) {
            if ($percent >= (float) $g->min_percent) {
                return $g->name;
            }
        }

        return null;
    }

    public function gradePoint(int $collegeId, ?string $grade): float
    {
        $this->grades[$collegeId] ??= Grade::withoutGlobalScopes()->where('college_id', $collegeId)->orderByDesc('min_percent')->get();

        return (float) ($this->grades[$collegeId]->firstWhere('name', $grade)?->grade_point ?? 0);
    }

    /** @param array<int,array{theory?:float,internal?:float,practical?:float,absent?:bool}> $rows keyed by student_id */
    public function saveMarks(ExamSubject $es, array $rows): int
    {
        $exam = $es->examination()->withoutGlobalScopes()->first();
        if ($exam->status === 'published') {
            throw ValidationException::withMessages(['marks' => 'Results are published; marks are locked.']);
        }
        $count = 0;
        DB::transaction(function () use ($es, $rows, $exam, &$count) {
            foreach ($rows as $studentId => $r) {
                $absent = ! empty($r['absent']);
                $t = $absent ? 0 : (float) ($r['theory'] ?? 0);
                $in = $absent ? 0 : (float) ($r['internal'] ?? 0);
                $p = $absent ? 0 : (float) ($r['practical'] ?? 0);
                if ($t > $es->max_theory || $in > $es->max_internal || $p > $es->max_practical || min($t, $in, $p) < 0) {
                    throw ValidationException::withMessages(['marks' => "Marks for student #{$studentId} exceed the allowed maximum."]);
                }
                $total = round($t + $in + $p, 2);
                $max = $es->maxTotal();
                $pct = $max > 0 ? $total * 100 / $max : 0;
                Mark::updateOrCreate(['exam_subject_id' => $es->id, 'student_id' => $studentId], [
                    'theory_marks' => $t, 'internal_marks' => $in, 'practical_marks' => $p, 'total_marks' => $total,
                    'grade' => $absent ? 'AB' : $this->gradeFor($exam->college_id, $pct), 'is_absent' => $absent,
                    'is_pass' => ! $absent && $pct >= (float) $es->passing_percent, 'entered_by' => auth()->id(),
                ]);
                $count++;
            }
        });
        ActivityLogger::log('exams', 'marks', "Marks saved for {$count} students ({$exam->name})", $exam);

        return $count;
    }

    /** Compute results and ranks for every student of the exam. */
    public function computeResults(Examination $exam): int
    {
        $exam->load('examSubjects');
        $esIds = $exam->examSubjects->pluck('id');
        $maxTotal = $exam->examSubjects->sum(fn ($es) => $es->maxTotal());
        $atktLimit = (int) setting('atkt_max_subjects', 2, $exam->college_id);
        $students = $exam->studentsQuery()->withoutGlobalScope('college')->get();
        $n = 0;
        DB::transaction(function () use ($exam, $esIds, $maxTotal, $atktLimit, $students, &$n) {
            foreach ($students as $s) {
                $marks = Mark::whereIn('exam_subject_id', $esIds)->where('student_id', $s->id)->get();
                if ($marks->isEmpty()) {
                    continue;
                }
                $total = (float) $marks->sum('total_marks');
                $pct = $maxTotal > 0 ? round($total * 100 / $maxTotal, 2) : 0;
                $failed = $esIds->count() - $marks->where('is_pass', true)->count();
                $status = $failed === 0 ? 'pass' : ($failed <= $atktLimit ? 'atkt' : 'fail');
                $grade = $this->gradeFor($exam->college_id, $pct);
                $sgpa = $marks->count() ? round($marks->avg(fn ($m) => $this->gradePoint($exam->college_id, $m->grade)), 2) : null;
                Result::updateOrCreate(['examination_id' => $exam->id, 'student_id' => $s->id], [
                    'total_marks' => $total, 'max_marks' => $maxTotal, 'percentage' => $pct, 'grade' => $grade,
                    'sgpa' => $sgpa, 'result_status' => $status, 'is_published' => $exam->status === 'published',
                ]);
                $n++;
            }
            // Ranks among passed students
            $rank = 0;
            foreach (Result::where('examination_id', $exam->id)->orderByDesc('percentage')->get() as $r) {
                $r->update(['rank' => $r->result_status === 'pass' ? ++$rank : null]);
            }
            if ($exam->status === 'scheduled') {
                $exam->update(['status' => 'completed']);
            }
        });
        ActivityLogger::log('exams', 'results', "Results computed for {$exam->name} ({$n} students)", $exam);

        return $n;
    }

    public function publish(Examination $exam): void
    {
        if (! Result::where('examination_id', $exam->id)->exists()) {
            throw ValidationException::withMessages(['exam' => 'Compute results before publishing.']);
        }
        DB::transaction(function () use ($exam) {
            Result::where('examination_id', $exam->id)->update(['is_published' => true]);
            $exam->update(['status' => 'published', 'result_published_at' => now()]);
        });
        ActivityLogger::log('exams', 'publish', "Results published for {$exam->name}", $exam);
    }
}
