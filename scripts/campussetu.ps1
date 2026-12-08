<#
    CampusSetuERP - Windows control script
    Developed by SAISCOM - AI SaaS LAB (saiscom.in)

    Used by the one-click .bat files in the CampusSetuERP folder:
      START-CAMPUSSETUERP.bat   -> -Action start
      STOP-CAMPUSSETUERP.bat    -> -Action stop
      INSTALL-CAMPUSSETUERP.bat -> -Action install
      CHECK-SYSTEM.bat          -> -Action check
      BACKUP-DATABASE.bat       -> -Action backup   (add -Silent for the scheduled task)
      RESTORE-DATABASE.bat      -> -Action restore
      scripts\export-database.bat -> -Action export
      scripts\import-database.bat -> -Action import [-File path]
      scripts\enable-lan-access.bat -> -Action lan
      scripts\schedule-backup.bat   -> -Action schedule

    Windows PowerShell 5.1 compatible. Keep this file ASCII only.
#>
param(
    [Parameter(Mandatory = $true)]
    [ValidateSet('start', 'stop', 'install', 'check', 'backup', 'restore', 'export', 'import', 'lan', 'schedule', 'status', 'resetpw', 'taskpreview', 'uninstall', 'secure')]
    [string]$Action,
    [string]$File = '',
    [switch]$Silent
)

# Native programs (php, mysql) write warnings to stderr; with 'Stop' Windows PowerShell 5.1 would treat them as fatal.
$ErrorActionPreference = 'Continue'
$Root = Split-Path -Parent $PSScriptRoot
Set-Location $Root
$PidFile = Join-Path $Root 'storage\app\server.pid'
$LogDir = Join-Path $Root 'storage\logs'
$TaskName = 'CampusSetuERP Daily Backup'

# ------------------------------------------------------------------ output helpers
function Write-Title([string]$t) {
    if ($Silent) { return }
    Write-Host ''
    Write-Host ('=' * 64) -ForegroundColor DarkCyan
    Write-Host ('  ' + $t) -ForegroundColor White
    Write-Host '  CampusSetuERP  |  Developed by SAISCOM - AI SaaS LAB  |  saiscom.in' -ForegroundColor DarkGray
    Write-Host ('=' * 64) -ForegroundColor DarkCyan
}
function Write-Ok([string]$m)   { if (-not $Silent) { Write-Host "  [OK]    $m" -ForegroundColor Green } }
function Write-Info([string]$m) { if (-not $Silent) { Write-Host "  [..]    $m" -ForegroundColor Cyan } }
function Write-Warn([string]$m) { if (-not $Silent) { Write-Host "  [WARN]  $m" -ForegroundColor Yellow } }
function Write-Fail([string]$m) { Write-Host "  [ERROR] $m" -ForegroundColor Red }
function Stop-WithError([string]$m, [string[]]$help = @()) {
    Write-Fail $m
    foreach ($h in $help) { Write-Host "          $h" -ForegroundColor Yellow }
    Write-Host ''
    exit 1
}
function Read-YesNo([string]$q, [bool]$default = $false) {
    $suffix = if ($default) { '[Y/n]' } else { '[y/N]' }
    $a = Read-Host "  $q $suffix"
    if ([string]::IsNullOrWhiteSpace($a)) { return $default }
    return $a.Trim().ToLower().StartsWith('y')
}

# ------------------------------------------------------------------ .env helpers
function Get-EnvMap {
    $map = @{}
    $f = Join-Path $Root '.env'
    if (Test-Path $f) {
        foreach ($line in Get-Content $f) {
            if ($line -match '^\s*([A-Z0-9_]+)\s*=\s*(.*)\s*$') {
                $v = $Matches[2].Trim()
                if ($v.Length -ge 2 -and (($v.StartsWith('"') -and $v.EndsWith('"')) -or ($v.StartsWith("'") -and $v.EndsWith("'")))) { $v = $v.Substring(1, $v.Length - 2) }
                $map[$Matches[1]] = $v
            }
        }
    }
    return $map
}
function Get-EnvValue([string]$key, [string]$default = '') {
    $m = Get-EnvMap
    if ($m.ContainsKey($key) -and $m[$key] -ne '') { return $m[$key] }
    return $default
}
function Set-EnvValue([string]$key, [string]$value) {
    $f = Join-Path $Root '.env'
    $lines = @()
    if (Test-Path $f) { $lines = @(Get-Content $f) }
    $needsQuote = $value -match '[\s#"=]'
    $out = if ($needsQuote) { $key + '="' + ($value -replace '"', '\"') + '"' } else { "$key=$value" }
    $found = $false
    for ($i = 0; $i -lt $lines.Count; $i++) {
        if ($lines[$i] -match "^\s*$key\s*=") { $lines[$i] = $out; $found = $true }
    }
    if (-not $found) { $lines += $out }
    [System.IO.File]::WriteAllLines($f, [string[]]$lines, (New-Object System.Text.UTF8Encoding($false)))
}

# ------------------------------------------------------------------ detection
function Find-Xampp {
    $candidates = @()
    if ($env:XAMPP_PATH) { $candidates += $env:XAMPP_PATH }
    $bin = Get-EnvValue 'MYSQL_BIN_PATH'
    if ($bin) { $candidates += (Split-Path (Split-Path $bin -Parent) -Parent) }
    $candidates += (Split-Path (Split-Path $Root -Parent) -Parent)   # <xampp>\htdocs\CampusSetuERP
    foreach ($d in 'C', 'D', 'E', 'F', 'G') { $candidates += "${d}:\xampp" }
    $candidates += 'C:\Program Files\xampp'
    foreach ($c in $candidates) {
        if ($c -and (Test-Path (Join-Path $c 'php\php.exe')) -and (Test-Path (Join-Path $c 'mysql\bin'))) { return (Resolve-Path $c).Path }
    }
    return $null
}
function Find-Php([string]$xampp) {
    if ($xampp -and (Test-Path (Join-Path $xampp 'php\php.exe'))) { return (Join-Path $xampp 'php\php.exe') }
    $cmd = Get-Command php -ErrorAction SilentlyContinue
    if ($cmd) { return $cmd.Source }
    return $null
}
function Find-MysqlBin([string]$xampp) {
    $bin = Get-EnvValue 'MYSQL_BIN_PATH'
    if ($bin -and (Test-Path (Join-Path $bin 'mysql.exe'))) { return $bin }
    if ($xampp -and (Test-Path (Join-Path $xampp 'mysql\bin\mysql.exe'))) { return (Join-Path $xampp 'mysql\bin') }
    return $null
}
function Find-Composer {
    $cmd = Get-Command composer -ErrorAction SilentlyContinue
    if ($cmd) { return $cmd.Source }
    if (Test-Path (Join-Path $Root 'composer.phar')) { return (Join-Path $Root 'composer.phar') }
    return $null
}
function Test-Port([string]$h, [int]$port) {
    $c = New-Object System.Net.Sockets.TcpClient
    try {
        $iar = $c.BeginConnect($h, $port, $null, $null)
        $ok = $iar.AsyncWaitHandle.WaitOne(700, $false) -and $c.Connected
        return $ok
    } catch { return $false } finally { $c.Close() }
}
function Get-Context {
    $x = Find-Xampp
    $php = Find-Php $x
    if (-not $php) {
        Stop-WithError 'PHP was not found.' @('Install XAMPP (with PHP 8.2 or newer) from https://www.apachefriends.org', 'or set XAMPP_PATH, e.g.  setx XAMPP_PATH "D:\xampp"', 'then run this file again.')
    }
    return @{ Xampp = $x; Php = $php; MysqlBin = (Find-MysqlBin $x) }
}
function Invoke-Artisan($ctx, [string[]]$arguments, [switch]$Quiet) {
    $all = @('artisan') + $arguments + @('--no-interaction')
    if ($Quiet) {
        $out = & $ctx.Php @all 2>&1
        return @{ Code = $LASTEXITCODE; Output = ($out | Out-String) }
    }
    # Send output to the screen (not the pipeline), otherwise callers that store the result would swallow it.
    & $ctx.Php @all | Out-Host
    return @{ Code = $LASTEXITCODE; Output = '' }
}

# ------------------------------------------------------------------ MySQL
function Start-MySql($ctx) {
    $dbHost = Get-EnvValue 'DB_HOST' '127.0.0.1'
    $dbPort = [int](Get-EnvValue 'DB_PORT' '3306')
    if (Test-Port $dbHost $dbPort) { Write-Ok "MySQL is running ($dbHost`:$dbPort)"; return $true }
    if ($dbHost -ne '127.0.0.1' -and $dbHost -ne 'localhost') {
        Write-Fail "MySQL server $dbHost`:$dbPort is not reachable (remote database). Start it on that computer."
        return $false
    }
    if (-not $ctx.Xampp) { Write-Fail 'MySQL is not running and XAMPP was not found. Start MySQL from the XAMPP Control Panel.'; return $false }
    $mysqld = Join-Path $ctx.Xampp 'mysql\bin\mysqld.exe'
    $ini = Join-Path $ctx.Xampp 'mysql\bin\my.ini'
    if (-not (Test-Path $mysqld)) { Write-Fail "mysqld.exe not found in $($ctx.Xampp)\mysql\bin"; return $false }
    Write-Info 'Starting MySQL (XAMPP)...'
    $mysqlArgs = @("--defaults-file=`"$ini`"", '--standalone')
    Start-Process -FilePath $mysqld -ArgumentList $mysqlArgs -WorkingDirectory (Join-Path $ctx.Xampp 'mysql') -WindowStyle Hidden | Out-Null
    for ($i = 0; $i -lt 40; $i++) {
        Start-Sleep -Milliseconds 750
        if (Test-Port $dbHost $dbPort) { Write-Ok 'MySQL started'; return $true }
    }
    Write-Fail 'MySQL did not start within 30 seconds.'
    Write-Host '          Open the XAMPP Control Panel, click Start next to MySQL and read the error shown there.' -ForegroundColor Yellow
    Write-Host '          Common cause: another MySQL program already uses port 3306.' -ForegroundColor Yellow
    return $false
}
function Set-MysqlPwdEnv {
    $pw = Get-EnvValue 'DB_PASSWORD'
    if ($pw) { $env:MYSQL_PWD = $pw } else { Remove-Item Env:\MYSQL_PWD -ErrorAction SilentlyContinue }
}
function Get-DbState($ctx) {
    $r = Invoke-Artisan $ctx @('campussetu:db', 'state') -Quiet
    return ($r.Output.Trim() -split "`r?`n")[-1]
}

# ------------------------------------------------------------------ web server
function Get-ServerSettings {
    return @{ Host = (Get-EnvValue 'SERVER_HOST' '127.0.0.1'); Port = [int](Get-EnvValue 'SERVER_PORT' '8000') }
}
function Get-OurServerProcesses {
    # Only PHP processes that serve THIS application folder (never unrelated PHP programs)
    $rootLower = $Root.ToLower()
    $list = @()
    $procs = Get-CimInstance Win32_Process -Filter "Name = 'php.exe'" -ErrorAction SilentlyContinue
    foreach ($p in $procs) {
        $cl = ''
        if ($p.CommandLine) { $cl = $p.CommandLine.ToLower() }
        $isServe = ($cl -match 'artisan"?\s+serve') -or ($cl -match 'server\.php')
        $inRoot = $cl.Contains($rootLower)
        if ($isServe -and $inRoot) { $list += $p }
    }
    if (Test-Path $PidFile) {
        $savedPid = [int](Get-Content $PidFile -ErrorAction SilentlyContinue | Select-Object -First 1)
        $saved = Get-CimInstance Win32_Process -Filter "ProcessId = $savedPid" -ErrorAction SilentlyContinue
        if ($saved -and $saved.Name -eq 'php.exe' -and $saved.CommandLine -match 'artisan"?\s+serve' -and -not ($list | Where-Object { $_.ProcessId -eq $savedPid })) { $list += $saved }
    }
    return $list
}
function Get-LanAddresses {
    try {
        return @(Get-NetIPAddress -AddressFamily IPv4 -ErrorAction Stop | Where-Object { $_.IPAddress -notmatch '^(127\.|169\.254\.)' -and $_.PrefixOrigin -ne 'WellKnown' -and $_.AddressState -eq 'Preferred' } | Select-Object -ExpandProperty IPAddress)
    } catch { return @() }
}

function Invoke-Start {
    Write-Title 'Starting CampusSetuERP'
    $ctx = Get-Context
    Write-Ok "PHP: $($ctx.Php)"
    if (-not (Test-Path (Join-Path $Root '.env')) -or -not (Test-Path (Join-Path $Root 'vendor\autoload.php'))) {
        Stop-WithError 'CampusSetuERP is not installed yet.' @('Double-click INSTALL-CAMPUSSETUERP.bat first.')
    }
    if (-not (Start-MySql $ctx)) { exit 1 }
    $state = Get-DbState $ctx
    if ($state -notlike 'INSTALLED*') {
        Stop-WithError "The database is not ready ($state)." @('Run INSTALL-CAMPUSSETUERP.bat to create the database.')
    }
    Write-Ok "Database ready ($($state -replace 'INSTALLED:', '') tables)"

    $s = Get-ServerSettings
    $browseHost = if ($s.Host -eq '0.0.0.0') { '127.0.0.1' } else { $s.Host }
    $url = "http://$browseHost`:$($s.Port)"
    $ours = Get-OurServerProcesses
    if ($ours.Count -gt 0 -and (Test-Port $browseHost $s.Port)) {
        Write-Ok "CampusSetuERP is already running at $url"
        if (-not $env:CAMPUSSETU_NO_BROWSER) { Start-Process $url }
        return
    }
    if (Test-Port $browseHost $s.Port) {
        $owner = ''
        try {
            $conn = Get-NetTCPConnection -LocalPort $s.Port -State Listen -ErrorAction Stop | Select-Object -First 1
            $owner = (Get-Process -Id $conn.OwningProcess -ErrorAction SilentlyContinue).ProcessName
        } catch { }
        Stop-WithError "Port $($s.Port) is already used by another program ($owner)." @('Close that program, or choose another port:', "open the .env file and set SERVER_PORT=8080 (and APP_URL accordingly), then start again.")
    }

    Invoke-Artisan $ctx @('optimize:clear') -Quiet | Out-Null
    New-Item -ItemType Directory -Force -Path $LogDir | Out-Null
    Write-Info "Starting the web server on $($s.Host):$($s.Port) ..."
    $p = Start-Process -FilePath $ctx.Php -ArgumentList @(('"' + (Join-Path $Root 'artisan') + '"'), 'serve', "--host=$($s.Host)", "--port=$($s.Port)", '--no-reload') `
        -WorkingDirectory $Root -WindowStyle Hidden -PassThru `
        -RedirectStandardOutput (Join-Path $LogDir 'server.log') -RedirectStandardError (Join-Path $LogDir 'server-error.log')
    Set-Content -Path $PidFile -Value $p.Id -Encoding ASCII
    $up = $false
    for ($i = 0; $i -lt 30; $i++) {
        Start-Sleep -Milliseconds 500
        if (Test-Port $browseHost $s.Port) { $up = $true; break }
        if ($p.HasExited) { break }
    }
    if (-not $up) {
        $err = ''
        if (Test-Path (Join-Path $LogDir 'server-error.log')) { $err = (Get-Content (Join-Path $LogDir 'server-error.log') -Tail 5) -join ' ' }
        Stop-WithError 'The web server did not start.' @("Details: $err", 'Run CHECK-SYSTEM.bat to find the problem.')
    }
    try {
        $resp = Invoke-WebRequest -Uri "$url/login" -UseBasicParsing -TimeoutSec 30
        Write-Ok "Application responded (HTTP $($resp.StatusCode))"
    } catch {
        Write-Warn "The server started but the login page returned an error: $($_.Exception.Message)"
        Write-Warn 'See storage\logs for details or run CHECK-SYSTEM.bat.'
    }
    Write-Host ''
    Write-Host '  CampusSetuERP is RUNNING' -ForegroundColor Green
    Write-Host "  Open in browser :  $url" -ForegroundColor White
    if ($s.Host -eq '0.0.0.0') {
        foreach ($ip in Get-LanAddresses) { Write-Host "  Other computers :  http://$ip`:$($s.Port)" -ForegroundColor White }
    }
    Write-Host '  To stop it      :  double-click STOP-CAMPUSSETUERP.bat' -ForegroundColor Gray
    Write-Host '  You may close this window; the application keeps running.' -ForegroundColor Gray
    if (-not $env:CAMPUSSETU_NO_BROWSER) { Start-Process $url }
}

function Invoke-Stop {
    Write-Title 'Stopping CampusSetuERP'
    $ours = Get-OurServerProcesses
    if ($ours.Count -eq 0) {
        Write-Ok 'CampusSetuERP web server is not running.'
        Remove-Item $PidFile -ErrorAction SilentlyContinue
        return
    }
    foreach ($p in $ours) {
        # A child may already have ended together with its parent; skip it quietly.
        if (-not (Get-Process -Id $p.ProcessId -ErrorAction SilentlyContinue)) { continue }
        Write-Info "Stopping web server process $($p.ProcessId) ..."
        & cmd.exe /c "taskkill /PID $($p.ProcessId) /T /F >nul 2>&1"
    }
    Start-Sleep -Milliseconds 800
    Remove-Item $PidFile -ErrorAction SilentlyContinue
    if ((Get-OurServerProcesses).Count -eq 0) { Write-Ok 'CampusSetuERP stopped. Other PHP programs and MySQL were not touched.' }
    else { Stop-WithError 'Some CampusSetuERP server processes could not be stopped.' @('Restart the computer if the problem continues.') }
    Write-Host '  (MySQL is left running because other XAMPP applications may use it. Stop it from the XAMPP Control Panel if needed.)' -ForegroundColor Gray
}

function Invoke-Status {
    $s = Get-ServerSettings
    $ours = Get-OurServerProcesses
    if ($ours.Count -gt 0) { Write-Ok "Web server running (PID $(@($ours | ForEach-Object { $_.ProcessId }) -join ', ')) on port $($s.Port)" } else { Write-Warn 'Web server is not running' }
}

# ------------------------------------------------------------------ checks / install
$RequiredExt = @('pdo_mysql', 'mbstring', 'openssl', 'fileinfo', 'curl', 'zip', 'gd', 'intl')

function Get-MissingExtensions($ctx) {
    $loaded = (& $ctx.Php -m) | ForEach-Object { $_.Trim().ToLower() }
    return @($RequiredExt | Where-Object { $loaded -notcontains $_ })
}
function Enable-Extensions($ctx, [string[]]$missing) {
    $ini = (& $ctx.Php -r 'echo php_ini_loaded_file();')
    if (-not $ini -or -not (Test-Path $ini)) { Write-Fail ('php.ini not found; enable these extensions manually: ' + ($missing -join ', ')); return $false }
    $backup = "$ini.bak-campussetu"
    if (-not (Test-Path $backup)) { Copy-Item $ini $backup }
    $text = Get-Content $ini -Raw
    foreach ($e in $missing) {
        $pattern = "(?m)^\s*;\s*extension\s*=\s*(php_)?$e(\.dll)?\s*$"
        if ($text -match $pattern) { $text = [regex]::Replace($text, $pattern, "extension=$e") }
        else { $text += "`r`nextension=$e" }
    }
    [System.IO.File]::WriteAllText($ini, $text, (New-Object System.Text.UTF8Encoding($false)))
    Write-Ok "Enabled in $ini (backup: $backup)"
    return $true
}

function Invoke-Check {
    Write-Title 'CampusSetuERP - System Check'
    $x = Find-Xampp
    if ($x) { Write-Ok "XAMPP folder: $x" } else { Write-Warn 'XAMPP folder not found in the usual places (C:\xampp, D:\xampp ...)' }
    $ctx = Get-Context
    Write-Ok "PHP: $($ctx.Php)  ($((& $ctx.Php -r 'echo PHP_VERSION;')))"
    $comp = Find-Composer
    if ($comp) { Write-Ok "Composer: $comp" } else { Write-Warn 'Composer not found (only needed if the vendor folder is missing)' }
    if ($ctx.MysqlBin) { Write-Ok "MySQL tools: $($ctx.MysqlBin)" } else { Write-Warn 'MySQL tools (mysql.exe / mysqldump.exe) not found - backups will not work' }
    $missing = Get-MissingExtensions $ctx
    if ($missing.Count -gt 0) { Write-Warn ('Missing PHP extensions: ' + ($missing -join ', ') + '  -> INSTALL-CAMPUSSETUERP.bat can enable them') } else { Write-Ok 'All required PHP extensions are enabled' }
    if (-not (Test-Path (Join-Path $Root 'vendor\autoload.php'))) { Stop-WithError 'The vendor folder is missing.' @('Run INSTALL-CAMPUSSETUERP.bat.') }
    if (-not (Test-Path (Join-Path $Root '.env'))) { Stop-WithError 'The .env configuration file is missing.' @('Run INSTALL-CAMPUSSETUERP.bat.') }
    Start-MySql $ctx | Out-Null
    $s = Get-ServerSettings
    $ours = Get-OurServerProcesses
    if ($ours.Count -gt 0) { Write-Ok "Web server running on port $($s.Port)" } else { Write-Info "Web server is not running (start it with START-CAMPUSSETUERP.bat)" }
    & cmd.exe /c ('schtasks /Query /TN "' + $TaskName + '" >nul 2>&1')
    if ($LASTEXITCODE -eq 0) { Write-Ok 'Daily automatic backup task is scheduled' } else { Write-Warn 'Daily automatic backup is NOT scheduled (run scripts\schedule-backup.bat)' }
    Write-Host ''
    Write-Host '  Application checks:' -ForegroundColor White
    $r = Invoke-Artisan $ctx @('campussetu:health')
    if ($r.Code -ne 0) { exit 1 }
}

function Read-AdminPassword {
    # Unattended installs (IT staff): CAMPUSSETU_ADMIN_PASSWORD in the process environment, never stored in a file.
    $u = $env:CAMPUSSETU_ADMIN_PASSWORD
    if ($u) {
        Remove-Item Env:\CAMPUSSETU_ADMIN_PASSWORD -ErrorAction SilentlyContinue
        if ($u.Length -ge 8 -and $u -match '[A-Za-z]' -and $u -match '[0-9]') { Write-Ok 'Super Admin password taken from CAMPUSSETU_ADMIN_PASSWORD'; return $u }
        Write-Warn 'CAMPUSSETU_ADMIN_PASSWORD is too weak - please type a password.'
    }
    while ($true) {
        $p1 = Read-Host '  Choose the Super Admin password (min 8 chars, letters and numbers)' -AsSecureString
        $p2 = Read-Host '  Type the same password again' -AsSecureString
        $a = [Runtime.InteropServices.Marshal]::PtrToStringAuto([Runtime.InteropServices.Marshal]::SecureStringToBSTR($p1))
        $b = [Runtime.InteropServices.Marshal]::PtrToStringAuto([Runtime.InteropServices.Marshal]::SecureStringToBSTR($p2))
        if ($a -ne $b) { Write-Warn 'The two passwords do not match. Try again.'; continue }
        if ($a.Length -lt 8 -or $a -notmatch '[A-Za-z]' -or $a -notmatch '[0-9]') { Write-Warn 'Too weak: use at least 8 characters with letters and numbers.'; continue }
        return $a
    }
}

function Invoke-Install {
    Write-Title 'CampusSetuERP - Installation'
    Write-Host '  This will prepare CampusSetuERP on this computer. Nothing is deleted without asking you.' -ForegroundColor Gray
    Write-Host ''

    # 1. PHP / XAMPP
    $ctx = Get-Context
    $ver = & $ctx.Php -r 'echo PHP_VERSION;'
    Write-Ok "PHP $ver found: $($ctx.Php)"
    if ([version]($ver -replace '[^0-9.].*$', '') -lt [version]'8.2.0') { Stop-WithError "PHP $ver is too old. CampusSetuERP needs PHP 8.2 or newer." @('Install the latest XAMPP from https://www.apachefriends.org') }
    if ($ctx.Xampp) { Write-Ok "XAMPP: $($ctx.Xampp)" } else { Write-Warn 'XAMPP folder not detected; using PHP from PATH' }

    # 2. PHP extensions
    $missing = Get-MissingExtensions $ctx
    if ($missing.Count -gt 0) {
        Write-Warn ('These PHP extensions are not enabled: ' + ($missing -join ', '))
        if (Read-YesNo 'Enable them automatically in php.ini (a backup copy is kept)?' $true) {
            Enable-Extensions $ctx $missing | Out-Null
            $still = Get-MissingExtensions $ctx
            if ($still.Count -gt 0) { Stop-WithError ('Still missing: ' + ($still -join ', ')) @('Open XAMPP Control Panel > Apache Config > PHP (php.ini) and remove the ; before extension=' + ($still -join ', extension=')) }
        } else { Stop-WithError 'Required PHP extensions are missing.' }
    } else { Write-Ok 'Required PHP extensions are enabled' }

    # 3. Configuration file
    $envFile = Join-Path $Root '.env'
    if (-not (Test-Path $envFile)) {
        Copy-Item (Join-Path $Root '.env.example') $envFile -ErrorAction Stop
        Write-Ok 'Created configuration file .env'
        Set-EnvValue 'APP_ENV' 'production'
        Set-EnvValue 'APP_DEBUG' 'false'
        $dbPw = Read-Host '  MySQL root password (XAMPP default is empty - just press Enter)' -AsSecureString
        $dbPwPlain = [Runtime.InteropServices.Marshal]::PtrToStringAuto([Runtime.InteropServices.Marshal]::SecureStringToBSTR($dbPw))
        Set-EnvValue 'DB_PASSWORD' $dbPwPlain
    } else { Write-Ok 'Configuration file .env already exists (kept)' }
    if ($ctx.MysqlBin) { Set-EnvValue 'MYSQL_BIN_PATH' ($ctx.MysqlBin -replace '\\', '/') }
    $s = Get-ServerSettings
    if (-not (Get-EnvValue 'APP_URL') -or (Get-EnvValue 'APP_URL') -eq 'http://localhost') { Set-EnvValue 'APP_URL' "http://127.0.0.1:$($s.Port)" }

    # 4. Program libraries (vendor)
    if (-not (Test-Path (Join-Path $Root 'vendor\autoload.php'))) {
        $comp = Find-Composer
        if (-not $comp) { Stop-WithError 'The vendor folder is missing and Composer is not installed.' @('Install Composer from https://getcomposer.org/Composer-Setup.exe (needs internet), then run this installer again.') }
        Write-Info 'Downloading program libraries with Composer (needs internet, a few minutes)...'
        if ($comp.EndsWith('.phar')) { & $ctx.Php $comp install --no-dev --optimize-autoloader --no-interaction } else { & $comp install --no-dev --optimize-autoloader --no-interaction }
        if ($LASTEXITCODE -ne 0) { Stop-WithError 'Composer install failed.' @('Check the internet connection and run the installer again.') }
    }
    Write-Ok 'Program libraries present'

    # 5. Application key
    if (-not (Get-EnvValue 'APP_KEY')) {
        $r = Invoke-Artisan $ctx @('key:generate', '--force') -Quiet
        if ($r.Code -ne 0) { Stop-WithError 'Could not create the application key.' @($r.Output) }
        Write-Ok 'Application security key created'
    }
    foreach ($d in 'storage\app\private', 'storage\app\backups', 'storage\framework\cache\data', 'storage\framework\sessions', 'storage\framework\views', 'storage\logs', 'bootstrap\cache', 'public\uploads') {
        New-Item -ItemType Directory -Force -Path (Join-Path $Root $d) | Out-Null
    }
    Invoke-Artisan $ctx @('optimize:clear') -Quiet | Out-Null

    # 6. MySQL and database
    if (-not (Start-MySql $ctx)) { exit 1 }
    $dbName = Get-EnvValue 'DB_DATABASE' 'campussetuerp'
    $state = Get-DbState $ctx
    if ($state -like 'ERROR*') { Stop-WithError "Cannot connect to MySQL: $state" @('Check DB_USERNAME / DB_PASSWORD in the .env file.') }
    $fresh = $true
    if ($state -like 'INSTALLED*') {
        Write-Warn "The database '$dbName' already exists and contains data ($($state -replace 'INSTALLED:', '') tables)."
        Write-Host '    1 = KEEP all data and only update the database structure (recommended)'
        Write-Host '    2 = ERASE everything and install a fresh, empty database'
        Write-Host '    3 = Cancel'
        $choice = Read-Host '  Your choice (1/2/3)'
        if ($choice -eq '2') {
            Write-Host "  !! ALL students, fees, receipts and other data in '$dbName' will be deleted." -ForegroundColor Red
            $confirm = Read-Host "  Type ERASE to confirm"
            if ($confirm -cne 'ERASE') { Stop-WithError 'Cancelled - nothing was changed.' }
            Write-Info 'Taking a safety backup first...'
            $b = Invoke-Artisan $ctx @('campussetu:backup', '--trigger=manual')
            if ($b.Code -ne 0) { if (-not (Read-YesNo 'Safety backup FAILED. Continue anyway?' $false)) { exit 1 } }
            $r = Invoke-Artisan $ctx @('migrate:fresh', '--force')
            if ($r.Code -ne 0) { Stop-WithError 'Database installation failed (see the message above).' }
        } elseif ($choice -eq '1') {
            $fresh = $false
            $r = Invoke-Artisan $ctx @('migrate', '--force')
            if ($r.Code -ne 0) { Stop-WithError 'Database update failed (see the message above). Your data was not deleted.' }
            Invoke-Artisan $ctx @('db:seed', '--class=Database\Seeders\RolePermissionSeeder', '--force') -Quiet | Out-Null
            Invoke-Artisan $ctx @('db:seed', '--class=Database\Seeders\SettingsSeeder', '--force') -Quiet | Out-Null
            Write-Ok 'Database structure is up to date; existing data kept'
        } else { Stop-WithError 'Cancelled - nothing was changed.' }
    } else {
        $r = Invoke-Artisan $ctx @('campussetu:db', 'create')
        if ($r.Code -ne 0) { Stop-WithError 'Could not create the database.' }
        $r = Invoke-Artisan $ctx @('migrate', '--force')
        if ($r.Code -ne 0) { Stop-WithError 'Creating the database tables failed (see the message above).' }
    }

    # 7. Roles, settings and the Super Admin
    if ($fresh) {
        Write-Host ''
        Write-Host '  Create the Super Admin login' -ForegroundColor White
        $email = Read-Host '  Super Admin e-mail (press Enter for admin@campussetu.local)'
        if ([string]::IsNullOrWhiteSpace($email)) { $email = 'admin@campussetu.local' }
        $pw = Read-AdminPassword
        $env:ADMIN_EMAIL = $email.Trim()
        $env:ADMIN_PASSWORD = $pw
        $r = Invoke-Artisan $ctx @('db:seed', '--force')
        Remove-Item Env:\ADMIN_PASSWORD -ErrorAction SilentlyContinue
        if ($r.Code -ne 0) { Stop-WithError 'Loading roles / settings failed (see the message above).' }
        Write-Ok "Super Admin created: $($email.Trim())  (username: admin)"
        if (Read-YesNo 'Load DEMO data (2 sample colleges, students, fees) for training? Not for live use.' $false) {
            $r = Invoke-Artisan $ctx @('db:seed', '--class=Database\Seeders\DemoDataSeeder', '--force')
            if ($r.Code -eq 0) { Write-Ok 'Demo data loaded. The demo password is shown above - write it down.' } else { Write-Warn 'Demo data could not be loaded.' }
        }
    }

    # 8. Optional: scheduled backup and desktop shortcuts
    Write-Host ''
    if (Read-YesNo 'Schedule an automatic database backup every day at 11:00 PM?' $true) { Register-BackupTask }
    if (Read-YesNo 'Create Start / Stop shortcuts on the Desktop?' $true) { New-Shortcuts }
    Write-Host '  Recommended: only this Windows user and administrators may read the configuration (.env),' -ForegroundColor Gray
    Write-Host '  uploaded documents and backups. Other Windows accounts on this PC will lose access to these files.' -ForegroundColor Gray
    if (Read-YesNo 'Restrict access to these files now?' $true) { Invoke-SecureFiles | Out-Null }

    # 9. Final check
    Write-Host ''
    Invoke-Artisan $ctx @('campussetu:health') | Out-Null
    Write-Host ''
    Write-Host '  INSTALLATION COMPLETE' -ForegroundColor Green
    Write-Host '  Next: double-click START-CAMPUSSETUERP.bat and log in with the Super Admin e-mail and password.' -ForegroundColor White
    Write-Host '  First steps after login: Settings > College details and logo, then Masters (courses, classes, fee heads).' -ForegroundColor Gray
}

function New-Shortcuts {
    try {
        $desk = [Environment]::GetFolderPath('Desktop')
        $sh = New-Object -ComObject WScript.Shell
        foreach ($pair in @(@('Start CampusSetuERP', 'START-CAMPUSSETUERP.bat'), @('Stop CampusSetuERP', 'STOP-CAMPUSSETUERP.bat'))) {
            $lnk = $sh.CreateShortcut((Join-Path $desk ($pair[0] + '.lnk')))
            $lnk.TargetPath = Join-Path $Root $pair[1]
            $lnk.WorkingDirectory = $Root
            $icon = Join-Path $Root 'public\favicon.ico'
            if (Test-Path $icon) { $lnk.IconLocation = $icon }
            $lnk.Save()
        }
        Write-Ok 'Desktop shortcuts created'
    } catch { Write-Warn "Could not create shortcuts: $($_.Exception.Message)" }
}

# ------------------------------------------------------------------ backup / restore
function Invoke-Backup {
    Write-Title 'CampusSetuERP - Database Backup'
    $ctx = Get-Context
    New-Item -ItemType Directory -Force -Path $LogDir | Out-Null
    $log = Join-Path $LogDir 'backup-task.log'
    if (-not (Start-MySql $ctx)) {
        Add-Content $log "$(Get-Date -Format s) FAILED: MySQL not running"
        exit 1
    }
    $trigger = if ($Silent) { 'scheduled' } else { 'manual' }
    $docs = $true
    if (-not $Silent) { $docs = Read-YesNo 'Also back up uploaded documents and photos (zip)?' $true }
    $args2 = @('campussetu:backup', "--trigger=$trigger")
    if ($docs) { $args2 += '--documents' }
    $r = Invoke-Artisan $ctx $args2 -Quiet
    Add-Content $log ("$(Get-Date -Format s) exit=$($r.Code) " + ($r.Output -replace "`r?`n", ' | '))
    if ($r.Code -ne 0) {
        Write-Fail 'BACKUP FAILED'
        Write-Host $r.Output
        exit 1
    }
    if (-not $Silent) {
        Write-Host $r.Output
        Write-Ok "Backup folder: $(Join-Path $Root 'storage\app\backups')"
        Write-Host '  Tip: copy the newest files to a pen drive or cloud drive every week.' -ForegroundColor Gray
        if (Read-YesNo 'Open the backup folder now?' $false) { Start-Process explorer.exe (Join-Path $Root 'storage\app\backups') }
    }
}

function Invoke-Restore {
    Write-Title 'CampusSetuERP - Restore Database'
    $ctx = Get-Context
    if (-not (Start-MySql $ctx)) { exit 1 }
    $dir = Join-Path $Root 'storage\app\backups'
    New-Item -ItemType Directory -Force -Path $dir | Out-Null
    $files = @(Get-ChildItem $dir -File | Where-Object { $_.Extension -in '.sql', '.zip' } | Sort-Object LastWriteTime -Descending)
    Write-Host '  Available backups (newest first):' -ForegroundColor White
    $i = 0
    foreach ($f in $files) {
        $i++
        $kind = if ($f.Extension -eq '.zip') { 'documents' } else { 'database ' }
        Write-Host ('   {0,3}. {1}  {2}  {3,8:N1} MB  {4}' -f $i, $f.LastWriteTime.ToString('dd-MM-yyyy HH:mm'), $kind, ($f.Length / 1MB), $f.Name)
    }
    Write-Host '     F. Restore from another .sql / .zip file (e.g. from a pen drive)'
    Write-Host '     C. Cancel'
    $choice = Read-Host '  Enter the number of the backup to restore'
    if ($choice -match '^[cC]$' -or [string]::IsNullOrWhiteSpace($choice)) { Write-Info 'Cancelled.'; return }
    if ($choice -match '^[fF]$') {
        $src = (Read-Host '  Full path of the backup file').Trim('"', ' ')
        if (-not (Test-Path $src) -or ([IO.Path]::GetExtension($src).ToLower() -notin '.sql', '.zip')) { Stop-WithError 'File not found or not a .sql / .zip file.' }
        $name = 'uploaded-' + (Get-Date -Format 'yyyyMMdd-HHmmss') + '-' + ([IO.Path]::GetFileNameWithoutExtension($src) -replace '[^A-Za-z0-9_-]', '') + [IO.Path]::GetExtension($src).ToLower()
        Copy-Item $src (Join-Path $dir $name) -ErrorAction Stop
        $target = $name
    } elseif ($choice -match '^\d+$' -and [int]$choice -ge 1 -and [int]$choice -le $files.Count) {
        $target = $files[[int]$choice - 1].Name
    } else { Stop-WithError 'Invalid choice.' }

    Write-Host ''
    if ($target.ToLower().EndsWith('.zip')) {
        Write-Host "  Uploaded documents and photos will be written back from $target." -ForegroundColor Yellow
    } else {
        Write-Host "  !! The CURRENT database ($(Get-EnvValue 'DB_DATABASE' 'campussetuerp')) will be REPLACED by $target." -ForegroundColor Red
        Write-Host '     A safety backup of the current data is taken automatically first.' -ForegroundColor Yellow
        Write-Host '     Ask all users to log out before continuing.' -ForegroundColor Yellow
    }
    $confirm = Read-Host '  Type RESTORE to continue'
    if ($confirm -cne 'RESTORE') { Write-Info 'Cancelled - nothing was changed.'; return }
    $r = Invoke-Artisan $ctx @('campussetu:restore', $target, '--force')
    if ($r.Code -ne 0) { Stop-WithError 'Restore failed (see the message above). Your previous data is in the safety backup.' }
    Write-Ok 'Restore completed. Users must log in again.'
}

function New-BackupTaskDefinition {
    # Hidden PowerShell (no window at 11 PM); StartWhenAvailable = run as soon as the PC is on if 11 PM was missed.
    $ps1 = Join-Path $Root 'scripts\campussetu.ps1'
    $action = New-ScheduledTaskAction -Execute 'powershell.exe' -Argument ('-NoProfile -WindowStyle Hidden -ExecutionPolicy Bypass -File "' + $ps1 + '" -Action backup -Silent') -WorkingDirectory $Root
    $trigger = New-ScheduledTaskTrigger -Daily -At '23:00'
    $settings = New-ScheduledTaskSettingsSet -StartWhenAvailable -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries -ExecutionTimeLimit (New-TimeSpan -Hours 2) -MultipleInstances IgnoreNew
    return New-ScheduledTask -Action $action -Trigger $trigger -Settings $settings -Description 'CampusSetuERP daily database and document backup (storage\app\backups).'
}
function Register-BackupTask {
    $ok = $false
    try {
        Register-ScheduledTask -TaskName $TaskName -InputObject (New-BackupTaskDefinition) -Force -ErrorAction Stop | Out-Null
        $ok = $true
    } catch {
        # Fallback for systems without the ScheduledTasks module
        $tr = '"' + (Join-Path $Root 'BACKUP-DATABASE.bat') + '" /silent'
        & schtasks.exe /Create /TN $TaskName /TR $tr /SC DAILY /ST 23:00 /F | Out-Null
        $ok = ($LASTEXITCODE -eq 0)
    }
    if ($ok) {
        Write-Ok "Daily backup scheduled at 11:00 PM (task '$TaskName'). If the computer is off at 11 PM, the backup runs when it is next switched on."
    } else {
        Write-Warn 'Could not create the scheduled task. Right-click scripts\schedule-backup.bat and choose "Run as administrator".'
    }
}
function Invoke-TaskPreview {
    # Shows the task that schedule-backup.bat WOULD create, without registering anything.
    $t = New-BackupTaskDefinition
    Write-Host ('Action   : ' + $t.Actions[0].Execute + ' ' + $t.Actions[0].Arguments)
    Write-Host ('Trigger  : daily at ' + ([datetime]$t.Triggers[0].StartBoundary).ToString('HH:mm'))
    Write-Host ('Settings : StartWhenAvailable=' + $t.Settings.StartWhenAvailable + ' ExecutionTimeLimit=' + $t.Settings.ExecutionTimeLimit + ' MultipleInstances=' + $t.Settings.MultipleInstances)
}
function Invoke-Schedule {
    Write-Title 'CampusSetuERP - Schedule Automatic Backup'
    Register-BackupTask
    & schtasks.exe /Query /TN $TaskName /FO LIST | Select-String 'TaskName|Next Run Time|Status' | ForEach-Object { Write-Host "  $_" }
}

# ------------------------------------------------------------------ export / import (direct mysqldump / mysql)
function Get-DbArgs {
    return @("--host=$(Get-EnvValue 'DB_HOST' '127.0.0.1')", "--port=$(Get-EnvValue 'DB_PORT' '3306')", "--user=$(Get-EnvValue 'DB_USERNAME' 'root')", '--default-character-set=utf8mb4')
}
function Invoke-Export {
    Write-Title 'CampusSetuERP - Export Database'
    $ctx = Get-Context
    if (-not $ctx.MysqlBin) { Stop-WithError 'mysqldump.exe not found.' @('Set MYSQL_BIN_PATH in .env, e.g. MYSQL_BIN_PATH=C:/xampp/mysql/bin') }
    if (-not (Start-MySql $ctx)) { exit 1 }
    $db = Get-EnvValue 'DB_DATABASE' 'campussetuerp'
    Write-Host '    1 = Full export (structure + all data)  - for moving to another computer / backup'
    Write-Host '    2 = Structure only (database\schema.sql) - no data'
    $c = Read-Host '  Your choice (1/2)'
    Set-MysqlPwdEnv
    $dump = Join-Path $ctx.MysqlBin 'mysqldump.exe'
    if ($c -eq '2') {
        $out = Join-Path $Root 'database\schema.sql'
        $tmp = "$out.tmp"
        & $dump @(Get-DbArgs) --no-data --skip-comments --skip-dump-date --routines --triggers "--result-file=$tmp" $db
        if ($LASTEXITCODE -ne 0) { Stop-WithError 'Export failed.' }
        $mig = & $dump @(Get-DbArgs) --no-create-info --skip-comments --compact $db migrations | Where-Object { $_ -notmatch 'enable the sandbox mode' }
        $header = @('-- CampusSetuERP database schema (structure only)', "-- Exported $(Get-Date -Format 'yyyy-MM-dd HH:mm') from database $db", '-- Developed by SAISCOM - AI SaaS LAB (saiscom.in)', 'SET NAMES utf8mb4;', 'SET FOREIGN_KEY_CHECKS = 0;', '')
        # Drop AUTO_INCREMENT counters and the MariaDB-only sandbox line (MySQL 8 clients reject it).
        $body = (Get-Content $tmp | Where-Object { $_ -notmatch 'enable the sandbox mode' }) -replace ' AUTO_INCREMENT=\d+', ''
        [IO.File]::WriteAllLines($out, [string[]]($header + $body + @('', '-- Laravel migration log') + $mig + @('SET FOREIGN_KEY_CHECKS = 1;')), (New-Object System.Text.UTF8Encoding($false)))
        Remove-Item $tmp
    } else {
        $dir = Join-Path $Root 'database\exports'
        New-Item -ItemType Directory -Force -Path $dir | Out-Null
        $out = Join-Path $dir ("$db-" + (Get-Date -Format 'yyyyMMdd-HHmm') + '.sql')
        & $dump @(Get-DbArgs) --single-transaction --routines --triggers --add-drop-table "--result-file=$out" $db
        if ($LASTEXITCODE -ne 0) { Stop-WithError 'Export failed.' }
    }
    Remove-Item Env:\MYSQL_PWD -ErrorAction SilentlyContinue
    Write-Ok "Exported to: $out  ($([math]::Round((Get-Item $out).Length / 1MB, 2)) MB)"
}

function Invoke-Import {
    Write-Title 'CampusSetuERP - Import Database'
    $ctx = Get-Context
    if (-not $ctx.MysqlBin) { Stop-WithError 'mysql.exe not found.' @('Set MYSQL_BIN_PATH in .env, e.g. MYSQL_BIN_PATH=C:/xampp/mysql/bin') }
    if (-not (Start-MySql $ctx)) { exit 1 }
    $src = $File
    if (-not $src) { $src = (Read-Host '  Full path of the .sql file to import (e.g. D:\backup\campussetuerp.sql)').Trim('"', ' ') }
    if (-not (Test-Path $src) -or [IO.Path]::GetExtension($src).ToLower() -ne '.sql') { Stop-WithError "File not found or not a .sql file: $src" }
    $db = Get-EnvValue 'DB_DATABASE' 'campussetuerp'
    if ($db -notmatch '^[A-Za-z0-9_]+$') { Stop-WithError "Invalid DB_DATABASE in .env: $db" }
    Set-MysqlPwdEnv
    $mysql = Join-Path $ctx.MysqlBin 'mysql.exe'
    $count = & $mysql @(Get-DbArgs) -N -e "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA='$db'"
    if ($LASTEXITCODE -ne 0) { Stop-WithError 'Cannot connect to MySQL. Check DB_USERNAME / DB_PASSWORD in .env.' }
    if ([int]$count -gt 0) {
        Write-Host "  !! The database '$db' already contains $count tables with data." -ForegroundColor Red
        Write-Host '     Importing will OVERWRITE it. A safety export is made first (database\exports).' -ForegroundColor Yellow
        $confirm = Read-Host '  Type OVERWRITE to continue'
        if ($confirm -cne 'OVERWRITE') { Write-Info 'Cancelled - nothing was changed.'; return }
        $dir = Join-Path $Root 'database\exports'
        New-Item -ItemType Directory -Force -Path $dir | Out-Null
        $safety = Join-Path $dir ("before-import-$db-" + (Get-Date -Format 'yyyyMMdd-HHmmss') + '.sql')
        & (Join-Path $ctx.MysqlBin 'mysqldump.exe') @(Get-DbArgs) --single-transaction --routines --triggers "--result-file=$safety" $db
        if ($LASTEXITCODE -ne 0) { Stop-WithError 'Safety export failed - import cancelled.' }
        Write-Ok "Safety export: $safety"
    }
    & $mysql @(Get-DbArgs) -e "DROP DATABASE IF EXISTS ``$db``; CREATE DATABASE ``$db`` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
    if ($LASTEXITCODE -ne 0) { Stop-WithError 'Could not prepare the database.' }
    Write-Info "Importing $src ..."
    $cmd = '"' + $mysql + '" ' + ((Get-DbArgs) -join ' ') + ' ' + $db + ' < "' + $src + '"'
    & cmd.exe /c $cmd
    $code = $LASTEXITCODE
    Remove-Item Env:\MYSQL_PWD -ErrorAction SilentlyContinue
    if ($code -ne 0) { Stop-WithError 'Import failed (see the message above).' }
    $count = (Get-DbState $ctx) -replace 'INSTALLED:', ''
    Write-Ok "Import completed ($count tables)."
    $r = Invoke-Artisan $ctx @('migrate', '--force') -Quiet
    if ($r.Code -eq 0) { Write-Ok 'Database structure checked / updated to this version' } else { Write-Warn 'Run INSTALL-CAMPUSSETUERP.bat (option 1) to update the database structure.' }
    Invoke-Artisan $ctx @('optimize:clear') -Quiet | Out-Null
}

# ------------------------------------------------------------------ password reset (server PC only)
function Invoke-ResetPassword {
    Write-Title 'CampusSetuERP - Reset a User Password'
    $ctx = Get-Context
    if (-not (Start-MySql $ctx)) { exit 1 }
    Write-Host '  Use this when the Super Admin password is forgotten. Typed passwords are not shown.' -ForegroundColor Gray
    # Run directly (not via Invoke-Artisan) so the questions stay interactive.
    & $ctx.Php (Join-Path $Root 'artisan') 'campussetu:reset-password'
    if ($LASTEXITCODE -ne 0) { Stop-WithError 'The password was NOT changed.' }
}

# ------------------------------------------------------------------ file permissions
function Invoke-SecureFiles {
    # Limits .env (keys, DB password), storage (documents, backups, logs) and public\uploads
    # to: this Windows user, Administrators and SYSTEM. Other Windows accounts on the PC lose access.
    # Folders get the new permissions (inherited by everything inside); existing files are reset so they
    # inherit them. Uses SIDs so it works on any Windows language.
    $me = [Security.Principal.WindowsIdentity]::GetCurrent().User.Value
    $sids = @('*S-1-5-18', '*S-1-5-32-544', "*$me")
    $ok = $true
    foreach ($rel in @('.env', 'storage', 'public\uploads')) {
        $path = Join-Path $Root $rel
        if (-not (Test-Path $path)) { continue }
        if (Test-Path $path -PathType Leaf) {
            $g = $sids | ForEach-Object { $_ + ':F' }
            $out = & icacls.exe $path /inheritance:r /grant:r @g 2>&1
            $code = $LASTEXITCODE
        } else {
            $g = $sids | ForEach-Object { $_ + ':(OI)(CI)F' }
            $out = & icacls.exe $path /inheritance:r /grant:r @g 2>&1
            $code = $LASTEXITCODE
            if ($code -eq 0 -and (Get-ChildItem $path -Force -ErrorAction SilentlyContinue)) {
                $out = & icacls.exe (Join-Path $path '*') /reset /T /C 2>&1
                $code = $LASTEXITCODE
            }
        }
        if ($code -ne 0) { $ok = $false; Write-Warn "Could not restrict $rel : $(($out | Select-Object -Last 2) -join ' ')" }
        else { Write-Ok "Access to $rel limited to this user, Administrators and SYSTEM" }
    }
    # Verify: this user must still be able to write a file in storage\logs
    $probe = Join-Path $Root 'storage\logs\.write-test'
    try { Set-Content -Path $probe -Value 'ok' -ErrorAction Stop; Remove-Item $probe -ErrorAction SilentlyContinue }
    catch { $ok = $false; Write-Warn 'storage\logs is not writable after the change - run the installer as the same Windows user.' }
    return $ok
}

# ------------------------------------------------------------------ uninstall
function Invoke-Uninstall {
    Write-Title 'CampusSetuERP - Uninstall'
    Write-Host '  This removes CampusSetuERP from Windows: it stops the web server and removes the daily backup task,' -ForegroundColor Gray
    Write-Host '  the firewall rule and the desktop shortcuts. Your data is KEPT unless you choose to delete the database.' -ForegroundColor Gray
    if (-not (Read-YesNo 'Continue with uninstall?' $false)) { Write-Info 'Cancelled - nothing was changed.'; return }
    $ctx = Get-Context
    $isAdmin = ([Security.Principal.WindowsPrincipal][Security.Principal.WindowsIdentity]::GetCurrent()).IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)

    # 1. Final backup (database + documents)
    $mysqlUp = Start-MySql $ctx
    if ($mysqlUp -and (Read-YesNo 'Make a final backup of the database and documents first? (recommended)' $true)) {
        $r = Invoke-Artisan $ctx @('campussetu:backup', '--documents', '--trigger=manual')
        if ($r.Code -ne 0) {
            Write-Warn 'Final backup FAILED.'
            if (-not (Read-YesNo 'Continue uninstall WITHOUT a final backup?' $false)) { Write-Info 'Cancelled.'; return }
        } else { Write-Ok "Final backup saved in $(Join-Path $Root 'storage\app\backups') - copy it to a safe place." }
    }

    # 2. Stop the web server (only CampusSetuERP's own processes)
    $ours = Get-OurServerProcesses
    foreach ($p in $ours) {
        if (Get-Process -Id $p.ProcessId -ErrorAction SilentlyContinue) { & cmd.exe /c "taskkill /PID $($p.ProcessId) /T /F >nul 2>&1" }
    }
    Remove-Item $PidFile -ErrorAction SilentlyContinue
    Write-Ok 'Web server stopped'

    # 3. Scheduled backup task (only the CampusSetuERP task)
    & cmd.exe /c "schtasks /Query /TN `"$TaskName`" >nul 2>&1"
    if ($LASTEXITCODE -eq 0) {
        & cmd.exe /c "schtasks /Delete /TN `"$TaskName`" /F >nul 2>&1"
        if ($LASTEXITCODE -eq 0) { Write-Ok "Scheduled task '$TaskName' removed" } else { Write-Warn "Could not remove the task '$TaskName' (run as administrator)." }
    } else { Write-Ok 'No scheduled backup task to remove' }

    # 4. Firewall rule (only the rule named CampusSetuERP)
    & cmd.exe /c 'netsh advfirewall firewall show rule name="CampusSetuERP" >nul 2>&1'
    if ($LASTEXITCODE -eq 0) {
        if ($isAdmin) {
            & cmd.exe /c 'netsh advfirewall firewall delete rule name="CampusSetuERP" >nul 2>&1'
            Write-Ok 'Firewall rule CampusSetuERP removed'
        } else { Write-Warn 'A firewall rule "CampusSetuERP" exists. Run UNINSTALL as administrator to remove it.' }
    } else { Write-Ok 'No firewall rule to remove' }

    # 5. Desktop shortcuts that point to THIS installation
    try {
        $desk = [Environment]::GetFolderPath('Desktop')
        $sh = New-Object -ComObject WScript.Shell
        foreach ($name in @('Start CampusSetuERP.lnk', 'Stop CampusSetuERP.lnk')) {
            $f = Join-Path $desk $name
            if ((Test-Path $f) -and ($sh.CreateShortcut($f).TargetPath -like "$Root*")) { Remove-Item $f -Force; Write-Ok "Removed shortcut $name" }
        }
    } catch { Write-Warn 'Desktop shortcuts could not be checked.' }

    # 6. Optional: delete the database
    $db = Get-EnvValue 'DB_DATABASE' 'campussetuerp'
    if ($mysqlUp -and $db -match '^[A-Za-z0-9_]+$') {
        Write-Host ''
        Write-Host "  The database '$db' still contains all students, fees and receipts." -ForegroundColor Yellow
        $confirm = Read-Host '  Type DELETE to delete the database permanently, or press Enter to KEEP it'
        if ($confirm -ceq 'DELETE') {
            if ($ctx.MysqlBin) {
                Set-MysqlPwdEnv
                & (Join-Path $ctx.MysqlBin 'mysql.exe') @(Get-DbArgs) -e "DROP DATABASE IF EXISTS ``$db``;"
                $code = $LASTEXITCODE
                Remove-Item Env:\MYSQL_PWD -ErrorAction SilentlyContinue
                if ($code -eq 0) { Write-Ok "Database '$db' deleted" } else { Write-Warn 'The database could not be deleted.' }
            } else { Write-Warn 'mysql.exe not found - delete the database in phpMyAdmin if required.' }
        } else { Write-Ok "Database '$db' kept" }
    }

    Write-Host ''
    Write-Host '  UNINSTALL COMPLETE' -ForegroundColor Green
    Write-Host "  Last step (by hand): copy storage\app\backups to a safe place, then delete the folder $Root" -ForegroundColor White
    Write-Host '  XAMPP is not removed (other programs may use it).' -ForegroundColor Gray
}

# ------------------------------------------------------------------ LAN
function Invoke-Lan {
    Write-Title 'CampusSetuERP - Enable Access from Other Computers (LAN)'
    $isAdmin = ([Security.Principal.WindowsPrincipal][Security.Principal.WindowsIdentity]::GetCurrent()).IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)
    $s = Get-ServerSettings
    $ips = Get-LanAddresses
    if ($ips.Count -eq 0) { Stop-WithError 'No network (LAN / Wi-Fi) address found on this computer.' @('Connect this computer to the office network and try again.') }
    Write-Info ('This computer''s network address(es): ' + ($ips -join ', '))
    if (-not (Read-YesNo "Allow other computers on the office network to open CampusSetuERP (port $($s.Port))?" $true)) { return }
    Set-EnvValue 'SERVER_HOST' '0.0.0.0'
    Set-EnvValue 'APP_URL' "http://$($ips[0]):$($s.Port)"
    Write-Ok 'Configuration updated (SERVER_HOST=0.0.0.0)'
    if ($isAdmin) {
        & netsh.exe advfirewall firewall delete rule name="CampusSetuERP" | Out-Null
        & netsh.exe advfirewall firewall add rule name="CampusSetuERP" dir=in action=allow protocol=TCP localport=$($s.Port) remoteip=localsubnet profile=private,domain | Out-Null
        if ($LASTEXITCODE -eq 0) { Write-Ok "Windows Firewall rule added for port $($s.Port) (private/office networks, local subnet only)" } else { Write-Warn 'Firewall rule could not be added.' }
    } else {
        Write-Warn 'Not running as administrator, so the Windows Firewall rule was NOT added.'
        Write-Warn 'Right-click scripts\enable-lan-access.bat and choose "Run as administrator" to add it.'
    }
    Write-Host ''
    Write-Host '  Restart CampusSetuERP (STOP then START). Other computers then open:' -ForegroundColor White
    foreach ($ip in $ips) { Write-Host "     http://$ip`:$($s.Port)" -ForegroundColor Green }
    Write-Host '  Keep this computer switched on while others use the system. See LAN_SETUP_GUIDE.md.' -ForegroundColor Gray
}

# ------------------------------------------------------------------ dispatch
try {
    switch ($Action) {
        'start'    { Invoke-Start }
        'stop'     { Invoke-Stop }
        'status'   { Invoke-Status }
        'install'  { Invoke-Install }
        'check'    { Invoke-Check }
        'backup'   { Invoke-Backup }
        'restore'  { Invoke-Restore }
        'export'   { Invoke-Export }
        'import'   { Invoke-Import }
        'lan'      { Invoke-Lan }
        'schedule' { Invoke-Schedule }
        'resetpw'  { Invoke-ResetPassword }
        'taskpreview' { Invoke-TaskPreview }
        'uninstall' { Invoke-Uninstall }
        'secure'    { Write-Title 'CampusSetuERP - Restrict File Access'; Invoke-SecureFiles | Out-Null }
    }
    exit 0
} catch {
    Write-Fail $_.Exception.Message
    Write-Host '          If this keeps happening, run CHECK-SYSTEM.bat and see TROUBLESHOOTING.md.' -ForegroundColor Yellow
    exit 1
}
