# CampusSetuERP - build the client delivery package (developer tool, not shipped)
# Usage: powershell -NoProfile -ExecutionPolicy Bypass -File scripts\build-delivery.ps1
# Output: <project>\CampusSetuERP-CLIENT-DELIVERY\ (re-created every time)
# Excludes: .env, tests, logs, backups, uploaded documents, caches, dev packages, developer notes.

$ErrorActionPreference = 'Continue'  # native tools write progress to stderr; exit codes are checked explicitly
$Root = Split-Path -Parent $PSScriptRoot
$Out = Join-Path $Root 'CampusSetuERP-CLIENT-DELIVERY'
$App = Join-Path $Out 'CampusSetuERP'
$Php = 'php'
foreach ($c in @((Join-Path (Split-Path -Parent (Split-Path -Parent $Root)) 'php\php.exe'), 'C:\xampp\php\php.exe', 'D:\xampp\php\php.exe')) {
    if (Test-Path $c) { $Php = $c; break }
}

function Step($t) { Write-Host "[..] $t" }
function Ok($t) { Write-Host "[OK] $t" -ForegroundColor Green }
function Fail($t) { Write-Host "[FAIL] $t" -ForegroundColor Red; exit 1 }

if (Test-Path $Out) {
    # Never overwrite a delivered package without a backup copy
    $bk = Join-Path $Root '_audit_backups'
    New-Item -ItemType Directory -Force -Path $bk | Out-Null
    $zip = Join-Path $bk ('CampusSetuERP-CLIENT-DELIVERY-' + (Get-Date -Format 'yyyyMMdd-HHmmss') + '.zip')
    Step "Backing up the previous package to $zip"
    Add-Type -AssemblyName System.IO.Compression.FileSystem
    [IO.Compression.ZipFile]::CreateFromDirectory($Out, $zip)
    if (-not (Test-Path $zip)) { Fail 'Backup of the previous package failed - nothing was changed' }
    Step "Removing old package $Out"
    Remove-Item $Out -Recurse -Force
}
New-Item -ItemType Directory -Force -Path $App | Out-Null

# 1. Application files (robocopy exit codes below 8 mean success)
Step 'Copying application files'
$xd = @('.git', '.idea', '.vscode', '.claude', 'node_modules', 'tests', 'storage', 'CampusSetuERP-CLIENT-DELIVERY', 'CampusSetuERP-INSTALLER', 'installer', '_audit_backups', (Join-Path $Root 'database\factories'),
    (Join-Path $Root 'database\exports'), (Join-Path $Root 'public\uploads'), (Join-Path $Root 'bootstrap\cache'), (Join-Path $Root 'vendor'))
$xf = @('.env', '.env.backup', '.env.production', '.phpunit.result.cache', 'phpunit.xml', '*.log', 'server.pid', 'CLAUDE.md', 'AGENTS.md',
    'README.md', 'PROJECT_STATUS.md', 'FINAL_DELIVERY_AUDIT.md', 'build-delivery.ps1', '*.orig', 'package.json', 'package-lock.json', 'vite.config.js', '.npmrc', '*.bak-campussetu', '*.tmp', 'hot')
& robocopy.exe $Root $App /E /NFL /NDL /NJH /NJS /NP /XD @xd /XF @xf | Out-Null
if ($LASTEXITCODE -ge 8) { Fail "robocopy failed ($LASTEXITCODE)" }

# 2. Empty runtime folders (only the placeholder .gitignore files, no data)
Step 'Creating empty storage / cache / upload folders'
& robocopy.exe (Join-Path $Root 'storage') (Join-Path $App 'storage') '.gitignore' /E /NFL /NDL /NJH /NJS /NP /XD 'testing' 'admissions' | Out-Null
foreach ($d in @('storage\app\backups', 'storage\framework\cache\data', 'storage\framework\sessions', 'storage\framework\views', 'storage\logs',
        'bootstrap\cache', 'public\uploads\logos', 'database\exports')) {
    New-Item -ItemType Directory -Force -Path (Join-Path $App $d) | Out-Null
}
Set-Content -Path (Join-Path $App 'bootstrap\cache\.gitignore') -Value "*`r`n!.gitignore" -Encoding ASCII
Set-Content -Path (Join-Path $App 'storage\app\backups\.gitignore') -Value "*`r`n!.gitignore" -Encoding ASCII

# 3. Production libraries only (vendor without development packages)
Step 'Installing production libraries (composer install --no-dev)'
& robocopy.exe (Join-Path $Root 'vendor') (Join-Path $App 'vendor') /E /NFL /NDL /NJH /NJS /NP | Out-Null
if ($LASTEXITCODE -ge 8) { Fail 'vendor copy failed' }
Push-Location $App
try {
    $composer = (Get-Command composer -ErrorAction SilentlyContinue).Source
    if (-not $composer) { Fail 'Composer not found' }
    & $composer install --no-dev --optimize-autoloader --no-interaction --no-progress --no-scripts 2>&1 | Out-Host
    if ($LASTEXITCODE -ne 0) { Fail 'composer install --no-dev failed' }
    & $Php artisan package:discover --no-ansi 2>&1 | Out-Host
    if ($LASTEXITCODE -ne 0) { Fail 'package:discover failed' }
} finally { Pop-Location }
Ok 'Production libraries installed'

# 4. Documents at the top of the package
Step 'Copying documents'
foreach ($f in Get-ChildItem (Join-Path $Root 'docs') -File) { Copy-Item $f.FullName $Out }
Copy-Item (Join-Path $Root 'LAN_SETUP_GUIDE.md') $Out
Copy-Item (Join-Path $Root 'database\README_DATABASE.md') $Out
Copy-Item (Join-Path $Root 'database\schema.sql') $Out
if (Test-Path (Join-Path $Root 'FINAL_DELIVERY_AUDIT.md')) { Copy-Item (Join-Path $Root 'FINAL_DELIVERY_AUDIT.md') $Out }

# 5. Safety checks
Step 'Checking the package for secrets and unwanted files'
$problems = @()
foreach ($bad in @('.env', 'phpunit.xml', 'tests', 'database\factories', '_audit_backups', 'storage\logs\laravel.log', 'vendor\phpunit', 'vendor\laravel\pint', 'vendor\mockery', 'vendor\fakerphp')) {
    if (Test-Path (Join-Path $App $bad)) { $problems += "found $bad" }
}
$files = Get-ChildItem $App -Recurse -File | Where-Object { $_.FullName -notlike "*\vendor\*" }
foreach ($f in $files) {
    if ($f.Extension -in @('.sql', '.zip', '.log') -and $f.FullName -notlike '*\database\schema.sql') { $problems += "data file $($f.FullName)" }
}
$hits = $files | Select-String -Pattern 'APP_KEY=base64:', 'BEGIN (RSA |EC |OPENSSH )?PRIVATE KEY', 'Demo@123', 'Admin@123' -List -ErrorAction SilentlyContinue
foreach ($h in $hits) { $problems += "secret-like text in $($h.Path)" }
if ($problems.Count -gt 0) { $problems | ForEach-Object { Write-Host "  - $_" -ForegroundColor Red }; Fail 'Package check failed' }
Ok 'No .env, tests, logs, backups, uploaded documents, dev packages or keys in the package'

# 6. Smoke check: the packaged application boots
& $Php (Join-Path $App 'artisan') --version
if ($LASTEXITCODE -ne 0) { Fail 'Packaged application does not start' }

$size = [math]::Round(((Get-ChildItem $Out -Recurse -File | Measure-Object Length -Sum).Sum) / 1MB, 1)
Ok "Delivery package ready: $Out  ($size MB)"
