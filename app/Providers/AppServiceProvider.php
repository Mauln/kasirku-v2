<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\EmailSender;
use App\Contracts\ErrorReporter;
use App\Contracts\KnowledgeBaseLinkProvider;
use App\Contracts\OtpSender;
use App\Contracts\PrinterDriver;
use App\Contracts\StatusPageLinkProvider;
use App\Contracts\StorageDriver;
use App\Contracts\SupportLinkProvider;
use App\Services\Adapters\Email\FakeEmailSender;
use App\Services\Adapters\Email\LogEmailSender;
use App\Services\Adapters\Error\FakeErrorReporter;
use App\Services\Adapters\Error\LogErrorReporter;
use App\Services\Adapters\Link\FakeKnowledgeBaseLinkProvider;
use App\Services\Adapters\Link\FakeStatusPageLinkProvider;
use App\Services\Adapters\Link\FakeSupportLinkProvider;
use App\Services\Adapters\Link\InstatusLinkProvider;
use App\Services\Adapters\Link\MailtoLinkProvider;
use App\Services\Adapters\Link\StaticMarkdownLinkProvider;
use App\Services\Adapters\Otp\CompositeOtpSender;
use App\Services\Adapters\Otp\FakeOtpSender;
use App\Services\Adapters\Otp\LogOtpSender;
use App\Services\Adapters\Printer\CssPrintDriver;
use App\Services\Adapters\Printer\FakePrinterDriver;
use App\Services\Adapters\Printer\LogPrinterDriver;
use App\Services\Adapters\Storage\FakeStorageDriver;
use App\Services\Adapters\Storage\LocalStorageDriver;
use App\Services\Guard\ProductionGuardService;
use App\Services\Support\TenantContext;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(TenantContext::class);
        $this->registerAdapters();
    }

    public function boot(ProductionGuardService $guardService): void
    {
        if (config('services.guard.force_https', false)) {
            URL::forceScheme('https');
        }

        $this->configureRateLimiting();
        $guardService->enforceIfProduction();
    }

    private function configureRateLimiting(): void
    {
        RateLimiter::for('auth-login', function (Request $request): Limit {
            $email = strtolower(trim((string) $request->input('email', '')));

            return Limit::perMinute(5)->by($request->ip().'|'.$email);
        });

        RateLimiter::for('auth-register', function (Request $request): Limit {
            return Limit::perHour(3)->by((string) $request->ip());
        });

        RateLimiter::for('otp-request', function (Request $request): Limit {
            $target = (string) ($request->input('phone') ?? $request->session()->get('registration.phone', $request->ip()));

            return Limit::perMinutes(5, 3)->by(preg_replace('/[^0-9]/', '', $target) ?: (string) $request->ip());
        });

        RateLimiter::for('forgot-password', function (Request $request): Limit {
            $email = strtolower(trim((string) $request->input('email', '')));

            return Limit::perHour(3)->by($email !== '' ? $email : (string) $request->ip());
        });

        RateLimiter::for('admin-login', function (Request $request): Limit {
            return Limit::perMinute(5)->by((string) $request->ip());
        });

        RateLimiter::for('partial-route', function (Request $request): Limit {
            $key = $request->user()?->getAuthIdentifier() ?: $request->ip();

            return Limit::perMinute(60)->by((string) $key);
        });

        RateLimiter::for('global-search', function (Request $request): Limit {
            $key = $request->user('web')?->getAuthIdentifier() ?: $request->ip();

            return Limit::perMinute(60)->by((string) $key);
        });
    }

    private function registerAdapters(): void
    {
        $this->app->bind(OtpSender::class, function () {
            $driver = (string) config('services.otp.driver', 'log');

            return match ($driver) {
                'log' => new LogOtpSender,
                'fake' => new FakeOtpSender,
                'composite', 'fonnte' => new CompositeOtpSender(
                    new LogOtpSender,
                    new FakeOtpSender,
                ),
                default => throw new RuntimeException("Unsupported OTP driver: {$driver}"),
            };
        });

        $this->app->bind(EmailSender::class, function () {
            $driver = (string) config('services.email.driver', 'log');

            return match ($driver) {
                'fake' => new FakeEmailSender,
                'log', 'array', 'smtp', 'ses', 'postmark', 'mailpit' => new LogEmailSender,
                default => throw new RuntimeException("Unsupported Email driver: {$driver}"),
            };
        });

        $this->app->bind(StorageDriver::class, function () {
            $driver = (string) config('services.storage.driver', 'local');

            return match ($driver) {
                'fake' => new FakeStorageDriver,
                'local', 's3', 'r2', 'minio' => new LocalStorageDriver('local'),
                default => throw new RuntimeException("Unsupported Storage driver: {$driver}"),
            };
        });

        $this->app->bind(ErrorReporter::class, function () {
            $driver = (string) config('services.error_tracker.driver', 'log');

            return match ($driver) {
                'fake' => new FakeErrorReporter,
                'log', 'sentry', 'glitchtip' => new LogErrorReporter,
                default => throw new RuntimeException("Unsupported ErrorTracker driver: {$driver}"),
            };
        });

        $this->app->bind(SupportLinkProvider::class, function () {
            $driver = (string) config('services.support.chat_driver', 'mailto');

            return match ($driver) {
                'fake' => new FakeSupportLinkProvider,
                'mailto' => new MailtoLinkProvider((string) config('services.support.chat_url', 'mailto:support@kasirku.id')),
                default => throw new RuntimeException("Unsupported Support chat driver: {$driver}"),
            };
        });

        $this->app->bind(KnowledgeBaseLinkProvider::class, function () {
            $driver = (string) config('services.support.kb_driver', 'markdown');

            return match ($driver) {
                'fake' => new FakeKnowledgeBaseLinkProvider,
                'markdown' => new StaticMarkdownLinkProvider((string) config('services.support.kb_url', '/help')),
                default => throw new RuntimeException("Unsupported KB driver: {$driver}"),
            };
        });

        $this->app->bind(StatusPageLinkProvider::class, function () {
            $driver = (string) config('services.support.status_driver', 'instatus');

            return match ($driver) {
                'fake' => new FakeStatusPageLinkProvider,
                'instatus' => new InstatusLinkProvider((string) config('services.support.status_url', 'https://kasirku.instatus.com')),
                default => throw new RuntimeException("Unsupported Status page driver: {$driver}"),
            };
        });

        $this->app->bind(PrinterDriver::class, function () {
            $driver = (string) config('services.printer.driver', 'log');

            return match ($driver) {
                'fake' => new FakePrinterDriver,
                'log' => new LogPrinterDriver,
                'css', 'bluetooth' => new CssPrintDriver,
                default => throw new RuntimeException("Unsupported Printer driver: {$driver}"),
            };
        });
    }
}
