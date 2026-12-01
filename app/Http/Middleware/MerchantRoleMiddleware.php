<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\Auth\RbacMatrix;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class MerchantRoleMiddleware
{
    public function __construct(private readonly RbacMatrix $rbac) {}

    public function handle(Request $request, Closure $next, string $requirement): Response
    {
        $user = Auth::guard('web')->user();

        if (! $user instanceof User) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Unauthenticated.'], 401)
                : redirect('/login');
        }

        $authorized = false;
        if (str_contains($requirement, ':')) {
            [$module, $mode] = explode(':', $requirement, 2);
            $authorized = $this->rbac->merchantCan($user->role, $module, $mode);
        } else {
            $allowedRoles = array_map('trim', explode('|', $requirement));
            $authorized = in_array($user->role, $allowedRoles, true);
        }

        if (! $authorized) {
            if ($request->expectsJson()) {
                return response()->json([
                    'code' => 'FORBIDDEN_ROLE',
                    'message' => 'Tidak memiliki akses untuk tindakan ini.',
                ], 403);
            }

            return response()->view('errors.403-rbac', [], 403);
        }

        return $next($request);
    }
}
