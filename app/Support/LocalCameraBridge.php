<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

final class LocalCameraBridge
{
    public static function ensureRunning(Request $request): void
    {
        if (app()->runningUnitTests() || PHP_OS_FAMILY !== 'Windows' || ! app()->environment('local')
            || ! in_array($request->ip(), ['127.0.0.1', '::1'], true)) {
            return;
        }

        if (\Illuminate\Support\Facades\Cache::get('clinic:local_bridge_ok')) {
            return;
        }

        $runtimeDir = base_path('.runtime');
        $attemptFile = $runtimeDir . DIRECTORY_SEPARATOR . 'clinic-bridge-last-start';
        if (is_file($attemptFile) && time() - filemtime($attemptFile) < 20) {
            return;
        }

        $previewPort = self::localPort((string) config('services.iot_camera.preview_url'));
        $apiPort = self::localApiPort();

        $bridgeUp = $previewPort ? self::portIsOpen('127.0.0.1', $previewPort) : true;
        $apiUp = $apiPort ? self::portIsOpen('127.0.0.1', $apiPort) : true;

        if ($bridgeUp && $apiUp) {
            \Illuminate\Support\Facades\Cache::put('clinic:local_bridge_ok', 1, 15);
            return;
        }

        if (! is_dir($runtimeDir)) {
            @mkdir($runtimeDir, 0775, true);
        }
        @touch($attemptFile);

        if (! $apiUp) {
            self::launchBackground(base_path('.vscode/start-iot-api.ps1'));
        }
        if (! $bridgeUp) {
            self::launchBackground(base_path('.vscode/start-bridge.ps1'));
        }
        self::launchBackground(base_path('.vscode/start-scheduler.ps1'));
    }

    private static function localPort(string $url): ?int
    {
        if ($url === '') {
            return null;
        }
        $host = parse_url($url, PHP_URL_HOST);
        $port = parse_url($url, PHP_URL_PORT);
        if (! in_array($host, ['127.0.0.1', 'localhost'], true) || ! is_int($port)) {
            return null;
        }
        return $port;
    }

    private static function localApiPort(): ?int
    {
        $apiBase = (string) env('CLINIC_API_BASE', '');
        $port = self::localPort($apiBase);
        if (! $port || $port === 8000) {
            return null;
        }
        return $port;
    }

    private static function portIsOpen(string $host, int $port): bool
    {
        $socket = @fsockopen($host, $port, $errorCode, $errorMessage, 0.05);
        if ($socket) {
            fclose($socket);
            return true;
        }
        return false;
    }

    private static function launchBackground(string $script): void
    {
        if (! is_file($script)) {
            return;
        }

        try {
            // Fire-and-forget launch on Windows so plain `php artisan serve` requests never block.
            $command = 'start "" /B powershell.exe -NoProfile -ExecutionPolicy Bypass -WindowStyle Hidden -File ' . escapeshellarg($script) . ' > NUL 2>&1';
            $handle = @popen($command, 'r');
            if ($handle !== false) {
                @pclose($handle);
            }
        } catch (\Throwable $error) {
            Log::warning('Local clinic background helper launch failed.', ['script' => $script, 'error' => $error->getMessage()]);
        }
    }
}
