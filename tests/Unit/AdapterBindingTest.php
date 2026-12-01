<?php

declare(strict_types=1);

use App\Contracts\EmailSender;
use App\Contracts\ErrorReporter;
use App\Contracts\KnowledgeBaseLinkProvider;
use App\Contracts\OtpSender;
use App\Contracts\PrinterDriver;
use App\Contracts\StatusPageLinkProvider;
use App\Contracts\StorageDriver;
use App\Contracts\SupportLinkProvider;
use App\Services\Adapters\Email\FakeEmailSender;
use App\Services\Adapters\Error\FakeErrorReporter;
use App\Services\Adapters\Link\FakeKnowledgeBaseLinkProvider;
use App\Services\Adapters\Link\FakeStatusPageLinkProvider;
use App\Services\Adapters\Link\FakeSupportLinkProvider;
use App\Services\Adapters\Otp\CompositeOtpSender;
use App\Services\Adapters\Otp\FakeOtpSender;
use App\Services\Adapters\Printer\FakePrinterDriver;
use App\Services\Adapters\Storage\FakeStorageDriver;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

uses(TestCase::class);

it('resolves all 8 contracts to fake adapters when configured with fake driver', function (): void {
    config([
        'services.otp.driver' => 'fake',
        'services.email.driver' => 'fake',
        'services.storage.driver' => 'fake',
        'services.error_tracker.driver' => 'fake',
        'services.support.chat_driver' => 'fake',
        'services.support.kb_driver' => 'fake',
        'services.support.status_driver' => 'fake',
        'services.printer.driver' => 'fake',
    ]);

    expect(app(OtpSender::class))->toBeInstanceOf(FakeOtpSender::class);
    expect(app(EmailSender::class))->toBeInstanceOf(FakeEmailSender::class);
    expect(app(StorageDriver::class))->toBeInstanceOf(FakeStorageDriver::class);
    expect(app(ErrorReporter::class))->toBeInstanceOf(FakeErrorReporter::class);
    expect(app(SupportLinkProvider::class))->toBeInstanceOf(FakeSupportLinkProvider::class);
    expect(app(KnowledgeBaseLinkProvider::class))->toBeInstanceOf(FakeKnowledgeBaseLinkProvider::class);
    expect(app(StatusPageLinkProvider::class))->toBeInstanceOf(FakeStatusPageLinkProvider::class);
    expect(app(PrinterDriver::class))->toBeInstanceOf(FakePrinterDriver::class);
});

it('executes fake adapters cleanly without hitting external network services', function (): void {
    $otp = new FakeOtpSender;
    expect($otp->send('08123456789', '123456', 'whatsapp'))->toBeTrue();
    expect($otp->sent())->toHaveCount(1);

    $email = new FakeEmailSender;
    expect($email->send('owner@example.test', 'Test Subject', 'Body'))->toBeTrue();
    expect($email->sent())->toHaveCount(1);

    $storage = new FakeStorageDriver;
    expect($storage->put('exports/sample.csv', 'col1,col2'))->toBeTrue();
    expect($storage->get('exports/sample.csv'))->toBe('col1,col2');
    expect($storage->url('exports/sample.csv'))->toBe('fake://storage/exports/sample.csv');
    expect($storage->delete('exports/sample.csv'))->toBeTrue();
    expect($storage->get('exports/sample.csv'))->toBeNull();

    $reporter = new FakeErrorReporter;
    $reporter->report(new RuntimeException('Simulated error'), ['module' => 'pos']);
    expect($reporter->reported())->toHaveCount(1);
    expect($reporter->reported()[0]['message'])->toBe('Simulated error');

    $printer = new FakePrinterDriver;
    expect($printer->print(['order_number' => 'INV-001'], '80mm'))->toBeTrue();
    expect($printer->testPrint())->toBeTrue();
    expect($printer->jobs())->toHaveCount(1);
    expect($printer->testPrintCount())->toBe(1);
});

it('switches composite otp sender to fallback channel and logs otp.fallback when primary fails', function (): void {
    Log::spy();

    $primary = new FakeOtpSender;
    $primary->failNext(true);
    $fallback = new FakeOtpSender;

    $composite = new CompositeOtpSender($primary, $fallback);
    $result = $composite->send('08120000111', '654321', 'whatsapp');

    expect($result)->toBeTrue();
    expect($primary->sent())->toHaveCount(0);
    expect($fallback->sent())->toHaveCount(1);
    expect($fallback->sent()[0]['channel'])->toBe('email');

    Log::shouldHaveReceived('warning')->atLeast()->once();
});

it('logs otp.fallback_failed when both primary and fallback otp senders fail', function (): void {
    Log::spy();

    $primary = new FakeOtpSender;
    $primary->failNext(true);
    $fallback = new FakeOtpSender;
    $fallback->failNext(true);

    $composite = new CompositeOtpSender($primary, $fallback);

    expect($composite->send('08120000111', '654321', 'whatsapp'))->toBeFalse();
    Log::shouldHaveReceived('error')->atLeast()->once();
});
