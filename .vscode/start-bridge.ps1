$ErrorActionPreference = 'Stop'
$project = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$python = Join-Path $project 'iot\clinic-session\.venv\Scripts\python.exe'
$service = Join-Path $project 'iot\clinic-session\service.py'
$stationSettings = Join-Path $project '.env.iot'
$developmentSettings = Join-Path $project '.env'
$settings = if (Test-Path -LiteralPath $stationSettings) {
    Get-Content -LiteralPath $stationSettings -Raw
} elseif (Test-Path -LiteralPath $developmentSettings) {
    Get-Content -LiteralPath $developmentSettings -Raw
} else { '' }
$previewPort = 8765
if ($settings -match '(?m)^IOT_PREVIEW_PORT=(\d+)\s*$') {
    $previewPort = [int] $Matches[1]
}

$client = [System.Net.Sockets.TcpClient]::new()
try {
    $attempt = $client.BeginConnect('127.0.0.1', $previewPort, $null, $null)
    if ($attempt.AsyncWaitHandle.WaitOne(350)) {
        try {
            $client.EndConnect($attempt)
            Write-Output "Clinic camera bridge already running on local port $previewPort."
            exit 0
        } catch [System.Net.Sockets.SocketException] { }
    }
} finally {
    $client.Dispose()
}

if (-not (Test-Path -LiteralPath $python)) {
    Write-Warning 'Clinic camera packages are missing. Follow iot/README.md to install the IoT Python environment.'
    exit 1
}

$existing = Get-CimInstance Win32_Process | Where-Object {
    $_.Name -match '^pythonw?\.exe$' -and $_.CommandLine -like "*$service*"
}
if ($existing) {
    Write-Output 'Clinic camera service is already starting or running.'
    exit 0
}

$arguments = '-u "' + $service + '"'
Start-Process -FilePath $python -ArgumentList $arguments -WorkingDirectory $project -WindowStyle Hidden
Write-Output "Starting clinic camera bridge on local port $previewPort..."
