@props(['amount' => null])

@if(strtolower((string) config('services.stripe.currency')) === 'usd')
    <div class="small text-secondary mt-2 mb-2">
        @if($amount !== null)
            <strong class="d-block">{{ __('stripe_checkout.total', ['amount' => number_format(\App\Support\Money::stripeMinorAmount($amount, 'usd') / 100, 2, '.', ',')]) }}</strong>
        @endif
        {{ __('stripe_checkout.rate', ['rate' => number_format(\App\Support\Money::DEMO_USD_CENTS_PER_JOD / 100, 2)]) }}
    </div>
@endif
