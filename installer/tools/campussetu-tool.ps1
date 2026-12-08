# CampusSetuERP - everyday tools (Start, Stop, Open, Backup, Restore, Verify backup, System check, Reset password).
# Developed by SAISCOM - AI SaaS LAB (saiscom.in)
# Start / Stop / Open / Status work for any signed-in user. Backup, Restore, Verify, Check and Reset password
# ask for administrator approval (they read the protected configuration).
param(
    [Parameter(Mandatory = $true)][ValidateSet('start', 'stop', 'status', 'open', 'backup', 'restore', 'verify', 'health', 'resetpw')][string]$Action,
    [switch]$Scheduled,
    [switch]$Quiet,
    [switch]$Pause
)

. (Join-Path (Split-Path -Parent $PSScriptRoot) 'setup\cse-common.ps1')
$script:LogToFileOnly = $true   # the tools print their own messages; details go to the log file only

function Say([string]$msg, [string]$color = 'Gray') { if (-not $Quiet) { Write-Host "  $msg" -ForegroundColor $color } ; if ($script:LogFile) { Write-Log $msg } }
function Ok([string]$msg) { Say "[OK]   $msg" 'Green' }
function Warn([string]$msg) { Say "[WARN] $msg" 'Yellow' }
function Bad([string]$msg) { Say "[FAIL] $msg" 'Red' }

function Show-Header([string]$title) {
    if ($Quiet) { return }
    Write-Host ''
    Write-Host '  ================================================================' -ForegroundColor Cyan
    Write-Host "   CampusSetuERP - $title" -ForegroundColor White
    Write-Host '   SAISCOM - AI SaaS LAB  |  saiscom.in' -ForegroundColor DarkGray
    Write-Host '  ================================================================' -ForegroundColor Cyan
}

function Exit-Tool([int]$code) {
    if ($Pause -and -not $Quiet) { Write-Host ''; Read-Host '  Press Enter to close' | Out-Null }
    exit $code
}

function Request-Admin {
    if (Test-Admin) { return }
    $argList = @('-NoProfile', '-ExecutionPolicy', 'Bypass', '-File', ('"' + $PSCommandPath + '"'), '-Action', $Action, '-Pause')
    try { Start-Process -FilePath 'powershell.exe' -ArgumentList $argList -Verb RunAs | Out-Null }
    catch { Write-Host '  Administrator approval is needed for this tool.' -ForegroundColor Yellow; Exit-Tool 1 }
    exit 0
}

function Get-Url {
    $pi = Get-PublicInfo
    $port = 8000
    if ($pi -and $pi.port) { $port = [int]$pi.port }
    return "http://localhost:$port"
}

# ------------------------------------------------------------------------------ start / stop / status

function Invoke-Start {
    Show-Header 'Start'
    foreach ($s in @($DbService, $WebService)) {
        if (-not (Get-Service -Name $s -ErrorAction SilentlyContinue)) { Bad "Service $s is not installed. Run CampusSetuERP-Setup.exe (Repair)."; return 1 }
        if (Start-CseService $s 120) { Ok "$s running" } else { Bad "$s did not start. See $LogDir"; return 1 }
    }
    $url = Get-Url
    $code = Test-Http ($url + '/login') 60
    if ($code -eq 200) { Ok "CampusSetuERP is running: $url" } else { Warn "The application answered HTTP $code" }
    $pi = Get-PublicInfo
    if ($pi -and $pi.lan -and $pi.urls) { foreach ($u in @($pi.urls)) { Say "Address: $u" 'White' } }
    return 0
}

function Invoke-Stop {
    Show-Header 'Stop'
    # Only the two CampusSetuERP services are stopped; nothing else on this computer is touched.
    foreach ($s in @($WebService, $DbService)) {
        if (-not (Get-Service -Name $s -ErrorAction SilentlyContinue)) { Warn "Service $s is not installed"; continue }
        if (Stop-CseService $s 120) { Ok "$s stopped" } else { Bad "$s did not stop" ; return 1 }
    }
    Say 'Users on other computers cannot use CampusSetuERP until it is started again.' 'White'
    return 0
}

function Invoke-Status {
    Show-Header 'Status'
    foreach ($s in @($DbService, $WebService)) {
        $svc = Get-Service -Name $s -ErrorAction SilentlyContinue
        if ($svc) { Say ("{0,-20} {1}" -f $s, $svc.Status) 'White' } else { Say "$s not installed" 'Yellow' }
    }
    $pi = Get-PublicInfo
    if ($pi) { foreach ($u in @($pi.urls)) { Say "Address: $u" 'White' } }
    return 0
}

function Show-OpenProblem([string]$text) {
    # The CampusSetuERP icon runs without a window, so problems are shown in a message box.
    try {
        Add-Type -AssemblyName System.Windows.Forms
        [void][System.Windows.Forms.MessageBox]::Show($text, 'CampusSetuERP', 'OK', 'Warning')
    } catch {}
}

function Get-OpenUrl {
    # Standalone: http://localhost:PORT. College Server: the network address other computers use
    # (so it can be read from the address bar and shared), if it answers; otherwise localhost.
    $local = Get-Url
    $pi = Get-PublicInfo
    if ($pi -and $pi.lan -and $pi.lanIp) {
        $lanUrl = "http://$($pi.lanIp):$([int]$pi.port)"
        $ips = @(Get-NetIPAddress -AddressFamily IPv4 -ErrorAction SilentlyContinue | ForEach-Object { $_.IPAddress })
        if (($ips -contains $pi.lanIp) -and ((Test-Http ($lanUrl + '/login') 10) -eq 200)) { return $lanUrl }
    }
    return $local
}

function Invoke-Open {
    # Starts the two CampusSetuERP services only if they are not running (Windows never runs a
    # second copy of a service), waits until the application answers, then opens the browser.
    foreach ($s in @($DbService, $WebService)) {
        $svc = Get-Service -Name $s -ErrorAction SilentlyContinue
        if (-not $svc) { Show-OpenProblem "CampusSetuERP is not installed correctly (service $s is missing).`n`nRun CampusSetuERP-Setup.exe again and choose the same options (Repair)."; return 1 }
        if ($svc.Status -ne 'Running') {
            if (-not (Start-CseService $s 120)) { Show-OpenProblem "CampusSetuERP could not be started (service $s).`n`nDouble-click 'Start CampusSetuERP' on the desktop to see details, or see TROUBLESHOOTING in the Start menu."; return 1 }
        }
    }
    $code = Test-Http ((Get-Url) + '/login') 90
    if ($code -ne 200) { Show-OpenProblem "CampusSetuERP is starting but does not answer yet (HTTP $code).`n`nWait one minute and try again. If it continues, use Start menu > CampusSetuERP > Tools > System Check."; return 1 }
    Start-Process (Get-OpenUrl)
    return 0
}

# ------------------------------------------------------------------------------ backup

function Backup-Configuration {
    $dir = Join-Path $BackupDir 'config'
    New-Item -ItemType Directory -Force -Path $dir | Out-Null
    $zip = Join-Path $dir ('config-' + (Get-Date -Format 'yyyyMMdd-HHmmss') + '.zip')
    Add-Type -AssemblyName System.IO.Compression
    Add-Type -AssemblyName System.IO.Compression.FileSystem
    $z = [IO.Compression.ZipFile]::Open($zip, 'Create')
    try {
        foreach ($f in @($EnvFile, $InfoFile, $MyIni, $HttpdConf)) {
            if (Test-Path $f) { [void][IO.Compression.ZipFileExtensions]::CreateEntryFromFile($z, $f, (Split-Path -Leaf $f)) }
        }
        $readme = $z.CreateEntry('README.txt')
        $w = New-Object IO.StreamWriter($readme.Open())
        $w.WriteLine('CampusSetuERP configuration backup. Contains the application key and the database password: keep it as safe as the database backup.')
        $w.WriteLine('Used by Restore CampusSetuERP when moving to a replacement computer.')
        $w.Close()
    } finally { $z.Dispose() }
    if ($Scheduled) {
        # Retention is applied only by the daily scheduled backup, never by a manual backup.
        $days = [int](Get-EnvValue 'BACKUP_KEEP_DAYS' '30')
        Get-ChildItem $dir -Filter 'config-*.zip' | Where-Object { $_.LastWriteTime -lt (Get-Date).AddDays(-$days) } | Remove-Item -Force
    }
    return $zip
}

function Test-SqlBackup([string]$file) {
    if (-not (Test-Path $file)) { return 'missing' }
    if ((Get-Item $file).Length -lt 10240) { return 'too small' }
    $n = 0
    foreach ($line in [IO.File]::ReadLines($file)) { if ($line.StartsWith('CREATE TABLE')) { $n++ } }
    if ($n -lt 80) { return "only $n tables" }
    return "OK ($n tables)"
}

function Test-ZipBackup([string]$file) {
    try {
        Add-Type -AssemblyName System.IO.Compression.FileSystem
        $z = [IO.Compression.ZipFile]::OpenRead($file)
        $n = $z.Entries.Count
        foreach ($e in $z.Entries) { $s = $e.Open(); $buf = New-Object byte[] 65536; while ($s.Read($buf, 0, $buf.Length) -gt 0) {}; $s.Close() }
        $z.Dispose()
        return "OK ($n files)"
    } catch { return ('damaged: ' + $_.Exception.Message) }
}

function Invoke-Backup {
    Request-Admin
    Initialize-Log 'backup'
    Show-Header 'Backup'
    if (-not (Start-CseService $DbService 120)) { Bad 'The database service is not running.'; return 1 }
    $trigger = if ($Scheduled) { 'scheduled' } else { 'manual' }
    # A manual backup never deletes existing backups: for this run only, the application's
    # retention is set beyond any real backup age (a process environment value overrides .env).
    # The daily scheduled backup keeps the configured retention (BACKUP_KEEP_DAYS, 30 days).
    if (-not $Scheduled) { $env:BACKUP_KEEP_DAYS = '36500' }
    $r = Invoke-Artisan @('campussetu:backup', '--documents', "--trigger=$trigger") 3600
    if (-not $Scheduled) { Remove-Item Env:\BACKUP_KEEP_DAYS -ErrorAction SilentlyContinue }
    if ($r.Code -ne 0) { Bad 'Backup FAILED. See the backup log.'; Bad (($r.Out + $r.Err).Trim()); return 1 }
    $sql = Get-ChildItem $BackupDir -Filter 'db-*.sql' | Sort-Object LastWriteTime -Descending | Select-Object -First 1
    $zip = Get-ChildItem $BackupDir -Filter 'documents-*.zip' | Sort-Object LastWriteTime -Descending | Select-Object -First 1
    $cfg = Backup-Configuration
    $failed = $false
    $v = Test-SqlBackup $sql.FullName
    if ($v -like 'OK*') { Ok ("Database:      " + $sql.Name + "  - verified $v") } else { Bad ("Database backup check: $v"); $failed = $true }
    $v = Test-ZipBackup $zip.FullName
    if ($v -like 'OK*') { Ok ("Documents:     " + $zip.Name + "  - verified $v") } else { Bad ("Document backup check: $v"); $failed = $true }
    $v = Test-ZipBackup $cfg
    if ($v -like 'OK*') { Ok ("Configuration: " + (Split-Path -Leaf $cfg) + "  - verified $v") } else { Bad ("Configuration backup check: $v"); $failed = $true }
    if ($Scheduled) { Say "Backups are kept in $BackupDir for $(Get-EnvValue 'BACKUP_KEEP_DAYS' '30') days." 'White' }
    else { Say "Backup saved in $BackupDir. No existing backup was deleted." 'White' }
    Say 'Copy this folder to a USB drive or another computer every week.' 'White'
    if ($failed) { return 1 }
    return 0
}

# ------------------------------------------------------------------------------ verify (test restore)

function Invoke-Verify {
    Request-Admin
    Initialize-Log 'backup'
    Show-Header 'Verify latest backup (test restore)'
    $sql = Get-ChildItem $BackupDir -Filter 'db-*.sql' | Sort-Object LastWriteTime -Descending | Select-Object -First 1
    if (-not $sql) { Bad 'No database backup found.'; return 1 }
    Say ("Testing " + $sql.Name + ' by restoring it into a temporary database (your live data is not touched)...') 'White'
    $tmpDb = 'campussetuerp_verify'
    $r = Invoke-RootSql "DROP DATABASE IF EXISTS ``$tmpDb``; CREATE DATABASE ``$tmpDb`` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
    if ($r.Code -ne 0) { Bad ('Cannot create the temporary database: ' + $r.Err.Trim()); return 1 }
    try {
        $r = Invoke-RootSql (Get-Content -Raw -Encoding UTF8 $sql.FullName) $tmpDb
        if ($r.Code -ne 0) { Bad ('The backup could not be restored: ' + $r.Err.Trim()); return 1 }
        $q = "SELECT (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA='$tmpDb'), (SELECT COUNT(*) FROM ``$tmpDb``.users), (SELECT COUNT(*) FROM ``$tmpDb``.students), (SELECT COUNT(*) FROM ``$tmpDb``.payments);"
        $c = ((Invoke-RootSql $q).Out.Trim() -split "\s+")
        if ([int]$c[0] -lt 80) { Bad ("Only " + $c[0] + ' tables were restored.'); return 1 }
        Ok ("Backup restores correctly: " + $c[0] + " tables, " + $c[1] + " users, " + $c[2] + " students, " + $c[3] + " payments.")
    } finally {
        Invoke-RootSql "DROP DATABASE IF EXISTS ``$tmpDb``;" | Out-Null
    }
    $zip = Get-ChildItem $BackupDir -Filter 'documents-*.zip' | Sort-Object LastWriteTime -Descending | Select-Object -First 1
    if ($zip) { $v = Test-ZipBackup $zip.FullName; if ($v -like 'OK*') { Ok ("Documents " + $zip.Name + ": $v") } else { Bad ("Documents " + $zip.Name + ": $v"); return 1 } }
    return 0
}

# ------------------------------------------------------------------------------ restore

function Read-Choice([string]$prompt) { return (Read-Host "  $prompt").Trim() }

function Get-BackupTime([string]$name) {
    # Backup file names carry their time: db-campussetuerp-20261206-213554.sql, documents-20261206-213556.zip
    if ($name -match '(\d{8}-\d{6})') { return [datetime]::ParseExact($Matches[1], 'yyyyMMdd-HHmmss', $null) }
    return $null
}

function Find-CompanionBackup([string]$dir, [string]$filter, $when) {
    if (-not $when -or -not (Test-Path $dir)) { return $null }
    $best = $null
    $bestDiff = [double]::MaxValue
    foreach ($f in Get-ChildItem $dir -Filter $filter) {
        $t = Get-BackupTime $f.Name
        if (-not $t) { continue }
        $diff = [math]::Abs(($t - $when).TotalSeconds)
        if ($diff -lt $bestDiff) { $best = $f; $bestDiff = $diff }
    }
    if ($best -and $bestDiff -le 900) { return $best }
    return $null
}

function Invoke-Restore {
    Request-Admin
    Initialize-Log 'restore'
    Show-Header 'Restore'
    Say 'Use this on the same computer, or on a replacement computer after installing CampusSetuERP there.' 'White'
    Say 'To use backups from a USB drive, first copy the files into:' 'White'
    Say "    $BackupDir" 'White'
    Write-Host ''
    $files = @(Get-ChildItem $BackupDir -Filter 'db-*.sql' | Sort-Object LastWriteTime -Descending | Select-Object -First 15)
    if (-not $files.Count) { Bad 'No database backup (.sql) found in the Backups folder.'; return 1 }
    for ($i = 0; $i -lt $files.Count; $i++) { Write-Host ("   {0,2}. {1}   {2:dd-MM-yyyy HH:mm}   {3:N1} MB" -f ($i + 1), $files[$i].Name, $files[$i].LastWriteTime, ($files[$i].Length / 1MB)) }
    $n = Read-Choice 'Number of the database backup to restore (Enter = cancel)'
    if (-not ($n -match '^\d+$') -or [int]$n -lt 1 -or [int]$n -gt $files.Count) { Say 'Cancelled. Nothing was changed.' 'Yellow'; return 1 }
    $sql = $files[[int]$n - 1]
    $v = Test-SqlBackup $sql.FullName
    if ($v -notlike 'OK*') { Bad ("This backup file fails the check ($v). Choose another one."); return 1 }
    # Document and configuration backups are taken together with the database backup: use the ones from the same run.
    $when = Get-BackupTime $sql.Name
    $doc = $null
    $docMatch = Find-CompanionBackup $BackupDir 'documents-*.zip' $when
    if ($docMatch) {
        $ans = Read-Choice ("Also restore uploaded documents from " + $docMatch.Name + " (same backup)? (Y/N)")
        if ($ans -match '^[Yy]') { $doc = $docMatch }
    } else { Warn 'No document backup from the same time was found; only the database will be restored.' }
    $cfg = $null
    $cfgMatch = Find-CompanionBackup (Join-Path $BackupDir 'config') 'config-*.zip' $when
    if ($cfgMatch) {
        $ans = Read-Choice ("Replacement computer? Restore the application key from " + $cfgMatch.Name + "? (Y/N, normally N on the same computer)")
        if ($ans -match '^[Yy]') { $cfg = $cfgMatch }
    }
    Write-Host ''
    Write-Host ("  !! ALL current data will be REPLACED by " + $sql.Name + '.') -ForegroundColor Red
    Write-Host '     A safety backup of the current data is taken first.' -ForegroundColor Red
    if ((Read-Choice 'Type RESTORE to continue') -cne 'RESTORE') { Say 'Cancelled. Nothing was changed.' 'Yellow'; return 1 }

    Stop-CseService $WebService | Out-Null
    try {
        if (-not (Start-CseService $DbService 120)) { Bad 'The database service is not running.'; return 1 }
        Say 'Restoring the database (this can take a few minutes)...' 'White'
        $r = Invoke-Artisan @('campussetu:restore', $sql.Name, '--force') 3600
        if ($r.Code -ne 0) { Bad 'Database restore FAILED. The previous data is in the safety backup.'; Bad (($r.Out + $r.Err).Trim()); return 1 }
        Ok 'Database restored'
        if ($doc) {
            $r = Invoke-Artisan @('campussetu:restore', $doc.Name, '--force') 3600
            if ($r.Code -eq 0) { Ok 'Documents restored' } else { Bad 'Document restore failed (see the log).' }
        }
        if ($cfg) {
            Add-Type -AssemblyName System.IO.Compression.FileSystem
            $z = [IO.Compression.ZipFile]::OpenRead($cfg.FullName)
            $entry = $z.GetEntry('.env')
            $key = $null
            if ($entry) {
                $rd = New-Object IO.StreamReader($entry.Open())
                while (($line = $rd.ReadLine()) -ne $null) { if ($line -match '^APP_KEY=(.+)$') { $key = $Matches[1].Trim().Trim('"') } }
                $rd.Close()
            }
            $z.Dispose()
            if ($key) { Set-EnvValues @{ APP_KEY = $key }; Ok 'Application key restored from the configuration backup' } else { Warn 'No application key found in the configuration backup' }
        }
        Invoke-Artisan @('optimize:clear') | Out-Null
        Invoke-Artisan @('migrate', '--force') | Out-Null
    } finally {
        Start-CseService $WebService 120 | Out-Null
    }
    Ok ('CampusSetuERP is running again: ' + (Get-Url))
    Say 'Log in with the accounts and passwords that existed when the backup was taken.' 'White'
    return 0
}

# ------------------------------------------------------------------------------ health / reset password

function Invoke-Health {
    Request-Admin
    Show-Header 'System check'
    foreach ($s in @($DbService, $WebService)) {
        $svc = Get-Service -Name $s -ErrorAction SilentlyContinue
        if ($svc -and $svc.Status -eq 'Running') { Ok "Service $s running" } elseif ($svc) { Bad "Service $s is $($svc.Status)" } else { Bad "Service $s not installed" }
    }
    $code = Test-Http ((Get-Url) + '/login') 20
    if ($code -eq 200) { Ok ('Web address ' + (Get-Url) + ' answers') } else { Bad ('Web address answers HTTP ' + $code) }
    $task = Get-ScheduledTask -TaskName $TaskName -ErrorAction SilentlyContinue
    if ($task) { $ti = $task | Get-ScheduledTaskInfo; Ok ("Daily backup task: next run " + $ti.NextRunTime + ", last result " + $ti.LastTaskResult) } else { Warn 'Daily backup task is not set up' }
    $info = Get-InstallInfo
    if ($info -and $info.lan) {
        $rule = Get-NetFirewallRule -Group $FwGroup -ErrorAction SilentlyContinue
        if ($rule) { Ok 'Firewall rule for LAN access present' } else { Warn 'No firewall rule: other computers may be blocked' }
        foreach ($a in @(Get-LanAddresses)) { Say ("LAN address " + $a.Ip + " on " + $a.Adapter + " (network: " + $a.Profile + ")") 'White'; if ($a.Profile -eq 'Public') { Warn 'This network is marked Public; set it to Private so LAN computers can connect.' } }
    }
    Write-Host ''
    $r = Invoke-Native $PhpExe @($Artisan, 'campussetu:health')
    Write-Host ($r.Out + $r.Err)
    return $r.Code
}

function Invoke-ResetPw {
    Request-Admin
    Show-Header 'Reset a password'
    & $PhpExe $Artisan 'campussetu:reset-password'
    return $LASTEXITCODE
}

# ------------------------------------------------------------------------------ run

$code = 1
switch ($Action) {
    'start'   { $code = Invoke-Start }
    'stop'    { $code = Invoke-Stop }
    'status'  { $code = Invoke-Status }
    'open'    { $code = Invoke-Open }
    'backup'  { $code = Invoke-Backup }
    'restore' { $code = Invoke-Restore }
    'verify'  { $code = Invoke-Verify }
    'health'  { $code = Invoke-Health }
    'resetpw' { $code = Invoke-ResetPw }
}
Exit-Tool ([int]$code)
