<x-layouts.auth theme="signup" :title="__('Sign up')" :heading="__('Create your account')">
    <x-google-auth :context="request('to') === 'sell' ? 'sell' : 'personal'" screen="register" />
    <form id="registration-form" method="POST" action="{{ route('register') }}">
        @csrf
        <x-field name="full_name" :label="__('Full name')" :placeholder="__('Your name')" required autocomplete="name" maxlength="101" />
        <x-field name="email" type="email" :label="__('Email')" required autocomplete="email" maxlength="255" dir="ltr" placeholder="name@example.com" />
        <x-field name="password" type="password" :reveal="true" :label="__('Password')" :placeholder="__('Create a password')" aria-describedby="password-strength" required autocomplete="new-password" minlength="8" />
        <ul class="auth-password-rules list-unstyled" id="password-strength" aria-label="{{ __('Required password conditions') }}" aria-live="polite">
            <li data-password-rule="length"><i class="bi bi-circle" aria-hidden="true"></i><span>{{ __('8+ characters') }}</span><span class="visually-hidden" data-rule-status>{{ __('Requirement not met') }}</span></li>
            <li data-password-rule="upper"><i class="bi bi-circle" aria-hidden="true"></i><span>{{ __('Uppercase A-Z') }}</span><span class="visually-hidden" data-rule-status>{{ __('Requirement not met') }}</span></li>
            <li data-password-rule="lower"><i class="bi bi-circle" aria-hidden="true"></i><span>{{ __('Lowercase a-z') }}</span><span class="visually-hidden" data-rule-status>{{ __('Requirement not met') }}</span></li>
            <li data-password-rule="number"><i class="bi bi-circle" aria-hidden="true"></i><span>{{ __('Number 0-9') }}</span><span class="visually-hidden" data-rule-status>{{ __('Requirement not met') }}</span></li>
            <li data-password-rule="symbol"><i class="bi bi-circle" aria-hidden="true"></i><span>{{ __('Special character') }}</span><span class="visually-hidden" data-rule-status>{{ __('Requirement not met') }}</span></li>
        </ul>
        <button type="submit" class="btn auth-panel__submit">{{ __('Create my account') }}</button>
    </form>
    <p class="auth-panel__switch">{{ __('Already have an account?') }} <a href="{{ route('login', request('to') === 'sell' ? ['to' => 'sell'] : []) }}">{{ __('Sign in') }}</a></p>
    <p class="auth-panel__vendor">{{ __('Own a gift shop?') }} <a href="{{ route('vendor.apply') }}">{{ __('Sell on toGift') }}</a></p>
    <script>
    (() => {
        const password = document.getElementById('registration-form').elements.password;
        const update = () => {
            const v = password.value;
            const rules = {length: Array.from(v).length >= 8, upper: /[A-Z]/.test(v), lower: /[a-z]/.test(v), number: /[0-9]/.test(v), symbol: /[^\p{L}\p{N}\s]/u.test(v)};
            document.querySelectorAll('#password-strength [data-password-rule]').forEach(row => {
                const met = rules[row.dataset.passwordRule];
                if (row.dataset.met === String(met)) return;
                row.querySelector('i').className = 'bi ' + (met ? 'bi-check-circle-fill' : 'bi-circle');
                row.dataset.met = String(met);
                row.querySelector('[data-rule-status]').textContent = met ? @json(__('Requirement met')) : @json(__('Requirement not met'));
            });
        };
        password.addEventListener('input', update);
        update();
    })();
    </script>
</x-layouts.auth>
