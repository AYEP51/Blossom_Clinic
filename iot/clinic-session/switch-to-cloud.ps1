param(
    [Parameter(Mandatory = $false)][string]$AppUrl,
    [Parameter(Mandatory = $false)][string]$ScannerToken,
    [Parameter(Mandatory = $false)][string]$CameraStreamUrl
)

$ErrorActionPreference = 'Stop'
$here = Split-Path -Parent $MyInvocation.MyCommand.Path
$root = (Resolve-Path (Join-Path $here '..\..')).Path
$envPath = Join-Path $root '.env'
$iotEnvPath = Join-Path $root '.env.iot'

if (-not $AppUrl) {
    $AppUrl = Read-Host 'Enter your deployed Laravel Cloud HTTPS URL (e.g. https://blossom-clinic.laravel.cloud)'
}
$AppUrl = $AppUrl.Trim().TrimEnd('/')
if (-not $AppUrl.StartsWith('https://')) {
    throw 'AppUrl must start with https:// (required for deployed clinic IoT security).'
}

function Read-EnvValue([string]$file, [string]$key) {
    if (-not (Test-Path -LiteralPath $file)) { return '' }
    $content = Get-Content -LiteralPath $file -Raw
    $m = [regex]::Match($content, "(?m)^$key=(.+)$")
    if (-not $m.Success) { return '' }
    return $m.Groups[1].Value.Trim().Trim('"').Trim("'")
}

if (-not $ScannerToken) { $ScannerToken = Read-EnvValue $envPath 'CLINIC_SCANNER_TOKEN' }
if (-not $CameraStreamUrl) { $CameraStreamUrl = Read-EnvValue $envPath 'IOT_CAMERA_STREAM_URL' }
$previewPort = Read-EnvValue $envPath 'IOT_PREVIEW_PORT'
if (-not $previewPort) { $previewPort = '8765' }
$sensorPort = Read-EnvValue $envPath 'IOT_SENSOR_PORT'

if (-not $ScannerToken) {
    throw 'CLINIC_SCANNER_TOKEN not found. Pass -ScannerToken or set it in .env first.'
}
if (-not $CameraStreamUrl) {
    throw 'IOT_CAMERA_STREAM_URL not found. Pass -CameraStreamUrl or set it in .env first.'
}

$lines = @(
    '# Auto-generated reception-only config (no DB password or APP_KEY).'
    "CLINIC_API_BASE=`"$AppUrl/api/clinic`""
    "APP_URL=`"$AppUrl`""
    "IOT_PREVIEW_ALLOWED_ORIGIN=`"$AppUrl`""
    "CLINIC_SCANNER_TOKEN=`"$ScannerToken`""
    "IOT_CAMERA_STREAM_URL=`"$CameraStreamUrl`""
    "IOT_PREVIEW_PORT=$previewPort"
    "IOT_SENSOR_PORT=$sensorPort"
)
Set-Content -LiteralPath $iotEnvPath -Value ($lines -join "`r`n") -Encoding UTF8
Write-Output "Saved reception config: $iotEnvPath"

# Register Windows Logon auto-start (no VS Code needed ever again).
& (Join-Path $here 'enable-autostart.ps1')

# Stop any stray or old bridge processes so only the new cloud-pointed task runs.
Get-CimInstance Win32_Process -Filter "Name='python.exe' OR Name='pythonw.exe'" -ErrorAction SilentlyContinue |
    Where-Object { $_.CommandLine -like '*iot\clinic-session\bridge.py*' -or $_.CommandLine -like '*iot\clinic-session\service.py*' } |
    ForEach-Object { Stop-Process -Id $_.ProcessId -Force -ErrorAction SilentlyContinue }
Start-Sleep -Seconds 1

Start-ScheduledTask -TaskName 'BlossomClinicIoTBridge'
Write-Output 'Restarted Windows auto-start task: BlossomClinicIoTBridge'

# Quick verification against the deployed Laravel Cloud API.
try {
    $res = Invoke-RestMethod -Uri "$AppUrl/api/clinic/station/status" -Headers @{ 'X-Clinic-Scanner-Key' = $ScannerToken; Accept = 'application/json' } -TimeoutSec 10
    Write-Output "[PASS] Connected to Laravel Cloud API: $AppUrl (station status: $($res.status))"
} catch {
    Write-Warning "Could not reach $AppUrl/api/clinic/station/status yet: $($_.Exception.Message)"
}
