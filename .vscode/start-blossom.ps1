$ErrorActionPreference = 'Stop'
$project = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$php = Join-Path $project '.runtime\php-8.3.36\php.exe'
& (Join-Path $PSScriptRoot 'start-iot-api.ps1')
& (Join-Path $PSScriptRoot 'start-bridge.ps1')
& (Join-Path $PSScriptRoot 'start-scheduler.ps1')

& $php (Join-Path $PSScriptRoot 'start-blossom.php')
exit $LASTEXITCODE
