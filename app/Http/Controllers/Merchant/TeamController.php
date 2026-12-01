<?php

declare(strict_types=1);

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Models\Outlet;
use App\Models\Tenant;
use App\Models\TenantInvitation;
use App\Models\User;
use App\Services\Auth\RbacMatrix;
use App\Services\Team\TeamManagementService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class TeamController extends Controller
{
    public function __construct(
        private readonly TeamManagementService $teamService,
        private readonly RbacMatrix $rbac,
    ) {}

    public function index(): View
    {
        /** @var User $user */
        $user = Auth::guard('web')->user();
        /** @var Tenant $tenant */
        $tenant = $user->tenant()->firstOrFail();

        $members = User::query()
            ->with('outlets')
            ->orderBy('id')
            ->get();

        $pendingInvitations = TenantInvitation::query()
            ->whereNull('accepted_at')
            ->where('expires_at', '>', now())
            ->orderByDesc('id')
            ->get();

        $outlets = Outlet::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        return view('merchant.team.index', [
            'user' => $user,
            'tenant' => $tenant,
            'members' => $members,
            'pendingInvitations' => $pendingInvitations,
            'outlets' => $outlets,
            'canInviteAdmin' => $this->rbac->merchantCan($user->role, 'team_admin', 'rw'),
        ]);
    }

    public function invite(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::guard('web')->user();
        /** @var Tenant $tenant */
        $tenant = $user->tenant()->firstOrFail();

        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'role' => ['required', 'string', Rule::in(['admin', 'cashier'])],
        ]);

        try {
            $result = $this->teamService->inviteMember(
                actor: $user,
                tenant: $tenant,
                email: $validated['email'],
                role: $validated['role'],
                request: $request,
            );
        } catch (AuthorizationException $exception) {
            abort(403, $exception->getMessage());
        } catch (RuntimeException $exception) {
            return back()->withInput()->withErrors(['email' => $exception->getMessage()]);
        }

        return redirect('/app/team')
            ->with('status', "Undangan dikirim ke {$result['invitation']->email} (berlaku 48 jam).");
    }

    public function revokeInvitation(Request $request, int $invitationId): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::guard('web')->user();
        $invitation = TenantInvitation::query()->findOrFail($invitationId);

        try {
            $this->teamService->revokeInvitation($user, $invitation, $request);
        } catch (AuthorizationException $exception) {
            abort(403, $exception->getMessage());
        }

        return redirect('/app/team')
            ->with('status', "Undangan untuk {$invitation->email} telah dibatalkan.");
    }

    public function updatePin(Request $request, int $memberId): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::guard('web')->user();
        $member = User::query()->findOrFail($memberId);

        $validated = $request->validate([
            'pin' => ['required', 'digits:6'],
        ], [
            'pin.digits' => 'PIN POS harus tepat 6 digit angka.',
        ]);

        try {
            $this->teamService->setPin($user, $member, (string) $validated['pin'], $request);
        } catch (AuthorizationException $exception) {
            abort(403, $exception->getMessage());
        }

        return redirect('/app/team')
            ->with('status', "PIN 6 digit untuk {$member->name} berhasil diperbarui.");
    }

    public function updateOutlets(Request $request, int $memberId): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::guard('web')->user();
        $member = User::query()->findOrFail($memberId);

        $validated = $request->validate([
            'outlet_ids' => ['nullable', 'array'],
            'outlet_ids.*' => ['integer'],
        ]);

        $outletIds = array_map('intval', $validated['outlet_ids'] ?? []);

        try {
            $this->teamService->assignOutlets($user, $member, $outletIds, $request);
        } catch (AuthorizationException $exception) {
            abort(403, $exception->getMessage());
        } catch (RuntimeException $exception) {
            return back()->withErrors(['team' => $exception->getMessage()]);
        }

        return redirect('/app/team')
            ->with('status', "Penugasan outlet untuk {$member->name} berhasil diperbarui.");
    }

    public function toggleActive(Request $request, int $memberId): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::guard('web')->user();
        $member = User::query()->findOrFail($memberId);

        try {
            $updated = $this->teamService->toggleMemberActive($user, $member, $request);
        } catch (AuthorizationException $exception) {
            abort(403, $exception->getMessage());
        } catch (RuntimeException $exception) {
            return back()->withErrors(['team' => $exception->getMessage()]);
        }

        $label = $updated->is_active ? 'diaktifkan kembali' : 'dinonaktifkan dan seluruh sesinya dicabut';

        return redirect('/app/team')
            ->with('status', "Akun {$updated->name} {$label}.");
    }

    public function showAcceptInvitation(string $token): View|RedirectResponse
    {
        $invitation = $this->teamService->findPendingInvitationByToken($token);
        if (! $invitation instanceof TenantInvitation) {
            return redirect('/login')
                ->withErrors(['email' => 'Tautan undangan tidak valid atau sudah kedaluwarsa.']);
        }

        $outlets = Outlet::withoutGlobalScopes()
            ->where('tenant_id', $invitation->tenant_id)
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        return view('auth.accept-invitation', [
            'invitation' => $invitation,
            'token' => $token,
            'outlets' => $outlets,
        ]);
    }

    public function acceptInvitation(Request $request, string $token): RedirectResponse
    {
        $invitation = $this->teamService->findPendingInvitationByToken($token);
        if (! $invitation instanceof TenantInvitation) {
            return redirect('/login')
                ->withErrors(['email' => 'Tautan undangan tidak valid atau sudah kedaluwarsa.']);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]+$/'],
            'password' => [
                'required',
                'string',
                'min:8',
                'max:20',
                'confirmed',
                'regex:/^(?=.*[A-Za-z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,20}$/',
            ],
            'pin' => ['nullable', 'digits:6'],
            'outlet_ids' => ['nullable', 'array'],
            'outlet_ids.*' => ['integer'],
        ], [
            'password.regex' => 'Kata sandi harus 8–20 karakter dan mengandung minimal 1 huruf, 1 angka, dan 1 simbol.',
            'pin.digits' => 'PIN POS harus tepat 6 digit angka.',
        ]);

        try {
            $member = $this->teamService->acceptInvitation($invitation, [
                'name' => $validated['name'],
                'phone' => $validated['phone'] ?? null,
                'password' => $validated['password'],
                'pin' => $validated['pin'] ?? null,
                'outlet_ids' => array_map('intval', $validated['outlet_ids'] ?? []),
            ], $request);
        } catch (RuntimeException $exception) {
            return redirect('/login')->withErrors(['email' => $exception->getMessage()]);
        }

        return redirect('/login')
            ->with('status', "Akun tim {$member->name} ({$member->role}) berhasil diaktifkan. Silakan masuk.");
    }
}
