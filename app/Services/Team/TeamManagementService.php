<?php

declare(strict_types=1);

namespace App\Services\Team;

use App\Contracts\EmailSender;
use App\Models\Outlet;
use App\Models\Tenant;
use App\Models\TenantInvitation;
use App\Models\User;
use App\Models\UserOutlet;
use App\Services\Audit\AuditLogger;
use App\Services\Auth\RbacMatrix;
use App\Services\Auth\SessionRegistryService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class TeamManagementService
{
    public function __construct(
        private readonly RbacMatrix $rbac,
        private readonly EmailSender $emailSender,
        private readonly SessionRegistryService $sessionRegistry,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @return array{invitation: TenantInvitation, plain_token: string}
     */
    public function inviteMember(
        User $actor,
        Tenant $tenant,
        string $email,
        string $role,
        ?Request $request = null,
    ): array {
        if (! $this->rbac->merchantCan($actor->role, 'team', 'rw')) {
            throw new AuthorizationException('Anda tidak memiliki izin mengelola tim.');
        }

        if (! in_array($role, ['admin', 'cashier'], true)) {
            throw new RuntimeException('Peran undangan tidak valid.', 422);
        }

        if ($role === 'admin' && ! $this->rbac->merchantCan($actor->role, 'team_admin', 'rw')) {
            throw new AuthorizationException('Hanya Owner yang dapat mengundang Admin.');
        }

        $normalizedEmail = strtolower(trim($email));

        $existingUser = User::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('email', $normalizedEmail)
            ->exists();

        if ($existingUser) {
            throw new RuntimeException('Email sudah terdaftar sebagai anggota tim di usaha ini.', 422);
        }

        $hasActiveInvite = TenantInvitation::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('email', $normalizedEmail)
            ->whereNull('accepted_at')
            ->where('expires_at', '>', now())
            ->exists();

        if ($hasActiveInvite) {
            throw new RuntimeException('Undangan aktif untuk email ini masih berlaku.', 422);
        }

        $plainToken = Str::random(64);
        $invitation = TenantInvitation::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'email' => $normalizedEmail,
            'role' => $role,
            'token_hash' => hash('sha256', $plainToken),
            'invited_by_user_id' => $actor->id,
            'expires_at' => now()->addHours(48),
        ]);

        $acceptUrl = url('/invitations/'.$plainToken);
        $this->emailSender->send(
            to: $normalizedEmail,
            subject: 'Undangan Tim Kasirku — '.$tenant->name,
            body: "Anda diundang bergabung ke {$tenant->name} sebagai {$role}. Buka tautan berikut (berlaku 48 jam): {$acceptUrl}",
        );

        $this->auditLogger->log(
            actorType: 'user',
            actorId: $actor->id,
            tenantId: $tenant->id,
            action: 'team.invited',
            entityType: 'tenant_invitation',
            entityId: (string) $invitation->id,
            metadata: ['email' => $normalizedEmail, 'role' => $role],
            request: $request,
        );

        return ['invitation' => $invitation, 'plain_token' => $plainToken];
    }

    public function revokeInvitation(User $actor, TenantInvitation $invitation, ?Request $request = null): void
    {
        if (! $this->rbac->merchantCan($actor->role, 'team', 'rw')) {
            throw new AuthorizationException('Anda tidak memiliki izin membatalkan undangan.');
        }

        if ($invitation->role === 'admin' && ! $this->rbac->merchantCan($actor->role, 'team_admin', 'rw')) {
            throw new AuthorizationException('Hanya Owner yang dapat membatalkan undangan Admin.');
        }

        $invitation->forceFill(['expires_at' => now()->subSecond()])->save();

        $this->auditLogger->log(
            actorType: 'user',
            actorId: $actor->id,
            tenantId: $invitation->tenant_id,
            action: 'team.invitation_revoked',
            entityType: 'tenant_invitation',
            entityId: (string) $invitation->id,
            metadata: ['email' => $invitation->email],
            request: $request,
        );
    }

    public function findPendingInvitationByToken(string $plainToken): ?TenantInvitation
    {
        $hash = hash('sha256', $plainToken);

        $invitation = TenantInvitation::withoutGlobalScopes()
            ->with('tenant')
            ->where('token_hash', $hash)
            ->first();

        if (! $invitation instanceof TenantInvitation || ! $invitation->isPending()) {
            return null;
        }

        return $invitation;
    }

    /**
     * @param  array{name: string, password: string, phone?: ?string, pin?: ?string, outlet_ids?: list<int>}  $data
     */
    public function acceptInvitation(
        TenantInvitation $invitation,
        array $data,
        ?Request $request = null,
    ): User {
        if (! $invitation->isPending()) {
            throw new RuntimeException('Undangan sudah tidak berlaku atau telah digunakan.', 422);
        }

        $pin = isset($data['pin']) ? trim((string) $data['pin']) : '';

        /** @var User $member */
        $member = DB::transaction(function () use ($invitation, $data, $pin): User {
            $member = User::withoutGlobalScopes()->create([
                'tenant_id' => $invitation->tenant_id,
                'name' => trim($data['name']),
                'email' => $invitation->email,
                'email_verified_at' => now(),
                'password_hash' => Hash::make((string) $data['password']),
                'phone' => isset($data['phone']) && trim((string) $data['phone']) !== '' ? trim((string) $data['phone']) : null,
                'role' => $invitation->role,
                'pin_hash' => $pin !== '' ? $this->hashPin($pin) : null,
                'is_active' => true,
                'onboarding_step' => 4,
                'onboarding_completed_at' => now(),
            ]);

            $requestedOutletIds = array_map('intval', $data['outlet_ids'] ?? []);
            $validOutletIds = Outlet::withoutGlobalScopes()
                ->where('tenant_id', $invitation->tenant_id)
                ->when($requestedOutletIds !== [], fn ($q) => $q->whereIn('id', $requestedOutletIds))
                ->where('is_active', true)
                ->pluck('id')
                ->all();

            foreach ($validOutletIds as $outletId) {
                UserOutlet::withoutGlobalScopes()->updateOrCreate(
                    [
                        'user_id' => $member->id,
                        'outlet_id' => (int) $outletId,
                    ],
                    [
                        'tenant_id' => $invitation->tenant_id,
                        'role_in_outlet' => $invitation->role,
                    ],
                );
            }

            $invitation->forceFill(['accepted_at' => now()])->save();

            return $member;
        });

        $this->auditLogger->log(
            actorType: 'user',
            actorId: $member->id,
            tenantId: $invitation->tenant_id,
            action: 'team.invitation_accepted',
            entityType: 'user',
            entityId: (string) $member->id,
            metadata: ['role' => $member->role, 'has_pin' => $pin !== ''],
            request: $request,
        );

        return $member;
    }

    public function setPin(User $actor, User $target, string $pin, ?Request $request = null): void
    {
        if ($actor->tenant_id !== $target->tenant_id) {
            throw new AuthorizationException('Akses lintas tenant ditolak.');
        }

        if ($actor->id !== $target->id && ! $this->rbac->merchantCan($actor->role, 'team', 'rw')) {
            throw new AuthorizationException('Anda tidak memiliki izin mengubah PIN anggota.');
        }

        if ($actor->id !== $target->id && $target->isAdmin() && ! $this->rbac->merchantCan($actor->role, 'team_admin', 'rw')) {
            throw new AuthorizationException('Hanya Owner yang dapat mengatur PIN Admin.');
        }

        $target->forceFill([
            'pin_hash' => $this->hashPin($pin),
            'pin_failed_attempts' => 0,
            'pin_locked_until' => null,
        ])->save();

        $this->auditLogger->log(
            actorType: 'user',
            actorId: $actor->id,
            tenantId: $target->tenant_id,
            action: 'team.pin_reset',
            entityType: 'user',
            entityId: (string) $target->id,
            metadata: ['target_role' => $target->role],
            request: $request,
        );
    }

    /**
     * @param  list<int>  $outletIds
     */
    public function assignOutlets(User $actor, User $target, array $outletIds, ?Request $request = null): void
    {
        if ($actor->tenant_id !== $target->tenant_id) {
            throw new AuthorizationException('Akses lintas tenant ditolak.');
        }

        if (! $this->rbac->merchantCan($actor->role, 'team', 'rw')) {
            throw new AuthorizationException('Anda tidak memiliki izin mengatur penugasan outlet.');
        }

        if ($target->isAdmin() && ! $this->rbac->merchantCan($actor->role, 'team_admin', 'rw')) {
            throw new AuthorizationException('Hanya Owner yang dapat mengubah outlet Admin.');
        }

        $cleanIds = array_values(array_unique(array_map('intval', $outletIds)));
        $validOutletIds = Outlet::withoutGlobalScopes()
            ->where('tenant_id', $actor->tenant_id)
            ->whereIn('id', $cleanIds)
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        if (count($validOutletIds) !== count($cleanIds)) {
            throw new RuntimeException('Sebagian outlet tidak ditemukan pada tenant ini.', 422);
        }

        DB::transaction(function () use ($target, $validOutletIds): void {
            UserOutlet::withoutGlobalScopes()
                ->where('tenant_id', $target->tenant_id)
                ->where('user_id', $target->id)
                ->delete();

            foreach ($validOutletIds as $outletId) {
                UserOutlet::withoutGlobalScopes()->create([
                    'tenant_id' => $target->tenant_id,
                    'user_id' => $target->id,
                    'outlet_id' => $outletId,
                    'role_in_outlet' => $target->role,
                ]);
            }
        });

        $this->auditLogger->log(
            actorType: 'user',
            actorId: $actor->id,
            tenantId: $actor->tenant_id,
            action: 'team.outlets_updated',
            entityType: 'user',
            entityId: (string) $target->id,
            metadata: ['outlet_ids' => $validOutletIds],
            request: $request,
        );
    }

    public function toggleMemberActive(User $actor, User $target, ?Request $request = null): User
    {
        if ($actor->tenant_id !== $target->tenant_id) {
            throw new AuthorizationException('Akses lintas tenant ditolak.');
        }

        if (! $this->rbac->merchantCan($actor->role, 'team', 'rw')) {
            throw new AuthorizationException('Anda tidak memiliki izin mengubah status anggota.');
        }

        if ($target->isOwner() || $actor->id === $target->id) {
            throw new RuntimeException('Owner atau akun sendiri tidak dapat dinonaktifkan.', 422);
        }

        if ($target->isAdmin() && ! $this->rbac->merchantCan($actor->role, 'team_admin', 'rw')) {
            throw new AuthorizationException('Hanya Owner yang dapat menonaktifkan Admin.');
        }

        $nextState = ! $target->is_active;
        $target->forceFill(['is_active' => $nextState])->save();

        if (! $nextState) {
            $this->sessionRegistry->revokeAllUserSessions($target, 'member_deactivated', $request);
        }

        $this->auditLogger->log(
            actorType: 'user',
            actorId: $actor->id,
            tenantId: $actor->tenant_id,
            action: $nextState ? 'team.member_activated' : 'team.member_deactivated',
            entityType: 'user',
            entityId: (string) $target->id,
            metadata: ['is_active' => $nextState],
            request: $request,
        );

        return $target;
    }

    public function hashPin(string $pin): string
    {
        if (defined('PASSWORD_ARGON2ID')) {
            return Hash::driver('argon2id')->make($pin);
        }

        return Hash::make($pin);
    }

    public function verifyPin(string $pin, ?string $pinHash): bool
    {
        if ($pinHash === null || $pinHash === '') {
            return false;
        }

        if (str_starts_with($pinHash, '$argon2id$')) {
            return Hash::driver('argon2id')->check($pin, $pinHash);
        }

        return Hash::check($pin, $pinHash);
    }
}
