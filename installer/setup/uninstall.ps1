# CampusSetuERP - removal steps run by the uninstaller (elevated).
# Developed by SAISCOM - AI SaaS LAB (saiscom.in)
# Only CampusSetuERP's own services, firewall rules and scheduled task are removed.
# Institutional data is deleted only when the administrator explicitly chose that in the uninstaller.
param(
    [int]$KeepData = 1,
    [int]$DeleteBackups = 0
)

. (Join-Path $PSScriptRoot 'cse-common.ps1')
Initialize-Log 'uninstall'
Write-Log "=== Uninstall: keep data = $KeepData, delete backups = $DeleteBackups ==="

try {
    if ($KeepData -eq 0 -and $DeleteBackups -eq 0) {
        # Data is about to be deleted but backups are kept: take one final backup first.
        if ((Get-Service -Name $DbService -ErrorAction SilentlyContinue) -and (Test-Path $PhpExe)) {
            Start-CseService $DbService 120 | Out-Null
            # Same as Backup CampusSetuERP: database, documents and configuration (application key), each verified.
            $tool = Join-Path $AppDir 'tools\campussetu-tool.ps1'
            $r = Invoke-Native (Join-Path $env:SystemRoot 'System32\WindowsPowerShell\v1.0\powershell.exe') @('-NoProfile', '-ExecutionPolicy', 'Bypass', '-File', $tool, '-Action', 'backup', '-Quiet') $null 3600
            if ($r.Code -ne 0) {
                Set-StepError 'The final backup failed, so no data was deleted. CampusSetuERP was removed but its data folder was kept.'
                $KeepData = 1
            } else { Write-Log 'Final backup created before deleting data.' }
        }
    }

    foreach ($s in @($WebService, $DbService)) {
        $svc = Get-Service -Name $s -ErrorAction SilentlyContinue
        if ($svc) {
            Stop-CseService $s 120 | Out-Null
            & sc.exe delete $s | Out-Null
            Write-Log "Service $s removed"
        }
    }
    Get-NetFirewallRule -Group $FwGroup -ErrorAction SilentlyContinue | Remove-NetFirewallRule -ErrorAction SilentlyContinue
    Write-Log 'CampusSetuERP firewall rules removed (if any)'
    if (Get-ScheduledTask -TaskName $TaskName -ErrorAction SilentlyContinue) {
        Unregister-ScheduledTask -TaskName $TaskName -Confirm:$false
        Write-Log 'Daily backup task removed'
    }

    # Links inside the program folder point to the data folder: remove the links only.
    Remove-Junction (Join-Path $WebRoot 'public\uploads')
    Remove-Item (Join-Path $WebRoot 'bootstrap\installed-paths.php') -Force -ErrorAction SilentlyContinue
    Remove-Item (Join-Path $AppDir 'instance.json') -Force -ErrorAction SilentlyContinue

    if ($KeepData -eq 1) {
        Write-Log "Institutional data kept in $DataRoot (database, documents, backups, configuration). Installing CampusSetuERP again reuses it."
        exit 0
    }

    # Explicitly confirmed: delete data. Links first, so deleting folders can never follow them.
    Remove-Junction (Join-Path $StorageDir 'app\private')
    Remove-Junction (Join-Path $StorageDir 'app\backups')
    Remove-Junction (Join-Path $StorageDir 'logs')
    Start-Sleep -Seconds 2
    foreach ($d in @($DbDir, $DocDir, $CfgDir, $RuntimeDir)) {
        if (Test-Path $d) { Remove-Item -Path $d -Recurse -Force -ErrorAction SilentlyContinue; Write-Log "Deleted $d" }
    }
    if ($DeleteBackups -eq 1) {
        if (Test-Path $BackupDir) { Remove-Item -Path $BackupDir -Recurse -Force -ErrorAction SilentlyContinue; Write-Log "Deleted $BackupDir" }
        $script:LogFile = $null
        Remove-Item -Path $DataRoot -Recurse -Force -ErrorAction SilentlyContinue
    } else {
        Write-Log "Backups kept in $BackupDir"
    }
    exit 0
} catch {
    Set-StepError ('Uninstall problem: ' + $_.Exception.Message)
    exit 1
}
