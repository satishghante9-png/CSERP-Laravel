# CampusSetuERP - builds CampusSetuERP-Setup.exe
# Developed by SAISCOM - AI SaaS LAB (saiscom.in)
#
# Source of the application: the audited client delivery package (CampusSetuERP-CLIENT-DELIVERY\CampusSetuERP),
# which is only read, never changed. The one installer hook in bootstrap\app.php is taken from the project.
# Runtime files come from D:\CampusSetuBuild\runtime-cache and must match runtime-manifest.json (SHA-256).
param(
    [string]$BuildRoot = 'D:\CampusSetuBuild',
    [string]$Iscc = 'D:\CampusSetuBuild\tools\InnoSetup7\ISCC.exe',
    [string]$Php = 'D:\Xampp\php\php.exe',
    # Test builds only: a different version number / output folder, or a deliberately wrong PHP checksum.
    [string]$VersionOverride = '',
    [string]$OutOverride = '',
    [switch]$TestBadPhpHash
)
$ErrorActionPreference = 'Stop'

$Installer = $PSScriptRoot
$Root = Split-Path -Parent $Installer
$Delivery = Join-Path $Root 'CampusSetuERP-CLIENT-DELIVERY\CampusSetuERP'
$Stage = Join-Path $BuildRoot 'stage'
$Cache = Join-Path $BuildRoot 'runtime-cache'
$Out = Join-Path $Root 'CampusSetuERP-INSTALLER'

function Step([string]$m) { Write-Host "==> $m" -ForegroundColor Cyan }
function Fail([string]$m) { Write-Host "BUILD FAILED: $m" -ForegroundColor Red; exit 1 }

if (-not (Test-Path (Join-Path $Delivery 'artisan'))) { Fail "Delivery package not found: $Delivery" }
if (-not (Test-Path $Iscc)) { Fail "Inno Setup compiler not found: $Iscc" }
$manifest = Get-Content -Raw (Join-Path $Installer 'runtime-manifest.json') | ConvertFrom-Json
$version = $manifest.version
if ($VersionOverride) { $version = $VersionOverride }
if ($OutOverride) { $Out = $OutOverride }

# 1. Clean stage
Step 'Preparing the staging folder'
if (Test-Path $Stage) { Remove-Item $Stage -Recurse -Force }
New-Item -ItemType Directory -Force -Path $Stage, (Join-Path $Stage 'bundle'), (Join-Path $Stage 'docs') | Out-Null

# 2. Application payload from the audited delivery package
Step 'Copying the application (audited delivery package, read-only)'
$web = Join-Path $Stage 'webapp'
$xd = @((Join-Path $Delivery 'storage'), (Join-Path $Delivery 'public\uploads'), (Join-Path $Delivery 'scripts'), (Join-Path $Delivery 'docs'),
    (Join-Path $Delivery 'database\exports'), (Join-Path $Delivery 'bootstrap\cache'))
$xf = @('.env', '.env.*', '*.bat', '*.log', 'LAN_SETUP_GUIDE.md', '.htaccess', 'installed-paths.php', 'server.pid')
& robocopy.exe $Delivery $web /E /NFL /NDL /NJH /NJS /NP /XD @xd /XF @xf | Out-Null
if ($LASTEXITCODE -ge 8) { Fail "robocopy failed ($LASTEXITCODE)" }
Copy-Item (Join-Path $Delivery 'public\.htaccess') (Join-Path $web 'public\.htaccess') -Force
New-Item -ItemType Directory -Force -Path (Join-Path $web 'bootstrap\cache') | Out-Null
Set-Content -Path (Join-Path $web 'bootstrap\cache\.gitignore') -Value "*`r`n!.gitignore" -Encoding ASCII
Copy-Item (Join-Path $Delivery '.env.example') (Join-Path $web '.env.example') -Force

# The installer hook (keeps .env and data under C:\ProgramData) - the only file that differs from the package.
$hook = Get-Content -Raw (Join-Path $Root 'bootstrap\app.php')
if ($hook -notmatch 'installed-paths\.php') { Fail 'bootstrap\app.php does not contain the installer hook' }
Copy-Item (Join-Path $Root 'bootstrap\app.php') (Join-Path $web 'bootstrap\app.php') -Force

# Payload checks
foreach ($must in @('artisan', 'vendor\autoload.php', 'public\index.php', 'database\schema.sql', 'bootstrap\app.php')) {
    if (-not (Test-Path (Join-Path $web $must))) { Fail "Missing in payload: $must" }
}
foreach ($bad in @('.env', 'storage', 'tests', 'vendor\phpunit', 'vendor\mockery', 'vendor\fakerphp', 'public\uploads', 'bootstrap\installed-paths.php')) {
    if (Test-Path (Join-Path $web $bad)) { Fail "Must not be in the payload: $bad" }
}
$keyHits = Get-ChildItem $web -Recurse -File -Include '*.php', '*.json', '*.env*', '*.txt', '*.md' -ErrorAction SilentlyContinue |
    Where-Object { $_.FullName -notlike '*\vendor\*' } | Select-String -Pattern 'APP_KEY=base64:', 'DB_PASSWORD=[^\s]' -List
if ($keyHits) { Fail ('Secrets found in payload: ' + (($keyHits | ForEach-Object { $_.Path }) -join ', ')) }
Write-Host ('    Payload: ' + [math]::Round(((Get-ChildItem $web -Recurse -File | Measure-Object Length -Sum).Sum / 1MB), 1) + ' MB')

# 3. Setup and tool scripts: ASCII only, CRLF line endings (Windows PowerShell 5.1)
Step 'Copying setup and tool scripts'
foreach ($pair in @(@('setup', 'setup'), @('tools', 'tools'))) {
    $src = Join-Path $Installer $pair[0]
    $dst = Join-Path $Stage $pair[1]
    New-Item -ItemType Directory -Force -Path $dst | Out-Null
    foreach ($f in Get-ChildItem $src -File) {
        $bytes = [IO.File]::ReadAllBytes($f.FullName)
        foreach ($b in $bytes) { if ($b -gt 127) { Fail ("Non-ASCII character in " + $f.Name) } }
        $text = [Text.Encoding]::ASCII.GetString($bytes) -replace "`r`n", "`n" -replace "`n", "`r`n"
        [IO.File]::WriteAllText((Join-Path $dst $f.Name), $text, [Text.Encoding]::ASCII)
    }
}
Copy-Item (Join-Path $Installer 'runtime-manifest.json') (Join-Path $Stage 'setup\runtime-manifest.json')
Copy-Item (Join-Path $Installer 'assets\campussetu.ico') (Join-Path $Stage 'CampusSetuERP.ico')

# PowerShell syntax check of every script
foreach ($f in Get-ChildItem (Join-Path $Stage 'setup'), (Join-Path $Stage 'tools') -Filter '*.ps1') {
    $errors = $null
    [void][System.Management.Automation.Language.Parser]::ParseFile($f.FullName, [ref]$null, [ref]$errors)
    if ($errors) { Fail ($f.Name + ': ' + ($errors | Select-Object -First 1)) }
}
& $Php -l (Join-Path $Stage 'setup\institution.php') | Out-Null
if ($LASTEXITCODE -ne 0) { Fail 'institution.php has a syntax error' }

# 4. Runtime: verify every cached file; bundle Apache
Step 'Verifying runtime files against the pinned SHA-256 checksums'
foreach ($name in @('vcredist', 'php', 'mariadb', 'apache')) {
    $c = $manifest.components.$name
    $f = Join-Path $Cache $c.file
    if (-not (Test-Path $f)) { Fail "Runtime file missing from cache: $f" }
    $h = (Get-FileHash $f -Algorithm SHA256).Hash.ToLowerInvariant()
    if ($h -ne $c.sha256) { Fail ("Checksum mismatch for " + $c.file) }
    Write-Host ("    OK  " + $c.file + "  " + $h)
}
Copy-Item (Join-Path $Cache $manifest.components.apache.file) (Join-Path $Stage 'bundle') -Force

# 5. Documentation (Markdown -> HTML for the Start Menu)
Step 'Building the guides'
$docsSrc = Join-Path $Installer 'docs'
$docList = @('INSTALLATION_GUIDE', 'SERVER_SETUP_GUIDE', 'UPGRADE_GUIDE', 'UNINSTALL_GUIDE', 'TROUBLESHOOTING')
foreach ($d in $docList) { Copy-Item (Join-Path $docsSrc "$d.md") (Join-Path $Stage "docs\$d.md") }
foreach ($d in @('USER_MANUAL', 'ADMIN_MANUAL')) { Copy-Item (Join-Path $Delivery "docs\$d.md") (Join-Path $Stage "docs\$d.md") }
$lic = Get-Content -Raw -Encoding UTF8 (Join-Path $Delivery 'docs\LICENSE.txt')
[IO.File]::WriteAllText((Join-Path $Stage 'docs\LICENSE.txt'), $lic, (New-Object System.Text.UTF8Encoding($true)))
& $Php (Join-Path $Installer 'md2html.php') (Join-Path $Root 'vendor\autoload.php') (Join-Path $Stage 'docs')
if ($LASTEXITCODE -ne 0) { Fail 'Converting the guides to HTML failed' }

# 6. Defines for the Inno Setup script
Step 'Writing build defines'
$c = $manifest.components
$vcMin = $c.vcredist.min_installed.Split('.')
$defines = @"
#define AppVersion "$version"
#define Stage "$Stage"
#define OutputDir "$Out"
#define ApacheFile "$($c.apache.file)"
#define PhpVersion "$($c.php.version)"
#define PhpFile "$($c.php.file)"
#define PhpSha "$(if ($TestBadPhpHash) { '0' * 64 } else { $c.php.sha256 })"
#define PhpUrl1 "$($c.php.urls[0])"
#define PhpUrl2 "$($c.php.urls[1])"
#define MariaVersion "$($c.mariadb.version)"
#define MariaFile "$($c.mariadb.file)"
#define MariaSha "$($c.mariadb.sha256)"
#define MariaUrl1 "$($c.mariadb.urls[0])"
#define VcVersion "$($c.vcredist.version)"
#define VcFile "$($c.vcredist.file)"
#define VcSha "$($c.vcredist.sha256)"
#define VcUrl1 "$($c.vcredist.urls[0])"
#define VcMinMajor "$($vcMin[0])"
#define VcMinMinor "$($vcMin[1])"
"@
[IO.File]::WriteAllText((Join-Path $Stage 'build-defines.iss'), $defines, (New-Object System.Text.UTF8Encoding($true)))
$iss = Get-Content -Raw -Encoding UTF8 (Join-Path $Installer 'CampusSetuERP.iss')
[IO.File]::WriteAllText((Join-Path $Stage 'CampusSetuERP.iss'), ($iss -replace "`r`n", "`n" -replace "`n", "`r`n"), (New-Object System.Text.UTF8Encoding($true)))

# 7. Compile
Step 'Compiling CampusSetuERP-Setup.exe with Inno Setup'
New-Item -ItemType Directory -Force -Path $Out | Out-Null
$exe = Join-Path $Out 'CampusSetuERP-Setup.exe'
if (Test-Path $exe) {
    $keep = Join-Path $BuildRoot ('previous-builds\CampusSetuERP-Setup-' + (Get-Date (Get-Item $exe).LastWriteTime -Format 'yyyyMMdd-HHmmss') + '.exe')
    New-Item -ItemType Directory -Force -Path (Split-Path $keep) | Out-Null
    Copy-Item $exe $keep
}
& $Iscc /Q (Join-Path $Stage 'CampusSetuERP.iss')
if ($LASTEXITCODE -ne 0) { Fail "Inno Setup compiler returned $LASTEXITCODE" }

# 8. Checksum and documents next to the EXE
Step 'Writing checksum and documents'
$hash = (Get-FileHash $exe -Algorithm SHA256).Hash.ToLowerInvariant()
$size = (Get-Item $exe).Length
Set-Content -Path (Join-Path $Out 'CampusSetuERP-Setup.exe.sha256.txt') -Value ("$hash  CampusSetuERP-Setup.exe") -Encoding ASCII
foreach ($d in $docList) { Copy-Item (Join-Path $docsSrc "$d.md") (Join-Path $Out "$d.md") -Force }
Write-Host ''
Write-Host "EXE:     $exe" -ForegroundColor Green
Write-Host ("Size:    {0:N0} bytes ({1:N1} MB)" -f $size, ($size / 1MB)) -ForegroundColor Green
Write-Host "SHA-256: $hash" -ForegroundColor Green
