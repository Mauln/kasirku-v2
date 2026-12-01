<?php

declare(strict_types=1);

use App\Models\AddOn;
use App\Models\AdminUser;
use App\Models\Feature;
use App\Models\Plan;
use App\Models\PlanFeature;
use Database\Seeders\AddOnSeeder;
use Database\Seeders\AdminSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\FeatureSeeder;
use Database\Seeders\PlanFeatureSeeder;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('creates all 7 Sub-Fase 0B core tables in mysql schema', function (): void {
    foreach ([
        'plans',
        'features',
        'plan_features',
        'add_ons',
        'admin_users',
        'admin_sessions',
        'partners',
    ] as $table) {
        expect(Schema::hasTable($table))->toBeTrue("Expected table {$table} to exist");
    }
});

it('seeds 6 plans, 21 features, 126 plan_features, 3 add-ons, and 1 admin idempotently', function (): void {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    expect(Plan::query()->count())->toBe(6);
    expect(Feature::query()->count())->toBe(21);
    expect(PlanFeature::query()->count())->toBe(126);
    expect(AddOn::query()->count())->toBe(3);
    expect(AdminUser::query()->where('role', 'super_admin')->count())->toBeGreaterThanOrEqual(1);

    $trial = Plan::query()->where('code', 'trial')->firstOrFail();
    expect($trial->is_trial_plan)->toBeTrue();
    expect($trial->max_pos)->toBe(999);
    expect($trial->trial_days)->toBe(14);

    $expectedEnabledCounts = [
        'trial' => 21,
        'starter_basic' => 9,
        'starter' => 14,
        'advance' => 18,
        'prime' => 20,
        'prime_plus' => 21,
    ];

    foreach ($expectedEnabledCounts as $planCode => $expectedEnabled) {
        $plan = Plan::query()->where('code', $planCode)->firstOrFail();
        $enabledCount = PlanFeature::query()
            ->where('plan_id', $plan->id)
            ->where('is_enabled', true)
            ->count();

        expect($enabledCount)->toBe($expectedEnabled, "Feature count mismatch for plan {$planCode}");
    }

    $admin = AdminUser::query()->where('role', 'super_admin')->firstOrFail();
    expect(Hash::check((string) env('SEED_ADMIN_PASSWORD', 'KasirkuDev#2026!'), $admin->password_hash))->toBeTrue();
});

it('supports running individual reference seeders without duplication', function (): void {
    $this->seed(PlanSeeder::class);
    $this->seed(FeatureSeeder::class);
    $this->seed(PlanFeatureSeeder::class);
    $this->seed(AddOnSeeder::class);
    $this->seed(AdminSeeder::class);

    $this->seed(PlanSeeder::class);
    $this->seed(FeatureSeeder::class);
    $this->seed(PlanFeatureSeeder::class);
    $this->seed(AddOnSeeder::class);
    $this->seed(AdminSeeder::class);

    expect(Plan::query()->count())->toBe(6);
    expect(Feature::query()->count())->toBe(21);
    expect(PlanFeature::query()->count())->toBe(126);
    expect(AddOn::query()->count())->toBe(3);
});
