<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PartialResponseMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->header('X-Partial') === 'true') {
            $response->headers->set('X-Partial-Response', 'true');
            $response->headers->set('Vary', 'X-Partial');
        }

        return $response;
    }
}
