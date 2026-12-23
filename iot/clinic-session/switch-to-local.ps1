$ErrorActionPreference = 'Stop'
$here = Split-Path -Parent $MyInvocation.MyCommand.Path
$root = (Resolve-Path (Join-Path $here '..\..')).Path
$iotEnvPath = Join-Path $root '.env.iot'

if (Test-Path -LiteralPath $iotEnvPath) {
    Remove-Item -LiteralPath $iotEnvPath -Force
    Write-Output "Removed $iotEnvPath — bridge will now use local .env."
}

Get-CimInstance Win32_Process -Filter "Name='python.exe' OR Name='pythonw.exe'" -ErrorAction SilentlyContinue |
    Where-Object { $_.CommandLine -like '*iot\clinic-session\bridge.py*' -or $_.CommandLine -like '*iot\clinic-session\service.py*' } |
    ForEach-Object { Stop-Process -Id $_.ProcessId -Force -ErrorAction SilentlyContinue }
Start-Sleep -Seconds 1

Start-ScheduledTask -TaskName 'BlossomClinicIoTBridge' -ErrorAction SilentlyContinue
Write-Output 'Switched Blossom Clinic IoT bridge back to local mode (php artisan serve / port 8001).'
