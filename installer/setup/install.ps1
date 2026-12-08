# CampusSetuERP - installation steps run by CampusSetuERP-Setup.exe (elevated).
# Developed by SAISCOM - AI SaaS LAB (saiscom.in)
# Each step is safe to run again (repair / upgrade). Settings arrive in CSE_* environment variables;
# the administrator password arrives in ADMIN_PASSWORD and is never written to disk or to a log.
param([Parameter(Mandatory = $true)][string]$Step)

. (Join-Path $PSScriptRoot 'cse-common.ps1')
Initialize-Log 'install'

function Get-Param([string]$name, [string]$default = '') {
    $v = [Environment]::GetEnvironmentVariable($name)
    if ([string]::IsNullOrWhiteSpace($v)) { return $default }
    return $v.Trim()
}

$Mode      = Get-Param 'CSE_MODE' 'standalone'
$WebPort   = [int](Get-Param 'CSE_PORT' '8000')
$WantLan   = (Get-Param 'CSE_LAN' '0') -eq '1' -and $Mode -eq 'server'
$WantFw    = (Get-Param 'CSE_FIREWALL' '0') -eq '1' -and $WantLan
$WantBkp   = (Get-Param 'CSE_BACKUP' '0') -eq '1'
$AutoStart = (Get-Param 'CSE_AUTOSTART' '1') -eq '1' -or $Mode -eq 'server'
$DlDir     = Get-Param 'CSE_DL_DIR' ''
$AppVer    = Get-Param 'CSE_VERSION' '1.0.0'

function Find-Package([string]$file) {
    foreach ($d in @($DlDir, (Join-Path $SetupDir 'bundle'))) {
        if ($d -and (Test-Path (Join-Path $d $file))) { return (Join-Path $d $file) }
    }
    return $null
}

function Assert-Verified([string]$path, $component) {
    $actual = Get-FileSha256 $path
    if ($actual -ne $component.sha256.ToLowerInvariant()) {
        throw ("Security check failed for " + $component.file + ": the file does not match the expected SHA-256 checksum. It was not used. Please run setup again.")
    }
    Write-Log ("Verified SHA-256 of " + $component.file)
}

# ------------------------------------------------------------------------------------------ steps

function Step-Prepare {
    if (-not (Test-Admin)) { throw 'Setup must run as administrator.' }
    Initialize-DataFolders
    Set-BaseAcl
    $info = Get-InstallInfo
    $web = Get-Service -Name $WebService -ErrorAction SilentlyContinue
    $ownPort = $info -and [int]$info.port -eq $WebPort -and $web
    if (-not $ownPort -and -not (Test-PortFree $WebPort)) {
        throw ("Port $WebPort is already used by " + (Get-PortOwner $WebPort) + ". Run setup again and choose another port.")
    }
    Write-Log "Mode: $Mode, port: $WebPort, LAN: $WantLan, firewall: $WantFw, daily backup: $WantBkp, start with Windows: $AutoStart"
}

function Step-VcRedist {
    $m = Get-Manifest
    $c = $m.components.vcredist
    $key = Get-ItemProperty 'HKLM:\SOFTWARE\Microsoft\VisualStudio\14.0\VC\Runtimes\X64' -ErrorAction SilentlyContinue
    $need = [version]$c.min_installed
    if ($key -and $key.Installed -eq 1 -and ([version]("{0}.{1}" -f $key.Major, $key.Minor)) -ge $need) {
        Write-Log ("Visual C++ runtime already installed: " + $key.Version); return
    }
    $file = Find-Package $c.file
    if (-not $file) { throw 'The Microsoft Visual C++ runtime is required but was not downloaded. Check the internet connection and run setup again.' }
    Assert-Verified $file $c
    $sig = Get-AuthenticodeSignature $file
    if ($sig.Status -ne 'Valid' -or $sig.SignerCertificate.Subject -notmatch 'O=Microsoft Corporation') {
        throw 'Security check failed: the Visual C++ runtime is not signed by Microsoft. It was not run.'
    }
    Write-Log 'Installing the Microsoft Visual C++ runtime...'
    $p = Start-Process -FilePath $file -ArgumentList '/install', '/quiet', '/norestart' -Wait -PassThru
    if (@(0, 1638, 3010) -notcontains $p.ExitCode) { throw ("The Visual C++ runtime could not be installed (code " + $p.ExitCode + ").") }
    if ($p.ExitCode -eq 3010) { Write-Log 'Visual C++ runtime installed; Windows asks for a restart later.' 'WARN' }
}

function Expand-Component([string]$name, [string]$targetDir, [string]$innerFolder) {
    $m = Get-Manifest
    $c = $m.components.$name
    $marker = Join-Path $targetDir '.cse-version'
    if ((Test-Path $marker) -and ((Get-Content -Raw $marker).Trim() -eq $c.version)) { Write-Log ($c.name + ' ' + $c.version + ' already installed'); return }
    $file = Find-Package $c.file
    if (-not $file) { throw ($c.name + ' is required but was not downloaded. Check the internet connection and run setup again.') }
    Assert-Verified $file $c
    $tmp = $targetDir + '.new'
    Remove-Item -Path $tmp -Recurse -Force -ErrorAction SilentlyContinue
    New-Item -ItemType Directory -Force -Path $tmp | Out-Null
    Write-Log ('Extracting ' + $c.file)
    Add-Type -AssemblyName System.IO.Compression.FileSystem
    [IO.Compression.ZipFile]::ExtractToDirectory($file, $tmp)
    $src = $tmp
    if ($innerFolder) { $src = Join-Path $tmp $innerFolder }
    if (-not (Test-Path $src)) { throw ('Unexpected package layout in ' + $c.file) }
    if (Test-Path $targetDir) {
        $old = $targetDir + '.old-' + (Get-Date -Format 'yyyyMMddHHmmss')
        Move-Item -Path $targetDir -Destination $old
        Write-Log "Previous runtime kept in $old"
    }
    Move-Item -Path $src -Destination $targetDir
    Remove-Item -Path $tmp -Recurse -Force -ErrorAction SilentlyContinue
    Set-Content -Path $marker -Value $c.version -Encoding ASCII
    Write-Log ($c.name + ' ' + $c.version + ' installed in ' + $targetDir)
}

function Step-Runtime {
    $m = Get-Manifest
    # Runtime files are replaced only while the CampusSetuERP services are stopped.
    $replace = $false
    foreach ($pair in @(@('php', $PhpDir), @('apache', $ApacheDir), @('mariadb', $MariaDir))) {
        $marker = Join-Path $pair[1] '.cse-version'
        if (-not ((Test-Path $marker) -and ((Get-Content -Raw $marker).Trim() -eq $m.components.($pair[0]).version))) { $replace = $true }
    }
    if ($replace) { Stop-CseService $WebService | Out-Null; Stop-CseService $DbService | Out-Null }
    Expand-Component 'php' $PhpDir ''
    Expand-Component 'apache' $ApacheDir 'Apache24'
    Expand-Component 'mariadb' $MariaDir ('mariadb-' + $m.components.mariadb.version + '-winx64')
}

function Step-PhpConfig {
    $f = Join-Path $PhpDir 'php.ini'
    $p = $PhpDir -replace '\\', '/'
    $tmp = ($StorageDir -replace '\\', '/') + '/tmp'
    $ini = @"
; CampusSetuERP - PHP settings (written by the installer; changes are overwritten on upgrade)
[PHP]
engine = On
short_open_tag = Off
precision = 14
output_buffering = 4096
zend.enable_gc = On
expose_php = Off
max_execution_time = 300
max_input_time = 300
max_input_vars = 5000
memory_limit = 512M
error_reporting = E_ALL & ~E_DEPRECATED
display_errors = Off
display_startup_errors = Off
log_errors = On
error_log = "$(($LogDir -replace '\\', '/'))/web/php-error.log"
variables_order = "GPCS"
request_order = "GP"
register_argc_argv = Off
auto_globals_jit = On
post_max_size = 64M
default_charset = "UTF-8"
extension_dir = "$p/ext"
sys_temp_dir = "$tmp"
upload_tmp_dir = "$tmp"
file_uploads = On
upload_max_filesize = 20M
max_file_uploads = 20
allow_url_fopen = On
allow_url_include = Off
default_socket_timeout = 60
cgi.force_redirect = 0

extension=curl
extension=fileinfo
extension=gd
extension=intl
extension=mbstring
extension=openssl
extension=pdo_mysql
extension=sodium
extension=zip

[Date]
date.timezone = Asia/Kolkata

[Session]
session.use_strict_mode = 1
session.cookie_httponly = 1

[opcache]
opcache.enable = 1
opcache.enable_cli = 0
opcache.memory_consumption = 128
opcache.max_accelerated_files = 20000
opcache.validate_timestamps = 1
opcache.revalidate_freq = 2
"@
    $utf8 = New-Object System.Text.UTF8Encoding($false)
    [IO.File]::WriteAllText($f, $ini, $utf8)
    $r = Invoke-Native $PhpExe @('-m')
    if ($r.Code -ne 0) { throw ('PHP does not start: ' + ($r.Err + $r.Out).Trim() + ' (is the Visual C++ runtime installed?)') }
    $missing = @()
    foreach ($ext in @('curl', 'fileinfo', 'gd', 'intl', 'mbstring', 'openssl', 'pdo_mysql', 'zip', 'ctype', 'tokenizer', 'xml', 'dom')) {
        if ($r.Out -notmatch ('(?im)^' + [regex]::Escape($ext) + '$')) { $missing += $ext }
    }
    if ($missing.Count) { throw ('PHP extensions missing: ' + ($missing -join ', ')) }
    Write-Log ('PHP ready: ' + ((Invoke-Native $PhpExe @('-r', 'echo PHP_VERSION;')).Out))
}

function Write-MyIni([int]$dbPort) {
    $d = $DbDataDir -replace '\\', '/'
    $l = ($LogDir -replace '\\', '/') + '/database'
    $plugin = ($MariaDir -replace '\\', '/') + '/lib/plugin'
    $mem = [math]::Round((Get-CimInstance Win32_ComputerSystem).TotalPhysicalMemory / 1MB)
    $pool = if ($mem -ge 15000) { '1G' } elseif ($mem -ge 7000) { '512M' } else { '256M' }
    $ini = @"
# CampusSetuERP - database server settings (written by the installer)
[mysqld]
datadir=$d
port=$dbPort
# Only this computer may connect; the database is never exposed to the network.
bind-address=127.0.0.1
skip-name-resolve
character-set-server=utf8mb4
collation-server=utf8mb4_unicode_ci
innodb_buffer_pool_size=$pool
innodb_file_per_table=1
max_allowed_packet=64M
max_connections=150
log-error=$l/mariadb-error.log
plugin-dir=$plugin
[client]
port=$dbPort
default-character-set=utf8mb4
plugin-dir=$plugin
"@
    $utf8 = New-Object System.Text.UTF8Encoding($false)
    [IO.File]::WriteAllText($MyIni, $ini, $utf8)
}

function Set-ServiceSecurity([string]$name, [string]$account, [bool]$auto) {
    $start = if ($auto) { 'delayed-auto' } else { 'demand' }
    & sc.exe config $name obj= $account start= $start | Out-Null
    if ($LASTEXITCODE -ne 0) { throw "Could not configure the Windows service $name" }
    & sc.exe failure $name reset= 86400 actions= restart/10000/restart/30000/restart/60000 | Out-Null
    # Allow signed-in users to start / stop this one service (used by the Start / Stop shortcuts).
    $sddl = 'D:(A;;CCLCSWRPWPDTLOCRRC;;;SY)(A;;CCDCLCSWRPWPDTLOCRSDRCWDWO;;;BA)(A;;CCLCSWRPWPLOCRRC;;;IU)(A;;CCLCSWLOCRRC;;;SU)'
    & sc.exe sdset $name $sddl | Out-Null
}

function Step-Database {
    $info = Get-InstallInfo
    $dbPort = 0
    if ($info -and $info.dbPort) { $dbPort = [int]$info.dbPort }
    $svc = Get-Service -Name $DbService -ErrorAction SilentlyContinue
    if (-not $dbPort) {
        foreach ($p in 3307..3399) { if (Test-PortFree $p) { $dbPort = $p; break } }
        if (-not $dbPort) { throw 'No free local port was found for the database (3307-3399).' }
    }
    $script:DbPortNow = $dbPort
    $fresh = -not (Test-Path (Join-Path $DbDataDir 'mysql'))
    if ($fresh) {
        if ((Test-Path $DbDataDir) -and @(Get-ChildItem $DbDataDir -Force).Count -gt 0) { throw "The database folder $DbDataDir is not empty but is not a valid database. It was left untouched." }
        Write-Log 'Creating the database server files...'
        $r = Invoke-Native (Join-Path $MariaDir 'bin\mariadb-install-db.exe') @(('--datadir=' + $DbDataDir), ('--port=' + $dbPort))
        if ($r.Code -ne 0) { throw ('Database initialisation failed: ' + ($r.Err + $r.Out).Trim()) }
        Remove-Item (Join-Path $DbDataDir 'my.ini') -Force -ErrorAction SilentlyContinue
    }
    Write-MyIni $dbPort
    $bin = Join-Path $MariaDir 'bin\mariadbd.exe'
    $binPath = '"' + $bin + '" "--defaults-file=' + $MyIni + '" "' + $DbService + '"'
    if (-not $svc) {
        New-Service -Name $DbService -BinaryPathName $binPath -DisplayName 'CampusSetuERP Database' -Description 'CampusSetuERP database server (MariaDB, local only). SAISCOM - AI SaaS LAB.' -StartupType Manual | Out-Null
    } else {
        Stop-CseService $DbService | Out-Null
        & sc.exe config $DbService binPath= $binPath | Out-Null
    }
    Set-ServiceSecurity $DbService $DbAccount $true
    Grant-Acl $DataRoot $DbAccount '(RX)'
    Grant-Acl $DbDir $DbAccount '(OI)(CI)M'
    Grant-Acl (Join-Path $LogDir 'database') $DbAccount '(OI)(CI)M'
    Grant-Acl $RuntimeDir $DbAccount '(RX)'
    Grant-Acl $MariaDir $DbAccount '(OI)(CI)RX'
    if (-not (Start-CseService $DbService 120)) { throw ('The database service did not start. See ' + (Join-Path $LogDir 'database\mariadb-error.log')) }

    if ($fresh -or -not (Test-Path $RootSecret)) {
        if (-not $fresh) { throw 'The database exists but its administrator key is missing. Restore the Configuration folder from a backup.' }
        $rootPw = New-RandomSecret 32
        $q = "SELECT Host FROM mysql.user WHERE User='root';"
        $hosts = (Invoke-Native (Join-Path $MariaDir 'bin\mariadb.exe') @('--protocol=TCP', '--host=127.0.0.1', "--port=$dbPort", '--user=root', '--batch', '--skip-column-names') $q).Out -split "`r?`n" | Where-Object { $_ }
        $sql = ''
        foreach ($h in $hosts) {
            if (@('localhost', '127.0.0.1', '::1') -contains $h) { $sql += "ALTER USER 'root'@'$h' IDENTIFIED BY '$rootPw';`n" }
            else { $sql += "DROP USER IF EXISTS 'root'@'$h';`n" }
        }
        $sql += "DROP DATABASE IF EXISTS test;`nFLUSH PRIVILEGES;`n"
        $r = Invoke-Native (Join-Path $MariaDir 'bin\mariadb.exe') @('--protocol=TCP', '--host=127.0.0.1', "--port=$dbPort", '--user=root') $sql
        if ($r.Code -ne 0) { throw ('Securing the database administrator account failed: ' + $r.Err.Trim()) }
        Save-RootSecret $rootPw
        Write-Log 'Database administrator account secured with a random password (stored encrypted, administrators only).'
    }
    $info2 = if ($info) { $info } else { [pscustomobject]@{} }
    $info2 | Add-Member -NotePropertyName dbPort -NotePropertyValue $dbPort -Force
    $info2 | Add-Member -NotePropertyName mode -NotePropertyValue $Mode -Force
    $info2 | Add-Member -NotePropertyName port -NotePropertyValue $WebPort -Force
    if (-not ($info2.PSObject.Properties.Name -contains 'version')) { $info2 | Add-Member -NotePropertyName version -NotePropertyValue $AppVer -Force }
    $info2 | ConvertTo-Json -Depth 5 | Set-Content -Path $InfoFile -Encoding UTF8

    # Application database and its restricted account (never root).
    $appPw = Get-EnvValue 'DB_PASSWORD'
    if (-not $appPw -or (Get-EnvValue 'DB_USERNAME') -ne $DbUser) { $appPw = New-RandomSecret 32 }
    $sql = "CREATE DATABASE IF NOT EXISTS ``$DbName`` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;`n"
    foreach ($h in @('localhost', '127.0.0.1', '::1')) {
        $sql += "CREATE USER IF NOT EXISTS '$DbUser'@'$h' IDENTIFIED BY '$appPw';`nALTER USER '$DbUser'@'$h' IDENTIFIED BY '$appPw';`n"
        $sql += "GRANT ALL PRIVILEGES ON ``$DbName``.* TO '$DbUser'@'$h';`n"
    }
    $sql += "FLUSH PRIVILEGES;`n"
    $r = Invoke-RootSql $sql
    if ($r.Code -ne 0) { throw ('Creating the application database account failed: ' + $r.Err.Trim()) }
    if (-not (Test-Path $EnvFile)) { Copy-Item (Join-Path $SetupDir 'env.template') $EnvFile }
    Set-EnvValues @{ DB_CONNECTION = 'mysql'; DB_HOST = '127.0.0.1'; DB_PORT = "$dbPort"; DB_DATABASE = $DbName; DB_USERNAME = $DbUser; DB_PASSWORD = $appPw }
    $chk = Invoke-AppSql 'SELECT 1;' $DbName
    if ($chk.Code -ne 0) { throw ('The application cannot connect to its database: ' + $chk.Err.Trim()) }
    Write-Log "Database '$DbName' ready on 127.0.0.1:$dbPort with restricted account '$DbUser'."
}

function Step-AppConfig {
    # Laravel reads .env from Configuration and keeps its storage under ProgramData (see bootstrap/app.php).
    $cfg = ($CfgDir -replace '\\', '/')
    $sto = ($StorageDir -replace '\\', '/')
    $php = "<?php`n// Written by CampusSetuERP-Setup.exe. Configuration and data live outside the program folder.`nreturn ['config' => '$cfg', 'storage' => '$sto'];`n"
    $utf8 = New-Object System.Text.UTF8Encoding($false)
    [IO.File]::WriteAllText((Join-Path $WebRoot 'bootstrap\installed-paths.php'), $php, $utf8)
    New-Junction (Join-Path $StorageDir 'app\private') (Join-Path $DocDir 'private')
    New-Junction (Join-Path $StorageDir 'app\backups') $BackupDir
    New-Junction (Join-Path $StorageDir 'logs') (Join-Path $LogDir 'app')
    New-Junction (Join-Path $WebRoot 'public\uploads') (Join-Path $DocDir 'uploads')
    New-Item -ItemType Directory -Force -Path (Join-Path $WebRoot 'bootstrap\cache') | Out-Null

    if (-not (Test-Path $EnvFile)) { Copy-Item (Join-Path $SetupDir 'env.template') $EnvFile }
    $urlHost = '127.0.0.1'
    if ($WantLan) { $lan = @(Get-LanAddresses); if ($lan.Count) { $urlHost = $lan[0].Ip } }
    $vals = @{ APP_ENV = 'production'; APP_DEBUG = 'false'; APP_VERSION = $AppVer; APP_URL = "http://${urlHost}:$WebPort";
        MYSQL_BIN_PATH = (($MariaDir -replace '\\', '/') + '/bin'); SERVER_HOST = $(if ($WantLan) { '0.0.0.0' } else { '127.0.0.1' }); SERVER_PORT = "$WebPort";
        LOG_CHANNEL = 'stack'; LOG_STACK = 'daily'; LOG_LEVEL = 'warning' }
    if (-not (Get-EnvValue 'APP_KEY')) { $vals['APP_KEY'] = New-AppKey; Write-Log 'New application key created.' }
    if (-not (Get-EnvValue 'BACKUP_KEEP_DAYS')) { $vals['BACKUP_KEEP_DAYS'] = '30' }
    Set-EnvValues $vals

    foreach ($c in @('config:clear', 'route:clear', 'view:clear')) { Invoke-Artisan @($c) | Out-Null }
}

function Step-Migrate {
    $state = (Invoke-Artisan @('campussetu:db', 'state')).Out.Trim()
    if ($state -like 'ERROR*') { throw "Cannot reach the database: $state" }
    if ($state -like 'INSTALLED*') {
        Write-Log "Existing data found ($state). Taking a safety backup before updating the database structure."
        $b = Invoke-Artisan @('campussetu:backup', '--trigger=manual') 1800
        if ($b.Code -ne 0) { throw 'The safety backup before the database update failed. Nothing was changed. See the installer log.' }
        $r = Invoke-Artisan @('migrate', '--force') 1800
        if ($r.Code -ne 0) { throw 'Updating the database structure failed. Your data is intact and a backup was taken just before. See UPGRADE_GUIDE.md (rollback).' }
        Invoke-Artisan @('db:seed', '--class=Database\Seeders\RolePermissionSeeder', '--force') | Out-Null
        Invoke-Artisan @('db:seed', '--class=Database\Seeders\SettingsSeeder', '--force') | Out-Null
        Set-Content -Path (Join-Path $LogDir 'installer\db-state.txt') -Value 'existing' -Encoding ASCII
        Set-InfoFlag 'dataReady' $true
        return
    }
    Write-Log 'Importing the complete database structure (schema.sql)...'
    $schema = Get-Content -Raw -Encoding UTF8 (Join-Path $WebRoot 'database\schema.sql')
    $r = Invoke-AppSql $schema $DbName
    if ($r.Code -ne 0) { throw ('Importing the database structure failed: ' + $r.Err.Trim()) }
    $r = Invoke-Artisan @('migrate', '--force')
    if ($r.Code -ne 0) { throw 'Applying database migrations failed (see the installer log).' }
    $tables = (Invoke-AppSql "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA='$DbName';").Out.Trim()
    Write-Log "Database structure ready: $tables tables."
    if (-not [Environment]::GetEnvironmentVariable('ADMIN_PASSWORD')) { throw 'The administrator password was not received from the setup wizard.' }
    $r = Invoke-Artisan @('db:seed', '--force')
    [Environment]::SetEnvironmentVariable('ADMIN_PASSWORD', $null)
    if ($r.Code -ne 0) { throw 'Creating roles, settings and the administrator account failed (see the installer log).' }
    Set-Content -Path (Join-Path $LogDir 'installer\db-state.txt') -Value 'new' -Encoding ASCII
    Set-InfoFlag 'dataReady' $true
}

function Set-InfoFlag([string]$name, $value) {
    $info = Get-InstallInfo
    $info | Add-Member -NotePropertyName $name -NotePropertyValue $value -Force
    $info | ConvertTo-Json -Depth 5 | Set-Content -Path $InfoFile -Encoding UTF8
}

function Step-Institution {
    if (-not (Test-Path (Join-Path $LogDir 'installer\db-state.txt')) -or (Get-Content (Join-Path $LogDir 'installer\db-state.txt')) -ne 'new') {
        Write-Log 'Existing installation: college details are kept as they are.'; return
    }
    $r = Invoke-Native $PhpExe @((Join-Path $SetupDir 'institution.php'), $WebRoot)
    foreach ($l in (($r.Out + $r.Err) -split "`r?`n")) { if ($l.Trim()) { Write-Log ('    ' + $l) } }
    if ($r.Code -ne 0) { throw 'Saving the college details failed (see the installer log). You can enter them later in Masters > Colleges.' }
}

function Grant-WebAccess {
    # The web service may read the program and runtimes, and write only its own storage, documents, backups and logs.
    # List-only access to the data root itself (not inherited): Apache resolves the true path of its configuration file.
    Grant-Acl $DataRoot $WebAccount '(RX)'
    Grant-Acl $RuntimeDir $WebAccount '(RX)'
    Grant-Acl $PhpDir $WebAccount '(OI)(CI)RX'
    Grant-Acl $ApacheDir $WebAccount '(OI)(CI)RX'
    Grant-Acl $MariaDir $WebAccount '(OI)(CI)RX'
    Grant-Acl $StorageDir $WebAccount '(OI)(CI)M'
    Grant-Acl $DocDir $WebAccount '(OI)(CI)M'
    Grant-Acl $BackupDir $WebAccount '(OI)(CI)M'
    Grant-Acl $LogDir $WebAccount '(RX)'
    Grant-Acl (Join-Path $LogDir 'app') $WebAccount '(OI)(CI)M'
    Grant-Acl (Join-Path $LogDir 'web') $WebAccount '(OI)(CI)M'
    Grant-Acl $CfgDir $WebAccount '(RX)'
    Grant-Acl $EnvFile $WebAccount '(R)'
    Grant-Acl (Join-Path $WebRoot 'bootstrap\cache') $WebAccount '(OI)(CI)M'
    Grant-Acl $HttpdConf $WebAccount '(R)'
}

function Step-WebServer {
    $a = $ApacheDir -replace '\\', '/'
    $pub = (Join-Path $WebRoot 'public') -replace '\\', '/'
    $up = (Join-Path $WebRoot 'public\uploads') -replace '\\', '/'
    $logs = ($LogDir -replace '\\', '/') + '/web'
    $php = $PhpDir -replace '\\', '/'
    $listen = if ($WantLan) { "Listen 0.0.0.0:$WebPort" } else { "Listen 127.0.0.1:$WebPort" }
    $allow = if ($WantLan) { 'Require ip 127.0.0.1 ::1 10.0.0.0/8 172.16.0.0/12 192.168.0.0/16 fe80::/10' } else { 'Require local' }
    $conf = @"
# CampusSetuERP - Apache configuration (written by the installer; changes are overwritten on upgrade)
Define SRVROOT "$a"
ServerRoot "`${SRVROOT}"
$listen
ServerName localhost:$WebPort
PidFile "$logs/httpd.pid"

LoadModule access_compat_module modules/mod_access_compat.so
LoadModule alias_module modules/mod_alias.so
LoadModule authz_core_module modules/mod_authz_core.so
LoadModule authz_host_module modules/mod_authz_host.so
LoadModule deflate_module modules/mod_deflate.so
LoadModule dir_module modules/mod_dir.so
LoadModule env_module modules/mod_env.so
LoadModule expires_module modules/mod_expires.so
LoadModule filter_module modules/mod_filter.so
LoadModule headers_module modules/mod_headers.so
LoadModule log_config_module modules/mod_log_config.so
LoadModule mime_module modules/mod_mime.so
LoadModule rewrite_module modules/mod_rewrite.so
LoadModule setenvif_module modules/mod_setenvif.so
LoadModule php_module "$php/php8apache2_4.dll"
PHPIniDir "$php"

ServerTokens Prod
ServerSignature Off
TraceEnable Off
FileETag None
Timeout 300
KeepAlive On
MaxKeepAliveRequests 200
KeepAliveTimeout 5
ThreadsPerChild 150
AcceptFilter http none
AcceptFilter https none
EnableSendfile Off
EnableMMAP Off
LimitRequestBody 70000000

TypesConfig conf/mime.types
AddType application/x-httpd-php .php
DirectoryIndex index.php

ErrorLog "$logs/apache-error.log"
LogLevel warn
LogFormat "%h %l %u %t \"%r\" %>s %b \"%{User-Agent}i\"" campus
CustomLog "|$a/bin/rotatelogs.exe -l -n 14 $logs/apache-access.log 86400" campus

Header always unset X-Powered-By
Header always set X-Content-Type-Options "nosniff"

# Nothing outside the Laravel public folder is ever served.
<Directory />
    AllowOverride None
    Require all denied
</Directory>

DocumentRoot "$pub"
<Directory "$pub">
    Options -Indexes +FollowSymLinks
    AllowOverride All
    $allow
</Directory>

# Uploaded college logos: images only, never executed as PHP.
<Directory "$up">
    Options -Indexes
    AllowOverride None
    php_admin_flag engine off
    RemoveHandler .php .phtml .phar
    RemoveType .php .phtml .phar
    <FilesMatch "\.(?i:php\d?|phtml|phar|htaccess)$">
        Require all denied
    </FilesMatch>
</Directory>

<FilesMatch "^\.">
    Require all denied
</FilesMatch>

AddOutputFilterByType DEFLATE text/html text/plain text/css application/javascript application/json
"@
    $utf8 = New-Object System.Text.UTF8Encoding($false)
    [IO.File]::WriteAllText($HttpdConf, $conf, $utf8)
    $httpd = Join-Path $ApacheDir 'bin\httpd.exe'
    $t = Invoke-Native $httpd @('-t', '-f', $HttpdConf)
    if ($t.Code -ne 0) { throw ('The web server configuration is invalid: ' + ($t.Err + $t.Out).Trim()) }
    $svc = Get-Service -Name $WebService -ErrorAction SilentlyContinue
    if ($svc) { Stop-CseService $WebService | Out-Null }
    $verb = if ($svc) { 'config' } else { 'install' }
    # Apache's service mode accepts the configuration path only with forward slashes.
    $r = Invoke-Native $httpd @('-k', $verb, '-n', $WebService, '-f', ($HttpdConf -replace '\\', '/'))
    if (-not (Get-Service -Name $WebService -ErrorAction SilentlyContinue)) { throw ('Registering the web server service failed: ' + ($r.Err + $r.Out).Trim()) }
    & sc.exe config $WebService depend= $DbService DisplayName= 'CampusSetuERP Web Server' | Out-Null
    & sc.exe description $WebService 'CampusSetuERP web server (Apache + PHP). SAISCOM - AI SaaS LAB.' | Out-Null
    Set-ServiceSecurity $WebService $WebAccount $AutoStart
    Grant-WebAccess
    Set-ServiceSecurity $DbService $DbAccount $AutoStart
    Grant-Acl (Join-Path $LogDir 'web') $WebAccount '(OI)(CI)M'
    if (-not (Start-CseService $WebService 120)) { throw ('The web server did not start. See ' + (Join-Path $LogDir 'web\apache-error.log')) }
    $code = Test-Http "http://127.0.0.1:$WebPort/login" 90
    if ($code -ne 200) { throw "The web server started but the login page answered with HTTP $code. See the logs in $LogDir." }
    Write-Log "Web server answers on http://127.0.0.1:$WebPort (HTTP 200)."
}

function Step-Network {
    $ruleName = "CampusSetuERP Web (TCP $WebPort)"
    Get-NetFirewallRule -Group $FwGroup -ErrorAction SilentlyContinue | Where-Object { $_.DisplayName -ne $ruleName -or -not $WantFw } | Remove-NetFirewallRule -ErrorAction SilentlyContinue
    $lanIp = ''
    $netProfile = ''
    if ($WantLan) {
        $lan = @(Get-LanAddresses)
        if ($lan.Count) { $lanIp = $lan[0].Ip; $netProfile = $lan[0].Profile; Write-Log ("LAN address: $lanIp on " + $lan[0].Adapter + " (network profile: $netProfile)") }
        else { Write-Log 'No active private network address was found. Connect the server to the college network and run Repair.' 'WARN' }
        if ($WantFw -and -not (Get-NetFirewallRule -DisplayName $ruleName -ErrorAction SilentlyContinue)) {
            New-NetFirewallRule -DisplayName $ruleName -Group $FwGroup -Description 'Allows computers on the local network to open CampusSetuERP. Added with the administrator''s approval during setup.' `
                -Direction Inbound -Action Allow -Protocol TCP -LocalPort $WebPort -RemoteAddress LocalSubnet -Profile Private, Domain `
                -Program (Join-Path $ApacheDir 'bin\httpd.exe') | Out-Null
            Write-Log "Firewall rule added: TCP $WebPort, local subnet only, Private and Domain networks only. The database port is not opened."
        }
        if ($lanIp) {
            $code = Test-Http "http://${lanIp}:$WebPort/login" 30
            Write-Log "LAN address check http://${lanIp}:$WebPort/login -> HTTP $code"
        }
    }
    $urls = @("http://localhost:$WebPort")
    if ($lanIp) { $urls += "http://${lanIp}:$WebPort"; $urls += ("http://" + $env:COMPUTERNAME + ":$WebPort") }
    $info = Get-InstallInfo
    $info | Add-Member -NotePropertyName lan -NotePropertyValue $WantLan -Force
    $info | Add-Member -NotePropertyName firewall -NotePropertyValue $WantFw -Force
    $info | Add-Member -NotePropertyName lanIp -NotePropertyValue $lanIp -Force
    $info | Add-Member -NotePropertyName networkProfile -NotePropertyValue $netProfile -Force
    $info | Add-Member -NotePropertyName urls -NotePropertyValue $urls -Force
    $info | Add-Member -NotePropertyName autostart -NotePropertyValue $AutoStart -Force
    $info | Add-Member -NotePropertyName version -NotePropertyValue $AppVer -Force
    Save-InstallInfo $info
}

function Step-BackupTask {
    $existing = Get-ScheduledTask -TaskName $TaskName -ErrorAction SilentlyContinue
    if (-not $WantBkp) {
        if ($existing) { Unregister-ScheduledTask -TaskName $TaskName -Confirm:$false; Write-Log 'Daily backup task removed (not selected).' }
        return
    }
    $ps = Join-Path $env:SystemRoot 'System32\WindowsPowerShell\v1.0\powershell.exe'
    $tool = Join-Path $AppDir 'tools\campussetu-tool.ps1'
    $action = New-ScheduledTaskAction -Execute $ps -Argument ('-NoProfile -ExecutionPolicy Bypass -WindowStyle Hidden -File "' + $tool + '" -Action backup -Scheduled')
    $trigger = New-ScheduledTaskTrigger -Daily -At '23:00'
    $settings = New-ScheduledTaskSettingsSet -StartWhenAvailable -ExecutionTimeLimit (New-TimeSpan -Hours 2) -MultipleInstances IgnoreNew -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries
    $principal = New-ScheduledTaskPrincipal -UserId 'SYSTEM' -LogonType ServiceAccount -RunLevel Highest
    Register-ScheduledTask -TaskName $TaskName -Action $action -Trigger $trigger -Settings $settings -Principal $principal -Description 'CampusSetuERP: daily backup of the database, documents and configuration (kept 30 days).' -Force | Out-Null
    Write-Log 'Daily backup scheduled at 23:00 (runs later if the computer was off).'
    $info = Get-InstallInfo
    $info | Add-Member -NotePropertyName dailyBackup -NotePropertyValue $true -Force
    Save-InstallInfo $info
}

function Step-Finish {
    $r = Invoke-Artisan @('campussetu:health')
    $tool = Join-Path $AppDir 'tools\campussetu-tool.ps1'
    Write-Log 'Creating the first backup (database, documents and configuration) and verifying it...'
    $b = Invoke-Native (Join-Path $env:SystemRoot 'System32\WindowsPowerShell\v1.0\powershell.exe') @('-NoProfile', '-ExecutionPolicy', 'Bypass', '-File', $tool, '-Action', 'backup', '-Quiet') $null 1800
    foreach ($l in (($b.Out + $b.Err) -split "`r?`n")) { if ($l.Trim()) { Write-Log ('    ' + $l) } }
    if ($b.Code -ne 0) { Write-Log 'The first backup did not complete. Run Backup CampusSetuERP after setup.' 'WARN' }
    Remove-Item (Join-Path $LogDir 'installer\db-state.txt') -Force -ErrorAction SilentlyContinue
    $info = Get-InstallInfo
    $info | Add-Member -NotePropertyName installedAt -NotePropertyValue (Get-Date -Format 's') -Force
    Save-InstallInfo $info
    $summary = @()
    foreach ($u in @($info.urls)) { $summary += $u }
    Set-Content -Path (Join-Path $LogDir 'installer\summary.txt') -Value $summary -Encoding ASCII
    Write-Log 'Installation complete.'
}

# ------------------------------------------------------------------------------------------ run

try {
    Clear-StepError
    Write-Log "=== Step: $Step ==="
    switch ($Step) {
        'prepare'     { Step-Prepare }
        'vcredist'    { Step-VcRedist }
        'runtime'     { Step-Runtime }
        'php'         { Step-PhpConfig }
        'database'    { Step-Database }
        'appconfig'   { Step-AppConfig }
        'migrate'     { Step-Migrate }
        'institution' { Step-Institution }
        'webserver'   { Step-WebServer }
        'network'     { Step-Network }
        'backuptask'  { Step-BackupTask }
        'finish'      { Step-Finish }
        default       { throw "Unknown step $Step" }
    }
    exit 0
} catch {
    Set-StepError ($_.Exception.Message)
    exit 1
}
