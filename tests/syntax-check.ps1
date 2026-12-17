$ErrorActionPreference = "Stop"

$phpExe = "D:\applications\xampp\php\php.exe"
if (-not (Test-Path $phpExe)) {
    Write-Error "PHP executable not found at $phpExe"
    exit 1
}

$root = Split-Path -Parent $PSScriptRoot
$targets = @(
    (Join-Path $root "wp-content\themes\bdls-theme"),
    (Join-Path $root "wp-content\plugins\bdls-core"),
    (Join-Path $root "wp-content\plugins\bdls-article-manager"),
    (Join-Path $root "wp-content\plugins\bdls-publishing-api")
)

$phpFiles = foreach ($dir in $targets) {
    if (Test-Path $dir) {
        Get-ChildItem -Path $dir -Recurse -Filter "*.php" -File
    }
}

$checked = 0
$failed = 0

foreach ($file in $phpFiles) {
    $checked++
    $output = & $phpExe -l $file.FullName 2>&1
    if ($LASTEXITCODE -ne 0) {
        $failed++
        Write-Host "[FAIL] $($file.FullName)" -ForegroundColor Red
        Write-Host $output
    } else {
        Write-Host "[OK]   $($file.FullName)" -ForegroundColor Green
    }
}

Write-Host ""
Write-Host "Checked $checked PHP file(s). Failures: $failed."

if ($failed -gt 0) {
    exit 1
}
