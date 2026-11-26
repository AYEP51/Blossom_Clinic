$ErrorActionPreference = 'Stop'
$project = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$php = Join-Path $project '.runtime\php-8.3.36\php.exe'
$worker = Join-Path $PSScriptRoot 'schedule-worker.php'
$runtime = Join-Path $project '.runtime'
if (-not (Test-Path -LiteralPath $php)) { exit 0 }

Start-Process -FilePath $php -ArgumentList ('"' + $worker + '"') `
    -WorkingDirectory $project -WindowStyle Hidden `
    -RedirectStandardOutput (Join-Path $runtime 'scheduler.stdout.log') `
    -RedirectStandardError (Join-Path $runtime 'scheduler.stderr.log')
