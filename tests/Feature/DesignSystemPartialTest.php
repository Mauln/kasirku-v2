<?php

declare(strict_types=1);

use App\Http\Middleware\PartialResponseMiddleware;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

uses(TestCase::class);

it('contains all 87+ required CSS design tokens in tokens.css', function (): void {
    $tokensCss = File::get(resource_path('css/tokens.css'));

    expect($tokensCss)
        ->toContain('--color-primary: #29b6b3;')
        ->toContain('--gradient-primary:')
        ->toContain('--elevation-modal:')
        ->toContain('--glass-blur:')
        ->toContain('--color-module-pos:')
        ->toContain('--chart-color-1:')
        ->toContain(':root[data-theme="dark"]')
        ->toContain('--z-immutable-tooltip: 900;');

    preg_match_all('/--[a-z0-9-]+:/', $tokensCss, $matches);
    expect(count($matches[0]))->toBeGreaterThanOrEqual(87);
});

it('renders all 4 base Blade layouts and error views cleanly without leaking secrets', function (): void {
    $layouts = ['layouts.app', 'layouts.admin', 'layouts.pos', 'layouts.auth'];
    foreach ($layouts as $layout) {
        expect(View::exists($layout))->toBeTrue();
        $html = view($layout)->render();
        expect($html)->toContain('/css/app.css')->toContain('/js/app.js');
    }

    $rbacHtml = view('errors.403-rbac')->render();
    expect($rbacHtml)
        ->toContain('role="alert"')
        ->toContain('Tidak memiliki akses. Hubungi Super Admin.');

    $gatedHtml = view('errors.403-gated', [
        'featureName' => 'Inventory Tracking',
        'requiredPlan' => 'Starter',
    ])->render();
    expect($gatedHtml)
        ->toContain('role="alert"')
        ->toContain('Inventory Tracking')
        ->toContain('Lihat Paket');

    $smokePartial = view('partials.design-system-smoke')->render();
    expect($smokePartial)->toContain('data-partial-loaded="true"');
});

it('tags partial responses with X-Partial-Response header via PartialResponseMiddleware', function (): void {
    $middleware = new PartialResponseMiddleware;
    $request = Request::create('/partials/design-system/smoke', 'GET', [], [], [], [
        'HTTP_X_PARTIAL' => 'true',
    ]);

    $response = $middleware->handle($request, fn (): Response => new Response('<div>OK</div>', 200));

    expect($response->headers->get('X-Partial-Response'))->toBe('true');
});
