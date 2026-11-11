<?php
namespace App\Support;

class BillplzSignature
{
    public static function valid(array $payload, string $key): bool
    {
        if ($key === '' || empty($payload['x_signature'])) return false;
        $signature = (string) $payload['x_signature'];
        unset($payload['x_signature']);
        $pieces = [];
        $flatten = function (string $prefix, mixed $value) use (&$flatten, &$pieces): void {
            if (is_array($value)) {
                foreach ($value as $name => $child) $flatten($prefix . (is_numeric($name) ? '' : $name), $child);
                return;
            }
            $pieces[] = $prefix . match (true) {
                is_bool($value) => $value ? 'true' : 'false',
                $value === null => '',
                default => (string) $value,
            };
        };
        foreach ($payload as $name => $value) $flatten((string) $name, $value);
        usort($pieces, 'strcasecmp');
        return hash_equals(hash_hmac('sha256', implode('|', $pieces), $key), $signature);
    }
}
