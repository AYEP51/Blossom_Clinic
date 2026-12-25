<?php

namespace App\Services;

use Google\Client;
use Google\Service\Gmail;
use Google\Service\Gmail\Message;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Mime\Email;

class GoogleClinicMail
{
    private const PROVIDER = 'gmail_sender';
    private const LOCAL_PATH = 'private/gmail-sender.enc';

    public function client(): Client
    {
        $c = new Client();
        $c->setClientId(config('services.gmail.client_id'));
        $c->setClientSecret(config('services.gmail.client_secret'));
        $c->setRedirectUri(config('services.gmail.redirect'));
        $c->addScope(Gmail::GMAIL_SEND);
        $c->setAccessType('offline');
        $c->setPrompt('consent');

        return $c;
    }

    private function tableReady(): bool
    {
        try {
            return Schema::hasTable('clinic_mail_tokens');
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function decryptToken(?string $payload): ?array
    {
        if (! is_string($payload) || trim($payload) === '') {
            return null;
        }

        try {
            $decoded = json_decode(Crypt::decryptString($payload), true);

            return is_array($decoded) ? $decoded : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function persistToDatabase(array $token): void
    {
        $encrypted = Crypt::encryptString(json_encode($token));

        DB::table('clinic_mail_tokens')->upsert(
            [[
                'provider' => self::PROVIDER,
                'sender_email' => (string) config('services.gmail.from'),
                'encrypted_token' => $encrypted,
                'created_at' => now(),
                'updated_at' => now(),
            ]],
            ['provider'],
            ['sender_email', 'encrypted_token', 'updated_at']
        );
    }

    private function loadToken(): ?array
    {
        if ($this->tableReady()) {
            try {
                $payload = DB::table('clinic_mail_tokens')
                    ->where('provider', self::PROVIDER)
                    ->value('encrypted_token');
                $token = $this->decryptToken(is_string($payload) ? $payload : null);
                if ($token !== null) {
                    return $token;
                }
            } catch (\Throwable $e) {
                // Fall back to local disk below if database read fails.
            }
        }

        try {
            if (Storage::disk('local')->exists(self::LOCAL_PATH)) {
                $token = $this->decryptToken(Storage::disk('local')->get(self::LOCAL_PATH));
                if ($token !== null) {
                    if ($this->tableReady()) {
                        try {
                            $this->persistToDatabase($token);
                        } catch (\Throwable $e) {
                            // Best-effort sync from local disk to database.
                        }
                    }

                    return $token;
                }
            }
        } catch (\Throwable $e) {
            return null;
        }

        return null;
    }

    public function connected(): bool
    {
        return $this->loadToken() !== null;
    }

    public function save(array $token): void
    {
        $encrypted = Crypt::encryptString(json_encode($token));

        if ($this->tableReady()) {
            DB::table('clinic_mail_tokens')->upsert(
                [[
                    'provider' => self::PROVIDER,
                    'sender_email' => (string) config('services.gmail.from'),
                    'encrypted_token' => $encrypted,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]],
                ['provider'],
                ['sender_email', 'encrypted_token', 'updated_at']
            );
        }

        try {
            Storage::disk('local')->put(self::LOCAL_PATH, $encrypted);
        } catch (\Throwable $e) {
            // Read-only or ephemeral filesystem is fine once persisted to database.
        }
    }

    public function send(string $to, string $subject, string $body): void
    {
        $token = $this->loadToken();
        if (! $token) {
            throw new \RuntimeException('Connect the clinic Gmail sender in Account settings first.');
        }

        $c = $this->client();
        $c->setAccessToken($token);

        if ($c->isAccessTokenExpired()) {
            $refreshToken = (string) ($token['refresh_token'] ?? '');
            if ($refreshToken === '') {
                throw new \RuntimeException('Reconnect the clinic Gmail sender.');
            }

            $fresh = $c->fetchAccessTokenWithRefreshToken($refreshToken);
            if (isset($fresh['error']) || empty($fresh['access_token'])) {
                throw new \RuntimeException('Reconnect the clinic Gmail sender.');
            }

            $merged = array_merge($token, $fresh);
            $this->save($merged);
            $c->setAccessToken($merged);
        }

        $email = (new Email())
            ->from(config('services.gmail.from'))
            ->to($to)
            ->subject($subject)
            ->text($body);

        $message = new Message();
        $message->setRaw(rtrim(strtr(base64_encode($email->toString()), '+/', '-_'), '='));
        (new Gmail($c))->users_messages->send('me', $message);
    }
}
