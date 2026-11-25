$ErrorActionPreference = 'Stop'
$user = [System.Security.Principal.WindowsIdentity]::GetCurrent().Name
$wrapper = (Resolve-Path (Join-Path $PSScriptRoot 'start-background.ps1')).Path
$arguments = '-NoProfile -WindowStyle Hidden -ExecutionPolicy Bypass -File "' + $wrapper + '"'
$action = New-ScheduledTaskAction -Execute 'powershell.exe' -Argument $arguments
$trigger = New-ScheduledTaskTrigger -AtLogOn -User $user
$settings = New-ScheduledTaskSettingsSet -MultipleInstances IgnoreNew -RestartCount 3 -RestartInterval (New-TimeSpan -Minutes 1) -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries -StartWhenAvailable
Register-ScheduledTask -TaskName 'BlossomClinicIoTBridge' -Action $action -Trigger $trigger -Settings $settings -Description 'Reconnects Blossom Clinic ESP32-CAM and USB sensor station after Windows login.' -Force | Out-Null
Write-Output 'Blossom Clinic IoT bridge will start at your next Windows login. Start it now with start-clinic-iot.ps1.'
