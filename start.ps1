# Lokaler Testserver unter Windows. Aufruf im Projektordner:
#   powershell -ExecutionPolicy Bypass -File .\start.ps1
Set-Location $PSScriptRoot
$dir = php -r "echo dirname(PHP_BINARY);"
$opt = @()
if ((php -r "echo (int)extension_loaded('pdo_sqlite');") -ne "1") {
    $opt = @("-d", "extension_dir=$dir\ext", "-d", "extension=pdo_sqlite")
}
Write-Host "Urtext: http://127.0.0.1:8000  (Beenden mit Strg+C)"
php @opt -S 127.0.0.1:8000 -t public public/index.php
