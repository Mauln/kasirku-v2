<?php

declare(strict_types=1);

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Models\Outlet;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Outlet\OutletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class OutletController extends Controller
{
    /**
     * @var list<string>
     */
    private const TIMEZONES = [
        'Asia/Jakarta',
        'Asia/Makassar',
        'Asia/Jayapura',
    ];

    public function __construct(private readonly OutletService $outletService) {}

    public function index(): View
    {
        /** @var User $user */
        $user = Auth::guard('web')->user();
        /** @var Tenant $tenant */
        $tenant = $user->tenant()->firstOrFail();

        $outlets = Outlet::query()
            ->withCount('userOutlets')
            ->orderBy('id')
            ->get();

        return view('merchant.outlets.index', [
            'user' => $user,
            'tenant' => $tenant,
            'outlets' => $outlets,
            'timezones' => self::TIMEZONES,
            'canCreateMultiOutlet' => $this->outletService->canCreateAdditionalOutlet($tenant),
            'multiOutletBlockMessage' => $this->outletService->multiOutletBlockMessage($tenant),
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = Auth::guard('web')->user();
        /** @var Tenant $tenant */
        $tenant = $user->tenant()->firstOrFail();

        $blockMessage = $this->outletService->multiOutletBlockMessage($tenant);
        if ($blockMessage !== null) {
            if ($request->expectsJson()) {
                return response()->json([
                    'code' => 'MULTI_OUTLET_REQUIRED',
                    'message' => $blockMessage,
                ], 403);
            }

            abort(403, $blockMessage);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'code' => ['nullable', 'string', 'max:50', 'regex:/^[A-Za-z0-9\-_]+$/'],
            'address' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]+$/'],
            'timezone' => ['required', 'string', Rule::in(self::TIMEZONES)],
            'tax_inclusive' => ['nullable', 'boolean'],
        ]);

        try {
            $outlet = $this->outletService->createOutlet($user, $tenant, [
                'name' => $validated['name'],
                'code' => $validated['code'] ?? null,
                'address' => $validated['address'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'timezone' => $validated['timezone'],
                'tax_inclusive' => $request->boolean('tax_inclusive'),
            ], $request);
        } catch (RuntimeException $exception) {
            if ($exception->getCode() === 403) {
                abort(403, $exception->getMessage());
            }

            return back()->withInput()->withErrors(['outlet' => $exception->getMessage()]);
        }

        if ($request->expectsJson()) {
            return response()->json(['outlet' => $outlet], 201);
        }

        return redirect('/app/outlets')
            ->with('status', "Outlet {$outlet->name} ({$outlet->code}) berhasil ditambahkan.");
    }

    public function update(Request $request, int $outletId): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = Auth::guard('web')->user();
        $outlet = Outlet::query()->findOrFail($outletId);

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'address' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]+$/'],
            'timezone' => ['required', 'string', Rule::in(self::TIMEZONES)],
            'tax_inclusive' => ['nullable', 'boolean'],
        ]);

        $updated = $this->outletService->updateOutlet($user, $outlet, [
            'name' => $validated['name'],
            'address' => $validated['address'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'timezone' => $validated['timezone'],
            'tax_inclusive' => $request->boolean('tax_inclusive'),
        ], $request);

        if ($request->expectsJson()) {
            return response()->json(['outlet' => $updated]);
        }

        return redirect('/app/outlets')
            ->with('status', "Outlet {$updated->name} berhasil diperbarui.");
    }

    public function toggle(Request $request, int $outletId): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = Auth::guard('web')->user();
        $outlet = Outlet::query()->findOrFail($outletId);

        try {
            $updated = $this->outletService->toggleActive($user, $outlet, $request);
        } catch (RuntimeException $exception) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $exception->getMessage()], 422);
            }

            return back()->withErrors(['outlet' => $exception->getMessage()]);
        }

        if ($request->expectsJson()) {
            return response()->json(['outlet' => $updated]);
        }

        $label = $updated->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect('/app/outlets')
            ->with('status', "Outlet {$updated->name} berhasil {$label}.");
    }
}
