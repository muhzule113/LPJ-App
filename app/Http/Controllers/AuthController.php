<?php

namespace App\Http\Controllers;

use App\Domain\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        return Auth::check() ? redirect()->route('dashboard') : view('auth.login');
    }

    public function login(Request $request, AuditLogger $audit): RedirectResponse
    {
        $credentials = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string'], 'remember' => ['nullable', 'boolean']]);
        if (! Auth::validate(['email' => $credentials['email'], 'password' => $credentials['password'], 'is_active' => true])) {
            $audit->record('auth.login_failed', null, null, ['email' => strtolower($credentials['email'])]);

            return back()->withInput($request->only('email', 'remember'))->withErrors(['email' => 'Email atau kata sandi tidak sesuai.']);
        }
        Auth::attempt(['email' => $credentials['email'], 'password' => $credentials['password'], 'is_active' => true], (bool) ($credentials['remember'] ?? false));
        $request->session()->regenerate();
        $request->user()->forceFill(['last_login_at' => now('UTC'), 'last_login_ip' => $request->ip()])->save();
        $audit->record('auth.login', $request->user(), null, ['success' => true], $request->user()->id);

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request, AuditLogger $audit): RedirectResponse
    {
        if ($request->user()) {
            $audit->record('auth.logout', $request->user(), null, ['success' => true], $request->user()->id);
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
