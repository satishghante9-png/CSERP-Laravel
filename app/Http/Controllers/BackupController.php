<?php

namespace App\Http\Controllers;

use App\Models\Backup;
use App\Services\ActivityLogger;
use App\Services\BackupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * A database backup contains (and a restore replaces) the data of ALL colleges,
 * so every action here is limited to the Super Admin, in addition to the backup.manage permission.
 */
class BackupController extends Controller implements \Illuminate\Routing\Controllers\HasMiddleware
{
    public function __construct(protected BackupService $service) {}

    public static function middleware(): array
    {
        return [function ($request, $next) {
            abort_unless($request->user()?->isSuperAdmin(), 403, 'Backup and restore is available to the Super Admin only.');

            return $next($request);
        }];
    }

    public function index()
    {
        $this->service->syncRecords();
        $backups = Backup::with('creator')->latest()->paginate(25);
        $files = collect($this->service->backupFiles())->mapWithKeys(fn ($f) => [basename($f) => true]);

        return view('backups.index', [
            'backups' => $backups, 'onDisk' => $files, 'dir' => $this->service->dir(),
            'mysqldump' => $this->service->binary('mysqldump'), 'keepDays' => config('campussetu.backup_keep_days'),
            'lastScheduled' => Backup::where('trigger', 'scheduled')->where('status', 'completed')->latest()->first(),
            'diskFree' => @disk_free_space($this->service->dir()),
        ]);
    }

    public function database()
    {
        try {
            $path = $this->service->backupDatabase('manual');
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Database backup created: '.basename($path));
    }

    public function documents()
    {
        try {
            $path = $this->service->backupDocuments('manual');
        } catch (Throwable $e) {
            return back()->with('error', 'Document backup failed: '.$e->getMessage());
        }

        return back()->with('success', 'Document backup created: '.basename($path));
    }

    public function upload(Request $request)
    {
        $request->validate(['file' => ['required', 'file', 'max:512000']]);
        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension());
        if (! in_array($ext, ['sql', 'zip'], true)) {
            throw ValidationException::withMessages(['file' => 'Only .sql (database) or .zip (documents) backup files are accepted.']);
        }
        if ($ext === 'sql') {
            $head = (string) file_get_contents($file->getRealPath(), false, null, 0, 4096);
            if (! preg_match('/(CREATE TABLE|INSERT INTO|DROP TABLE|MySQL dump|MariaDB dump)/i', $head)) {
                throw ValidationException::withMessages(['file' => 'This does not look like a MySQL backup file.']);
            }
        }
        $name = 'uploaded-'.date('Ymd-His').'-'.preg_replace('/[^A-Za-z0-9_-]/', '', pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)).'.'.$ext;
        $file->move($this->service->dir(), $name);
        Backup::create(['type' => $ext === 'sql' ? 'database' : 'documents', 'filename' => $name, 'size' => filesize($this->service->dir().DIRECTORY_SEPARATOR.$name),
            'status' => 'completed', 'trigger' => 'upload', 'notes' => 'Uploaded: '.mb_substr($file->getClientOriginalName(), 0, 150), 'created_by' => auth()->id()]);
        ActivityLogger::log('backup', 'upload', "Backup file {$name} uploaded");

        return back()->with('success', "Backup file uploaded as {$name}. You can now restore it.");
    }

    public function download(Backup $backup)
    {
        try {
            $path = $this->service->pathFor($backup->filename);
        } catch (Throwable $e) {
            return back()->with('error', 'The backup file is missing from the backup folder.');
        }
        ActivityLogger::log('backup', 'download', "Backup {$backup->filename} downloaded");

        return response()->download($path);
    }

    public function restore(Request $request, Backup $backup)
    {
        $request->validate(['password' => ['required', 'string'], 'confirm' => ['required', 'in:RESTORE']],
            ['confirm.in' => 'Type RESTORE in capital letters to confirm.', 'password.required' => 'Enter your password to confirm.']);
        if (! Hash::check($request->password, auth()->user()->password)) {
            throw ValidationException::withMessages(['password' => 'Password is incorrect.']);
        }
        try {
            if ($backup->type === 'documents') {
                $n = $this->service->restoreDocuments($backup->filename);
                $backup->update(['restored_at' => now()]);

                return back()->with('success', "{$n} document files restored.");
            }
            $this->service->restoreDatabase($backup->filename);
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('backups.index')->with('success', 'Database restored from '.$backup->filename.'. A safety backup of the previous data was taken first.');
    }

    public function destroy(Backup $backup)
    {
        try {
            @unlink($this->service->pathFor($backup->filename));
        } catch (Throwable) {
            // file already missing – just remove the history row
        }
        $backup->delete();
        ActivityLogger::log('backup', 'delete', "Backup {$backup->filename} deleted");

        return back()->with('success', 'Backup deleted.');
    }
}
