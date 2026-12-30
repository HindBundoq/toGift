<x-layouts.app :title="__('merchant.sell_title')">
    <div class="container partner">
        <header class="partner__intro">
            <img class="partner-photo" src="{{ asset('images/partner/boutique.webp') }}" alt="">
            <h1 id="partner-title">{{ __('merchant.sell_title') }}</h1>
            <div class="partner__offer">
                <p class="partner__offer-trial">{{ __('merchant.free_trial', ['days' => config('wishly.subscription.trial_days')]) }}</p>
                <p class="partner__offer-monthly">
                    <strong dir="ltr">{{ rtrim(rtrim(number_format(config('wishly.subscription.price'), 3, '.', ''), '0'), '.') }} JOD</strong>
                    <span>{{ __('merchant.monthly_after_trial') }}</span>
                </p>
            </div>
            <p class="partner__terms">{{ __('merchant.subscription_desc') }}</p>
        </header>

        <section class="partner__account" aria-label="{{ __('merchant.owner_login') }}">
            <x-google-auth context="sell" screen="sell" />
            <form method="POST" action="{{ route('login') }}">
                @csrf
                <input type="hidden" name="to" value="sell">
                <x-field name="email" type="email" :label="__('merchant.email')" required autocomplete="username" dir="ltr" />
                <x-field name="password" type="password" :reveal="true" :label="__('merchant.password')" required autocomplete="current-password" />
                <p class="partner__forgot"><a href="{{ route('password.request') }}">{{ __('merchant.forgot') }}</a></p>
                <button type="submit" class="btn btn-primary w-100">{{ __('merchant.continue') }}</button>
            </form>
            <a class="btn btn-outline-secondary partner__register w-100" href="{{ route('register', ['to' => 'sell']) }}">{{ __('merchant.create_account') }}</a>
        </section>
    </div>
</x-layouts.app>
