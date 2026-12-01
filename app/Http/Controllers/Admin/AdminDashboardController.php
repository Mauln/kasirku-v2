<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use App\Models\AuditLog;
use App\Services\Auth\RbacMatrix;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function __construct(private readonly RbacMatrix $rbacMatrix) {}

    public function index(): View
    {
        /** @var AdminUser $admin */
        $admin = Auth::guard('admin')->user();
        $staffList = AdminUser::query()->orderBy('id')->get();
        $recentAudits = AuditLog::query()->latest('id')->limit(10)->get();

        return view('admin.dashboard.index', [
            'admin' => $admin,
            'staffList' => $staffList,
            'recentAudits' => $recentAudits,
            'adminMatrix' => $this->rbacMatrix->adminMatrix(),
        ]);
    }
}
