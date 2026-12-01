<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Auth\EmailVerificationService;
use App\Services\Auth\OtpService;
use App\Services\Auth\SessionRegistryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function __construct(
        private readonly OtpService $otpService,
        private readonly EmailVerificationService $emailVerificationService,
        private readonly SessionRegistryService $sessionRegistry,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function showStep1(): View
    {
        return view('auth.register');
    }

    public function submitStep1(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'business_name' => ['required', 'string', 'min:2', 'max:150'],
            'owner_name' => ['required', 'string', 'min:2', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'phone' => ['required', 'string', 'min:9', 'max:20', 'regex:/^[0-9+\-\s]+$/'],
            'consent' => ['accepted'],
        ], [
            'consent.accepted' => 'Anda harus menyetujui Kebijakan Privasi & Ketentuan Layanan untuk mendaftar.',
        ]);

        $normalizedEmail = strtolower(trim($validated['email']));
        $existingOwner = User::withoutGlobalScopes()
            ->where('email', $normalizedEmail)
            ->where('role', 'owner')
            ->exists();

        if ($existingOwner) {
            return back()
                ->withInput($request->except('consent'))
                ->withErrors(['email' => 'Email sudah terdaftar. Silakan masuk atau gunakan email lain.']);
        }

        $normalizedPhone = $this->otpService->normalizeTarget($validated['phone']);

        $request->session()->put('registration', [
            'business_name' => trim($validated['business_name']),
            'owner_name' => trim($validated['owner_name']),
            'email' => $normalizedEmail,
            'phone' => $normalizedPhone,
            'otp_verified' => false,
            'consent_accepted_at' => now()->toIso8601String(),
        ]);

        $this->otpService->issue(
            target: $normalizedPhone,
            channel: 'whatsapp',
            purpose: 'register',
            request: $request,
        );

        return redirect('/register/otp')->with('status', 'Kode OTP 6 digit telah dikirim ke WhatsApp Anda.');
    }

    public function showOtp(Request $request): View|RedirectResponse
    {
        $pending = $request->session()->get('registration');
        if (! is_array($pending) || empty($pending['phone'])) {
            return redirect('/register');
        }

        return view('auth.register-otp', [
            'phone' => $pending['phone'],
            'email' => $pending['email'] ?? '',
        ]);
    }

    public function verifyOtp(Request $request): RedirectResponse
    {
        $pending = $request->session()->get('registration');
        if (! is_array($pending) || empty($pending['phone'])) {
            return redirect('/register');
        }

        $validated = $request->validate([
            'otp_code' => ['required', 'digits:6'],
        ]);

        $result = $this->otpService->verify(
            target: (string) $pending['phone'],
            code: (string) $validated['otp_code'],
            purpose: 'register',
            request: $request,
        );

        if (! $result['valid']) {
            $message = match ($result['reason']) {
                'expired' => 'Kode OTP sudah kedaluwarsa (5 menit). Silakan kirim ulang.',
                'max_attempts' => 'Batas 5 kali percobaan terlampaui. Silakan minta kode OTP baru.',
                default => "Kode OTP tidak cocok. Sisa percobaan: {$result['remaining_attempts']}.",
            };

            return back()->withErrors(['otp_code' => $message]);
        }

        $pending['otp_verified'] = true;
        $request->session()->put('registration', $pending);

        return redirect('/register/password');
    }

    public function resendOtp(Request $request): RedirectResponse
    {
        $pending = $request->session()->get('registration');
        if (! is_array($pending) || empty($pending['phone'])) {
            return redirect('/register');
        }

        $this->otpService->issue(
            target: (string) $pending['phone'],
            channel: 'whatsapp',
            purpose: 'register',
            request: $request,
        );

        return back()->with('status', 'Kode OTP baru telah dikirim.');
    }

    public function showPassword(Request $request): View|RedirectResponse
    {
        $pending = $request->session()->get('registration');
        if (! is_array($pending) || empty($pending['otp_verified'])) {
            return redirect('/register');
        }

        return view('auth.register-password', [
            'businessName' => $pending['business_name'] ?? '',
            'email' => $pending['email'] ?? '',
        ]);
    }

    public function completeRegistration(Request $request): RedirectResponse
    {
        $pending = $request->session()->get('registration');
        if (! is_array($pending) || empty($pending['otp_verified'])) {
            return redirect('/register');
        }

        $validated = $request->validate([
            'password' => [
                'required',
                'string',
                'min:8',
                'max:20',
                'confirmed',
                'regex:/^(?=.*[A-Za-z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,20}$/',
            ],
        ], [
            'password.regex' => 'Kata sandi harus 8–20 karakter dan mengandung minimal 1 huruf, 1 angka, dan 1 simbol.',
        ]);

        /** @var array{tenant: Tenant, user: User} $created */
        $created = DB::transaction(function () use ($pending, $validated): array {
            $slugBase = Str::slug((string) $pending['business_name']) ?: 'usaha';
            $slug = substr($slugBase, 0, 88).'-'.Str::lower(Str::random(6));

            $tenant = Tenant::query()->create([
                'name' => (string) $pending['business_name'],
                'slug' => $slug,
                'phone' => (string) $pending['phone'],
                'email' => (string) $pending['email'],
                'status' => 'trial',
                'trial_ends_at' => now()->addDays(14),
                'setup_step' => 0,
            ]);

            $user = User::withoutGlobalScopes()->create([
                'tenant_id' => $tenant->id,
                'name' => (string) $pending['owner_name'],
                'email' => (string) $pending['email'],
                'password_hash' => Hash::make((string) $validated['password']),
                'phone' => (string) $pending['phone'],
                'role' => 'owner',
                'is_active' => true,
                'onboarding_step' => 0,
                'last_login_at' => now(),
            ]);

            $tenant->forceFill(['owner_user_id' => $user->id])->save();

            return ['tenant' => $tenant, 'user' => $user];
        });

        $request->session()->forget('registration');

        Auth::guard('web')->login($created['user'], false);
        $request->session()->regenerate();

        $this->sessionRegistry->recordMerchantLogin(
            user: $created['user'],
            sessionId: $request->session()->getId(),
            rememberMe: false,
            request: $request,
        );

        $this->emailVerificationService->sendForUser($created['user'], false, $request);

        $this->auditLogger->log(
            actorType: 'user',
            actorId: $created['user']->id,
            tenantId: $created['tenant']->id,
            action: 'tenant.registered',
            entityType: 'tenant',
            entityId: $created['tenant']->id,
            metadata: ['status' => 'trial', 'trial_days' => 14],
            request: $request,
        );

        return redirect('/verify-email/notice')
            ->with('status', 'Akun usaha berhasil dibuat. Cek email Anda untuk verifikasi dalam 24 jam.');
    }
}
