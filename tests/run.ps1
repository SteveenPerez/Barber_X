# Script unificado de verificación para Barber_X. POO: no aplica; ejecuta validaciones y pruebas.
# Ejecuta chequeo de sintaxis PHP (php -l) y todas las pruebas en tests/

$ErrorActionPreference = 'Stop'

$phpExe = if (Get-Command php -ErrorAction SilentlyContinue) {
    'php'
} elseif (Test-Path 'C:\xampp\php\php.exe') {
    'C:\xampp\php\php.exe'
} else {
    Write-Error 'No se encontró php en PATH ni en C:\xampp\php\php.exe'
    exit 1
}

$rootDir = Split-Path -Parent $PSScriptRoot

Write-Host '=== 1. Chequeo de sintaxis PHP (php -l) ===' -ForegroundColor Cyan
$phpFiles = Get-ChildItem -Path $rootDir -Filter '*.php' -File -Recurse |
    Where-Object { $_.FullName -notmatch '\\(\.agents|\.git|node_modules|vendor)\\' }

$lintFailed = $false
foreach ($file in $phpFiles) {
    $out = & $phpExe -l $file.FullName 2>&1
    if ($LASTEXITCODE -ne 0) {
        Write-Host "[ERROR] $($file.FullName): $out" -ForegroundColor Red
        $lintFailed = $true
    }
}

if ($lintFailed) {
    exit 1
}
Write-Host "OK: $($phpFiles.Count) archivos PHP sin errores de sintaxis.`n" -ForegroundColor Green

Write-Host '=== 2. Ejecución de pruebas ===' -ForegroundColor Cyan
$testFiles = Get-ChildItem -Path $PSScriptRoot -Filter '*Test.php' -File | Sort-Object Name
foreach ($test in $testFiles) {
    Write-Host "-> $($test.Name)" -ForegroundColor Yellow
    & $phpExe $test.FullName
    if ($LASTEXITCODE -ne 0) {
        Write-Host "[FALLO] $($test.Name)" -ForegroundColor Red
        exit $LASTEXITCODE
    }
}

Write-Host "`nTodas las verificaciones pasaron correctamente." -ForegroundColor Green
