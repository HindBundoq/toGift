<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\AccountIdentity;
use Illuminate\Auth\Events\Registered;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleAuthController extends Controller
{
    public function redirect(Request $request): RedirectResponse
    {
        $context = $request->query('context', 'personal');
        $screen = $request->query('screen', 'login');
        $context = in_array($context, ['personal', 'sell', 'vendor'], true) ? $context : 'personal';
        $screen = in_array($screen, ['login', 'register', 'vendor', 'sell'], true) ? $screen : 'login';

        $intent = ['context' => $context, 'screen' => $screen, 'expires' => now()->addMinutes(10)->timestamp];
        $request->session()->forget('google.link');

        if (! $this->configured()) {
            return $this->failure($intent, __('Google sign-in is not configured yet. Use email to continue.'));
        }

        $request->session()->put('google.intent', $intent);

        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        $intent = $request->session()->pull('google.intent');

        if (! $this->configured() || ! $this->validIntent($intent)) {
            return $this->failure($intent ?? []);
        }

        try {
            // Socialite checks the session state and exchanges the authorization code.
            $google = Socialite::driver('google')->user();
        } catch (Throwable) {
            return $this->failure($intent);
        }

        $id = $google->getId();
        $email = Str::lower((string) $google->getEmail());
        $raw = $google->getRaw();

        if (! is_string($id) || $id === '' || strlen($id) > 255
            || ! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255
            || ! filter_var($raw['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            return $this->failure($intent, __('Google did not provide a verified email address.'));
        }

        // Google is authoritative for Gmail and managed Google Workspace addresses.
        $verified = str_ends_with($email, '@gmail.com') || filled($raw['hd'] ?? null);
        $user = User::where('google_id', $id)->first();

        if ($user) {
            if (! $this->canUseGoogle($user)) {
                return $this->failure($intent);
            }

            if ($verified && $user->email === $email && ! $user->hasVerifiedEmail()) {
                $user->markEmailAsVerified();
            }

            return $this->signIn($request, $user, $intent);
        }

        if ($user = User::where('email', $email)->first()) {
            if (! $this->canUseGoogle($user) || $user->google_id !== null) {
                return $this->failure($intent);
            }

            // Matching email alone is not proof of ownership of an existing toGift account.
            $request->session()->put('google.link', [
                'user_id' => $user->id, 'google_id' => $id, 'email' => $email,
                'verified' => $verified, 'intent' => $intent,
            ]);

            return redirect()->route('google.link');
        }

        [$first, $last] = AccountIdentity::nameParts((string) ($google->getName() ?: 'toGift Member'));

        try {
            $user = new User([
                'first_name' => mb_substr($first ?: 'toGift', 0, 50),
                'last_name' => mb_substr($last, 0, 50),
                'username' => AccountIdentity::username($first.' '.$last),
                'email' => $email,
                'password' => Str::random(64),
            ]);
            $user->forceFill(['google_id' => $id, 'email_verified_at' => $verified ? now() : null])->save();
        } catch (UniqueConstraintViolationException) {
            return $this->failure($intent);
        }

        event(new Registered($user));

        return $this->signIn($request, $user, $intent);
    }

    public function showLink(Request $request): View|RedirectResponse
    {
        $pending = $request->session()->get('google.link');

        if (! $this->validIntent($pending['intent'] ?? null)) {
            $request->session()->forget('google.link');

            return $this->failure($pending['intent'] ?? []);
        }

        return view('auth.google-link', ['email' => $pending['email']]);
    }

    public function link(Request $request): RedirectResponse
    {
        $pending = $request->session()->get('google.link');
        $intent = $pending['intent'] ?? [];

        if (! $this->validIntent($intent)) {
            $request->session()->forget('google.link');

            return $this->failure($intent);
        }

        $data = $request->validate(['password' => ['required', 'string']]);

        try {
            $user = DB::transaction(function () use ($pending, $data) {
                $user = User::lockForUpdate()->find($pending['user_id']);

                if (! $user || ! $this->canUseGoogle($user) || $user->email !== $pending['email']
                    || $user->google_id !== null || ! Hash::check($data['password'], $user->password)) {
                    return null;
                }

                $user->forceFill(['google_id' => $pending['google_id']]);

                if ($pending['verified'] && ! $user->hasVerifiedEmail()) {
                    $user->email_verified_at = now();
                }

                $user->save();

                return $user;
            });
        } catch (UniqueConstraintViolationException) {
            $request->session()->forget('google.link');

            return $this->failure($intent);
        }

        if (! $user) {
            return back()->withErrors(['password' => __('The password is incorrect or the account could not be linked.')]);
        }

        $request->session()->forget('google.link');

        return $this->signIn($request, $user, $intent);
    }

    private function configured(): bool
    {
        return filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'))
            && filled(config('services.google.redirect'));
    }

    private function validIntent(?array $intent): bool
    {
        return ($intent['expires'] ?? 0) >= now()->timestamp;
    }

    private function canUseGoogle(User $user): bool
    {
        return $user->is_active && ! $user->isAdmin();
    }

    private function signIn(Request $request, User $user, array $intent): RedirectResponse
    {
        Auth::login($user);
        $request->session()->regenerate();

        if ($intent['context'] === 'vendor') {
            $request->session()->forget('url.intended');

            // The existing owner login chooses the correct destination and enforces verification/approval.
            return redirect()->route('vendor.login');
        }

        if ($intent['context'] === 'sell') {
            $request->session()->forget('url.intended');

            return redirect()->route($user->isPersonal() ? 'vendor.application' : 'dashboard');
        }

        if (! $user->isPersonal() && in_array(parse_url($request->session()->get('url.intended', ''), PHP_URL_PATH), ['/home', '/sell/apply'], true)) {
            $request->session()->forget('url.intended');
        }

        return redirect()->intended(route('dashboard', absolute: false));
    }

    private function failure(array $intent, ?string $message = null): RedirectResponse
    {
        $route = match ($intent['screen'] ?? null) {
            'register' => 'register',
            'vendor' => 'vendor.login',
            'sell' => 'vendor.apply',
            default => 'login',
        };
        $parameters = ($intent['context'] ?? null) === 'sell' && in_array($route, ['login', 'register'], true)
            ? ['to' => 'sell'] : [];

        return redirect()->route($route, $parameters)->with('error', $message ?? __('Google sign-in could not be completed. Please try again.'));
    }
}
