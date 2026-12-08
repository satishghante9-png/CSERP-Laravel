# CampusSetuERP - shared functions for the Windows installer and tools.
# Developed by SAISCOM - AI SaaS LAB (saiscom.in)
# Windows PowerShell 5.1 compatible. Keep this file ASCII only.
# Secrets (passwords) are never written to logs or to the console.

$ErrorActionPreference = 'Continue'

$script:Product      = 'CampusSetuERP'
$script:SetupDir     = $PSScriptRoot
$script:AppDir       = $(if ($env:CSE_APP_DIR) { $env:CSE_APP_DIR } else { Split-Path -Parent $PSScriptRoot })
$script:WebRoot      = Join-Path $AppDir 'webapp'
$script:DataRoot     = Join-Path $env:ProgramData 'CampusSetuERP'
$script:CfgDir       = Join-Path $DataRoot 'Configuration'
$script:DbDir        = Join-Path $DataRoot 'Database'
$script:DbDataDir    = Join-Path $DbDir 'data'
$script:DocDir       = Join-Path $DataRoot 'Documents'
$script:BackupDir    = Join-Path $DataRoot 'Backups'
$script:LogDir       = Join-Path $DataRoot 'Logs'
$script:RuntimeDir   = Join-Path $DataRoot 'Runtime'
$script:PhpDir       = Join-Path $RuntimeDir 'php'
$script:ApacheDir    = Join-Path $RuntimeDir 'apache'
$script:MariaDir     = Join-Path $RuntimeDir 'mariadb'
$script:StorageDir   = Join-Path $RuntimeDir 'storage'
$script:EnvFile      = Join-Path $CfgDir '.env'
$script:InfoFile     = Join-Path $CfgDir 'install-info.json'
$script:RootSecret   = Join-Path $CfgDir 'db-root.secret'
$script:MyIni        = Join-Path $DbDir 'my.ini'
$script:HttpdConf    = Join-Path $CfgDir 'httpd-campussetu.conf'
$script:PhpExe       = Join-Path $PhpDir 'php.exe'
$script:Artisan      = Join-Path $WebRoot 'artisan'
$script:DbService    = 'CampusSetuERP-DB'
$script:WebService   = 'CampusSetuERP-Web'
$script:DbAccount    = 'NT SERVICE\CampusSetuERP-DB'
$script:WebAccount   = 'NT SERVICE\CampusSetuERP-Web'
$script:TaskName     = 'CampusSetuERP Daily Backup'
$script:FwGroup      = 'CampusSetuERP'
$script:DbName       = 'campussetuerp'
$script:DbUser       = 'campussetu_app'
$script:LogFile      = $null
$script:LogToFileOnly = $false

function Initialize-Log([string]$name) {
    $dir = Join-Path $LogDir 'installer'
    New-Item -ItemType Directory -Force -Path $dir | Out-Null
    $script:LogFile = Join-Path $dir ($name + '-' + (Get-Date -Format 'yyyyMMdd') + '.log')
}

function Write-Log([string]$msg, [string]$level = 'INFO') {
    $line = (Get-Date -Format 'yyyy-MM-dd HH:mm:ss') + " [$level] " + $msg
    if ($script:LogFile) { try { Add-Content -Path $script:LogFile -Value $line -Encoding UTF8 } catch {} }
    if (-not $script:LogToFileOnly) { Write-Host $line }
}

function Set-StepError([string]$msg) {
    # The installer shows this text to the user when a step fails.
    Write-Log $msg 'ERROR'
    try {
        New-Item -ItemType Directory -Force -Path (Join-Path $LogDir 'installer') | Out-Null
        Set-Content -Path (Join-Path $LogDir 'installer\last-error.txt') -Value $msg -Encoding UTF8
    } catch {}
}

function Clear-StepError {
    Remove-Item -Path (Join-Path $LogDir 'installer\last-error.txt') -Force -ErrorAction SilentlyContinue
}

function New-RandomSecret([int]$length = 32) {
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789'.ToCharArray()
    $bytes = New-Object byte[] ($length * 4)
    $rng = [System.Security.Cryptography.RandomNumberGenerator]::Create()
    $rng.GetBytes($bytes)
    $sb = New-Object System.Text.StringBuilder
    for ($i = 0; $i -lt $length; $i++) {
        $n = [BitConverter]::ToUInt32($bytes, $i * 4) % $chars.Length
        [void]$sb.Append($chars[$n])
    }
    return $sb.ToString()
}

function New-AppKey {
    $bytes = New-Object byte[] 32
    [System.Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($bytes)
    return 'base64:' + [Convert]::ToBase64String($bytes)
}

function Get-FileSha256([string]$path) {
    return (Get-FileHash -Path $path -Algorithm SHA256).Hash.ToLowerInvariant()
}

function Get-Manifest {
    return Get-Content -Raw -Path (Join-Path $SetupDir 'runtime-manifest.json') | ConvertFrom-Json
}

# ---------------------------------------------------------------- secrets (root password)

function Save-RootSecret([string]$secret) {
    Add-Type -AssemblyName System.Security
    $enc = [System.Security.Cryptography.ProtectedData]::Protect([Text.Encoding]::UTF8.GetBytes($secret), $null, 'LocalMachine')
    [IO.File]::WriteAllText($RootSecret, [Convert]::ToBase64String($enc))
    # Only Administrators and SYSTEM may read it (the web service may not).
    & icacls.exe $RootSecret /inheritance:r /grant:r '*S-1-5-32-544:F' '*S-1-5-18:F' | Out-Null
}

function Get-RootSecret {
    if (-not (Test-Path $RootSecret)) { return $null }
    Add-Type -AssemblyName System.Security
    $enc = [Convert]::FromBase64String((Get-Content -Raw $RootSecret).Trim())
    return [Text.Encoding]::UTF8.GetString([System.Security.Cryptography.ProtectedData]::Unprotect($enc, $null, 'LocalMachine'))
}

# ---------------------------------------------------------------- .env handling

function Get-EnvMap {
    $map = [ordered]@{}
    if (Test-Path $EnvFile) {
        foreach ($line in Get-Content $EnvFile) {
            if ($line -match '^\s*([A-Z0-9_]+)\s*=(.*)$') { $map[$Matches[1]] = $Matches[2].Trim().Trim('"') }
        }
    }
    return $map
}

function Get-EnvValue([string]$key, [string]$default = '') {
    $m = Get-EnvMap
    if ($m.Contains($key) -and $m[$key] -ne '') { return $m[$key] }
    return $default
}

function Set-EnvValues([hashtable]$values) {
    $lines = @()
    if (Test-Path $EnvFile) { $lines = @(Get-Content $EnvFile) }
    $done = @{}
    for ($i = 0; $i -lt $lines.Count; $i++) {
        if ($lines[$i] -match '^\s*([A-Z0-9_]+)\s*=') {
            $k = $Matches[1]
            if ($values.ContainsKey($k)) { $lines[$i] = $k + '=' + (Format-EnvValue $values[$k]); $done[$k] = $true }
        }
    }
    foreach ($k in $values.Keys) { if (-not $done.ContainsKey($k)) { $lines += ($k + '=' + (Format-EnvValue $values[$k])) } }
    $utf8 = New-Object System.Text.UTF8Encoding($false)
    [IO.File]::WriteAllLines($EnvFile, [string[]]$lines, $utf8)
}

function Format-EnvValue([string]$v) {
    if ($v -match '[\s#"=]' -or $v -match '\$') { return '"' + ($v -replace '\\', '\\' -replace '"', '\"') + '"' }
    return $v
}

# ---------------------------------------------------------------- install-info.json

function Get-InstallInfo {
    if (Test-Path $InfoFile) { return Get-Content -Raw $InfoFile | ConvertFrom-Json }
    return $null
}

function Save-InstallInfo($info) {
    $info | ConvertTo-Json -Depth 5 | Set-Content -Path $InfoFile -Encoding UTF8
    # Non-secret copy for the Start / Stop / Open tools, which run as a normal Windows user.
    $public = [ordered]@{ product = $Product; version = $info.version; mode = $info.mode; port = $info.port;
        lan = $info.lan; lanIp = $info.lanIp; urls = $info.urls; dataRoot = $DataRoot }
    $public | ConvertTo-Json -Depth 5 | Set-Content -Path (Join-Path $AppDir 'instance.json') -Encoding UTF8
}

function Get-PublicInfo {
    $f = Join-Path $AppDir 'instance.json'
    if (Test-Path $f) { return Get-Content -Raw $f | ConvertFrom-Json }
    return $null
}

# ---------------------------------------------------------------- processes and services

function Invoke-Native([string]$exe, [string[]]$arguments, [string]$stdin = $null, [int]$timeoutSec = 900) {
    # Runs a program, returns @{ Code; Out; Err }. Arguments are passed as given (quoted when needed).
    $psi = New-Object System.Diagnostics.ProcessStartInfo
    $psi.FileName = $exe
    $psi.Arguments = (($arguments | ForEach-Object { ConvertTo-ArgString $_ }) -join ' ')
    $psi.UseShellExecute = $false
    $psi.CreateNoWindow = $true
    $psi.RedirectStandardOutput = $true
    $psi.RedirectStandardError = $true
    $psi.RedirectStandardInput = ($null -ne $stdin)
    $psi.WorkingDirectory = (Split-Path -Parent $exe)
    $p = [System.Diagnostics.Process]::Start($psi)
    $outTask = $p.StandardOutput.ReadToEndAsync()
    $errTask = $p.StandardError.ReadToEndAsync()
    if ($null -ne $stdin) { $p.StandardInput.Write($stdin); $p.StandardInput.Close() }
    if (-not $p.WaitForExit($timeoutSec * 1000)) { try { $p.Kill() } catch {}; return @{ Code = -1; Out = ''; Err = "Timed out after $timeoutSec seconds" } }
    $p.WaitForExit()
    return @{ Code = $p.ExitCode; Out = $outTask.Result; Err = $errTask.Result }
}

function ConvertTo-ArgString([string]$a) {
    if ($a -eq '') { return '""' }
    if ($a -notmatch '[\s"]') { return $a }
    $escaped = $a -replace '(\\*)"', '$1$1\"'
    $escaped = $escaped -replace '(\\+)$', '$1$1'
    return '"' + $escaped + '"'
}

function Invoke-Artisan([string[]]$arguments, [int]$timeoutSec = 900) {
    $r = Invoke-Native $PhpExe (@($Artisan) + $arguments) $null $timeoutSec
    $text = ($r.Out + "`n" + $r.Err).Trim()
    Write-Log ("artisan " + ($arguments -join ' ') + " -> exit " + $r.Code)
    if ($text) { foreach ($l in ($text -split "`r?`n")) { if ($l.Trim()) { Write-Log ('    ' + $l) } } }
    return $r
}

function Wait-Service([string]$name, [string]$status, [int]$seconds = 60) {
    $deadline = (Get-Date).AddSeconds($seconds)
    while ((Get-Date) -lt $deadline) {
        $s = Get-Service -Name $name -ErrorAction SilentlyContinue
        if ($s -and $s.Status.ToString() -eq $status) { return $true }
        Start-Sleep -Milliseconds 500
    }
    return $false
}

function Start-CseService([string]$name, [int]$seconds = 90) {
    $s = Get-Service -Name $name -ErrorAction SilentlyContinue
    if (-not $s) { return $false }
    if ($s.Status -ne 'Running') {
        try { Start-Service -Name $name -ErrorAction Stop }
        catch {
            Write-Log ("Start $name : " + $_.Exception.Message) 'WARN'
            Start-Sleep -Seconds 3
            $s = Get-Service -Name $name -ErrorAction SilentlyContinue
            if ($s -and $s.Status -eq 'Stopped') { return $false }
        }
    }
    return (Wait-Service $name 'Running' $seconds)
}

function Stop-CseService([string]$name, [int]$seconds = 90) {
    $s = Get-Service -Name $name -ErrorAction SilentlyContinue
    if (-not $s) { return $true }
    if ($s.Status -ne 'Stopped') { try { Stop-Service -Name $name -Force -ErrorAction Stop } catch { Write-Log ("Stop $name : " + $_.Exception.Message) 'WARN' } }
    return (Wait-Service $name 'Stopped' $seconds)
}

function Test-PortFree([int]$port) {
    $l = Get-NetTCPConnection -State Listen -LocalPort $port -ErrorAction SilentlyContinue
    return (-not $l)
}

function Get-PortOwner([int]$port) {
    $l = Get-NetTCPConnection -State Listen -LocalPort $port -ErrorAction SilentlyContinue | Select-Object -First 1
    if (-not $l) { return $null }
    $p = Get-Process -Id $l.OwningProcess -ErrorAction SilentlyContinue
    if ($p) { return ($p.ProcessName + ' (process ' + $p.Id + ')') }
    return ('process ' + $l.OwningProcess)
}

function Test-Http([string]$url, [int]$seconds = 60) {
    $deadline = (Get-Date).AddSeconds($seconds)
    while ((Get-Date) -lt $deadline) {
        try {
            $r = Invoke-WebRequest -Uri $url -UseBasicParsing -TimeoutSec 15 -MaximumRedirection 0 -ErrorAction Stop
            return [int]$r.StatusCode
        } catch {
            $resp = $_.Exception.Response
            if ($resp) { return [int]$resp.StatusCode }
        }
        Start-Sleep -Seconds 2
    }
    return 0
}

# ---------------------------------------------------------------- network

function Get-LanAddresses {
    # Active, private IPv4 addresses on adapters that are up and have a default gateway first.
    $result = @()
    $configs = Get-NetIPConfiguration -ErrorAction SilentlyContinue | Where-Object { $_.NetAdapter -and $_.NetAdapter.Status -eq 'Up' -and $_.IPv4Address }
    foreach ($c in $configs) {
        $desc = [string]$c.NetAdapter.InterfaceDescription
        $virtual = $desc -match 'Hyper-V|VirtualBox|VMware|Virtual|Loopback|TAP-|WAN Miniport|Bluetooth'
        foreach ($a in @($c.IPv4Address)) {
            $ip = [string]$a.IPAddress
            if ($ip -match '^169\.254\.' -or $ip -match '^127\.') { continue }
            $private = ($ip -match '^10\.' -or $ip -match '^192\.168\.' -or $ip -match '^172\.(1[6-9]|2[0-9]|3[01])\.')
            if (-not $private) { continue }
            $score = 0
            if ($c.IPv4DefaultGateway) { $score += 10 }
            if (-not $virtual) { $score += 5 }
            if ($desc -notmatch 'Wi-?Fi|Wireless|802\.11') { $score += 1 }
            $result += [pscustomobject]@{ Ip = $ip; Adapter = [string]$c.InterfaceAlias; Description = $desc; Score = $score; Profile = [string]$c.NetProfile.NetworkCategory }
        }
    }
    return @($result | Sort-Object Score -Descending)
}

# ---------------------------------------------------------------- folders and permissions

function Initialize-DataFolders {
    foreach ($d in @($DataRoot, $CfgDir, $DbDir, $DocDir, (Join-Path $DocDir 'private'), (Join-Path $DocDir 'uploads'), (Join-Path $DocDir 'uploads\logos'),
            $BackupDir, $LogDir, (Join-Path $LogDir 'app'), (Join-Path $LogDir 'web'), (Join-Path $LogDir 'database'), (Join-Path $LogDir 'installer'),
            $RuntimeDir, $StorageDir, (Join-Path $StorageDir 'app'), (Join-Path $StorageDir 'app\public'), (Join-Path $StorageDir 'framework\cache\data'),
            (Join-Path $StorageDir 'framework\sessions'), (Join-Path $StorageDir 'framework\views'), (Join-Path $StorageDir 'fonts'), (Join-Path $StorageDir 'tmp'))) {
        New-Item -ItemType Directory -Force -Path $d | Out-Null
    }
}

function Set-BaseAcl {
    # Institutional data: only Administrators and SYSTEM, no other Windows users.
    & icacls.exe $DataRoot /inheritance:r /grant:r '*S-1-5-32-544:(OI)(CI)F' '*S-1-5-18:(OI)(CI)F' | Out-Null
    if ($LASTEXITCODE -ne 0) { throw "Could not set permissions on $DataRoot" }
}

function Grant-Acl([string]$path, [string]$account, [string]$rights) {
    if (-not (Test-Path $path)) { return }
    & icacls.exe $path /grant ("${account}:" + $rights) | Out-Null
    if ($LASTEXITCODE -ne 0) { Write-Log "Could not grant $account $rights on $path" 'WARN' }
}

function New-Junction([string]$link, [string]$target) {
    if (Test-Path $link) {
        $item = Get-Item $link -Force
        if ($item.Attributes -band [IO.FileAttributes]::ReparsePoint) { return }
        # A real folder is in the way: move its contents to the target first, never delete data.
        Get-ChildItem -Path $link -Force | Where-Object { $_.Name -ne '.gitignore' } | ForEach-Object {
            $dest = Join-Path $target $_.Name
            if (-not (Test-Path $dest)) { Move-Item -Path $_.FullName -Destination $dest }
        }
        Remove-Item -Path (Join-Path $link '.gitignore') -Force -ErrorAction SilentlyContinue
        if (@(Get-ChildItem -Path $link -Force).Count -gt 0) { throw "Folder $link is not empty and could not be linked to $target" }
        Remove-Item -Path $link -Force
    }
    $parent = Split-Path -Parent $link
    New-Item -ItemType Directory -Force -Path $parent | Out-Null
    & cmd.exe /c mklink /J "$link" "$target" | Out-Null
    if (-not (Test-Path $link)) { throw "Could not create link $link -> $target" }
}

function Remove-Junction([string]$link) {
    # Removes only the link itself, never the files it points to.
    if (Test-Path $link) {
        $item = Get-Item $link -Force
        if ($item.Attributes -band [IO.FileAttributes]::ReparsePoint) { & cmd.exe /c rmdir "$link" | Out-Null }
    }
}

function Test-Admin {
    $id = [Security.Principal.WindowsIdentity]::GetCurrent()
    return (New-Object Security.Principal.WindowsPrincipal($id)).IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)
}

# ---------------------------------------------------------------- database helpers

function Get-DbPort {
    $info = Get-InstallInfo
    if ($info -and $info.dbPort) { return [int]$info.dbPort }
    return [int](Get-EnvValue 'DB_PORT' '3307')
}

function Invoke-RootSql([string]$sql, [string]$database = '') {
    $client = Join-Path $MariaDir 'bin\mariadb.exe'
    $cargs = @('--protocol=TCP', '--host=127.0.0.1', ('--port=' + (Get-DbPort)), '--user=root', '--batch', '--skip-column-names', '--default-character-set=utf8mb4')
    if ($database) { $cargs += $database }
    $old = $env:MYSQL_PWD
    $env:MYSQL_PWD = Get-RootSecret
    try { return Invoke-Native $client $cargs $sql 600 } finally { $env:MYSQL_PWD = $old }
}

function Invoke-AppSql([string]$sql, [string]$database = '') {
    $client = Join-Path $MariaDir 'bin\mariadb.exe'
    $cargs = @('--protocol=TCP', '--host=127.0.0.1', ('--port=' + (Get-DbPort)), ('--user=' + (Get-EnvValue 'DB_USERNAME' $DbUser)), '--batch', '--skip-column-names', '--default-character-set=utf8mb4')
    if ($database) { $cargs += $database }
    $old = $env:MYSQL_PWD
    $env:MYSQL_PWD = Get-EnvValue 'DB_PASSWORD'
    try { return Invoke-Native $client $cargs $sql 1200 } finally { $env:MYSQL_PWD = $old }
}
