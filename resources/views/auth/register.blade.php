<x-layouts.auth theme="signup" :title="__('Sign up')" :heading="__('Create your account')" :sub="__('Start your wishlist and make every occasion a little more special.')">
    <form id="registration-form" method="POST" action="{{ route('register') }}">
        @csrf
        <x-field name="full_name" :label="__('Full name')" required autocomplete="name" maxlength="101" />
        <x-field name="email" type="email" :label="__('Email')" required autocomplete="email" maxlength="255" dir="ltr" placeholder="name@example.com" />
        <x-field name="password" type="password" :reveal="true" :label="__('Password')" required autocomplete="new-password" minlength="8" />
        <div class="mb-3" id="password-strength">
            <div class="form-label">{{ __('Required password conditions') }}</div>
            <ul class="list-unstyled small mb-2" aria-live="polite">
                <li class="mb-1" data-password-rule="length"><i class="bi bi-circle me-2" aria-hidden="true"></i><span>{{ __('At least 8 characters') }}</span><span class="visually-hidden" data-rule-status></span></li>
                <li class="mb-1" data-password-rule="upper"><i class="bi bi-circle me-2" aria-hidden="true"></i><span>{{ __('One uppercase English letter') }}</span><span class="visually-hidden" data-rule-status></span></li>
                <li class="mb-1" data-password-rule="lower"><i class="bi bi-circle me-2" aria-hidden="true"></i><span>{{ __('One lowercase English letter') }}</span><span class="visually-hidden" data-rule-status></span></li>
                <li class="mb-1" data-password-rule="number"><i class="bi bi-circle me-2" aria-hidden="true"></i><span>{{ __('One number') }}</span><span class="visually-hidden" data-rule-status></span></li>
                <li class="mb-1" data-password-rule="symbol"><i class="bi bi-circle me-2" aria-hidden="true"></i><span>{{ __('One special character') }}</span><span class="visually-hidden" data-rule-status></span></li>
            </ul>
        </div>
        <button type="submit" class="btn auth-panel__submit">{{ __('Create my account') }} <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
    </form>
    <p class="auth-panel__switch">{{ __('Already have an account?') }} <a href="{{ route('login') }}">{{ __('Sign in') }}</a></p>
    <p class="auth-panel__vendor">{{ __('Own a gift shop?') }} <a href="{{ route('vendor.apply') }}">{{ __('Sell on toGift') }}</a></p>
    <script>
    (() => {
        const password = document.getElementById('registration-form').elements.password;
        const update = () => {
            const v = password.value;
            const rules = {length: Array.from(v).length >= 8, upper: /[A-Z]/.test(v), lower: /[a-z]/.test(v), number: /[0-9]/.test(v), symbol: /[^\p{L}\p{N}\s]/u.test(v)};
            document.querySelectorAll('[data-password-rule]').forEach(row => {
                const met = rules[row.dataset.passwordRule];
                row.querySelector('i').className = 'bi me-2 ' + (met ? 'bi-check-circle-fill' : 'bi-circle');
                row.style.color = met ? '#a7efb5' : '';
            });
        };
        password.addEventListener('input', update);
        update();
    })();
    </script>
</x-layouts.auth>
