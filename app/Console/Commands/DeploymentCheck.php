<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class DeploymentCheck extends Command
{
    protected $signature = 'clinic:deployment-check';
    protected $description = 'Check production configuration without changing clinic records or printing secrets';

    public function handle(): int
    {
        $checks = [
            'Production environment' => app()->environment('production'),
            'Debug disabled' => !config('app.debug'),
            'HTTPS application URL' => str_starts_with(config('app.url', ''), 'https://'),
            'Application encryption key configured' => filled(config('app.key')),
            'Secure session cookies' => config('session.secure') === true,
            'HTTP-only session cookies' => config('session.http_only') === true,
            'CORS origins restricted (no wildcard)' => ! in_array('*', config('cors.allowed_origins', []), true),
            'PostgreSQL database' => config('database.default') === 'pgsql',
            'Database TLS required' => in_array(config('database.connections.pgsql.sslmode'), ['require', 'verify-ca', 'verify-full'], true),
            'Scanner secret at least 32 characters' => strlen((string)config('services.clinic_scanner.token')) >= 32,
            'Explicit deployment mode' => in_array(config('deployment.mode'), ['fyp', 'clinical'], true),
            'Built frontend assets' => is_file(public_path('build/manifest.json')),
            'Vite development server disabled' => !is_file(public_path('hot')),
            'Supported Laravel version' => version_compare(app()->version(), '12.0.0', '>='),
        ];
        if (config('deployment.mode') !== 'fyp') {
            $checks['Real payment gateway credentials'] = filled(config('services.billplz.api_key')) && filled(config('services.billplz.collection_id')) && filled(config('services.billplz.signature_key'));
            $checks['Live payment gateway URL'] = rtrim(config('services.billplz.base_url', ''), '/') === 'https://www.billplz.com';
        } else {
            $this->warn('FYP mode: fictional records and simulated payments only. No real money is charged.');
        }
        foreach ($checks as $label => $passed) {
            $this->line(($passed ? '[PASS] ' : '[BLOCK] ').$label);
        }
        $this->warn('This does not certify deployment: also verify dependency audits, backups, mail delivery, HTTPS camera preview, USB reconnect and the full visit flow on the deployed domain.');
        return in_array(false, $checks, true) ? self::FAILURE : self::SUCCESS;
    }
}
