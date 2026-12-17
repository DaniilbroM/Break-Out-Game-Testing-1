$ErrorActionPreference = 'Stop'
$root = $PSScriptRoot

$phpCommand = Get-Command php -ErrorAction SilentlyContinue
$phpPath = if ($phpCommand) { $phpCommand.Source } else { $null }

if (-not $phpPath) {
    $packagesRoot = Join-Path $env:LOCALAPPDATA 'Microsoft\WinGet\Packages'
    $phpPath = Get-ChildItem $packagesRoot -Directory -ErrorAction SilentlyContinue |
        Where-Object { $_.Name -like 'PHP.PHP.*' } |
        Sort-Object Name -Descending |
        ForEach-Object { Join-Path $_.FullName 'php.exe' } |
        Where-Object { Test-Path -LiteralPath $_ -PathType Leaf } |
        Select-Object -First 1
}

if (-not $phpPath -or -not (Test-Path -LiteralPath $phpPath -PathType Leaf)) {
    throw 'PHP CLI was not found. Install PHP and make php.exe available to this script.'
}

$extensionDir = Join-Path (Split-Path -Parent $phpPath) 'ext'
$router = Join-Path $root 'php_router.php'
if (-not (Test-Path -LiteralPath $router -PathType Leaf)) {
    throw "PHP router not found: $router"
}

Write-Host 'Serving the game with PHP at http://localhost:8000/'
& $phpPath -d "extension_dir=$extensionDir" -d 'extension=pdo_sqlite' -d 'extension=sqlite3' -S 'localhost:8000' -t $root $router

if ($LASTEXITCODE -ne 0) {
    throw "PHP development server exited with code $LASTEXITCODE"
}
