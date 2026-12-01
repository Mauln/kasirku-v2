<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\AdminUser;
use App\Services\Auth\RbacMatrix;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AdminRoleMiddleware
{
    public function __construct(private readonly RbacMatrix $rbac) {}

    public function handle(Request $request, Closure $next, string $module, string $mode = 'r'): Response
    {
        if (str_contains($module, ':')) {
            [$module, $mode] = explode(':', $module, 2);
        }

        $admin = Auth::guard('admin')->user();

        if (! $admin instanceof AdminUser) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Unauthenticated admin.'], 401)
                : redirect('/admin/login');
        }

        if (! $this->rbac->adminCan($admin->role, $module, $mode)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'code' => 'FORBIDDEN_ADMIN_ROLE',
                    'message' => 'Tidak memiliki akses. Hubungi Super Admin.',
                ], 403);
            }

            return response()->view('errors.403-rbac', [], 403);
        }

        return $next($request);
    }
}
