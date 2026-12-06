<#
OpenShop / Windows XAMPP local launcher.
From repository root:
  powershell -ExecutionPolicy Bypass -File .\scripts\start-local.ps1
  powershell -ExecutionPolicy Bypass -File .\scripts\start-local.ps1 -Diagnose
  powershell -ExecutionPolicy Bypass -File .\scripts\start-local.ps1 -RestoreRolesMapping
Restore mode: use ONLY if a fresh console reports Incorrect file format 'roles_mapping'.
Exit XAMPP first. Restoring the stock system table can remove custom MariaDB role
assignments. A full offline backup is made before any replacement.
This script does not change .env, erase databases, or reseed data.
Assumes the project's standard local root account without a password.
#>
[CmdletBinding()]
param(
    [string]$XamppRoot = 'C:\xampp',
    [ValidateRange(1,65535)][int]$WebPort = 8000,
    [switch]$Diagnose,
    [switch]$RestoreRolesMapping,
    [switch]$Migrate
)
$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
$mysqlRoot = Join-Path $XamppRoot 'mysql'
$bin = Join-Path $mysqlRoot 'bin'
$data = Join-Path $mysqlRoot 'data'
$server = Join-Path $bin 'mysqld.exe'
$client = Join-Path $bin 'mysql.exe'
$ini = Join-Path $bin 'my.ini'
$aria = Join-Path $bin 'aria_chk.exe'

function Assert-Stopped {
    if (Get-Process -Name mysqld,mariadbd -ErrorAction SilentlyContinue) {
        throw 'Stop MySQL and Quit XAMPP first. No files have been changed by this step.'
    }
    if (Get-NetTCPConnection -LocalPort 3306 -State Listen -ErrorAction SilentlyContinue) {
        throw 'Port 3306 is occupied. Identify the listener before proceeding.'
    }
}

function Test-Database {
    # A listening TCP port alone is not a successful MariaDB handshake.
    # Bound the entire client process, including an unresponsive handshake.
    $p = Start-Process -FilePath $client -ArgumentList @(
        '--no-defaults','--protocol=TCP','--host=127.0.0.1','--port=3306',
        '--user=root','--skip-password','--connect-timeout=5',
        '--database=openshop_db','--batch','--execute="SELECT 1; SHOW TABLES;"'
    ) -NoNewWindow -PassThru
    try {
        if (-not $p.WaitForExit(10000)) {
            $p.Kill()
            $p.WaitForExit()
            return $false
        }
        return ($p.ExitCode -eq 0)
    } finally {
        $p.Dispose()
    }
}

foreach ($file in @($server,$client,$ini)) {
    if (-not (Test-Path -LiteralPath $file -PathType Leaf)) {
        throw "Missing XAMPP file: $file"
    }
}
$serverArgs = @("--defaults-file=""$ini""",'--bind-address=127.0.0.1','--port=3306','--console')

if ($Diagnose -and $RestoreRolesMapping) {
    throw 'Choose only one mode: -Diagnose or -RestoreRolesMapping.'
}
if ($Diagnose) {
    Assert-Stopped
    Write-Host 'MariaDB console: look for ready for connections or the exact fatal error.'
    & $server "--defaults-file=$ini" --bind-address=127.0.0.1 --port=3306 --console
    exit $LASTEXITCODE
}

if ($RestoreRolesMapping) {
    Assert-Stopped
    $stock = Join-Path $mysqlRoot 'backup\mysql'
    $target = Join-Path $data 'mysql'
    $names = @('roles_mapping.frm','roles_mapping.MAI','roles_mapping.MAD')
    foreach ($name in $names) {
        $sourceFile = Join-Path $stock $name
        $targetFile = Join-Path $target $name
        if (-not (Test-Path -LiteralPath $sourceFile -PathType Leaf) -or
            -not (Test-Path -LiteralPath $targetFile -PathType Leaf)) {
            throw "Missing system table file: $name. No restoration attempted."
        }
    }
    if (-not (Test-Path -LiteralPath $aria -PathType Leaf)) {
        throw 'Missing aria_chk.exe. No restoration attempted.'
    }
    # Check the stock table without writing to it or opening the active control file.
    & $aria --no-defaults --check --read-only --ignore-control-file (Join-Path $stock 'roles_mapping.MAI')
    if ($LASTEXITCODE -ne 0) { throw 'Stock roles_mapping failed validation. No restoration attempted.' }

    $different = $false
    foreach ($name in $names) {
        if ((Get-FileHash -LiteralPath (Join-Path $stock $name)).Hash -ne
            (Get-FileHash -LiteralPath (Join-Path $target $name)).Hash) {
            $different = $true
        }
    }
    if (-not $different) {
        throw 'Stock roles_mapping already matches current files. Run -Diagnose; do not overwrite again.'
    }

    Write-Warning 'This restores ONLY mysql.roles_mapping from this XAMPP installation. Custom MariaDB role assignments can be lost.'
    $answer = Read-Host 'Type RESTORE only if the latest console error names roles_mapping and you accept that risk'
    if ($answer -cne 'RESTORE') { throw 'Cancelled; no restoration attempted.' }

    Assert-Stopped
    $backup = Join-Path $mysqlRoot ("data_backup_" + (Get-Date -Format 'yyyyMMdd_HHmmss_fff'))
    Copy-Item -LiteralPath $data -Destination $backup -Recurse -ErrorAction Stop
    foreach ($name in $names) {
        if (-not (Test-Path -LiteralPath (Join-Path $backup "mysql\$name") -PathType Leaf)) {
            throw "Backup incomplete: $backup"
        }
    }
    Write-Host "Full offline backup: $backup"
    Assert-Stopped
    try {
        foreach ($name in $names) {
            Copy-Item -LiteralPath (Join-Path $stock $name) -Destination (Join-Path $target $name) -Force
        }
    } catch {
        # Restore only the files touched by this operation; keep the complete backup.
        Assert-Stopped
        foreach ($name in $names) {
            Copy-Item -LiteralPath (Join-Path $backup "mysql\$name") -Destination (Join-Path $target $name) -Force
        }
        throw
    }
    Write-Host 'Restored roles_mapping only. No application tables were replaced.'
}

Set-Location -LiteralPath $root
if (-not (Test-Path -LiteralPath '.env' -PathType Leaf)) { throw 'Missing local .env; restore your existing configuration.' }
if (-not (Test-Path -LiteralPath 'vendor\autoload.php' -PathType Leaf)) { throw 'Run composer install first.' }
# Guard the standard local profile; never use this launcher to migrate a hosted database.
$envText = Get-Content -LiteralPath '.env' -Raw
foreach ($setting in @('APP_ENV=local','DB_CONNECTION=mysql','DB_HOST=127.0.0.1','DB_PORT=3306','DB_DATABASE=openshop_db','DB_USERNAME=root','DB_PASSWORD=')) {
    if ($envText -notmatch ('(?m)^\s*' + [regex]::Escape($setting) + '\s*$')) {
        throw "Expected local .env setting: $setting. Do not replace your production configuration."
    }
}
if ($envText -match '(?m)^\s*DB_URL\s*=\s*\S') {
    throw 'A DB_URL override is configured; use your own database startup procedure.'
}

Write-Host 'Checking a real MariaDB query...'
$ready = Test-Database
if (-not $ready) {
    if (Get-Process -Name mysqld,mariadbd -ErrorAction SilentlyContinue) {
        throw 'MariaDB process exists but the SQL probe failed. Stop MySQL, Quit XAMPP, then run this script with -Diagnose. Do not start another server.'
    }
    Assert-Stopped
    $logBase = Join-Path ([System.IO.Path]::GetTempPath()) ("openshop-mariadb-" + (Get-Date -Format 'yyyyMMdd-HHmmss-fff'))
    $stdout = "$logBase.out.log"
    $stderr = "$logBase.err.log"
    $proc = Start-Process -FilePath $server -ArgumentList $serverArgs -WorkingDirectory $bin -RedirectStandardOutput $stdout -RedirectStandardError $stderr -PassThru
    Write-Host "Started MariaDB PID $($proc.Id). Logs: $logBase.*.log"
    for ($i = 0; $i -lt 12; $i++) {
        Start-Sleep -Seconds 1
        $proc.Refresh()
        if ($proc.HasExited) { break }
        if (Test-Database) { $ready = $true; break }
    }
    if (-not $ready) {
        foreach ($log in @($stdout,$stderr)) {
            if (Test-Path -LiteralPath $log) { Get-Content -LiteralPath $log -Tail 35 }
        }
        throw 'MariaDB did not pass the SQL probe. Review the console logs above. No migration or Laravel launch attempted.'
    }
    Write-Host 'MariaDB remains running after this script exits. Stop it normally using mysqladmin shutdown.'
}

Write-Host 'Database query succeeded. Starting OpenShop.'
& php artisan optimize:clear
if ($LASTEXITCODE -ne 0) { throw 'Laravel cache clear failed.' }
if ($Migrate) {
    & php artisan migrate
    if ($LASTEXITCODE -ne 0) { throw 'Migration failed; Laravel was not started.' }
}
& php artisan serve --host=127.0.0.1 "--port=$WebPort"
exit $LASTEXITCODE
