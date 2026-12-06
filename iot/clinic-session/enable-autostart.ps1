$ErrorActionPreference = 'Stop'
$user = [System.Security.Principal.WindowsIdentity]::GetCurrent().Name
$project = (Resolve-Path (Join-Path $PSScriptRoot '..\..')).Path
$python = (Resolve-Path (Join-Path $PSScriptRoot '.venv\Scripts\pythonw.exe')).Path
$service = (Resolve-Path (Join-Path $PSScriptRoot 'service.py')).Path
$action = New-ScheduledTaskAction -Execute $python -Argument ('-u "' + $service + '"') -WorkingDirectory $project
$trigger = New-ScheduledTaskTrigger -AtLogOn -User $user
$settings = New-ScheduledTaskSettingsSet -MultipleInstances IgnoreNew -RestartCount 3 -RestartInterval (New-TimeSpan -Minutes 1) -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries -StartWhenAvailable -ExecutionTimeLimit ([TimeSpan]::Zero)
Register-ScheduledTask -TaskName 'BlossomClinicIoTBridge' -Action $action -Trigger $trigger -Settings $settings -Description 'Reconnects Blossom Clinic ESP32-CAM and USB sensor station after Windows login.' -Force | Out-Null
Write-Output 'Blossom Clinic IoT bridge will start at your next Windows login.'
