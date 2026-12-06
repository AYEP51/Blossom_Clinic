<?php

declare(strict_types=1);

// VS Code's build shortcut should reuse an existing clinic server instead of
// starting another PHP process on the same port.
$root = dirname(__DIR__);
$url = 'http://127.0.0.1:8000/';
$host = '127.0.0.1';
$port = 8000;

if (! is_file($root . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php')) {
    fwrite(STDERR, "Composer dependencies are missing. Run composer install first.\n");
    exit(1);
}

if (! is_file($root . DIRECTORY_SEPARATOR . '.env')) {
    fwrite(STDERR, "The .env file is missing. Set up the Laravel environment first.\n");
    exit(1);
}

// Each worktree can choose its own local port without changing the main site.
$envText = (string) file_get_contents($root . DIRECTORY_SEPARATOR . '.env');
if (preg_match('/^BLOSSOM_LOCAL_PORT=(\d{2,5})\s*$/m', $envText, $matches)) {
    $port = (int) $matches[1];
    $url = sprintf('http://127.0.0.1:%d/', $port);
}

function portIsOpen(string $host, int $port): bool
{
    $socket = @fsockopen($host, $port, $errorCode, $errorMessage, 0.5);

    if ($socket === false) {
        return false;
    }

    fclose($socket);

    return true;
}

if (portIsOpen($host, $port)) {
    echo "A local server is already using {$url}\n";
    echo "Ctrl+click the address above to open it in your browser.\n";
    exit(0);
}

echo "Starting Blossom Clinic with PHP " . PHP_VERSION . "...\n";
echo "Ctrl+click {$url} when Laravel says the server is running.\n";
chdir($root . DIRECTORY_SEPARATOR . 'public');
// Isolate Windows opcode caches so the website and IoT workers cannot contend.
passthru(escapeshellarg(PHP_BINARY) . ' -d opcache.enable_cli=1 -d opcache.cache_id=blossom-site-' . $port . ' -S ' . $host . ':' . $port
    . ' -t . ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php', $exitCode);
exit($exitCode);
