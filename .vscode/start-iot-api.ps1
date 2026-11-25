$ErrorActionPreference = 'Stop'
$project = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$envPath = Join-Path $project '.env'
$php = Join-Path $project '.runtime\php-8.3.36\php.exe'
if (-not (Test-Path -LiteralPath $envPath) -or -not (Test-Path -LiteralPath $php)) { exit 0 }

$settings = Get-Content -LiteralPath $envPath -Raw
$apiBase = [regex]::Match($settings, '(?m)^CLINIC_API_BASE=["'']?(https?://[^\r\n"'']+)').Groups[1].Value
if (-not $apiBase) { exit 0 }
$uri = [Uri] $apiBase
if ($uri.Host -notin @('127.0.0.1', 'localhost') -or $uri.Port -eq 8000) { exit 0 }
$port = $uri.Port

$client = [System.Net.Sockets.TcpClient]::new()
try {
    $attempt = $client.BeginConnect('127.0.0.1', $port, $null, $null)
    if ($attempt.AsyncWaitHandle.WaitOne(350)) {
        try { $client.EndConnect($attempt); exit 0 }
        catch [System.Net.Sockets.SocketException] { }
    }
} finally { $client.Dispose() }

$runtime = Join-Path $project '.runtime'
New-Item -ItemType Directory -Force -Path $runtime | Out-Null
Start-Process -FilePath $php -ArgumentList @('artisan', 'serve', '--host=127.0.0.1', "--port=$port") `
    -WorkingDirectory $project -WindowStyle Hidden `
    -RedirectStandardOutput (Join-Path $runtime 'iot-api.stdout.log') `
    -RedirectStandardError (Join-Path $runtime 'iot-api.stderr.log')
Write-Output "Starting dedicated clinic IoT API on local port $port."
