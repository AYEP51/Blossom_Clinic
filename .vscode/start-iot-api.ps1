$ErrorActionPreference = 'Stop'
$project = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$envPath = Join-Path $project '.env'
$stationEnvPath = Join-Path $project '.env.iot'
if (Test-Path -LiteralPath $stationEnvPath) { $envPath = $stationEnvPath }
$php = Join-Path $project '.runtime\php-8.3.36\php.exe'
if (-not (Test-Path -LiteralPath $envPath) -or -not (Test-Path -LiteralPath $php)) { exit 0 }

$settings = Get-Content -LiteralPath $envPath -Raw
$apiBase = [regex]::Match($settings, '(?m)^CLINIC_API_BASE=["'']?(https?://[^\r\n"'']+)').Groups[1].Value
if (-not $apiBase) { $apiBase = 'http://127.0.0.1:8001' }
$uri = [Uri] $apiBase
if ($uri.Host -notin @('127.0.0.1', 'localhost') -or $uri.Port -eq 8000) { exit 0 }
$port = $uri.Port

# An existing artisan parent may still be starting its listener. Checking the
# port alone created multiple PHP servers when Windows was under heavy load.
$existing = Get-CimInstance Win32_Process -Filter "Name='php.exe'" -ErrorAction SilentlyContinue |
    Where-Object { $_.CommandLine -like "*$php*" -and (
        ($_.CommandLine -like '*artisan serve*' -and $_.CommandLine -like "*--port=$port*") -or
        ($_.CommandLine -like "*-S 127.0.0.1:$port *" -and $_.CommandLine -like '*Illuminate/Foundation/resources/server.php*')
    ) } |
    Select-Object -First 1
if ($existing) { exit 0 }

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
Start-Process -FilePath $php -ArgumentList @('-d', 'opcache.enable_cli=1', '-d', "opcache.cache_id=blossom-api-$port", '-S', "127.0.0.1:$port", '-t', '.', '../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php') `
    -WorkingDirectory (Join-Path $project 'public') -WindowStyle Hidden `
    -RedirectStandardOutput (Join-Path $runtime 'iot-api.stdout.log') `
    -RedirectStandardError (Join-Path $runtime 'iot-api.stderr.log')
Write-Output "Starting dedicated clinic IoT API on local port $port."
