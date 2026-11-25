$ErrorActionPreference = 'Stop'
$project = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$python = Join-Path $project 'iot\clinic-session\.venv\Scripts\python.exe'
$wrapper = Join-Path $project 'iot\clinic-session\start-background.ps1'
$settings = Get-Content -LiteralPath (Join-Path $project '.env') -Raw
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

$arguments = '-NoProfile -ExecutionPolicy Bypass -File "' + $wrapper + '"'
Start-Process -FilePath 'powershell.exe' -ArgumentList $arguments -WorkingDirectory $project -WindowStyle Hidden
Write-Output "Starting clinic camera bridge on local port $previewPort..."
