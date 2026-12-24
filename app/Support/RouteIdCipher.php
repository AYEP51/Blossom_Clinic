<?php

namespace App\Support;

final class RouteIdCipher
{
    private const RAW_ID_BYTES = 8;
    private const CIPHER_BYTES = 16;
    private const MAC_BYTES = 8;
    private const TOTAL_BYTES = 24;

    public static function encode(string $scope, int|string $id): string
    {
        $numericId = (int) $id;
        if ($numericId <= 0) {
            throw new \InvalidArgumentException('Route ID must be a positive integer.');
        }

        $encKey = self::deriveKey('enc', $scope);
        $macKey = self::deriveKey('mac', $scope);
        $plain = pack('J', $numericId);

        $cipher = openssl_encrypt($plain, 'aes-256-ecb', $encKey, OPENSSL_RAW_DATA);
        if ($cipher === false || strlen($cipher) !== self::CIPHER_BYTES) {
            throw new \RuntimeException('Unable to encrypt route identifier.');
        }

        $mac = substr(hash_hmac('sha256', "{$scope}|{$cipher}", $macKey, true), 0, self::MAC_BYTES);

        return rtrim(strtr(base64_encode($cipher . $mac), '+/', '-_'), '=');
    }

    public static function decode(string $scope, string $token): ?int
    {
        $token = trim($token);
        if ($token === '' || ctype_digit($token)) {
            return null;
        }

        if (! preg_match('/^[A-Za-z0-9\-_]+$/', $token)) {
            return null;
        }

        $padded = str_pad(strtr($token, '-_', '+/'), strlen($token) + ((4 - strlen($token) % 4) % 4), '=');
        $raw = base64_decode($padded, true);
        if ($raw === false || strlen($raw) !== self::TOTAL_BYTES) {
            return null;
        }

        $cipher = substr($raw, 0, self::CIPHER_BYTES);
        $mac = substr($raw, self::CIPHER_BYTES, self::MAC_BYTES);

        $macKey = self::deriveKey('mac', $scope);
        $expectedMac = substr(hash_hmac('sha256', "{$scope}|{$cipher}", $macKey, true), 0, self::MAC_BYTES);
        if (! hash_equals($expectedMac, $mac)) {
            return null;
        }

        $encKey = self::deriveKey('enc', $scope);
        $plain = openssl_decrypt($cipher, 'aes-256-ecb', $encKey, OPENSSL_RAW_DATA);
        if ($plain === false || strlen($plain) !== self::RAW_ID_BYTES) {
            return null;
        }

        $unpacked = unpack('Jid', $plain);
        $id = $unpacked['id'] ?? 0;

        return $id > 0 ? (int) $id : null;
    }

    private static function deriveKey(string $purpose, string $scope): string
    {
        $appKey = (string) config('app.key');
        if (str_starts_with($appKey, 'base64:')) {
            $decoded = base64_decode(substr($appKey, 7), true);
            $master = $decoded !== false ? $decoded : $appKey;
        } else {
            $master = $appKey;
        }

        return hash_hmac('sha256', "{$purpose}:{$scope}", $master, true);
    }
}
