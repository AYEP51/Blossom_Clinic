<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$runtime = $root . DIRECTORY_SEPARATOR . '.runtime';
$lock = fopen($runtime . DIRECTORY_SEPARATOR . 'clinic-scheduler.lock', 'c');
if (! $lock || ! flock($lock, LOCK_EX | LOCK_NB)) {
    exit(0);
}

chdir($root);
passthru(escapeshellarg(PHP_BINARY) . ' artisan schedule:work --no-ansi', $status);
flock($lock, LOCK_UN);
fclose($lock);
exit($status);
