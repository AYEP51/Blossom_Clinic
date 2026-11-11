$ErrorActionPreference = 'Continue'
$logs = Join-Path $PSScriptRoot 'logs'
New-Item -ItemType Directory -Force -Path $logs | Out-Null
$logFile = Join-Path $logs 'bridge.log'
& (Join-Path $PSScriptRoot 'start-clinic-iot.ps1') *>> $logFile
