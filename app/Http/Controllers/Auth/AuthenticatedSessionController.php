<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        // Sign-ins from the partner page continue to the store application.
        if ($request->input('to') === 'sell') {
            $request->session()->put('url.intended', route('vendor.application'));
        }

        // Public login must not send a non-admin account to the admin workspace.
        $intended = $request->session()->get('url.intended', '');
        $path = parse_url($intended, PHP_URL_PATH);

        if (($path === '/admin' || (is_string($path) && str_starts_with($path, '/admin/')))
            || (! $request->user()->isPersonal() && in_array($path, ['/home', '/sell/apply'], true))) {
            $request->session()->forget('url.intended');
        }

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $wasAdmin = $request->user()?->isAdmin();
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return $wasAdmin ? redirect()->route('admin.login') : redirect('/');
    }
}
