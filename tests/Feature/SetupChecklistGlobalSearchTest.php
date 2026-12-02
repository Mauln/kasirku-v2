<?php

declare(strict_types=1);

use App\Models\AuditLog;
use App\Models\Outlet;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Setup\SetupChecklistService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function (): void {
    Cache::flush();

    foreach ([
        'Illuminate\\Foundation\\Http\\Middleware\\ValidateCsrfToken',
        'Illuminate\\Foundation\\Http\\Middleware\\VerifyCsrfToken',
        'Illuminate\\Foundation\\Http\\Middleware\\PreventRequestForgery',
    ] as $csrfMiddleware) {
        if (class_exists($csrfMiddleware)) {
            $this->withoutMiddleware($csrfMiddleware);
        }
    }
});

function seedOnboardedMerchantFor1C(string $slug, string $role = 'owner'): array
{
    $tenant = Tenant::query()->create([
        'name' => 'Usaha '.ucfirst($slug),
        'slug' => $slug,
        'phone' => '081234567890',
        'email' => "owner@{$slug}.test",
        'status' => 'trial',
        'trial_ends_at' => now()->addDays(14),
        'setup_step' => 1,
    ]);

    $owner = User::withoutGlobalScopes()->create([
        'tenant_id' => $tenant->id,
        'name' => 'Owner '.ucfirst($slug),
        'email' => "owner@{$slug}.test",
        'password_hash' => Hash::make('Rahasia#2026'),
        'role' => 'owner',
        'is_active' => true,
        'onboarding_step' => 4,
        'onboarding_completed_at' => now(),
    ]);
    $tenant->forceFill(['owner_user_id' => $owner->id])->save();

    Outlet::withoutGlobalScopes()->create([
        'tenant_id' => $tenant->id,
        'code' => 'OUT-01',
        'name' => 'Outlet Utama '.ucfirst($slug),
        'address' => 'Jl. Mawar No. 1',
        'province' => 'Bali',
        'city' => 'Kota Denpasar',
        'district' => 'Denpasar Selatan',
        'timezone' => 'Asia/Makassar',
        'is_active' => true,
    ]);

    $actor = $owner;
    if ($role !== 'owner') {
        $actor = User::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'name' => ucfirst($role).' '.ucfirst($slug),
            'email' => "{$role}@{$slug}.test",
            'password_hash' => Hash::make('Rahasia#2026'),
            'role' => $role,
            'is_active' => true,
            'onboarding_step' => 4,
            'onboarding_completed_at' => now(),
        ]);
    }

    return [$tenant, $owner, $actor];
}

function ensureSearchDomainTables(): void
{
    if (! Schema::hasTable('products')) {
        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->uuid('tenant_id');
            $table->string('name');
            $table->string('sku')->nullable();
            $table->string('barcode')->nullable();
            $table->timestamp('deleted_at')->nullable();
        });
    }

    if (! Schema::hasTable('customers')) {
        Schema::create('customers', function (Blueprint $table): void {
            $table->id();
            $table->uuid('tenant_id');
            $table->string('name');
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->timestamp('deleted_at')->nullable();
        });
    }

    if (! Schema::hasTable('orders')) {
        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            $table->uuid('tenant_id');
            $table->string('order_number');
            $table->string('customer_name')->nullable();
            $table->string('status')->default('paid');
        });
    }

    if (! Schema::hasTable('purchase_orders')) {
        Schema::create('purchase_orders', function (Blueprint $table): void {
            $table->id();
            $table->uuid('tenant_id');
            $table->string('po_number');
            $table->string('notes')->nullable();
            $table->string('status')->default('ordered');
        });
    }

    if (! Schema::hasTable('suppliers')) {
        Schema::create('suppliers', function (Blueprint $table): void {
            $table->id();
            $table->uuid('tenant_id');
            $table->string('name');
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
        });
    }
}

it('renders 10-step owner setup checklist, completes steps to 10/10, logs dismiss audit, and hides from cashiers', function (): void {
    [$tenant, $owner] = seedOnboardedMerchantFor1C('toko-satu', 'owner');

    // Owner sees 10-step checklist on dashboard with step 1 (Outlet) auto-completed (1/10)
    $this->actingAs($owner, 'web');
    $this->get('/app/dashboard')
        ->assertOk()
        ->assertSee('Selamat datang di Kasirku!')
        ->assertSee('1/10 selesai')
        ->assertSee('1. Outlet')
        ->assertSee('2. Produk')
        ->assertSee('10. Notifikasi Perubahan Data')
        ->assertSee('Lewati, saya tahu caranya');

    // Adding a cashier auto-completes Step 3 (team), bringing progress to 2/10
    $cashier = User::withoutGlobalScopes()->create([
        'tenant_id' => $tenant->id,
        'name' => 'Kasir Satu',
        'email' => 'kasir@toko-satu.test',
        'password_hash' => Hash::make('Rahasia#2026'),
        'role' => 'cashier',
        'is_active' => true,
        'onboarding_step' => 4,
        'onboarding_completed_at' => now(),
    ]);

    // Cashier does NOT see owner setup checklist on dashboard and cannot dismiss it
    $this->actingAs($cashier, 'web');
    $this->get('/app/dashboard')
        ->assertOk()
        ->assertDontSee('Selamat datang di Kasirku!');
    $this->postJson('/app/setup/dismiss')->assertForbidden();

    // Owner marks step 'products' done (outlet + team + products = 3/10)
    $this->actingAs($owner, 'web');
    $this->postJson('/app/setup/steps/products/complete')
        ->assertOk()
        ->assertJsonPath('checklist.completed_count', 3)
        ->assertJsonPath('checklist.total_count', 10)
        ->assertJsonPath('just_completed', false);

    expect(AuditLog::query()->where('action', 'setup_checklist.step_completed')->exists())->toBeTrue();

    // Dismissing sets setup_dismissed_at, logs audit, and hides checklist on dashboard without blocking routes
    $this->post('/app/setup/dismiss')->assertRedirect('/app/dashboard');
    $tenant->refresh();
    expect($tenant->setup_dismissed_at)->not->toBeNull();
    expect(AuditLog::query()->where('action', 'setup_checklist.dismissed')->exists())->toBeTrue();

    $this->get('/app/dashboard')
        ->assertOk()
        ->assertDontSee('Selamat datang di Kasirku!');
    $this->get('/app/outlets')->assertOk();

    // Completing all 10 steps on another tenant sets setup_completed_at and emits completion message
    [$tenant2, $owner2] = seedOnboardedMerchantFor1C('toko-dua', 'owner');
    $this->actingAs($owner2, 'web');

    $keys = array_column(SetupChecklistService::STEP_DEFINITIONS, 'key');
    $lastResponse = null;
    foreach ($keys as $stepKey) {
        if ($stepKey === 'outlet') {
            continue;
        }
        $lastResponse = $this->postJson("/app/setup/steps/{$stepKey}/complete");
        $lastResponse->assertOk();
    }

    $lastResponse?->assertJson([
        'just_completed' => true,
        'checklist' => [
            'completed_count' => 10,
            'is_completed' => true,
            'should_show' => false,
        ],
    ]);

    $tenant2->refresh();
    expect($tenant2->setup_completed_at)->not->toBeNull();
    expect(AuditLog::query()->where('tenant_id', $tenant2->id)->where('action', 'setup_checklist.completed')->exists())->toBeTrue();
});

it('serves Ctrl+K global search partials with tenant isolation, max 5 items per category, RBAC filtering, and 60/min throttle', function (): void {
    ensureSearchDomainTables();

    [$tenantA, $ownerA] = seedOnboardedMerchantFor1C('warung-alpha', 'owner');
    [$tenantB] = seedOnboardedMerchantFor1C('warung-beta', 'owner');

    $cashierA = User::withoutGlobalScopes()->create([
        'tenant_id' => $tenantA->id,
        'name' => 'Kasir Alpha',
        'email' => 'kasir@warung-alpha.test',
        'password_hash' => Hash::make('Rahasia#2026'),
        'role' => 'cashier',
        'is_active' => true,
        'onboarding_step' => 4,
        'onboarding_completed_at' => now(),
    ]);

    // Seed 7 matching products in Tenant A (should be capped at 5) + 1 in Tenant B (isolated)
    for ($i = 1; $i <= 7; $i++) {
        DB::table('products')->insert([
            'tenant_id' => $tenantA->id,
            'name' => "Kopi Arabika Batch {$i}",
            'sku' => "SKU-KOP-{$i}",
            'barcode' => "899000100{$i}",
        ]);
    }
    DB::table('products')->insert([
        'tenant_id' => $tenantB->id,
        'name' => 'Kopi Rahasia Tenant Beta',
        'sku' => 'SKU-BETA-1',
    ]);

    DB::table('customers')->insert([
        'tenant_id' => $tenantA->id,
        'name' => 'Budi Kopi Lover',
        'phone' => '08123450001',
    ]);
    DB::table('orders')->insert([
        'tenant_id' => $tenantA->id,
        'order_number' => 'INV-KOPI-001',
        'customer_name' => 'Budi Kopi Lover',
        'status' => 'paid',
    ]);
    DB::table('purchase_orders')->insert([
        'tenant_id' => $tenantA->id,
        'po_number' => 'PO-KOPI-2026-01',
        'notes' => 'Restok biji kopi',
        'status' => 'ordered',
    ]);
    DB::table('suppliers')->insert([
        'tenant_id' => $tenantA->id,
        'name' => 'PT Kopi Nusantara',
        'phone' => '0215551234',
    ]);

    // Owner sees all 5 categories, capped at 5 products, zero leakage from Tenant B
    $this->actingAs($ownerA, 'web');
    $partialResponse = $this->get('/app/api/partials/search/results?q=Kopi', ['X-Partial' => 'true']);

    $partialResponse->assertOk()
        ->assertHeader('X-Partial-Response', 'true')
        ->assertSee('Produk (5)')
        ->assertSee('Budi Kopi Lover')
        ->assertSee('INV-KOPI-001')
        ->assertSee('PO-KOPI-2026-01')
        ->assertSee('PT Kopi Nusantara')
        ->assertDontSee('Kopi Rahasia Tenant Beta');

    $jsonOwner = $this->getJson('/app/api/partials/search/results?q=Kopi')->assertOk();
    expect(count($jsonOwner->json('groups.products.items')))->toBe(5);
    expect($jsonOwner->json('allowed_categories'))->toBe([
        'products',
        'customers',
        'orders',
        'purchase_orders',
        'suppliers',
    ]);

    // Cashier MUST NOT see purchase_orders or suppliers
    $this->actingAs($cashierA, 'web');
    $cashierResponse = $this->get('/app/api/partials/search/results?q=Kopi', ['X-Partial' => 'true']);

    $cashierResponse->assertOk()
        ->assertSee('Produk (5)')
        ->assertSee('Budi Kopi Lover')
        ->assertSee('INV-KOPI-001')
        ->assertDontSee('PO-KOPI-2026-01')
        ->assertDontSee('PT Kopi Nusantara');

    $jsonCashier = $this->getJson('/app/api/partials/search/results?q=Kopi')->assertOk();
    expect($jsonCashier->json('allowed_categories'))->toBe(['products', 'customers', 'orders']);
    expect($jsonCashier->json('groups.purchase_orders'))->toBeNull();
    expect($jsonCashier->json('groups.suppliers'))->toBeNull();
});

it('enforces 60 requests per minute throttle on global search endpoint', function (): void {
    [, $owner] = seedOnboardedMerchantFor1C('warung-throttle', 'owner');
    $this->actingAs($owner, 'web');

    for ($i = 1; $i <= 60; $i++) {
        $this->get('/app/api/partials/search/results?q=a', ['X-Partial' => 'true'])
            ->assertOk();
    }

    $this->get('/app/api/partials/search/results?q=a', ['X-Partial' => 'true'])
        ->assertStatus(429);
});
