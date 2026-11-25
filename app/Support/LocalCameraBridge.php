<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;

final class LocalCameraBridge
{
    public static function ensureRunning(Request $request): void
    {
        if (app()->runningUnitTests() || PHP_OS_FAMILY !== 'Windows' || ! app()->environment('local')
            || ! in_array($request->ip(), ['127.0.0.1', '::1'], true)) {
            return;
        }

        $url = (string) config('services.iot_camera.preview_url');
        $host = parse_url($url, PHP_URL_HOST);
        $port = parse_url($url, PHP_URL_PORT);
        if (! in_array($host, ['127.0.0.1', 'localhost'], true) || ! is_int($port)) {
            return;
        }

        $socket = @fsockopen('127.0.0.1', $port, $errorCode, $errorMessage, 0.2);
        if ($socket) {
            fclose($socket);
            return;
        }

        $attemptFile = base_path('.runtime/clinic-bridge-last-start');
        if (is_file($attemptFile) && time() - filemtime($attemptFile) < 20) {
            return;
        }
        @touch($attemptFile);

        $script = base_path('.vscode/start-bridge.ps1');
        if (! is_file($script)) {
            return;
        }

        try {
            $process = new Process(['powershell.exe', '-NoProfile', '-ExecutionPolicy', 'Bypass', '-File', $script]);
            $process->setTimeout(8);
            $process->run();
            if (! $process->isSuccessful()) {
                Log::warning('Local clinic camera bridge did not start.', ['exit' => $process->getExitCode()]);
            }
        } catch (\Throwable $error) {
            Log::warning('Local clinic camera bridge launch failed.', ['error' => $error->getMessage()]);
        }
    }
}
