<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureOnboardedMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('web')->user();

        if (! $user instanceof User) {
            return redirect('/login');
        }

        if (! $user->isOnboarded()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'code' => 'ONBOARDING_REQUIRED',
                    'message' => 'Selesaikan onboarding usaha terlebih dahulu.',
                    'redirect' => '/app/onboarding',
                ], 403);
            }

            return redirect('/app/onboarding');
        }

        return $next($request);
    }
}
