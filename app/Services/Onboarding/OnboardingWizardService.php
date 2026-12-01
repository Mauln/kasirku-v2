<?php

declare(strict_types=1);

namespace App\Services\Onboarding;

use App\Models\Outlet;
use App\Models\Tenant;
use App\Models\User;
use App\Models\UserOutlet;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class OnboardingWizardService
{
    public function __construct(
        private readonly RegionCatalog $regions,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array{business_type: string, industry: string, instagram?: ?string, tiktok?: ?string, website?: ?string}  $data
     */
    public function saveStep1(User $user, Tenant $tenant, array $data, ?Request $request = null): void
    {
        $existingSocial = is_array($tenant->social_media) ? $tenant->social_media : [];
        $socialMedia = array_merge($existingSocial, array_filter([
            'instagram' => isset($data['instagram']) ? trim((string) $data['instagram']) : null,
            'tiktok' => isset($data['tiktok']) ? trim((string) $data['tiktok']) : null,
            'website' => isset($data['website']) ? trim((string) $data['website']) : null,
        ], static fn (?string $val): bool => $val !== null && $val !== ''));

        $tenant->forceFill([
            'business_type' => trim($data['business_type']),
            'industry' => trim($data['industry']),
            'social_media' => $socialMedia,
        ])->save();

        if ($user->onboarding_step < 1) {
            $user->forceFill(['onboarding_step' => 1])->save();
        }

        $this->auditLogger->log(
            actorType: 'user',
            actorId: $user->id,
            tenantId: $tenant->id,
            action: 'onboarding.step_1',
            entityType: 'tenant',
            entityId: $tenant->id,
            metadata: [
                'business_type' => $tenant->business_type,
                'industry' => $tenant->industry,
            ],
            request: $request,
        );
    }

    /**
     * @param  array{address: string, province: string, city: string, district: string, postal_code?: ?string}  $data
     */
    public function saveStep2AndEnsureFirstOutlet(
        User $user,
        Tenant $tenant,
        array $data,
        ?Request $request = null,
    ): Outlet {
        $province = trim($data['province']);
        $city = trim($data['city']);
        $district = trim($data['district']);
        $address = trim($data['address']);
        $postalCode = isset($data['postal_code']) ? trim((string) $data['postal_code']) : null;
        $timezone = $this->regions->timezoneForProvince($province);

        /** @var array{outlet: Outlet, created: bool} $result */
        $result = DB::transaction(function () use ($user, $tenant, $province, $city, $district, $address, $postalCode, $timezone): array {
            $tenant->forceFill([
                'address' => $address,
                'province' => $province,
                'city' => $city,
                'district' => $district,
                'postal_code' => $postalCode !== '' ? $postalCode : null,
            ])->save();

            $outlet = Outlet::withoutGlobalScopes()
                ->where('tenant_id', $tenant->id)
                ->orderBy('id')
                ->first();

            $created = false;
            if (! $outlet instanceof Outlet) {
                $outlet = Outlet::withoutGlobalScopes()->create([
                    'tenant_id' => $tenant->id,
                    'name' => $tenant->name,
                    'code' => 'OUT-01',
                    'address' => $address,
                    'phone' => $tenant->phone,
                    'timezone' => $timezone,
                    'tax_inclusive' => false,
                    'is_active' => true,
                ]);
                $created = true;
            } else {
                $outlet->forceFill([
                    'address' => $address,
                    'timezone' => $timezone,
                ])->save();
            }

            UserOutlet::withoutGlobalScopes()->updateOrCreate(
                [
                    'user_id' => $user->id,
                    'outlet_id' => $outlet->id,
                ],
                [
                    'tenant_id' => $tenant->id,
                    'role_in_outlet' => 'owner',
                ],
            );

            if ($user->onboarding_step < 2) {
                $user->forceFill(['onboarding_step' => 2])->save();
            }

            return ['outlet' => $outlet, 'created' => $created];
        });

        if ($result['created']) {
            $this->auditLogger->log(
                actorType: 'user',
                actorId: $user->id,
                tenantId: $tenant->id,
                action: 'outlet.created',
                entityType: 'outlet',
                entityId: (string) $result['outlet']->id,
                metadata: [
                    'code' => $result['outlet']->code,
                    'source' => 'onboarding_step_2',
                ],
                request: $request,
            );
        }

        $this->auditLogger->log(
            actorType: 'user',
            actorId: $user->id,
            tenantId: $tenant->id,
            action: 'onboarding.step_2',
            entityType: 'tenant',
            entityId: $tenant->id,
            metadata: [
                'province' => $province,
                'city' => $city,
                'district' => $district,
                'outlet_id' => $result['outlet']->id,
            ],
            request: $request,
        );

        return $result['outlet'];
    }

    /**
     * @param  array{skip?: bool, how_heard?: ?string, primary_goal?: ?string}  $data
     */
    public function saveStep3Survey(User $user, Tenant $tenant, array $data, ?Request $request = null): void
    {
        $skipped = (bool) ($data['skip'] ?? false);

        if (! $skipped) {
            $socialMedia = is_array($tenant->social_media) ? $tenant->social_media : [];
            $socialMedia['onboarding_survey'] = [
                'how_heard' => isset($data['how_heard']) ? trim((string) $data['how_heard']) : null,
                'primary_goal' => isset($data['primary_goal']) ? trim((string) $data['primary_goal']) : null,
            ];
            $tenant->forceFill(['social_media' => $socialMedia])->save();
        }

        $user->forceFill([
            'onboarding_skipped_survey' => $skipped,
            'onboarding_step' => max((int) $user->onboarding_step, 3),
        ])->save();

        $this->auditLogger->log(
            actorType: 'user',
            actorId: $user->id,
            tenantId: $tenant->id,
            action: 'onboarding.step_3',
            entityType: 'user',
            entityId: (string) $user->id,
            metadata: ['skipped' => $skipped],
            request: $request,
        );
    }

    public function completeStep4(User $user, Tenant $tenant, ?Request $request = null): void
    {
        $hasOutlet = Outlet::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->exists();

        if (! $hasOutlet || empty($tenant->business_type) || empty($tenant->province)) {
            throw new RuntimeException('Lengkapi profil usaha dan alamat outlet terlebih dahulu.');
        }

        DB::transaction(function () use ($user, $tenant): void {
            $user->forceFill([
                'onboarding_step' => 4,
                'onboarding_completed_at' => now(),
            ])->save();

            if ((int) $tenant->setup_step < 1) {
                $tenant->forceFill(['setup_step' => 1])->save();
            }
        });

        $this->auditLogger->log(
            actorType: 'user',
            actorId: $user->id,
            tenantId: $tenant->id,
            action: 'onboarding.completed',
            entityType: 'tenant',
            entityId: $tenant->id,
            metadata: ['setup_step' => $tenant->setup_step],
            request: $request,
        );
    }
}
