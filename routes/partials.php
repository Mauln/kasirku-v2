<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

Route::middleware(['partial', 'throttle:partial-route'])->group(function (): void {
    Route::get('/partials/design-system/smoke', fn () => view('partials.design-system-smoke'))
        ->name('partials.design-system-smoke');
});
