<#
OpenShop / Windows XAMPP local launcher.
From repository root:
  powershell -ExecutionPolicy Bypass -File .\scripts\start-local.ps1
  powershell -ExecutionPolicy Bypass -File .\scripts\start-local.ps1 -Diagnose
  powershell -ExecutionPolicy Bypass -File .\scripts\start-local.ps1 -RestoreRolesMapping
  powershell -ExecutionPolicy Bypass -File .\scripts\start-local.ps1 -RepairSystemTable db
Repair mode: use the exact table named by a fresh console error; repairs existing Aria files offline.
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
    [ValidateSet('db','roles_mapping')][string]$RepairSystemTable,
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
    # Keep the native process handle and read the actual SQL result.
    # Start-Process -PassThru can lose the exit code of a fast Windows process.
    $p = New-Object System.Diagnostics.Process
    $p.StartInfo.FileName = $client
    $p.StartInfo.Arguments = '--no-defaults --protocol=TCP --host=127.0.0.1 --port=3306 --user=root --skip-password --connect-timeout=5 --database=openshop_db --batch --skip-column-names --execute="SELECT 1;"'
    $p.StartInfo.UseShellExecute = $false
    $p.StartInfo.CreateNoWindow = $true
    $p.StartInfo.RedirectStandardOutput = $true
    $p.StartInfo.RedirectStandardError = $true
    try {
        if (-not $p.Start()) { return $false }
        $outTask = $p.StandardOutput.ReadToEndAsync()
        $errTask = $p.StandardError.ReadToEndAsync()
        if (-not $p.WaitForExit(10000)) {
            $p.Kill()
            $p.WaitForExit()
            Write-Host 'MariaDB SQL probe timed out.'
            return $false
        }
        $code = $p.ExitCode
        $output = $outTask.GetAwaiter().GetResult().Trim()
        $errors = $errTask.GetAwaiter().GetResult().Trim()
        if ($code -eq 0 -and $output -eq '1') { return $true }
        if ($errors) { Write-Host $errors }
        Write-Host "MariaDB SQL probe exit code: $code"
        return $false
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

if (([int][bool]$Diagnose + [int][bool]$RestoreRolesMapping + [int][bool]$RepairSystemTable) -gt 1) {
    throw 'Choose only one diagnostic or repair mode.'
}
if ($Diagnose) {
    Assert-Stopped
    Write-Host 'MariaDB console: look for ready for connections or the exact fatal error.'
    & $server "--defaults-file=$ini" --bind-address=127.0.0.1 --port=3306 --console
    exit $LASTEXITCODE
}

if ($RepairSystemTable) {
    Assert-Stopped
    $table = Join-Path $data "mysql\$RepairSystemTable.MAI"
    foreach ($ext in @('frm','MAI','MAD')) {
        if (-not (Test-Path -LiteralPath (Join-Path $data "mysql\$RepairSystemTable.$ext") -PathType Leaf)) {
            throw "Missing system table file: $RepairSystemTable.$ext. No repair attempted."
        }
    }
    if (-not (Test-Path -LiteralPath $aria -PathType Leaf)) { throw 'Missing aria_chk.exe.' }
    Write-Warning "Offline repair of mysql.$RepairSystemTable only. Unrecoverable privilege rows may be lost. No application tables will be repaired or replaced."
    $answer = Read-Host 'Type REPAIR to back up the full data directory and repair this table'
    if ($answer -cne 'REPAIR') { throw 'Cancelled.' }
    Assert-Stopped
    $backup = Join-Path $mysqlRoot ("data_backup_" + (Get-Date -Format 'yyyyMMdd_HHmmss_fff'))
    Copy-Item -LiteralPath $data -Destination $backup -Recurse -ErrorAction Stop
    foreach ($ext in @('frm','MAI','MAD')) {
        $original = Join-Path $data "mysql\$RepairSystemTable.$ext"
        $copy = Join-Path $backup "mysql\$RepairSystemTable.$ext"
        if ((Get-FileHash -LiteralPath $original).Hash -ne (Get-FileHash -LiteralPath $copy).Hash) {
            throw "Backup verification failed: $copy"
        }
    }
    Write-Host "Full offline backup: $backup"
    Assert-Stopped
    & $aria --no-defaults "--datadir=$data" --recover --backup $table
    if ($LASTEXITCODE -ne 0) {
        throw "Repair failed. Backup: $backup. Do not overwrite the system tables; inspect the output."
    }
    & $aria --no-defaults "--datadir=$data" --check --read-only $table
    if ($LASTEXITCODE -ne 0) {
        throw "Post-repair verification failed. Backup: $backup. Do not launch the server yet."
    }
    Write-Host "Offline repair and check succeeded for mysql.$RepairSystemTable."
    Write-Host 'Run start-local.ps1 normally to verify a real SQL query and launch Laravel.'
    exit 0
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
