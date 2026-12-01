<?php

declare(strict_types=1);

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Models\Outlet;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Onboarding\OnboardingWizardService;
use App\Services\Onboarding\RegionCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class OnboardingController extends Controller
{
    /**
     * @var list<string>
     */
    private const BUSINESS_TYPES = ['F&B', 'Ritel', 'Jasa', 'Lainnya'];

    /**
     * @var list<string>
     */
    private const INDUSTRIES = [
        'Kafe & Kedai Kopi',
        'Restoran & Rumah Makan',
        'Bakery & Dessert',
        'Minimarket & Sembako',
        'Fashion & Aksesoris',
        'Barbershop & Kecantikan',
        'Laundry & Jasa Harian',
        'Lainnya',
    ];

    public function __construct(
        private readonly OnboardingWizardService $wizardService,
        private readonly RegionCatalog $regions,
    ) {}

    public function index(): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::guard('web')->user();

        if ($user->isOnboarded()) {
            return redirect('/app/dashboard');
        }

        $nextStep = match ((int) $user->onboarding_step) {
            0 => 1,
            1 => 2,
            2 => 3,
            default => 4,
        };

        return redirect("/app/onboarding/step-{$nextStep}");
    }

    public function showStep1(): View|RedirectResponse
    {
        /** @var User $user */
        $user = Auth::guard('web')->user();
        if ($user->isOnboarded()) {
            return redirect('/app/dashboard');
        }

        return view('merchant.onboarding.step-1', [
            'user' => $user,
            'tenant' => $user->tenant,
            'businessTypes' => self::BUSINESS_TYPES,
            'industries' => self::INDUSTRIES,
        ]);
    }

    public function storeStep1(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::guard('web')->user();
        /** @var Tenant $tenant */
        $tenant = $user->tenant()->firstOrFail();

        $validated = $request->validate([
            'business_type' => ['required', 'string', Rule::in(self::BUSINESS_TYPES)],
            'industry' => ['required', 'string', 'max:100'],
            'instagram' => ['nullable', 'string', 'max:120'],
            'tiktok' => ['nullable', 'string', 'max:120'],
            'website' => ['nullable', 'string', 'max:255'],
        ]);

        $this->wizardService->saveStep1($user, $tenant, $validated, $request);

        return redirect('/app/onboarding/step-2')
            ->with('status', 'Profil usaha tersimpan. Lanjutkan alamat & outlet pertama Anda.');
    }

    public function showStep2(): View|RedirectResponse
    {
        /** @var User $user */
        $user = Auth::guard('web')->user();
        if ($user->isOnboarded()) {
            return redirect('/app/dashboard');
        }

        /** @var Tenant $tenant */
        $tenant = $user->tenant()->firstOrFail();
        $selectedProvince = (string) old('province', $tenant->province ?? '');
        $selectedCity = (string) old('city', $tenant->city ?? '');

        return view('merchant.onboarding.step-2', [
            'user' => $user,
            'tenant' => $tenant,
            'regionTree' => $this->regions->tree(),
            'provinces' => $this->regions->provinces(),
            'cities' => $selectedProvince !== '' ? $this->regions->citiesFor($selectedProvince) : [],
            'districts' => ($selectedProvince !== '' && $selectedCity !== '')
                ? $this->regions->districtsFor($selectedProvince, $selectedCity)
                : [],
        ]);
    }

    public function storeStep2(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::guard('web')->user();
        /** @var Tenant $tenant */
        $tenant = $user->tenant()->firstOrFail();

        $validated = $request->validate([
            'address' => ['required', 'string', 'min:5', 'max:500'],
            'province' => ['required', 'string', Rule::in($this->regions->provinces())],
            'city' => ['required', 'string', 'max:100'],
            'district' => ['required', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:10', 'regex:/^[0-9]{5}$/'],
        ], [
            'postal_code.regex' => 'Kode pos harus terdiri dari 5 digit angka.',
        ]);

        if (! $this->regions->isValidSelection($validated['province'], $validated['city'], $validated['district'])) {
            return back()
                ->withInput()
                ->withErrors(['district' => 'Kombinasi Provinsi, Kota/Kabupaten, dan Kecamatan tidak valid.']);
        }

        $outlet = $this->wizardService->saveStep2AndEnsureFirstOutlet($user, $tenant, $validated, $request);

        return redirect('/app/onboarding/step-3')
            ->with('status', "Alamat tersimpan dan outlet utama ({$outlet->code}) berhasil disiapkan.");
    }

    public function showStep3(): View|RedirectResponse
    {
        /** @var User $user */
        $user = Auth::guard('web')->user();
        if ($user->isOnboarded()) {
            return redirect('/app/dashboard');
        }

        return view('merchant.onboarding.step-3', [
            'user' => $user,
            'tenant' => $user->tenant,
        ]);
    }

    public function storeStep3(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::guard('web')->user();
        /** @var Tenant $tenant */
        $tenant = $user->tenant()->firstOrFail();

        $skip = $request->boolean('skip');
        if ($skip) {
            $this->wizardService->saveStep3Survey($user, $tenant, ['skip' => true], $request);

            return redirect('/app/onboarding/step-4');
        }

        $validated = $request->validate([
            'how_heard' => ['required', 'string', 'max:100'],
            'primary_goal' => ['required', 'string', 'max:120'],
        ]);

        $this->wizardService->saveStep3Survey($user, $tenant, [
            'skip' => false,
            'how_heard' => $validated['how_heard'],
            'primary_goal' => $validated['primary_goal'],
        ], $request);

        return redirect('/app/onboarding/step-4');
    }

    public function showStep4(): View|RedirectResponse
    {
        /** @var User $user */
        $user = Auth::guard('web')->user();
        if ($user->isOnboarded()) {
            return redirect('/app/dashboard');
        }

        /** @var Tenant $tenant */
        $tenant = $user->tenant()->firstOrFail();
        $firstOutlet = Outlet::query()->orderBy('id')->first();

        return view('merchant.onboarding.step-4', [
            'user' => $user,
            'tenant' => $tenant,
            'firstOutlet' => $firstOutlet,
        ]);
    }

    public function storeStep4(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::guard('web')->user();
        /** @var Tenant $tenant */
        $tenant = $user->tenant()->firstOrFail();

        $request->validate([
            'confirm_ready' => ['accepted'],
        ], [
            'confirm_ready.accepted' => 'Centang konfirmasi kesiapan usaha sebelum menyelesaikan onboarding.',
        ]);

        try {
            $this->wizardService->completeStep4($user, $tenant, $request);
        } catch (RuntimeException $exception) {
            return redirect('/app/onboarding/step-1')
                ->withErrors(['onboarding' => $exception->getMessage()]);
        }

        return redirect('/app/dashboard')
            ->with('status', 'Onboarding selesai! Usaha dan outlet utama Anda siap digunakan.');
    }

    public function regions(Request $request): JsonResponse
    {
        $province = (string) $request->query('province', '');
        $city = (string) $request->query('city', '');

        if ($province !== '' && $city !== '') {
            return response()->json([
                'province' => $province,
                'city' => $city,
                'districts' => $this->regions->districtsFor($province, $city),
            ]);
        }

        if ($province !== '') {
            return response()->json([
                'province' => $province,
                'cities' => $this->regions->citiesFor($province),
            ]);
        }

        return response()->json([
            'provinces' => $this->regions->provinces(),
            'tree' => $this->regions->tree(),
        ]);
    }
}
