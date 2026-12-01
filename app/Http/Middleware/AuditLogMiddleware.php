<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\AdminUser;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuditLogMiddleware
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true) && $response->getStatusCode() < 500) {
            $admin = Auth::guard('admin')->user();
            $user = Auth::guard('web')->user();

            $actorType = 'system';
            $actorId = null;
            $tenantId = null;

            if ($admin instanceof AdminUser) {
                $actorType = 'admin';
                $actorId = $admin->id;
            } elseif ($user instanceof User) {
                $actorType = 'user';
                $actorId = $user->id;
                $tenantId = $user->tenant_id;
            }

            $routeName = $request->route()?->getName() ?: $request->path();

            $this->auditLogger->log(
                actorType: $actorType,
                actorId: $actorId,
                tenantId: $tenantId,
                action: 'http.'.strtolower($request->method()).':'.$routeName,
                entityType: 'route',
                entityId: substr($request->path(), 0, 36),
                metadata: [
                    'status' => $response->getStatusCode(),
                    'path' => $request->path(),
                ],
                request: $request,
            );
        }

        return $response;
    }
}
