<?php

namespace App\Http\Controllers;

use App\Models;
use App\Services\ActivityLogger;
use App\Services\FileUploadService;
use App\Support\Tenancy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Generic, configuration-driven CRUD for master data (config/masters.php).
 * Every query is filtered by college through the models' global scopes, and every
 * select value is validated against the options the user is allowed to see.
 */
class MasterController extends Controller
{
    protected function config(string $type): array
    {
        $cfg = config("masters.{$type}");
        abort_unless($cfg, 404);

        return $cfg;
    }

    protected function authorizeView(array $cfg): void
    {
        abort_unless(auth()->user()->hasAnyPermission(explode('|', $cfg['view'].'|'.$cfg['manage'])), 403);
    }

    protected function authorizeManage(array $cfg): void
    {
        abort_unless(auth()->user()->hasPermission($cfg['manage']), 403);
    }

    /**
     * Trust and college boundaries (v1.0.1):
     * - creating or deleting a Trust is reserved for the customer's Local Super Admin;
     * - creating a College is allowed to the Local Super Admin and to a Trust Admin (inside their own trust only;
     *   the trust select is limited to the user's own trust by the Trust scope and validated against it).
     */
    protected function authorizeInstitution(string $type, string $action): void
    {
        $me = auth()->user();
        if ($me->isSuperAdmin()) {
            return;
        }
        if ($type === 'trusts' && in_array($action, ['create', 'delete'], true)) {
            abort(403, 'Only the Local Super Admin can create or delete a trust.');
        }
        if ($type === 'colleges' && in_array($action, ['create', 'delete'], true)) {
            abort_unless($me->isTrustLevelAdmin(), 403, 'Only the Trust Admin or the Local Super Admin can add or remove colleges.');
        }
    }

    /** Message shown when a second trust is attempted (approved decisions D3 / D7, BLOCKER-1 Option B). */
    public const ONE_TRUST_MESSAGE = 'This installation already has a trust (:trust). CampusSetuERP allows only one Trust per installation: '
        .'add more colleges under the existing trust. A different Trust or organisation needs its own separate installation.';

    /** The trust that already exists in this installation (any user's view, deleted trusts excluded), or null. */
    public static function existingTrust(): ?Models\Trust
    {
        return Models\Trust::withoutGlobalScope('access')->orderBy('id')->first();
    }

    protected function oneTrustMessage(Models\Trust $existing): string
    {
        return str_replace(':trust', $existing->name, self::ONE_TRUST_MESSAGE);
    }

    /** Option sources: key => [model, label callback, parent column]. */
    public static function sourceQuery(string $source, $parent = null): array
    {
        $map = [
            'trusts' => [Models\Trust::class, fn ($r) => $r->name, null, 'name'],
            'colleges' => [Models\College::class, fn ($r) => "{$r->code} – {$r->name}", 'trust_id', 'name'],
            'campuses' => [Models\Campus::class, fn ($r) => $r->name, null, 'name'],
            'departments' => [Models\Department::class, fn ($r) => $r->name, null, 'name'],
            'courses' => [Models\Course::class, fn ($r) => "{$r->code} – {$r->name}", 'department_id', 'name'],
            'academic_years' => [Models\AcademicYear::class, fn ($r) => $r->name.($r->is_current ? ' (current)' : ''), null, 'start_date'],
            'semesters' => [Models\Semester::class, fn ($r) => $r->name, 'course_id', 'number'],
            'classes' => [Models\SchoolClass::class, fn ($r) => $r->name.' ('.($r->academicYear?->name).')', 'course_id', 'name'],
            'divisions' => [Models\Division::class, fn ($r) => 'Division '.$r->name, 'class_id', 'name'],
            'subjects' => [Models\Subject::class, fn ($r) => "{$r->code} – {$r->name}", 'course_id', 'name'],
            'employees' => [Models\Employee::class, fn ($r) => "{$r->full_name} ({$r->employee_code})", 'department_id', 'first_name'],
            'teaching_employees' => [Models\Employee::class, fn ($r) => "{$r->full_name} ({$r->employee_code})", 'department_id', 'first_name'],
            'designations' => [Models\Designation::class, fn ($r) => $r->name, null, 'name'],
            'leave_types' => [Models\LeaveType::class, fn ($r) => $r->name, null, 'name'],
            'fee_categories' => [Models\FeeCategory::class, fn ($r) => $r->name, null, 'name'],
            'fee_structures' => [Models\FeeStructure::class, fn ($r) => $r->name, 'course_id', 'name'],
            'bank_accounts' => [Models\BankAccount::class, fn ($r) => "{$r->name} – {$r->bank_name}", null, 'name'],
            'income_heads' => [Models\AccountHead::class, fn ($r) => $r->name, null, 'name'],
            'expense_heads' => [Models\AccountHead::class, fn ($r) => $r->name, null, 'name'],
            'book_categories' => [Models\BookCategory::class, fn ($r) => $r->name, null, 'name'],
            'certificate_types' => [Models\CertificateType::class, fn ($r) => $r->name, null, 'name'],
        ];
        abort_unless(isset($map[$source]), 404);
        [$class, $label, $parentCol, $order] = $map[$source];
        $q = $class::query()->orderBy($order);
        if ($source === 'teaching_employees') {
            $q->where('staff_type', 'teaching')->where('status', 'active');
        } elseif ($source === 'employees') {
            $q->where('status', 'active');
        } elseif ($source === 'income_heads' || $source === 'expense_heads') {
            $q->where('type', $source === 'income_heads' ? 'income' : 'expense');
        } elseif ($source === 'classes') {
            $q->with('academicYear');
        } elseif ($source === 'academic_years') {
            $q->reorder()->orderByDesc('start_date');
        }
        if ($parent !== null && $parent !== '' && $parentCol) {
            $q->where($parentCol, $parent);
        }

        return [$q, $label];
    }

    public static function options(string $source, $parent = null): array
    {
        [$q, $label] = static::sourceQuery($source, $parent);

        return $q->limit(2000)->get()->mapWithKeys(fn ($r) => [$r->id => $label($r)])->all();
    }

    /** JSON endpoint for dependent dropdowns: /options/{source}?parent=ID */
    public function optionsJson(Request $request, string $source)
    {
        return response()->json(collect(static::options($source, $request->query('parent')))->map(fn ($l, $id) => ['id' => $id, 'label' => $l])->values());
    }

    public function index(Request $request, string $type)
    {
        $cfg = $this->config($type);
        $this->authorizeView($cfg);
        $class = $cfg['model'];
        $q = $class::query()->with(array_merge($cfg['with'] ?? [], $cfg['scoped'] ? ['college'] : []));
        if (($s = trim((string) $request->query('q'))) !== '' && ! empty($cfg['search'])) {
            $q->where(function ($w) use ($cfg, $s) {
                foreach ($cfg['search'] as $col) {
                    $w->orWhere($col, 'like', '%'.$s.'%');
                }
            });
        }
        foreach ($cfg['filters'] ?? [] as $col => $_) {
            if ($request->filled($col)) {
                $q->where($col, $request->query($col));
            }
        }
        $order = $cfg['order'] ?? ['id', 'desc'];
        $q->orderBy($order[0], $order[1]);
        if (isset($order[2])) {
            $q->orderBy($order[2]);
        }
        $records = $q->paginate($this->perPage())->withQueryString();
        $filterOptions = collect($cfg['filters'] ?? [])->map(fn ($f) => [$f[0], static::options($f[1])]);

        return view('masters.index', compact('cfg', 'type', 'records', 'filterOptions'));
    }

    public function create(string $type)
    {
        $cfg = $this->config($type);
        $this->authorizeManage($cfg);
        $this->authorizeInstitution($type, 'create');
        if ($type === 'trusts' && ($existing = static::existingTrust())) {
            return redirect()->route('masters.index', 'trusts')->with('error', $this->oneTrustMessage($existing));
        }

        return view('masters.form', ['cfg' => $cfg, 'type' => $type, 'record' => new $cfg['model'], 'options' => $this->formOptions($cfg)]);
    }

    public function store(Request $request, string $type)
    {
        $cfg = $this->config($type);
        $this->authorizeManage($cfg);
        $this->authorizeInstitution($type, 'create');
        $collegeId = $cfg['scoped'] ? $this->collegeId() : null;
        $data = $this->validated($request, $cfg, null, $collegeId);
        $record = DB::transaction(function () use ($cfg, $data, $collegeId, $type) {
            if ($type === 'trusts') {
                // One Trust per installation (D3 / D7). Checked inside the transaction with a lock so that
                // two simultaneous requests cannot both create a "first" trust.
                $existing = Models\Trust::withoutGlobalScope('access')->orderBy('id')->lockForUpdate()->first();
                if ($existing) {
                    throw ValidationException::withMessages(['name' => $this->oneTrustMessage($existing)]);
                }
            }
            /** @var Model $record */
            $record = new $cfg['model'];
            $record->fill($data);
            if ($collegeId) {
                $record->college_id = $collegeId;
            }
            $record->save();
            $this->afterSave($type, $record);

            return $record;
        });
        ActivityLogger::log('masters', 'create', "{$cfg['title']}: created #{$record->id}", $record);
        if ($type === 'colleges') {
            \App\Support\Tenancy::flush();
        }

        return redirect()->route('masters.index', $type)->with('success', 'Record saved successfully.');
    }

    public function edit(string $type, int $id)
    {
        $cfg = $this->config($type);
        $this->authorizeManage($cfg);
        $record = $cfg['model']::findOrFail($id);

        return view('masters.form', ['cfg' => $cfg, 'type' => $type, 'record' => $record, 'options' => $this->formOptions($cfg)]);
    }

    public function update(Request $request, string $type, int $id)
    {
        $cfg = $this->config($type);
        $this->authorizeManage($cfg);
        $record = $cfg['model']::findOrFail($id);
        $data = $this->validated($request, $cfg, $record, $record->college_id ?? null);
        DB::transaction(function () use ($record, $data, $type) {
            $record->fill($data)->save();
            $this->afterSave($type, $record);
        });
        ActivityLogger::log('masters', 'update', "{$cfg['title']}: updated #{$record->id}", $record, ['changes' => Arr::except($record->getChanges(), ['updated_at'])]);

        return redirect()->route('masters.index', $type)->with('success', 'Record updated successfully.');
    }

    public function destroy(string $type, int $id)
    {
        $cfg = $this->config($type);
        $this->authorizeManage($cfg);
        $this->authorizeInstitution($type, 'delete');
        $record = $cfg['model']::findOrFail($id);
        // Soft deletes bypass the database foreign keys, so check every table that references this record first
        if ($usage = $this->usage($record)) {
            return back()->with('error', 'This record cannot be deleted because it is still used by: '.$usage.'. Mark it inactive instead.');
        }
        try {
            $record->delete();
        } catch (QueryException $e) {
            return back()->with('error', 'This record is in use by other records and cannot be deleted.');
        }
        ActivityLogger::log('masters', 'delete', "{$cfg['title']}: deleted #{$id}", $record);

        return back()->with('success', 'Record deleted.');
    }

    /** Human readable list of live records that reference $record (via the database foreign keys), or '' when unused. */
    protected function usage(Model $record): string
    {
        $refs = \Illuminate\Support\Facades\DB::select(
            'SELECT k.TABLE_NAME t, k.COLUMN_NAME c, r.DELETE_RULE d FROM information_schema.KEY_COLUMN_USAGE k
             JOIN information_schema.REFERENTIAL_CONSTRAINTS r ON r.CONSTRAINT_SCHEMA = k.CONSTRAINT_SCHEMA AND r.CONSTRAINT_NAME = k.CONSTRAINT_NAME AND r.TABLE_NAME = k.TABLE_NAME
             WHERE k.CONSTRAINT_SCHEMA = DATABASE() AND k.REFERENCED_TABLE_NAME = ?', [$record->getTable()]);
        $found = [];
        foreach ($refs as $ref) {
            if ($ref->d === 'CASCADE' && ! \Illuminate\Support\Facades\Schema::hasColumn($ref->t, 'deleted_at')) {
                continue; // purely dependent child rows (e.g. items of a structure) go with the parent
            }
            $q = \Illuminate\Support\Facades\DB::table($ref->t)->where($ref->c, $record->getKey());
            if (\Illuminate\Support\Facades\Schema::hasColumn($ref->t, 'deleted_at')) {
                $q->whereNull('deleted_at');
            }
            if ($n = $q->count()) {
                $found[] = $n.' '.str_replace('_', ' ', $ref->t);
            }
        }

        return implode(', ', $found);
    }

    protected function formOptions(array $cfg): array
    {
        $out = [];
        foreach ($cfg['fields'] as $name => $f) {
            if (($f['type'] ?? 'text') === 'select') {
                $out[$name] = isset($f['source']) ? (isset($f['depends']) ? [] : static::options($f['source'])) : $f['options'];
            }
        }

        return $out;
    }

    protected function validated(Request $request, array $cfg, ?Model $record, ?int $collegeId): array
    {
        $rules = [];
        $checkboxes = [];
        foreach ($cfg['fields'] as $name => $f) {
            $type = $f['type'] ?? 'text';
            if ($type === 'checkbox') {
                $checkboxes[] = $name;
                continue;
            }
            if ($type === 'image') {
                $rules[$name] = FileUploadService::imageRule();
                continue;
            }
            $r = str_replace(['{id}', '{college}'], [$record?->id ?? 'NULL', $collegeId ?? 'NULL'], $f['rules'] ?? 'nullable');
            $r = explode('|', $r);
            if ($type === 'select') {
                $parent = isset($f['depends']) ? $request->input($f['depends']) : null;
                $allowed = isset($f['source']) ? array_keys(static::options($f['source'], $parent)) : array_keys($f['options']);
                $r[] = Rule::in(array_map('strval', $allowed));
            }
            $rules[$name] = $r;
        }
        $data = $request->validate($rules);
        foreach ($checkboxes as $c) {
            $data[$c] = $request->boolean($c);
        }
        foreach ($cfg['fields'] as $name => $f) {
            if (($f['type'] ?? '') === 'select' && array_key_exists($name, $data) && $data[$name] === '') {
                $data[$name] = null;
            }
            if (($f['type'] ?? '') === 'image') {
                unset($data[$name]);
                if ($request->hasFile($name)) {
                    $data[$name] = app(FileUploadService::class)->storePublicImage($request->file($name), $f['folder'] ?? 'images');
                }
            }
        }
        // Composite uniqueness inside a college
        if (! empty($cfg['unique_together'])) {
            $q = $cfg['model']::query();
            foreach ($cfg['unique_together'] as $col) {
                $q->where($col, $data[$col] ?? null);
            }
            if ($record) {
                $q->whereKeyNot($record->id);
            }
            if ($q->exists()) {
                throw ValidationException::withMessages([$cfg['unique_together'][0] => 'A record with the same '.implode(' / ', $cfg['unique_together']).' already exists.']);
            }
        }

        return $data;
    }

    protected function afterSave(string $type, Model $record): void
    {
        if ($type === 'colleges' && $record->wasRecentlyCreated) {
            \App\Support\CollegeDefaults::seed($record->id);
        }
        if ($type === 'academic-years' && $record->is_current) {
            Models\AcademicYear::where('college_id', $record->college_id)->whereKeyNot($record->id)->update(['is_current' => false]);
        }
        if ($type === 'bank-accounts' && $record->is_default) {
            Models\BankAccount::where('college_id', $record->college_id)->whereKeyNot($record->id)->update(['is_default' => false]);
        }
    }
}
