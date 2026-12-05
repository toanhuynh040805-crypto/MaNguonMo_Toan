# OpenShop – fix all Git merge markers in local application source.
# Makes timestamped backups; only restores affected files from origin/main.
# Never edits .env, database, vendor or user-uploaded photos.
param(
    [string]$ProjectPath = 'E:\MaNguonMo\MaNguonMo_Toan',
    [string]$Remote = 'origin',
    [string]$Branch = 'main'
)
$ErrorActionPreference = 'Stop'
$root = (Resolve-Path -LiteralPath $ProjectPath).Path
if (-not (Test-Path -LiteralPath (Join-Path $root '.git'))) {
    throw "Not a Git working tree: $root"
}
Push-Location -LiteralPath $root
try {
    Write-Host "[1/4] Fetching clean code from $Remote/$Branch..."
    & git fetch --prune $Remote $Branch
    if ($LASTEXITCODE -ne 0) { throw 'Cannot fetch GitHub source. Check remote/network.' }
    $ref = "$Remote/$Branch"
    $dirs = @('app','bootstrap','config','database','public','resources','routes','scripts','tests','.github','deployment')
    $extensions = @('.php','.js','.jsx','.ts','.tsx','.css','.scss','.html','.json','.yml','.yaml','.xml','.vue','.ps1','.htaccess')
    $pattern = '(?m)^[ \t]*(?:<{7}|>{7}|={7}|\|{7})(?=\s|$)'
    $files = New-Object 'System.Collections.Generic.List[System.IO.FileInfo]'
    foreach ($dir in $dirs) {
        $folder = Join-Path $root $dir
        if (-not (Test-Path -LiteralPath $folder)) { continue }
        foreach ($file in (Get-ChildItem -LiteralPath $folder -File -Recurse)) {
            if ($extensions -contains $file.Extension.ToLowerInvariant() -or $file.Name -eq '.htaccess') {
                $files.Add($file)
            }
        }
    }
    foreach ($name in @('artisan','composer.json','composer.lock','.env.example')) {
        $path = Join-Path $root $name
        if (Test-Path -LiteralPath $path) { $files.Add((Get-Item -LiteralPath $path)) }
    }
    Write-Host "[2/4] Scanning $($files.Count) source files..."
    $broken = @($files | Where-Object {
        [regex]::IsMatch([System.IO.File]::ReadAllText($_.FullName), $pattern)
    })
    $backupRoot = Join-Path (Split-Path $root -Parent) ('OpenShop_MergeBackup_' + (Get-Date -Format 'yyyyMMdd_HHmmss'))
    $fixed = 0
    $failed = 0
    foreach ($file in $broken) {
        $relative = $file.FullName.Substring($root.Length).TrimStart([char]'\',[char]'/').Replace('\','/')
        $backup = Join-Path $backupRoot $relative
        New-Item -ItemType Directory -Force -Path (Split-Path $backup -Parent) | Out-Null
        Copy-Item -LiteralPath $file.FullName -Destination $backup -Force
        $trackedPaths = @(& git ls-tree -r --name-only $ref -- $relative)
        if (-not ($trackedPaths -contains $relative)) {
            Write-Warning "Not found in $ref; needs manual review: $relative"
            $failed++
            continue
        }
        & git restore --source=$ref --staged --worktree -- $relative
        if ($LASTEXITCODE -ne 0) {
            Write-Warning "Restore failed (backup exists): $relative"
            $failed++
        } else {
            Write-Host "  FIXED $relative"
            $fixed++
        }
    }
    Write-Host '[3/4] Clearing compiled Laravel Blade views...'
    if ((Test-Path -LiteralPath (Join-Path $root 'artisan')) -and (Get-Command php -ErrorAction SilentlyContinue)) {
        & php artisan view:clear
        if ($LASTEXITCODE -ne 0) { Write-Warning 'Could not clear views. Run php artisan view:clear manually.' }
    } else {
        Write-Warning 'PHP unavailable. Clear compiled files in storage/framework/views manually.'
    }
    Write-Host "[4/4] Complete. Found: $($broken.Count); fixed: $fixed; unresolved: $failed."
    if ($broken.Count) { Write-Host "Backups saved at: $backupRoot" }
    & git status --short
    if ($failed) { throw "$failed file(s) need review. See backup folder." }
    Write-Host 'Restart php artisan serve, then press Ctrl+F5 in Chrome.'
} finally {
    Pop-Location
}
