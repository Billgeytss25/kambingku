<?php

/**
 * [PAGE-DESCRIPTION] Controller Autentikasi KambingKu untuk Halaman 1 (/login) dan proses logout sesi pengguna (Mas Dwi & Bu Hesti).
 * [CTRL+F ANCHOR] CONTROLLER-AUTH-LOGIN
 * [IMAGE-PLACEHOLDER] Halaman login memuat /images/logo/light-toggle.png, /images/logo/dark-toggle-v2.png, dan /images/partners/logo_goate.jpeg.
 */

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class LoginController extends Controller
{
    // [CTRL+F ANCHOR] GOOGLE-OAUTH-WHITELIST-GOATE-FARM
    public const GOOGLE_OAUTH_WHITELIST = [
        'farmbianglala@gmail.com' => 'dwi@kambingku.id',
        'hestymanwani@gmail.com' => 'hesti@kambingku.id',
    ];

    public function create(): Response
    {
        return Inertia::render('Auth/Login');
    }

    // [CTRL+F ANCHOR] AUTH-MANUAL-BCRYPT-LOGIN
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $credentials = [
            'email' => strtolower(trim((string) $validated['email'])),
            'password' => (string) $validated['password'],
        ];

        $remember = $request->boolean('remember');

        if (! Auth::attempt($credentials, $remember)) {
            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi tidak sesuai dengan akun Goate Farm yang terdaftar.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended('/dashboard');
    }

    // [CTRL+F ANCHOR] AUTH-GOOGLE-WHITELIST-HANDLER
    public function googleWhitelistLogin(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'google_email' => ['required', 'string', 'email'],
        ], [
            'google_email.required' => 'Masukkan alamat email Google Goate Farm yang terdaftar.',
            'google_email.email' => 'Format alamat email Google tidak valid.',
        ]);

        $normalizedGoogleEmail = strtolower(trim((string) $validated['google_email']));

        if (! array_key_exists($normalizedGoogleEmail, self::GOOGLE_OAUTH_WHITELIST)) {
            throw ValidationException::withMessages([
                'google_email' => 'Akses Google OAuth ditolak: email tidak terdaftar pada whitelist resmi Goate Farm Cirebon.',
            ]);
        }

        $targetAccountEmail = self::GOOGLE_OAUTH_WHITELIST[$normalizedGoogleEmail];
        $user = User::where('email', $targetAccountEmail)->first();

        if (! $user) {
            throw ValidationException::withMessages([
                'google_email' => 'Akun sistem Goate Farm terkait belum tersedia di database.',
            ]);
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->intended('/dashboard');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}
