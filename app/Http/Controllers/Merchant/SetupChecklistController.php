<?php

declare(strict_types=1);

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Setup\SetupChecklistService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

class SetupChecklistController extends Controller
{
    public function __construct(private readonly SetupChecklistService $checklistService) {}

    public function completeStep(Request $request, string $stepKey): JsonResponse|RedirectResponse
    {
        /** @var User $user */
        $user = Auth::guard('web')->user();
        $tenant = $user->tenant;

        if (! $tenant) {
            return redirect('/app/onboarding');
        }

        try {
            $result = $this->checklistService->completeStep($user, $tenant, $stepKey, $request);
        } catch (InvalidArgumentException $exception) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $exception->getMessage()], 422);
            }

            return back()->withErrors(['setup' => $exception->getMessage()]);
        }

        $message = $result['just_completed']
            ? 'Setup selesai! Mulai jualan sekarang.'
            : 'Langkah setup berhasil ditandai selesai.';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'just_completed' => $result['just_completed'],
                'checklist' => $result['checklist'],
            ]);
        }

        return redirect('/app/dashboard')->with('status', $message);
    }

    public function dismiss(Request $request): JsonResponse|RedirectResponse
    {
        /** @var User $user */
        $user = Auth::guard('web')->user();
        $tenant = $user->tenant;

        if (! $tenant) {
            return redirect('/app/onboarding');
        }

        $this->checklistService->dismiss($user, $tenant, $request);

        $message = 'Checklist setup disembunyikan. Semua menu tetap dapat diakses normal.';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'dismissed' => true,
            ]);
        }

        return redirect('/app/dashboard')->with('status', $message);
    }
}
