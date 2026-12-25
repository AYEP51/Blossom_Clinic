<?php

namespace App\Support;

final class RouteIdCipher
{
    private const RAW_ID_BYTES = 8;
    private const NONCE_BYTES = 12;
    private const TAG_BYTES = 16;
    private const TOTAL_BYTES = 36; // 12 (nonce) + 8 (ciphertext) + 16 (GCM tag)

    public static function encode(string $scope, int|string $id): string
    {
        $numericId = (int) $id;
        if ($numericId <= 0) {
            throw new \InvalidArgumentException('Route ID must be a positive integer.');
        }

        $encKey = self::deriveKey('gcm-enc', $scope);
        $nonceKey = self::deriveKey('gcm-nonce', $scope);
        $plain = pack('J', $numericId);
        // Safe SIV-style deterministic AEAD nonce: same (scope, id) always maps to same nonce & plaintext.
        $nonce = substr(hash_hmac('sha256', "nonce:{$scope}:{$numericId}", $nonceKey, true), 0, self::NONCE_BYTES);

        $tag = '';
        $cipher = openssl_encrypt(
            $plain,
            'aes-256-gcm',
            $encKey,
            OPENSSL_RAW_DATA,
            $nonce,
            $tag,
            $scope,
            self::TAG_BYTES
        );
        if ($cipher === false || strlen($cipher) !== self::RAW_ID_BYTES || strlen($tag) !== self::TAG_BYTES) {
            throw new \RuntimeException('Unable to encrypt route identifier.');
        }

        return rtrim(strtr(base64_encode($nonce . $cipher . $tag), '+/', '-_'), '=');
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

        $nonce = substr($raw, 0, self::NONCE_BYTES);
        $cipher = substr($raw, self::NONCE_BYTES, self::RAW_ID_BYTES);
        $tag = substr($raw, self::NONCE_BYTES + self::RAW_ID_BYTES, self::TAG_BYTES);

        $encKey = self::deriveKey('gcm-enc', $scope);
        $plain = openssl_decrypt(
            $cipher,
            'aes-256-gcm',
            $encKey,
            OPENSSL_RAW_DATA,
            $nonce,
            $tag,
            $scope
        );
        if ($plain === false || strlen($plain) !== self::RAW_ID_BYTES) {
            return null;
        }

        $unpacked = unpack('Jid', $plain);
        $id = (int) ($unpacked['id'] ?? 0);
        if ($id <= 0) {
            return null;
        }

        // Re-verify deterministic nonce to reject forged/replayed nonces.
        $nonceKey = self::deriveKey('gcm-nonce', $scope);
        $expectedNonce = substr(hash_hmac('sha256', "nonce:{$scope}:{$id}", $nonceKey, true), 0, self::NONCE_BYTES);
        if (! hash_equals($expectedNonce, $nonce)) {
            return null;
        }

        return $id;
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
