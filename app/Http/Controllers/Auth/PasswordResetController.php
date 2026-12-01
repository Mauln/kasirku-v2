<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Auth\PasswordResetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function __construct(
        private readonly PasswordResetService $passwordResetService,
    ) {}

    public function showForgot(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
        ]);

        $this->passwordResetService->requestReset((string) $validated['email'], $request);

        return back()->with(
            'status',
            'Jika email terdaftar, tautan atur ulang kata sandi (berlaku 30 menit) telah dikirim.',
        );
    }

    public function showResetForm(string $token): View|RedirectResponse
    {
        if (! $this->passwordResetService->findValidToken($token)) {
            return redirect('/forgot-password')->withErrors([
                'email' => 'Tautan atur ulang kata sandi tidak valid atau sudah kedaluwarsa (30 menit).',
            ]);
        }

        return view('auth.reset-password', ['token' => $token]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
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

        $resetDone = $this->passwordResetService->resetPassword(
            plainToken: (string) $validated['token'],
            newPassword: (string) $validated['password'],
            request: $request,
        );

        if (! $resetDone) {
            return redirect('/forgot-password')->withErrors([
                'email' => 'Tautan atur ulang kata sandi tidak valid atau sudah digunakan.',
            ]);
        }

        return redirect('/login')->with(
            'status',
            'Kata sandi berhasil diperbarui dan semua sesi aktif sebelumnya telah dicabut.',
        );
    }
}
