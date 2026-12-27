<x-layouts.auth theme="signup" :title="__('Sign up')" :heading="__('Create your account')" :sub="__('Make a wish. Share the joy.')">
    <x-google-auth :context="request('to') === 'sell' ? 'sell' : 'personal'" screen="register" />
    <form id="registration-form" method="POST" action="{{ route('register') }}">
        @csrf
        <x-field name="full_name" :label="__('Full name')" required autocomplete="name" maxlength="100" :placeholder="__('Your name')" />
        <x-field name="email" type="email" :label="__('Email')" required autocomplete="email" maxlength="255" dir="ltr" placeholder="name@example.com" />
        <x-field name="password" type="password" :reveal="true" :label="__('Password')" required autocomplete="new-password" minlength="8" :placeholder="__('Create a password')" aria-describedby="password-strength" />
        <details class="auth-password-rules" id="password-strength">
            <summary>{{ __('8+ characters, uppercase, lowercase, number, symbol.') }}</summary>
            <ul aria-live="polite">
                @foreach(['length' => 'At least 8 characters', 'upper' => 'One uppercase English letter', 'lower' => 'One lowercase English letter', 'number' => 'One number', 'symbol' => 'One special character'] as $rule => $message)
                    <li data-password-rule="{{ $rule }}">{{ __($message) }}</li>
                @endforeach
            </ul>
        </details>
        <button type="submit" class="btn auth-panel__submit">{{ __('Create account') }} <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
    </form>
    <p class="auth-panel__switch">{{ __('Already have an account?') }} <a href="{{ route('login', request('to') === 'sell' ? ['to' => 'sell'] : []) }}">{{ __('Sign in') }}</a></p>
    <p class="auth-panel__vendor">{{ __('Own a gift shop?') }} <a href="{{ route('vendor.apply') }}">{{ __('Sell on toGift') }}</a></p>
    <script>
    (() => {
        const password = document.getElementById('f-password');
        const details = document.getElementById('password-strength');
        password.addEventListener('focus', () => { details.open = true; });
        password.addEventListener('input', () => {
            const value = password.value;
            const rules = {
                length: Array.from(value).length >= 8,
                upper: /[A-Z]/.test(value),
                lower: /[a-z]/.test(value),
                number: /[0-9]/.test(value),
                symbol: /[^\p{L}\p{N}\s]/u.test(value),
            };
            details.querySelectorAll('[data-password-rule]').forEach(row => {
                row.dataset.met = String(rules[row.dataset.passwordRule]);
            });
        });
    })();
    </script>
</x-layouts.auth>
