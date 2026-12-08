<?php

namespace App\Http\Controllers;

use App\Services\ActivityLogger;
use App\Services\LicenceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Licence page: enter the SAISCOM licence key (paste it or choose the .lic file), check it, then activate it.
 * Step 1 "check" only reads the key and shows what it contains; step 2 "activate" needs the user's password.
 * Open to the Local Super Admin and Trust Admins only. Nothing is sent to SAISCOM (offline activation, P3).
 */
class LicenceController extends Controller implements \Illuminate\Routing\Controllers\HasMiddleware
{
    public function __construct(protected LicenceService $service) {}

    public static function middleware(): array
    {
        return [function ($request, $next) {
            abort_unless(app(LicenceService::class)->canManage($request->user()), 403, 'The licence is managed by the Super Admin and the Trust Admin only.');

            return $next($request);
        }];
    }

    public function index(Request $request)
    {
        $this->service->touchLastSeen();
        $pending = null;
        if ($key = $request->session()->get('licence_pending')) {
            try {
                $pending = $this->service->check($key, $request->user());
            } catch (RuntimeException $e) {
                $request->session()->forget('licence_pending');
            }
        }

        return view('licence.index', [
            'status' => $this->service->status(),
            'installationId' => $this->service->installationId(),
            'pending' => $pending,
        ]);
    }

    public function check(Request $request)
    {
        $request->validate([
            'licence_key' => ['nullable', 'string', 'max:5000'],
            'licence_file' => ['nullable', 'file', 'max:16'],
        ], ['licence_file.max' => 'This is not a licence file (too large).']);
        $key = (string) $request->input('licence_key');
        if ($request->hasFile('licence_file')) {
            $key = (string) file_get_contents($request->file('licence_file')->getRealPath());
        }
        if (trim($key) === '') {
            throw ValidationException::withMessages(['licence_key' => 'Paste the licence key, or choose the licence file (.lic) you received from SAISCOM.']);
        }
        try {
            $this->service->check($key, $request->user());
        } catch (RuntimeException $e) {
            $request->session()->forget('licence_pending');
            ActivityLogger::log('licence', 'rejected', 'Licence key refused: '.mb_substr($e->getMessage(), 0, 200), null,
                ['key_sha256' => hash('sha256', $this->service->normalise($key))]);

            return redirect()->route('licence.index')->withInput($request->only('licence_key'))->with('licence_error', $e->getMessage());
        }
        $request->session()->put('licence_pending', $this->service->normalise($key));

        return redirect()->route('licence.index');
    }

    public function activate(Request $request)
    {
        $request->validate([
            'password' => ['required', 'string'],
            'confirm' => ['accepted'],
        ], ['confirm.accepted' => 'Tick the box to confirm the licence details.']);
        if (! Hash::check((string) $request->input('password'), (string) $request->user()->password)) {
            throw ValidationException::withMessages(['password' => 'The password is not correct.']);
        }
        $key = (string) $request->session()->get('licence_pending');
        if ($key === '') {
            return redirect()->route('licence.index')->with('error', 'Enter the licence key first.');
        }
        try {
            $lic = $this->service->activate($key, $request->user())['licence'];
        } catch (RuntimeException $e) {
            $request->session()->forget('licence_pending');

            return redirect()->route('licence.index')->with('licence_error', $e->getMessage());
        }
        $request->session()->forget('licence_pending');
        // Metadata only; the key itself is never logged.
        ActivityLogger::log('licence', 'activated', "Licence activated for {$lic['tenant_id']} valid until {$lic['valid_until']}", null, [
            'tenant_id' => $lic['tenant_id'], 'licence_no' => $lic['licence_no'], 'valid_until' => $lic['valid_until'],
            'colleges' => $lic['colleges'], 'kid' => $lic['kid'], 'key_sha256' => $lic['key_sha256'],
        ]);

        return redirect()->route('licence.index')->with('success', "Licence activated for {$lic['licensee']} ({$lic['tenant_id']}), valid until ".\Illuminate\Support\Carbon::parse($lic['valid_until'])->format('d-m-Y').'.');
    }

    public function cancel(Request $request)
    {
        $request->session()->forget('licence_pending');

        return redirect()->route('licence.index');
    }
}
