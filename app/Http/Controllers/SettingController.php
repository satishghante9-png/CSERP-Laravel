<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\College;
use App\Models\Setting;
use App\Services\ActivityLogger;
use App\Services\BackupService;
use App\Services\FileUploadService;
use App\Support\Tenancy;
use Database\Seeders\SettingsSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SettingController extends Controller
{
    /**
     * Where an ordinary settings save goes (v1.0.1, M1 fix):
     * - one active college selected: that college only;
     * - Local Super Admin with "All colleges": the installation-wide default row (college-specific values keep overriding it);
     * - anyone else with "All colleges": nowhere. They must select one college, or use the separate
     *   "Apply to several colleges" action (bulk preview + confirmation, selected fields only).
     * College-specific settings are therefore never copied to other colleges silently.
     *
     * @return array{0: string, 1: int|null} ['college', id] | ['default', null] | ['none', null]
     */
    protected function saveTarget(): array
    {
        if ($college = Tenancy::activeCollege()) {
            return ['college', $college->id];
        }

        return auth()->user()->isSuperAdmin() ? ['default', null] : ['none', null];
    }

    /** Colleges the user may change settings for: every college of their authorised scope (never another trust's). */
    protected function authorisedColleges()
    {
        $ids = Tenancy::accessibleCollegeIds(); // null = Local Super Admin (the installation's only trust)
        $q = College::withoutGlobalScope('access')->orderBy('name');
        if ($ids !== null) {
            $q->whereIn('id', array_values(array_filter($ids)) ?: [0]);
        }

        return $q->get();
    }

    /** Validation rules of one settings group. */
    protected function groupRules(string $section): array
    {
        $group = SettingsSeeder::DEFAULTS[$section] ?? abort(404);
        $rules = [];
        foreach ($group as $key => $_) {
            $rules[$key] = ['nullable', 'string', 'max:2000'];
        }
        $rules['online_admission_open'] = ['nullable', Rule::in(['0', '1'])];
        $rules['library_loan_days'] = ['required', 'integer', 'min:1', 'max:365'];
        $rules['library_fine_per_day'] = ['required', 'numeric', 'min:0', 'max:1000'];
        $rules['library_max_books'] = ['required', 'integer', 'min:1', 'max:50'];
        $rules['atkt_max_subjects'] = ['required', 'integer', 'min:0', 'max:20'];
        foreach (['application_no_format', 'admission_no_format', 'student_id_format'] as $f) {
            $rules[$f] = ['required', 'string', 'max:60', 'regex:/\{SEQ(:\d+)?\}/'];
        }
        $rules['receipt_prefix'] = ['required', 'alpha_dash', 'max:20'];

        return array_intersect_key($rules, $group);
    }

    public function edit()
    {
        $college = Tenancy::activeCollege();
        [$target] = $this->saveTarget();
        // Values shown: the active college's, or the installation defaults. Never one college's values presented as "all".
        $showFor = $college?->id;
        $values = [];
        foreach (SettingsSeeder::DEFAULTS as $items) {
            foreach ($items as $key => $default) {
                $values[$key] = Setting::get($key, $default, $showFor);
            }
        }
        $years = $college ? AcademicYear::where('college_id', $college->id)->orderByDesc('start_date')->get() : collect();
        $subtitle = $target === 'none'
            ? 'Select a college in the top bar to edit that college\'s settings. To change chosen fields in several colleges at once, use "Apply to several colleges".'
            : null;

        return view('settings.edit', ['college' => $college, 'trust' => $college?->trust, 'values' => $values, 'groups' => SettingsSeeder::DEFAULTS,
            'years' => $years, 'subtitle' => $subtitle, 'canSave' => $target !== 'none',
            'canBulk' => $this->authorisedColleges()->count() > 1]);
    }

    public function update(Request $request, FileUploadService $files)
    {
        $college = Tenancy::activeCollege();
        $section = $request->input('section');

        if ($section === 'college') {
            abort_unless($college, 422, 'Select a college first.');
            $data = $request->validate([
                'name' => ['required', 'string', 'max:191'], 'short_name' => ['nullable', 'string', 'max:60'], 'university' => ['nullable', 'string', 'max:191'],
                'affiliation' => ['nullable', 'string', 'max:191'], 'principal_name' => ['nullable', 'string', 'max:191'], 'phone' => ['nullable', 'string', 'max:20'],
                'email' => ['nullable', 'email', 'max:191'], 'website' => ['nullable', 'string', 'max:191'], 'address' => ['nullable', 'string', 'max:1000'],
                'city' => ['nullable', 'string', 'max:100'], 'state' => ['nullable', 'string', 'max:100'], 'pincode' => ['nullable', 'string', 'max:10'],
                'logo' => FileUploadService::imageRule(),
            ]);
            if ($request->hasFile('logo')) {
                $data['logo'] = $files->storePublicImage($request->file('logo'), 'logos');
            } else {
                unset($data['logo']);
            }
            $college->update($data);
        } elseif ($section === 'trust') {
            abort_unless($college && (auth()->user()->hasPermission('institution.manage') || auth()->user()->hasRole('trust-admin')), 403);
            $trust = $college->trust;
            $data = $request->validate([
                'trust_name' => ['required', 'string', 'max:191'], 'registration_no' => ['nullable', 'string', 'max:100'], 'chairman_name' => ['nullable', 'string', 'max:191'],
                'trust_address' => ['nullable', 'string', 'max:1000'], 'trust_phone' => ['nullable', 'string', 'max:20'], 'trust_email' => ['nullable', 'email', 'max:191'],
                'trust_logo' => FileUploadService::imageRule(),
            ]);
            $update = ['name' => $data['trust_name'], 'registration_no' => $data['registration_no'], 'chairman_name' => $data['chairman_name'],
                'address' => $data['trust_address'], 'phone' => $data['trust_phone'], 'email' => $data['trust_email']];
            if ($request->hasFile('trust_logo')) {
                $update['logo'] = $files->storePublicImage($request->file('trust_logo'), 'logos');
            }
            $trust->update($update);
        } elseif ($section === 'academic_year') {
            abort_unless($college, 422);
            $request->validate(['academic_year_id' => ['required', 'integer']]);
            $year = AcademicYear::where('college_id', $college->id)->findOrFail($request->academic_year_id);
            DB::transaction(function () use ($college, $year) {
                AcademicYear::where('college_id', $college->id)->update(['is_current' => false]);
                $year->update(['is_current' => true]);
            });
        } else {
            $group = SettingsSeeder::DEFAULTS[$section] ?? abort(404);
            [$target, $targetId] = $this->saveTarget();
            if ($target === 'none') {
                return redirect()->route('settings.edit', ['tab' => $section])->with('error',
                    'Nothing was saved. Select one college in the top bar to edit its settings, or use "Apply to several colleges" to change chosen fields in chosen colleges.');
            }
            $data = $request->validate(array_map(fn ($r) => array_merge(['sometimes'], $r), $this->groupRules($section)));
            foreach ($group as $key => $_) {
                if ($request->has($key) || $key === 'online_admission_open') {
                    $value = $key === 'online_admission_open' ? ($request->boolean($key) ? '1' : '0') : ($data[$key] ?? null);
                    Setting::put($key, $value, $targetId, $section);
                }
            }
            ActivityLogger::log('settings', 'update', "Settings updated: {$section}", null,
                ['target' => $target === 'default' ? 'installation default' : 'college'], $targetId);

            return redirect()->route('settings.edit', ['tab' => $section])->with('success', $target === 'default'
                ? 'Installation-wide default settings saved. Colleges with their own values keep them.' : 'Settings saved for this college.');
        }
        ActivityLogger::log('settings', 'update', "Settings updated: {$section}", null, [], $college?->id);

        return redirect()->route('settings.edit', ['tab' => $section])->with('success', 'Settings saved.');
    }

    /* ------------------------------------------------------------------
     * "Apply to several colleges" (v1.0.1, M1 fix): an explicit, separate action.
     * Step 1 form: the user ticks the fields and the colleges. Step 2 preview: every affected
     * college and field with its current and new value. Step 3 apply: only after confirmation,
     * only the ticked fields, only the ticked colleges, only colleges in the user's own scope.
     * ------------------------------------------------------------------ */

    public function bulkForm(Request $request)
    {
        $section = (string) $request->query('section', 'admission');
        abort_unless(isset(SettingsSeeder::DEFAULTS[$section]), 404);
        $colleges = $this->authorisedColleges();
        abort_if($colleges->isEmpty(), 403, 'Your account is not linked to any college.');
        $defaults = [];
        foreach (SettingsSeeder::DEFAULTS[$section] as $key => $default) {
            $defaults[$key] = Setting::get($key, $default);
        }

        return view('settings.bulk', ['section' => $section, 'fields' => SettingsSeeder::DEFAULTS[$section], 'defaults' => $defaults,
            'colleges' => $colleges, 'sections' => array_keys(SettingsSeeder::DEFAULTS)]);
    }

    public function bulkPreview(Request $request)
    {
        [$section, $fields, $values, $colleges] = $this->bulkInput($request);
        $rows = $colleges->map(fn ($c) => ['college' => $c, 'fields' => collect($fields)->mapWithKeys(fn ($key) => [$key => [
            'current' => Setting::get($key, SettingsSeeder::DEFAULTS[$section][$key], $c->id),
            'own' => Setting::where('college_id', $c->id)->where('key', $key)->exists(),
            'new' => $values[$key],
        ]])->all()]);

        return view('settings.bulk-preview', ['section' => $section, 'fields' => $fields, 'values' => $values, 'rows' => $rows,
            'collegeIds' => $colleges->pluck('id')->all(), 'token' => $this->bulkToken($section, $fields, $values, $colleges->pluck('id')->all())]);
    }

    public function bulkApply(Request $request)
    {
        [$section, $fields, $values, $colleges] = $this->bulkInput($request);
        $request->validate(['confirm' => ['accepted'], 'token' => ['required', 'string']],
            ['confirm.accepted' => 'Tick the confirmation box to apply the previewed changes.']);
        $ids = $colleges->pluck('id')->all();
        if (! hash_equals($this->bulkToken($section, $fields, $values, $ids), (string) $request->input('token'))) {
            return redirect()->route('settings.bulk', ['section' => $section])
                ->with('error', 'The changes did not match the preview, so nothing was applied. Please preview again.');
        }
        DB::transaction(function () use ($section, $fields, $values, $ids) {
            foreach ($ids as $collegeId) {
                foreach ($fields as $key) {
                    Setting::put($key, $values[$key], $collegeId, $section);
                }
            }
        });
        ActivityLogger::log('settings', 'bulk_apply', 'Settings applied to '.count($ids)." college(s): {$section} (".implode(', ', $fields).')', null,
            ['section' => $section, 'fields' => $fields, 'colleges' => $ids], count($ids) === 1 ? $ids[0] : null);

        return redirect()->route('settings.edit', ['tab' => $section])->with('success',
            count($fields).' field(s) applied to '.count($ids).' college(s). All other fields and colleges were left unchanged.');
    }

    /**
     * Validated bulk input. Fields must belong to the section; colleges must be in the user's own scope
     * (a Trust Admin can never reach another trust's colleges); values are validated with the normal rules.
     *
     * @return array{0: string, 1: string[], 2: array<string, string|null>, 3: \Illuminate\Support\Collection}
     */
    protected function bulkInput(Request $request): array
    {
        $request->validate(['section' => ['required', Rule::in(array_keys(SettingsSeeder::DEFAULTS))]]);
        $section = $request->input('section');
        $groupRules = $this->groupRules($section);
        $authorised = $this->authorisedColleges();
        $request->validate([
            'fields' => ['required', 'array', 'min:1'],
            'fields.*' => ['string', 'distinct', Rule::in(array_keys($groupRules))],
            'colleges' => ['required', 'array', 'min:1'],
            'colleges.*' => ['integer', 'distinct', Rule::in($authorised->pluck('id')->all())],
        ], [
            'fields.required' => 'Tick at least one field to apply.',
            'colleges.required' => 'Tick at least one college.',
            'colleges.*.in' => 'You can only change settings of colleges you are authorised for.',
        ]);
        $fields = array_values(array_intersect(array_keys($groupRules), $request->input('fields'))); // fixed order
        $rules = [];
        foreach ($fields as $key) {
            $rules["values.{$key}"] = $key === 'online_admission_open' ? ['required', Rule::in(['0', '1'])] : $groupRules[$key];
        }
        $request->validate($rules);
        $values = [];
        foreach ($fields as $key) {
            $values[$key] = $request->input("values.{$key}");
        }
        $wanted = array_map('intval', $request->input('colleges'));

        return [$section, $fields, $values, $authorised->whereIn('id', $wanted)->values()];
    }

    /** Ties the confirmation to exactly what was previewed (user, section, fields, values, colleges). */
    protected function bulkToken(string $section, array $fields, array $values, array $collegeIds): string
    {
        sort($collegeIds);

        return hash_hmac('sha256', json_encode([auth()->id(), $section, $fields, $values, $collegeIds]), (string) config('app.key'));
    }

    public function systemInfo(BackupService $backup)
    {
        $exts = ['openssl', 'pdo', 'pdo_mysql', 'mbstring', 'tokenizer', 'xml', 'ctype', 'json', 'fileinfo', 'bcmath', 'zip', 'gd', 'intl', 'curl'];
        $info = [
            'Application' => config('app.name').' v'.config('campussetu.version'),
            'Environment' => app()->environment(),
            'Laravel' => app()->version(),
            'PHP' => PHP_VERSION,
            'Database' => DB::selectOne('select version() v')->v,
            'Database name' => DB::getDatabaseName(),
            'mysqldump' => $backup->binary('mysqldump'),
            'Upload limit (PHP)' => ini_get('upload_max_filesize'),
            'Timezone' => config('app.timezone'),
            'Storage free space' => round(disk_free_space(storage_path()) / 1073741824, 1).' GB',
        ];

        return view('settings.system', ['info' => $info, 'extensions' => collect($exts)->mapWithKeys(fn ($e) => [$e => extension_loaded($e)])]);
    }
}
