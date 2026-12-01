<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Auth\EmailVerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class EmailVerificationController extends Controller
{
    public function __construct(
        private readonly EmailVerificationService $verificationService,
    ) {}

    public function notice(Request $request): View|RedirectResponse
    {
        $user = Auth::guard('web')->user();
        if (! $user instanceof User) {
            return redirect('/login');
        }

        if ($user->email_verified_at !== null) {
            return redirect('/app/dashboard');
        }

        return view('auth.verify-email', [
            'email' => $user->email,
        ]);
    }

    public function verify(Request $request, string $token): RedirectResponse
    {
        $user = $this->verificationService->verifyToken($token, $request);
        if (! $user) {
            return redirect('/login')->withErrors([
                'email' => 'Tautan verifikasi email tidak valid atau sudah kedaluwarsa (24 jam).',
            ]);
        }

        if (Auth::guard('web')->check()) {
            return redirect('/app/dashboard')->with('status', 'Email berhasil diverifikasi.');
        }

        return redirect('/login')->with('status', 'Email berhasil diverifikasi. Silakan masuk ke dashboard.');
    }

    public function resend(Request $request): RedirectResponse
    {
        $user = Auth::guard('web')->user();
        if (! $user instanceof User) {
            return redirect('/login');
        }

        if ($user->email_verified_at !== null) {
            return redirect('/app/dashboard');
        }

        $result = $this->verificationService->sendForUser($user, true, $request);

        if (! $result['sent']) {
            return back()->withErrors([
                'email' => 'Batas maksimal kirim ulang verifikasi email (3× dalam 24 jam) telah tercapai.',
            ]);
        }

        return back()->with(
            'status',
            "Email verifikasi baru dikirim. Sisa kuota kirim ulang 24 jam: {$result['remaining_resends']}.",
        );
    }
}
