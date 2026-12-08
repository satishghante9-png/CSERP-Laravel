<?php

namespace App\Http\Controllers;

use App\Services\ActivityLogger;
use App\Services\UpdatePackageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Software Updates tab (v1.0.2): upload a SAISCOM update file, check its signature, approve it (Q1).
 * Nothing is installed from the browser: a Windows Administrator runs the update kit on the server,
 * and the kit uses the approval recorded here.
 * Open to the Local Super Admin and Trust Admins only.
 */
class UpdateController extends Controller implements \Illuminate\Routing\Controllers\HasMiddleware
{
    public function __construct(protected UpdatePackageService $service) {}

    public static function middleware(): array
    {
        return [function ($request, $next) {
            $u = $request->user();
            abort_unless($u && ($u->isSuperAdmin() || $u->hasRole('trust-admin')), 403, 'Software updates are available to the Super Admin and the Trust Admin only.');

            return $next($request);
        }];
    }

    public function index(Request $request)
    {
        $records = $this->service->records();

        return view('updates.index', [
            'version' => config('campussetu.version'),
            'serviceMode' => $this->service->isServiceInstallation(),
            'open' => array_values(array_filter($records, fn ($r) => in_array($r['status'], ['awaiting-approval', 'approved'], true))),
            'closed' => array_slice(array_values(array_filter($records, fn ($r) => ! in_array($r['status'], ['awaiting-approval', 'approved'], true))), 0, 20),
            'history' => $this->service->history(),
            'approverRole' => $this->service->approverRole($request->user()),
            'trustAdmins' => $this->service->activeTrustAdminCount(),
            'maxMb' => (int) config('campussetu.updates.max_upload_mb', 50),
            'downloadUrl' => (string) config('campussetu.updates.download_url'),
            'rejected' => session('update_rejected'),
        ]);
    }

    public function upload(Request $request)
    {
        $maxKb = (int) config('campussetu.updates.max_upload_mb', 50) * 1024;
        $request->validate(['package' => ['required', 'file', 'max:'.$maxKb]], ['package.max' => 'The file is too large.']);
        $file = $request->file('package');
        if (strtolower($file->getClientOriginalExtension()) !== 'zip') {
            throw ValidationException::withMessages(['package' => 'Choose the update file you received from SAISCOM (a .zip file).']);
        }
        $tmp = $this->service->tempFile();
        $file->move(dirname($tmp), basename($tmp));
        $packagePath = null;
        try {
            $result = $this->service->inspect($tmp, $packagePath);
            if (! $result['ok']) {
                ActivityLogger::log('updates', 'rejected', 'Update file rejected: '.mb_substr($result['errors'][0] ?? 'unknown', 0, 200),
                    null, ['file' => mb_substr($file->getClientOriginalName(), 0, 120), 'package_sha256' => $result['package_sha256']]);

                return redirect()->route('updates.index')->with('update_rejected', [
                    'file' => $file->getClientOriginalName(), 'errors' => $result['errors'],
                ]);
            }
            $rec = $this->service->register($result, $packagePath, $request->user(), $file->getClientOriginalName());
        } catch (RuntimeException $e) {
            return redirect()->route('updates.index')->with('error', $e->getMessage());
        } finally {
            @unlink($tmp);
            if ($packagePath && $packagePath !== $tmp) {
                @unlink($packagePath);
            }
        }
        ActivityLogger::log('updates', 'verified', "Update {$rec['version']} uploaded and verified (signature {$rec['key_id']})", null,
            ['update_id' => $rec['id'], 'version' => $rec['version'], 'package_sha256' => $rec['package_sha256']]);

        return redirect()->route('updates.index')->with('success', "Update {$rec['version']} is genuine (SAISCOM signature verified) and ready for approval.");
    }

    public function approve(Request $request, string $id)
    {
        $data = $request->validate([
            'reference' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string'],
            'confirm' => ['accepted'],
        ], ['confirm.accepted' => 'Tick the box to confirm the approval.']);
        if (! Hash::check($data['password'], (string) $request->user()->password)) {
            throw ValidationException::withMessages(['password' => 'The password is not correct.']);
        }
        try {
            $rec = $this->service->approve($id, $request->user(), trim($data['reference']));
        } catch (RuntimeException $e) {
            return redirect()->route('updates.index')->with('error', $e->getMessage());
        }
        ActivityLogger::log('updates', 'approved', "Update {$rec['version']} approved ({$rec['approval']['role']}, reference {$rec['approval']['reference']})", null,
            ['update_id' => $rec['id'], 'version' => $rec['version'], 'role' => $rec['approval']['role']]);

        return redirect()->route('updates.index')->with('success', "Update {$rec['version']} approved. The computer administrator can now install it with the update kit.");
    }

    public function withdraw(Request $request, string $id)
    {
        try {
            $rec = $this->service->withdraw($id, $request->user());
        } catch (RuntimeException $e) {
            return redirect()->route('updates.index')->with('error', $e->getMessage());
        }
        ActivityLogger::log('updates', 'withdrawn', "Update {$rec['version']} withdrawn", null, ['update_id' => $rec['id']]);

        return redirect()->route('updates.index')->with('success', "Update {$rec['version']} withdrawn. It will not be installed.");
    }
}
