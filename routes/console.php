<?php

use App\Models\Backup;
use App\Services\BackupService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| CampusSetuERP maintenance commands (used by the Windows .bat scripts)
|--------------------------------------------------------------------------
*/

Artisan::command('campussetu:backup {--documents : Also back up uploaded documents} {--trigger=scheduled : manual or scheduled}', function (BackupService $backup) {
    $trigger = in_array($this->option('trigger'), ['manual', 'scheduled'], true) ? $this->option('trigger') : 'scheduled';
    try {
        $path = $backup->backupDatabase($trigger);
        $this->info('Database backup created: '.$path);
        if ($this->option('documents')) {
            $this->info('Document backup created: '.$backup->backupDocuments($trigger));
        }
    } catch (Throwable $e) {
        $this->error('BACKUP FAILED: '.$e->getMessage());

        return 1;
    }
    $pruned = $backup->prune((int) config('campussetu.backup_keep_days', 30));
    $this->info("Old backups removed (older than ".config('campussetu.backup_keep_days')." days): {$pruned}");

    return 0;
})->purpose('Create a CampusSetuERP database (and optional document) backup');

Artisan::command('campussetu:restore {file : Backup file name in storage/app/backups (.sql or .zip)} {--force : Do not ask for confirmation (the calling script already asked)}', function (BackupService $backup) {
    $file = basename($this->argument('file'));
    if (! $this->option('force') && ! $this->confirm("This will OVERWRITE the current data with {$file}. Continue?")) {
        return 1;
    }
    try {
        if (str_ends_with(strtolower($file), '.zip')) {
            $this->info($backup->restoreDocuments($file).' document files restored.');
        } else {
            $backup->restoreDatabase($file);
            $this->info('Database restored successfully. (If the database already contained data, a safety backup of it was created first.)');
        }
    } catch (Throwable $e) {
        $this->error('RESTORE FAILED: '.$e->getMessage());

        return 1;
    }

    return 0;
})->purpose('Restore the database or documents from a backup file');

Artisan::command('campussetu:reset-password {login? : E-mail or username of the account}', function () {
    // For a forgotten Super Admin password: run on the server PC only (scripts\reset-admin-password.bat).
    $login = trim((string) ($this->argument('login') ?: $this->ask('E-mail or username of the account to reset', 'admin')));
    $user = App\Models\User::where('email', $login)->orWhere('username', $login)->first();
    if (! $user) {
        $this->error("No account found for '{$login}'.");

        return 1;
    }
    $this->line("Account: {$user->name} <{$user->email}>  Roles: ".$user->roles->pluck('name')->join(', '));
    for ($try = 1; $try <= 3; $try++) {
        $password = (string) $this->secret('New password (min 8 characters, letters and numbers)');
        $again = (string) $this->secret('Type the same password again');
        $validator = Illuminate\Support\Facades\Validator::make(
            ['password' => $password, 'password_confirmation' => $again],
            ['password' => ['required', 'confirmed', Illuminate\Validation\Rules\Password::min(8)->letters()->numbers()]]
        );
        if ($validator->passes()) {
            $user->forceFill(['password' => $password, 'is_active' => true, 'must_change_password' => false])->save();
            App\Services\ActivityLogger::log('users', 'password_reset', "Password reset from the server console for {$user->email}", $user);
            $this->info('Password changed and account activated. You can log in now.');

            return 0;
        }
        $this->error(implode(' ', $validator->errors()->all()));
    }

    return 1;
})->purpose('Reset a user password from the server computer (e.g. forgotten Super Admin password)');

Artisan::command('campussetu:db {action : state | create}', function () {
    $name = config('database.connections.mysql.database');
    if (! preg_match('/^[A-Za-z0-9_]+$/', (string) $name)) {
        $this->error('Invalid database name in .env: '.$name);

        return 2;
    }
    if ($this->argument('action') === 'create') {
        config(['database.connections.mysql.database' => null]);
        DB::purge('mysql');
        try {
            DB::connection('mysql')->statement("CREATE DATABASE IF NOT EXISTS `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        } catch (Throwable $e) {
            $this->error('Cannot create database: '.$e->getMessage());

            return 1;
        }
        $this->info("Database '{$name}' is ready.");

        return 0;
    }
    // state: prints MISSING / EMPTY / INSTALLED:<tables> / ERROR
    try {
        config(['database.connections.mysql.database' => null]);
        DB::purge('mysql');
        $exists = DB::connection('mysql')->select('SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?', [$name]);
        if (! $exists) {
            $this->line('MISSING');

            return 0;
        }
        $tables = DB::connection('mysql')->selectOne('SELECT COUNT(*) c FROM information_schema.TABLES WHERE TABLE_SCHEMA = ?', [$name])->c;
        $this->line($tables > 0 ? "INSTALLED:{$tables}" : 'EMPTY');
    } catch (Throwable $e) {
        $this->line('ERROR:'.str_replace(["\r", "\n"], ' ', $e->getMessage()));

        return 1;
    }

    return 0;
})->purpose('Show or create the application database (used by the installer)');

Artisan::command('campussetu:health', function (BackupService $backup) {
    $fail = 0;
    $row = function (string $status, string $label, string $detail = '') use (&$fail) {
        if ($status === 'FAIL') {
            $fail++;
        }
        $this->line(str_pad("[{$status}]", 7).' '.str_pad($label, 26).' '.$detail);
    };
    $row(version_compare(PHP_VERSION, '8.2.0', '>=') ? 'OK' : 'FAIL', 'PHP version', PHP_VERSION.' (8.2 or newer required)');
    foreach (['pdo_mysql', 'mbstring', 'openssl', 'fileinfo', 'tokenizer', 'xml', 'ctype', 'curl', 'zip', 'gd', 'intl'] as $ext) {
        $required = ! in_array($ext, ['intl'], true);
        $row(extension_loaded($ext) ? 'OK' : ($required ? 'FAIL' : 'WARN'), "PHP extension {$ext}", extension_loaded($ext) ? 'enabled' : 'NOT enabled - enable it in php.ini');
    }
    $row(is_file(base_path('.env')) ? 'OK' : 'FAIL', 'Configuration (.env)', is_file(base_path('.env')) ? 'found' : 'missing - run INSTALL-CAMPUSSETUERP.bat');
    if (stripos(base_path(), 'htdocs') !== false) {
        $guard = is_file(base_path('.htaccess')) && str_contains((string) file_get_contents(base_path('.htaccess')), 'Require all denied');
        $row($guard ? 'OK' : 'FAIL', 'Apache folder guard (.htaccess)', $guard ? 'project files are hidden from XAMPP Apache' : 'MISSING - .env and backups may be readable via Apache; restore the .htaccess file or move the project outside htdocs');
    }
    $row(config('app.key') ? 'OK' : 'FAIL', 'Application key', config('app.key') ? 'set' : 'missing - run INSTALL-CAMPUSSETUERP.bat');
    $row(config('app.debug') && app()->environment('production') ? 'WARN' : 'OK', 'Debug mode', config('app.debug') ? 'ON (turn off for live use: APP_DEBUG=false)' : 'off');
    try {
        DB::connection()->getPdo();
        $version = DB::selectOne('SELECT VERSION() v')->v;
        $row('OK', 'Database connection', config('database.connections.mysql.database').' on '.config('database.connections.mysql.host').' (MySQL/MariaDB '.$version.')');
        $tables = DB::selectOne('SELECT COUNT(*) c FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()')->c;
        $row($tables >= 80 ? 'OK' : 'FAIL', 'Database tables', $tables.' tables'.($tables < 80 ? ' - run INSTALL-CAMPUSSETUERP.bat' : ''));
        $ran = DB::table('migrations')->count();
        $files = count(glob(database_path('migrations/*.php')));
        $row($ran >= $files ? 'OK' : 'WARN', 'Database migrations', $ran >= $files ? 'up to date' : ($files - $ran).' pending - run INSTALL-CAMPUSSETUERP.bat to update');
        $row(DB::table('users')->whereNull('deleted_at')->exists() ? 'OK' : 'FAIL', 'User accounts', DB::table('users')->count().' users');
        $last = Backup::where('type', 'database')->where('status', 'completed')->latest()->first();
        $row($last && $last->created_at->gt(now()->subDays(3)) ? 'OK' : 'WARN', 'Last database backup', $last ? $last->created_at->format('d-m-Y H:i').' ('.$last->created_at->diffForHumans().')' : 'never - run BACKUP-DATABASE.bat');
    } catch (Throwable $e) {
        $row('FAIL', 'Database connection', 'cannot connect: '.str_replace(["\r", "\n"], ' ', mb_substr($e->getMessage(), 0, 160)).' - is MySQL running in XAMPP?');
    }
    foreach (['storage/app', 'storage/framework', 'storage/logs', 'bootstrap/cache', 'public/uploads'] as $dir) {
        $path = base_path($dir);
        if (! is_dir($path)) {
            @mkdir($path, 0755, true);
        }
        $row(is_writable($path) ? 'OK' : 'FAIL', 'Writable '.$dir, is_writable($path) ? 'yes' : 'NO - check folder permissions');
    }
    $dump = $backup->binary('mysqldump');
    $row(is_file($dump) ? 'OK' : 'WARN', 'mysqldump (backups)', is_file($dump) ? $dump : 'not found - set MYSQL_BIN_PATH in .env');
    $free = @disk_free_space(base_path());
    $row($free && $free > 1073741824 ? 'OK' : 'WARN', 'Free disk space', $free ? number_format($free / 1073741824, 1).' GB' : 'unknown');
    $this->newLine();
    $fail ? $this->error("{$fail} problem(s) found. See TROUBLESHOOTING.md.") : $this->info('All required checks passed.');

    return $fail ? 1 : 0;
})->purpose('Check that PHP, the database and folders are ready for CampusSetuERP');

// Daily automatic backup at 23:00 (needs the Windows scheduled task created by the installer / BACKUP-DATABASE.bat)
Schedule::command('campussetu:backup --documents')->dailyAt('23:00');
