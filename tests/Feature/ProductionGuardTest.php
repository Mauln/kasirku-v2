<?php

declare(strict_types=1);

use App\Exceptions\ProductionGuardException;
use App\Services\Guard\ProductionGuardService;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

uses(TestCase::class);

function applyValidProductionConfig(): void
{
    config([
        'app.env' => 'production',
        'app.debug' => false,
        'app.url' => 'https://kasirku.id',
        'services.otp.driver' => 'fonnte',
        'services.otp.fonnte.token' => 'test-fonnte-token',
        'services.otp.fonnte.url' => 'https://api.fonnte.com/send',
        'mail.default' => 'ses',
        'telescope.enabled' => false,
        'services.guard.telescope_enabled' => false,
        'session.driver' => 'redis',
        'queue.default' => 'redis',
        'services.storage.driver' => 'local',
        'services.error_tracker.driver' => 'log',
        'services.guard.force_https' => true,
        'services.guard.enforced' => true,
    ]);
}

it('passes all 8 production guard rules when configuration is hardened', function (): void {
    applyValidProductionConfig();

    $service = app(ProductionGuardService::class);
    expect($service->evaluate())->toBe([]);

    $this->artisan('app:check-production')
        ->expectsOutputToContain('[GUARD PASS]')
        ->assertSuccessful();
});

it('detects rule #1 through #8 violations individually with masked values', function (array $override, int $expectedRule): void {
    applyValidProductionConfig();
    config($override);

    $service = app(ProductionGuardService::class);
    $violations = $service->evaluate();

    $rules = array_column($violations, 'rule');
    expect($rules)->toContain($expectedRule);

    Log::spy();
    $service->recordFailure($violations);
    Log::shouldHaveReceived('critical')->once();

    $this->artisan('app:check-production')
        ->expectsOutputToContain("[GUARD FAIL #{$expectedRule}]")
        ->assertFailed();
})->with([
    'Rule 1: OTP_DRIVER log' => [['services.otp.driver' => 'log'], 1],
    'Rule 1: OTP_DRIVER fake' => [['services.otp.driver' => 'fake'], 1],
    'Rule 2: MAIL_MAILER log' => [['mail.default' => 'log'], 2],
    'Rule 2: MAIL_MAILER array' => [['mail.default' => 'array'], 2],
    'Rule 3: APP_DEBUG true' => [['app.debug' => true], 3],
    'Rule 4: TELESCOPE_ENABLED true' => [['telescope.enabled' => true], 4],
    'Rule 5: SESSION_DRIVER database' => [['session.driver' => 'database'], 5],
    'Rule 6: QUEUE_CONNECTION sync' => [['queue.default' => 'sync'], 6],
    'Rule 7: empty FONNTE_TOKEN' => [['services.otp.driver' => 'fonnte', 'services.otp.fonnte.token' => ''], 7],
    'Rule 7: empty SENTRY_LARAVEL_DSN' => [['services.error_tracker.driver' => 'sentry', 'services.error_tracker.dsn' => ''], 7],
    'Rule 8: APP_URL non-https' => [['app.url' => 'http://kasirku.id'], 8],
    'Rule 8: FORCE_HTTPS false' => [['services.guard.force_https' => false], 8],
]);

it('throws ProductionGuardException when enforced in production environment', function (): void {
    applyValidProductionConfig();
    config(['app.debug' => true]);

    app()->detectEnvironment(static fn (): string => 'production');

    expect(static fn () => app(ProductionGuardService::class)->enforceIfProduction())
        ->toThrow(ProductionGuardException::class);
});
