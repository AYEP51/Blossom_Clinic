$ErrorActionPreference = 'Continue'
$logs = Join-Path $PSScriptRoot 'logs'
New-Item -ItemType Directory -Force -Path $logs | Out-Null
$logFile = Join-Path $logs 'bridge.log'
& (Join-Path $PSScriptRoot '..\..\.vscode\start-iot-api.ps1')
while ($true) {
    Add-Content -LiteralPath $logFile -Value "$(Get-Date -Format o) Starting Blossom Clinic camera bridge."
    & (Join-Path $PSScriptRoot 'start-clinic-iot.ps1') *>> $logFile
    $bridgeExit = $LASTEXITCODE
    Add-Content -LiteralPath $logFile -Value "$(Get-Date -Format o) Camera bridge exited with code $bridgeExit; restarting in 5 seconds."
    Start-Sleep -Seconds 5
}
