<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\AccountIdentity;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules;
use Illuminate\View\View;
use Illuminate\Validation\ValidationException;

class RegisteredUserController extends Controller
{
    public function create(Request $request): View
    {
        // Accounts created from the partner page continue to the store application.
        if ($request->query('to') === 'sell') {
            $request->session()->put('url.intended', route('vendor.application'));
        }

        return view('auth.register');
    }

    private function normalizeUsername(string $username): string
    {
        return strtolower(preg_replace('/\s+/u', '_', trim($username)) ?? $username);
    }

    public function usernameAvailability(Request $request): JsonResponse
    {
        $username = $request->query('username');
        if (! is_string($username)) {
            return response()->json(['available' => false], 422);
        }
        $username = $this->normalizeUsername($username);
        if (! preg_match('/\A[a-z0-9_.]{3,25}\z/', $username)) {
            return response()->json(['available' => false], 422);
        }

        return response()->json(['available' => ! User::where('username', $username)->exists()])
            ->header('Cache-Control', 'no-store');
    }

    // Delivery details are optional here and can be completed later in settings.
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', Rules\Password::min(8), 'regex:/[A-Z]/', 'regex:/[a-z]/', 'regex:/[0-9]/', 'regex:/[^\p{L}\p{N}\s]/u'],
        ], ['password.regex' => __('Meet all password requirements.')]);

        [$firstName, $lastName] = AccountIdentity::nameParts($data['full_name']);

        if ($firstName === '' || mb_strlen($firstName) > 50 || mb_strlen($lastName) > 50) {
            throw ValidationException::withMessages(['full_name' => __('Each part of your name must be at most 50 characters.')]);
        }

        $user = User::create([
            'first_name' => $firstName,
            'last_name' => $lastName,
            'username' => AccountIdentity::username($data['full_name']),
            'email' => $data['email'],
            'password' => $data['password'],
        ]);

        event(new Registered($user));
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }
}
