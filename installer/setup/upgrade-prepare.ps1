# CampusSetuERP - runs before an upgrade or repair copies new program files.
# Developed by SAISCOM - AI SaaS LAB (saiscom.in)
# Stops the web server so nobody is working during the upgrade, then takes a full safety backup
# with the version that is still installed. If the backup fails, the upgrade does not start.

. (Join-Path $PSScriptRoot 'cse-common.ps1')
Initialize-Log 'upgrade'

try {
    Clear-StepError
    $web = Get-Service -Name $WebService -ErrorAction SilentlyContinue
    $db = Get-Service -Name $DbService -ErrorAction SilentlyContinue
    if (-not $db -or -not (Test-Path $PhpExe) -or -not (Test-Path $Artisan) -or -not (Test-Path $EnvFile)) {
        Write-Log 'No complete existing installation found; nothing to back up before copying files.'
        exit 0
    }
    Write-Log "=== Pre-upgrade backup (installed version: $(Get-EnvValue 'APP_VERSION' 'unknown')) ==="
    if ($web) { Stop-CseService $WebService 120 | Out-Null; Write-Log 'Web server stopped for the upgrade.' }
    if (-not (Start-CseService $DbService 120)) { throw 'The database service could not be started, so no safety backup could be made. The upgrade was not started.' }
    $r = Invoke-Artisan @('campussetu:backup', '--documents', '--trigger=manual') 3600
    if ($r.Code -ne 0) { throw 'The safety backup before the upgrade failed. The upgrade was not started and nothing was changed.' }
    $dir = Join-Path $BackupDir 'config'
    New-Item -ItemType Directory -Force -Path $dir | Out-Null
    $stamp = Get-Date -Format 'yyyyMMdd-HHmmss'
    foreach ($f in @($EnvFile, $InfoFile)) { if (Test-Path $f) { Copy-Item $f (Join-Path $dir ('pre-upgrade-' + $stamp + '-' + (Split-Path -Leaf $f).TrimStart('.'))) } }
    Set-Content -Path (Join-Path $LogDir 'installer\pre-upgrade-backup.txt') -Value $stamp -Encoding ASCII
    Write-Log "Pre-upgrade backup complete ($stamp)."
    exit 0
} catch {
    Set-StepError $_.Exception.Message
    if (Get-Service -Name $WebService -ErrorAction SilentlyContinue) { Start-CseService $WebService 60 | Out-Null }
    exit 1
}
