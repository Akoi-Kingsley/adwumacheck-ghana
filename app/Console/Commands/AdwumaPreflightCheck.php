<?php

namespace App\Console\Commands;

use App\Http\Middleware\SecurityHeadersMiddleware;
use Illuminate\Console\Command;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class AdwumaPreflightCheck extends Command
{
    /**
     * @var string
     */
    protected $signature = 'adwuma:check {--strict : Fail if any production readiness check is incomplete even outside production}';

    /**
     * @var string
     */
    protected $description = 'Verify AdwumaCheck Ghana core health and production deployment readiness.';

    public function handle(): int
    {
        $failures = [];
        $prodWarnings = [];
        $isProduction = app()->environment('production') || (bool) $this->option('strict');

        // 1. Database Required Tables Check (MySQL / PostgreSQL / SQLite)
        $requiredTables = [
            'users',
            'artisan_profiles',
            'service_jobs',
            'escrow_transactions',
            'job_change_orders',
            'customer_addresses',
            'favorite_artisans',
            'worker_payouts',
        ];

        $missingTables = array_values(array_filter(
            $requiredTables,
            fn (string $table): bool => ! Schema::hasTable($table)
        ));

        if ($missingTables === []) {
            $this->info('[OK] Database migrations verified ('.count($requiredTables).' core tables present).');
        } else {
            $failures[] = 'Missing database tables: '.implode(', ', $missingTables);
            $this->error('[FAIL] Missing tables: '.implode(', ', $missingTables));
        }

        // 2. Private Proof Storage Writability Check
        $privateDisk = (string) config('adwuma.private_files_disk', 'private');
        $probeFile = 'preflight-check-'.uniqid().'.tmp';
        try {
            $written = Storage::disk($privateDisk)->put($probeFile, 'ok');
            if ($written && Storage::disk($privateDisk)->exists($probeFile)) {
                Storage::disk($privateDisk)->delete($probeFile);
                $this->info("[OK] Private storage disk '{$privateDisk}' is writable.");
            } else {
                $failures[] = "Private storage disk '{$privateDisk}' could not write probe file.";
                $this->error("[FAIL] Private storage disk '{$privateDisk}' is not writable.");
            }
        } catch (\Throwable $e) {
            $failures[] = "Private storage disk '{$privateDisk}' error: ".$e->getMessage();
            $this->error("[FAIL] Private storage disk '{$privateDisk}' error: ".$e->getMessage());
        }

        // 3. config/adwuma.php Integrity Check
        $corridors = config('adwuma.corridors', []);
        $trades = config('adwuma.trades', []);
        $tradesValid = count($trades) === 16 && collect($trades)->every(
            fn (array $t): bool => isset($t['starting_price_ghs'], $t['max_estimate_ghs'], $t['whats_included'], $t['common_faults'])
                && count($t['common_faults']) >= 4
        );

        if (count($corridors) === 5 && $tradesValid) {
            $this->info('[OK] config/adwuma.php integrity verified (5 regional hubs, 16 standardized trades).');
        } else {
            $failures[] = 'config/adwuma.php is missing required corridors or trade definitions.';
            $this->error('[FAIL] config/adwuma.php integrity check failed.');
        }

        // 4. Named Rate Limiters Check
        $requiredLimiters = ['auth-attempts', 'finish-code', 'arrival-pin', 'booking-actions'];
        $missingLimiters = array_values(array_filter(
            $requiredLimiters,
            fn (string $name): bool => RateLimiter::limiter($name) === null
        ));

        if ($missingLimiters === []) {
            $this->info('[OK] Named rate limiters verified ('.implode(', ', $requiredLimiters).').');
        } else {
            $failures[] = 'Missing rate limiters: '.implode(', ', $missingLimiters);
            $this->error('[FAIL] Missing rate limiters: '.implode(', ', $missingLimiters));
        }

        // 5. Security Headers Middleware Check
        $middleware = new SecurityHeadersMiddleware;
        $testResponse = $middleware->handle(Request::create('/'), fn () => new Response('ok', 200));
        $hasHeaders = $testResponse->headers->has('X-Frame-Options')
            && $testResponse->headers->has('X-Content-Type-Options')
            && $testResponse->headers->has('Referrer-Policy');

        if ($hasHeaders) {
            $this->info('[OK] SecurityHeadersMiddleware verified (X-Frame-Options, X-Content-Type-Options, Referrer-Policy).');
        } else {
            $failures[] = 'SecurityHeadersMiddleware did not set expected security headers.';
            $this->error('[FAIL] SecurityHeadersMiddleware header verification failed.');
        }

        // 6. Production Readiness Report
        $this->line('');
        $this->line('--- Production Readiness Report (APP_ENV='.app()->environment().') ---');

        // 6a. APP_DEBUG=false
        $debugEnabled = (bool) config('app.debug');
        if (! $debugEnabled) {
            $this->info('[OK] APP_DEBUG is false.');
        } else {
            $msg = 'APP_DEBUG is true (must be false in production).';
            $isProduction ? $failures[] = $msg : $prodWarnings[] = $msg;
            $isProduction ? $this->error('[FAIL] '.$msg) : $this->warn('[WARN] '.$msg);
        }

        // 6b. HTTPS Enforcement & APP_URL
        $appUrl = (string) config('app.url');
        if (str_starts_with(strtolower($appUrl), 'https://')) {
            $this->info("[OK] HTTPS APP_URL configured ({$appUrl}) with URL::forceScheme('https') in production.");
        } else {
            $msg = "APP_URL ({$appUrl}) is not HTTPS (production forces https scheme).";
            $isProduction ? $failures[] = $msg : $prodWarnings[] = $msg;
            $isProduction ? $this->error('[FAIL] '.$msg) : $this->warn('[WARN] '.$msg);
        }

        // 6c. Database Driver (MySQL / PostgreSQL for hosted production)
        $dbConnection = (string) config('database.default');
        $dbDriver = (string) config("database.connections.{$dbConnection}.driver");
        if (in_array($dbDriver, ['mysql', 'mariadb', 'pgsql'], true)) {
            $this->info("[OK] Hosted database driver configured ({$dbDriver}).");
        } else {
            $msg = "Database driver is '{$dbDriver}' (use mysql or pgsql in cloud production to avoid ephemeral SQLite wipes).";
            $isProduction ? $failures[] = $msg : $prodWarnings[] = $msg;
            $isProduction ? $this->error('[FAIL] '.$msg) : $this->warn('[WARN] '.$msg);
        }

        // 6d. Live Paystack Configuration
        $paystackPublic = trim((string) config('services.paystack.public_key', ''));
        $paystackSecret = trim((string) config('services.paystack.secret_key', ''));
        $paystackWebhook = trim((string) config('services.paystack.webhook_secret', ''));
        if ($paystackPublic !== '' && $paystackSecret !== '' && $paystackWebhook !== '') {
            $this->info('[OK] Live Paystack keys configured (public, secret, webhook).');
        } else {
            $msg = 'Paystack keys incomplete (set PAYSTACK_PUBLIC_KEY, PAYSTACK_SECRET_KEY, PAYSTACK_WEBHOOK_SECRET for live payments).';
            $isProduction ? $failures[] = $msg : $prodWarnings[] = $msg;
            $isProduction ? $this->error('[FAIL] '.$msg) : $this->warn('[WARN] '.$msg);
        }

        // 6e. Live Ghana SMS Gateway Configuration
        $smsDriver = strtolower((string) config('services.sms.driver', 'log'));
        $arkeselKey = trim((string) config('services.sms.arkesel.api_key', ''));
        if ($smsDriver === 'arkesel' && $arkeselKey !== '') {
            $this->info('[OK] Live Arkesel SMS driver configured.');
        } elseif ($smsDriver === 'hubtel' && trim((string) config('services.sms.hubtel.client_id', '')) !== '') {
            $this->info('[OK] Live Hubtel SMS driver configured.');
        } else {
            $msg = "SMS driver is '{$smsDriver}' (set SMS_DRIVER=arkesel and ARKESEL_API_KEY for live Ghana SMS).";
            $isProduction ? $failures[] = $msg : $prodWarnings[] = $msg;
            $isProduction ? $this->error('[FAIL] '.$msg) : $this->warn('[WARN] '.$msg);
        }

        // 6f. Live SMTP Mail Configuration
        $mailer = (string) config('mail.default');
        if (! in_array($mailer, ['log', 'array'], true)) {
            $this->info("[OK] Live mail driver configured ({$mailer}).");
        } else {
            $msg = "Mail driver is '{$mailer}' (set MAIL_MAILER=smtp for live email delivery).";
            $isProduction ? $failures[] = $msg : $prodWarnings[] = $msg;
            $isProduction ? $this->error('[FAIL] '.$msg) : $this->warn('[WARN] '.$msg);
        }

        if ($failures !== []) {
            $this->error('AdwumaCheck pre-flight check FAILED with '.count($failures).' issue(s).');

            return self::FAILURE;
        }

        if ($prodWarnings !== []) {
            $this->info('All AdwumaCheck Ghana core pre-flight checks PASSED ('.count($prodWarnings).' production env item(s) to set on cloud host).');
        } else {
            $this->info('All AdwumaCheck Ghana pre-flight checks PASSED (Production Ready).');
        }

        return self::SUCCESS;
    }
}
