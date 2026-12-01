<?php

declare(strict_types=1);

namespace App\Services\Outlet;

use App\Models\Outlet;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use App\Models\UserOutlet;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;

class OutletService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function canCreateAdditionalOutlet(Tenant $tenant): bool
    {
        $existingCount = Outlet::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->count();

        if ($existingCount === 0) {
            return true;
        }

        if (Schema::hasTable('subscriptions')) {
            $activeSub = DB::table('subscriptions')
                ->where('tenant_id', $tenant->id)
                ->whereIn('status', ['trial', 'active'])
                ->orderByDesc('id')
                ->first();

            if ($activeSub !== null && isset($activeSub->plan_id)) {
                $plan = Plan::query()->with('features')->find($activeSub->plan_id);
                if ($plan instanceof Plan) {
                    return $this->planAllowsMultiOutlet($plan);
                }
            }
        }

        if ($tenant->status === 'trial') {
            $trialPlan = Plan::query()->with('features')->where('code', 'trial')->first();

            return $trialPlan instanceof Plan ? $this->planAllowsMultiOutlet($trialPlan) : true;
        }

        $socialMedia = is_array($tenant->social_media) ? $tenant->social_media : [];
        $planCode = isset($socialMedia['plan_code']) ? (string) $socialMedia['plan_code'] : '';
        if ($planCode !== '') {
            $plan = Plan::query()->with('features')->where('code', $planCode)->first();
            if ($plan instanceof Plan) {
                return $this->planAllowsMultiOutlet($plan);
            }
        }

        return false;
    }

    public function multiOutletBlockMessage(Tenant $tenant): ?string
    {
        if ($this->canCreateAdditionalOutlet($tenant)) {
            return null;
        }

        return 'Fitur Multi-Outlet hanya tersedia pada paket Prime+ atau masa Trial aktif.';
    }

    /**
     * @param  array{name: string, code?: ?string, address?: ?string, phone?: ?string, timezone: string, tax_inclusive?: bool}  $data
     */
    public function createOutlet(User $actor, Tenant $tenant, array $data, ?Request $request = null): Outlet
    {
        $blockMessage = $this->multiOutletBlockMessage($tenant);
        if ($blockMessage !== null) {
            throw new RuntimeException($blockMessage, 403);
        }

        $code = $this->resolveUniqueCode($tenant, $data['code'] ?? null);

        /** @var Outlet $outlet */
        $outlet = DB::transaction(function () use ($actor, $tenant, $data, $code): Outlet {
            $outlet = Outlet::withoutGlobalScopes()->create([
                'tenant_id' => $tenant->id,
                'name' => trim($data['name']),
                'code' => $code,
                'address' => isset($data['address']) ? trim((string) $data['address']) : null,
                'phone' => isset($data['phone']) ? trim((string) $data['phone']) : null,
                'timezone' => $data['timezone'],
                'tax_inclusive' => (bool) ($data['tax_inclusive'] ?? false),
                'is_active' => true,
            ]);

            if ($tenant->owner_user_id !== null) {
                UserOutlet::withoutGlobalScopes()->firstOrCreate(
                    [
                        'user_id' => $tenant->owner_user_id,
                        'outlet_id' => $outlet->id,
                    ],
                    [
                        'tenant_id' => $tenant->id,
                        'role_in_outlet' => 'owner',
                    ],
                );
            }

            if ($actor->id !== $tenant->owner_user_id) {
                UserOutlet::withoutGlobalScopes()->firstOrCreate(
                    [
                        'user_id' => $actor->id,
                        'outlet_id' => $outlet->id,
                    ],
                    [
                        'tenant_id' => $tenant->id,
                        'role_in_outlet' => $actor->role,
                    ],
                );
            }

            return $outlet;
        });

        $this->auditLogger->log(
            actorType: 'user',
            actorId: $actor->id,
            tenantId: $tenant->id,
            action: 'outlet.created',
            entityType: 'outlet',
            entityId: (string) $outlet->id,
            metadata: ['name' => $outlet->name, 'code' => $outlet->code],
            request: $request,
        );

        return $outlet;
    }

    /**
     * @param  array{name: string, address?: ?string, phone?: ?string, timezone: string, tax_inclusive?: bool}  $data
     */
    public function updateOutlet(User $actor, Outlet $outlet, array $data, ?Request $request = null): Outlet
    {
        $outlet->forceFill([
            'name' => trim($data['name']),
            'address' => isset($data['address']) ? trim((string) $data['address']) : null,
            'phone' => isset($data['phone']) ? trim((string) $data['phone']) : null,
            'timezone' => $data['timezone'],
            'tax_inclusive' => (bool) ($data['tax_inclusive'] ?? false),
        ])->save();

        $this->auditLogger->log(
            actorType: 'user',
            actorId: $actor->id,
            tenantId: $outlet->tenant_id,
            action: 'outlet.updated',
            entityType: 'outlet',
            entityId: (string) $outlet->id,
            metadata: ['name' => $outlet->name, 'timezone' => $outlet->timezone],
            request: $request,
        );

        return $outlet;
    }

    public function toggleActive(User $actor, Outlet $outlet, ?Request $request = null): Outlet
    {
        if ($outlet->is_active) {
            $activeCount = Outlet::withoutGlobalScopes()
                ->where('tenant_id', $outlet->tenant_id)
                ->where('is_active', true)
                ->count();

            if ($activeCount <= 1) {
                throw new RuntimeException('Minimal satu outlet aktif harus dipertahankan.', 422);
            }

            if (Schema::hasTable('cashier_sessions')) {
                $hasOpenShift = DB::table('cashier_sessions')
                    ->where('outlet_id', $outlet->id)
                    ->whereNull('closed_at')
                    ->exists();

                if ($hasOpenShift) {
                    throw new RuntimeException('Outlet tidak dapat dinonaktifkan saat shift kasir masih terbuka.', 422);
                }
            }
        }

        $nextState = ! $outlet->is_active;
        $outlet->forceFill(['is_active' => $nextState])->save();

        $this->auditLogger->log(
            actorType: 'user',
            actorId: $actor->id,
            tenantId: $outlet->tenant_id,
            action: $nextState ? 'outlet.activated' : 'outlet.deactivated',
            entityType: 'outlet',
            entityId: (string) $outlet->id,
            metadata: ['is_active' => $nextState],
            request: $request,
        );

        return $outlet;
    }

    private function planAllowsMultiOutlet(Plan $plan): bool
    {
        if ($plan->features->isEmpty()) {
            return in_array($plan->code, ['trial', 'prime_plus'], true);
        }

        $feature = $plan->features->firstWhere('code', 'outlet.multi');
        if ($feature === null) {
            return false;
        }

        return (bool) ($feature->pivot?->is_enabled ?? false);
    }

    private function resolveUniqueCode(Tenant $tenant, ?string $requestedCode): string
    {
        $base = strtoupper(trim((string) $requestedCode));
        if ($base !== '') {
            $exists = Outlet::withoutGlobalScopes()
                ->where('tenant_id', $tenant->id)
                ->where('code', $base)
                ->exists();

            if ($exists) {
                throw new RuntimeException('Kode outlet sudah digunakan pada usaha ini.', 422);
            }

            return $base;
        }

        $seq = Outlet::withoutGlobalScopes()
            ->withTrashed()
            ->where('tenant_id', $tenant->id)
            ->count() + 1;

        $candidate = sprintf('OUT-%02d', $seq);
        while (
            Outlet::withoutGlobalScopes()
                ->withTrashed()
                ->where('tenant_id', $tenant->id)
                ->where('code', $candidate)
                ->exists()
        ) {
            $candidate = 'OUT-'.strtoupper(Str::random(4));
        }

        return $candidate;
    }
}
