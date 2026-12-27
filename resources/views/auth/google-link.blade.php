<x-layouts.auth theme="signin" :title="__('Connect Google')" :heading="__('Connect Google')" :sub="__('Confirm your existing account once to connect Google securely.')">
    <form method="POST" action="{{ route('google.link.store') }}">
        @csrf
        <p class="text-center fw-medium" dir="ltr">{{ $email }}</p>
        <x-field name="password" type="password" :label="__('Password')" :reveal="true" required autocomplete="current-password" />
        <button class="btn auth-panel__submit" type="submit">{{ __('Connect Google') }}</button>
    </form>
    <p class="auth-panel__switch"><a href="{{ route('login') }}">{{ __('Back to sign in') }}</a></p>
</x-layouts.auth>
