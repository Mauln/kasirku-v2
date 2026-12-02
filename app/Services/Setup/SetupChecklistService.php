<?php

declare(strict_types=1);

namespace App\Services\Setup;

use App\Models\Outlet;
use App\Models\PosDevice;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

class SetupChecklistService
{
    public const TOTAL_STEPS = 10;

    /**
     * Exact 10-step Setup Awal Owner definitions (PRD §5.2 & Design §4.16).
     *
     * @var list<array{
     *     number: int,
     *     key: string,
     *     title: string,
     *     description: string,
     *     cta: string,
     *     href: string,
     *     skippable: bool
     * }>
     */
    public const STEP_DEFINITIONS = [
        [
            'number' => 1,
            'key' => 'outlet',
            'title' => '1. Outlet',
            'description' => 'Outlet utama otomatis terbuat dari wizard onboarding.',
            'cta' => 'Edit Outlet',
            'href' => '/app/outlets',
            'skippable' => false,
        ],
        [
            'number' => 2,
            'key' => 'products',
            'title' => '2. Produk',
            'description' => 'Tambahkan produk pertama atau impor katalog dagangan.',
            'cta' => 'Tambah Produk',
            'href' => '/app/products',
            'skippable' => false,
        ],
        [
            'number' => 3,
            'key' => 'team',
            'title' => '3. Informasi Karyawan',
            'description' => 'Undang admin atau kasir serta atur PIN 6-digit mereka.',
            'cta' => 'Tambah Kasir',
            'href' => '/app/team',
            'skippable' => true,
        ],
        [
            'number' => 4,
            'key' => 'tax_receipt',
            'title' => '4. Pengaturan Struk, Biaya, dan Pajak',
            'description' => 'Atur PPN, biaya layanan, serta header/footer struk.',
            'cta' => 'Atur Pajak & Struk',
            'href' => '/app/settings/tax-receipt',
            'skippable' => true,
        ],
        [
            'number' => 5,
            'key' => 'cashier',
            'title' => '5. Pengaturan Kasir',
            'description' => 'Konfigurasi pembulatan, kunci kasir otomatis, dan izin diskon.',
            'cta' => 'Atur Kasir',
            'href' => '/app/settings/cashier',
            'skippable' => true,
        ],
        [
            'number' => 6,
            'key' => 'devices',
            'title' => '6. Pengaturan Perangkat',
            'description' => 'Hubungkan terminal POS dan printer thermal Bluetooth/USB.',
            'cta' => 'Aktivasi Device',
            'href' => '/app/devices',
            'skippable' => true,
        ],
        [
            'number' => 7,
            'key' => 'ewallet',
            'title' => '7. Pengaturan E-Wallet',
            'description' => 'Siapkan kanal QRIS & e-wallet manual atau gateway aktif.',
            'cta' => 'Atur E-Wallet',
            'href' => '/app/settings/ewallet',
            'skippable' => true,
        ],
        [
            'number' => 8,
            'key' => 'crm',
            'title' => '8. Data Pelanggan',
            'description' => 'Aktifkan database pelanggan, poin loyalitas, atau kasbon.',
            'cta' => 'Atur CRM',
            'href' => '/app/customers',
            'skippable' => true,
        ],
        [
            'number' => 9,
            'key' => 'promotions',
            'title' => '9. Promosi',
            'description' => 'Buat promo diskon atau bundling untuk menarik pembeli.',
            'cta' => 'Buat Promosi',
            'href' => '/app/promotions',
            'skippable' => true,
        ],
        [
            'number' => 10,
            'key' => 'notifications',
            'title' => '10. Notifikasi Perubahan Data',
            'description' => 'Aktifkan peringatan perubahan stok, shift, dan audit sensitif.',
            'cta' => 'Atur Notifikasi',
            'href' => '/app/settings/notifications',
            'skippable' => true,
        ],
    ];

    public function __construct(private readonly AuditLogger $auditLogger) {}

    /**
     * @return list<string>
     */
    public function validKeys(): array
    {
        return array_column(self::STEP_DEFINITIONS, 'key');
    }

    /**
     * @return array{
     *     steps: list<array{
     *         number: int,
     *         key: string,
     *         title: string,
     *         description: string,
     *         cta: string,
     *         href: string,
     *         skippable: bool,
     *         done: bool
     *     }>,
     *     completed_count: int,
     *     total_count: int,
     *     percentage: int,
     *     is_completed: bool,
     *     is_dismissed: bool,
     *     should_show: bool
     * }
     */
    public function buildChecklistForTenant(Tenant $tenant, string $userRole = 'owner'): array
    {
        $manualCompleted = $this->extractCompletedKeys($tenant);
        $autoDetected = $this->detectCompletedKeys($tenant);
        $completedKeys = array_values(array_unique(array_merge($manualCompleted, $autoDetected)));

        $steps = [];
        foreach (self::STEP_DEFINITIONS as $definition) {
            $isDone = in_array($definition['key'], $completedKeys, true);
            $steps[] = [
                'number' => $definition['number'],
                'key' => $definition['key'],
                'title' => $definition['title'],
                'description' => $definition['description'],
                'cta' => $definition['cta'],
                'href' => $definition['href'],
                'skippable' => $definition['skippable'],
                'done' => $isDone,
            ];
        }

        $completedCount = count(array_filter($steps, static fn (array $step): bool => $step['done']));
        $percentage = (int) round(($completedCount / self::TOTAL_STEPS) * 100);
        $isCompleted = $tenant->setup_completed_at !== null || $completedCount >= self::TOTAL_STEPS;
        $isDismissed = $tenant->setup_dismissed_at !== null;
        $canViewChecklist = in_array($userRole, ['owner', 'admin'], true);

        return [
            'steps' => $steps,
            'completed_count' => $completedCount,
            'total_count' => self::TOTAL_STEPS,
            'percentage' => $percentage,
            'is_completed' => $isCompleted,
            'is_dismissed' => $isDismissed,
            'should_show' => $canViewChecklist && ! $isCompleted && ! $isDismissed,
        ];
    }

    /**
     * @return array{
     *     tenant: Tenant,
     *     checklist: array<string, mixed>,
     *     just_completed: bool
     * }
     */
    public function completeStep(
        User $actor,
        Tenant $tenant,
        string $stepKey,
        ?Request $request = null,
    ): array {
        if (! in_array($stepKey, $this->validKeys(), true)) {
            throw new InvalidArgumentException("Langkah setup '{$stepKey}' tidak dikenal.");
        }

        $socialMedia = is_array($tenant->social_media) ? $tenant->social_media : [];
        $manualCompleted = $this->extractCompletedKeys($tenant);
        $autoDetected = $this->detectCompletedKeys($tenant);

        $merged = array_values(array_unique(array_merge($manualCompleted, $autoDetected, [$stepKey])));
        $socialMedia['setup_completed_steps'] = $merged;

        $completedCount = count(array_intersect($this->validKeys(), $merged));
        $wasCompletedBefore = $tenant->setup_completed_at !== null;
        $isNowAllDone = $completedCount >= self::TOTAL_STEPS;

        $tenant->forceFill([
            'social_media' => $socialMedia,
            'setup_step' => max(1, min(self::TOTAL_STEPS, $completedCount)),
            'setup_completed_at' => $isNowAllDone ? ($tenant->setup_completed_at ?? now()) : $tenant->setup_completed_at,
        ])->save();

        $this->auditLogger->log(
            actorType: 'merchant_user',
            actorId: $actor->id,
            tenantId: $tenant->id,
            action: 'setup_checklist.step_completed',
            entityType: 'tenant',
            entityId: $tenant->id,
            metadata: [
                'step_key' => $stepKey,
                'completed_count' => $completedCount,
                'total_steps' => self::TOTAL_STEPS,
            ],
            request: $request,
        );

        $justCompleted = ! $wasCompletedBefore && $isNowAllDone;
        if ($justCompleted) {
            $this->auditLogger->log(
                actorType: 'merchant_user',
                actorId: $actor->id,
                tenantId: $tenant->id,
                action: 'setup_checklist.completed',
                entityType: 'tenant',
                entityId: $tenant->id,
                metadata: [
                    'completed_count' => self::TOTAL_STEPS,
                ],
                request: $request,
            );
        }

        $freshTenant = $tenant->fresh() ?? $tenant;

        return [
            'tenant' => $freshTenant,
            'checklist' => $this->buildChecklistForTenant($freshTenant, $actor->role),
            'just_completed' => $justCompleted,
        ];
    }

    public function dismiss(User $actor, Tenant $tenant, ?Request $request = null): Tenant
    {
        if ($tenant->setup_dismissed_at === null) {
            $tenant->forceFill([
                'setup_dismissed_at' => now(),
            ])->save();
        }

        $this->auditLogger->log(
            actorType: 'merchant_user',
            actorId: $actor->id,
            tenantId: $tenant->id,
            action: 'setup_checklist.dismissed',
            entityType: 'tenant',
            entityId: $tenant->id,
            metadata: [
                'event' => 'setup_checklist_dismissed',
                'setup_step' => $tenant->setup_step,
            ],
            request: $request,
        );

        return $tenant->fresh() ?? $tenant;
    }

    /**
     * @return list<string>
     */
    private function extractCompletedKeys(Tenant $tenant): array
    {
        $socialMedia = is_array($tenant->social_media) ? $tenant->social_media : [];
        $stored = $socialMedia['setup_completed_steps'] ?? [];

        if (! is_array($stored)) {
            return [];
        }

        return array_values(array_intersect(
            $this->validKeys(),
            array_map('strval', $stored)
        ));
    }

    /**
     * Auto-detect progress from real tenant entities across active & future modules.
     *
     * @return list<string>
     */
    private function detectCompletedKeys(Tenant $tenant): array
    {
        $detected = [];

        if (Outlet::withoutGlobalScopes()->where('tenant_id', $tenant->id)->exists()) {
            $detected[] = 'outlet';
        }

        if (User::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('id', '!=', $tenant->owner_user_id)
            ->exists()) {
            $detected[] = 'team';
        }

        if (PosDevice::withoutGlobalScopes()->where('tenant_id', $tenant->id)->exists()) {
            $detected[] = 'devices';
        }

        $optionalTables = [
            'products' => 'products',
            'tax_rates' => 'tax_receipt',
            'customers' => 'crm',
            'promotions' => 'promotions',
        ];

        foreach ($optionalTables as $table => $stepKey) {
            if (Schema::hasTable($table)
                && Schema::hasColumn($table, 'tenant_id')
                && DB::table($table)->where('tenant_id', $tenant->id)->exists()) {
                $detected[] = $stepKey;
            }
        }

        return $detected;
    }
}
