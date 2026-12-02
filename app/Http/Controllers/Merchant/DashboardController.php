<?php

declare(strict_types=1);

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Models\Outlet;
use App\Models\User;
use App\Models\UserSession;
use App\Services\Setup\SetupChecklistService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly SetupChecklistService $checklistService) {}

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = Auth::guard('web')->user();
        $tenant = $user->tenant;
        $activeSessions = UserSession::query()
            ->where('user_id', $user->id)
            ->whereNull('revoked_at')
            ->latest('last_activity_at')
            ->get();

        $outlets = Outlet::query()
            ->orderBy('id')
            ->get();

        $teamCount = User::query()
            ->where('is_active', true)
            ->count();

        $setupChecklist = $tenant
            ? $this->checklistService->buildChecklistForTenant($tenant, (string) $user->role)
            : null;

        return view('merchant.dashboard.index', [
            'user' => $user,
            'tenant' => $tenant,
            'activeSessions' => $activeSessions,
            'outlets' => $outlets,
            'teamCount' => $teamCount,
            'setupChecklist' => $setupChecklist,
        ]);
    }
}
