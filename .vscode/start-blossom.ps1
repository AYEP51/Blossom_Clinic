$ErrorActionPreference = 'Stop'
$project = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$php = Join-Path $project '.runtime\php-8.3.36\php.exe'
$bridgePython = Join-Path $project 'iot\clinic-session\.venv\Scripts\python.exe'
$bridgeWrapper = Join-Path $project 'iot\clinic-session\start-background.ps1'
$settings = Get-Content -LiteralPath (Join-Path $project '.env') -Raw
$previewPort = 8765
if ($settings -match '(?m)^IOT_PREVIEW_PORT=(\d+)\s*$') {
    $previewPort = [int] $Matches[1]
}

function Test-PreviewPort([int] $port) {
    $client = [System.Net.Sockets.TcpClient]::new()
    try {
        $connection = $client.BeginConnect('127.0.0.1', $port, $null, $null)
        if (-not $connection.AsyncWaitHandle.WaitOne(350)) { return $false }
        $client.EndConnect($connection)
        return $true
    } catch {
        return $false
    } finally {
        $client.Dispose()
    }
}

if (-not (Test-Path -LiteralPath $bridgePython)) {
    Write-Warning 'Clinic camera packages are missing. Follow iot/README.md to install the IoT Python environment.'
} elseif (-not (Test-PreviewPort $previewPort)) {
    $arguments = '-NoProfile -ExecutionPolicy Bypass -File "' + $bridgeWrapper + '"'
    Start-Process -FilePath 'powershell.exe' -ArgumentList $arguments -WorkingDirectory $project -WindowStyle Hidden
    Write-Output "Starting clinic camera bridge on local port $previewPort..."
} else {
    Write-Output "Clinic camera bridge already running on local port $previewPort."
}

& $php (Join-Path $PSScriptRoot 'start-blossom.php')
exit $LASTEXITCODE
