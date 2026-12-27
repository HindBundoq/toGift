<x-layouts.auth theme="signin" :title="__('Sign in')" :heading="__('Welcome back')" :sub="__('Your wishes are waiting.')">
    <x-google-auth :context="request('to') === 'sell' ? 'sell' : 'personal'" />
    <form method="POST" action="{{ route('login') }}">
        @csrf
        @if(request('to') === 'sell')<input type="hidden" name="to" value="sell">@endif
        <x-field name="email" type="email" :label="__('Email')" required autocomplete="username" dir="ltr" placeholder="name@example.com" />
        <x-field name="password" type="password" :reveal="true" :label="__('Password')" required autocomplete="current-password" :placeholder="__('Enter your password')" />

        <div class="auth-panel__options">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="remember" id="remember" @checked(old('remember'))>
                <label class="form-check-label" for="remember">{{ __('Keep me logged in') }}</label>
            </div>
            @if(Route::has('password.request'))
                <a href="{{ route('password.request') }}">{{ __('Forgot password?') }}</a>
            @endif
        </div>

        <button type="submit" class="btn auth-panel__submit">{{ __('Sign in') }} <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
    </form>
    <p class="auth-panel__switch">{{ __('New here?') }} <a href="{{ route('register', request('to') === 'sell' ? ['to' => 'sell'] : []) }}">{{ __('Create an account') }}</a></p>
</x-layouts.auth>
