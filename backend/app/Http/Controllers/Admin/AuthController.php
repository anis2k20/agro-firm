<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $email = $request->validated('email');
        $throttleKey = Str::transliterate(Str::lower($email).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'email' => __('admin.auth.throttle', ['seconds' => $seconds]),
            ]);
        }

        $attempted = Auth::attempt(
            [
                'email' => $email,
                'password' => $request->validated('password'),
                'is_active' => true,
            ],
            $request->boolean('remember'),
        );

        if (! $attempted) {
            RateLimiter::hit($throttleKey, 60);

            $inactive = \App\Models\User::query()
                ->where('email', $email)
                ->where('is_active', false)
                ->exists();

            throw ValidationException::withMessages([
                'email' => __($inactive ? 'admin.auth.inactive' : 'admin.auth.failed'),
            ]);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        $locale = $request->user()?->locale;
        if (in_array($locale, ['bn', 'en'], true)) {
            app()->setLocale($locale);
        }

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('status', __('admin.auth.logout_success'));
    }
}
