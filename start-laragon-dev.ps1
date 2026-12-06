$ErrorActionPreference = 'Stop'
$phpDir = 'C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64'
$mysqlExe = 'C:\laragon\bin\mysql\mysql-8.0.30-winx64\bin\mysqld.exe'
$myIni = 'C:\laragon\bin\mysql\mysql-8.0.30-winx64\my.ini'
$env:PATH = "$phpDir;C:\laragon\bin\composer;C:\Program Files\nodejs;$env:PATH"

$mysqlPortOpen = (Test-NetConnection -ComputerName 127.0.0.1 -Port 3307 -WarningAction SilentlyContinue).TcpTestSucceeded
if (-not $mysqlPortOpen) {
    Write-Host 'Menyalakan MySQL Laragon pada port 3307...'
    Start-Process -FilePath $mysqlExe -ArgumentList "--defaults-file=`"$myIni`" --console" -WindowStyle Hidden
    Start-Sleep -Seconds 3
}

$socketPortOpen = (Test-NetConnection -ComputerName 127.0.0.1 -Port 3001 -WarningAction SilentlyContinue).TcpTestSucceeded
if (-not $socketPortOpen) {
    Write-Host 'Menyalakan Socket.IO Realtime Server pada port 3001...'
    Start-Process -FilePath 'C:\Program Files\nodejs\node.exe' -ArgumentList 'realtime/server.mjs' -WindowStyle Hidden
    Start-Sleep -Seconds 1
}

if (Get-Command cargo -ErrorAction SilentlyContinue) {
    $rustPortOpen = (Test-NetConnection -ComputerName 127.0.0.1 -Port 8085 -WarningAction SilentlyContinue).TcpTestSucceeded
    if (-not $rustPortOpen) {
        Write-Host 'Menyalakan Rust Pricing & Geo Engine pada port 8085...'
        Start-Process -FilePath 'cargo' -ArgumentList 'run --release --manifest-path rust-engine/Cargo.toml' -WindowStyle Hidden
    }
}

Write-Host 'Menjalankan Laravel development server di http://127.0.0.1:8000 ...'
& "$phpDir\php.exe" artisan serve --host=127.0.0.1 --port=8000
