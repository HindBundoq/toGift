<x-layouts.owner :store="$store" :title="__('owner.subscription')">
    @php
        $active = $store->hasActiveSubscription();
        $trial = $store->isOnTrial();
        $end = $store->subscription_ends_at;
        $daysLeft = $end ? max(0, (int) ceil(($end->timestamp - now()->timestamp) / 86400)) : 0;
        $trialLength = $store->approved_at && $end ? $end->timestamp - $store->approved_at->timestamp : 0;
        $trialProgress = $trialLength > 0 ? min(100, max(0, (now()->timestamp - $store->approved_at->timestamp) / $trialLength * 100)) : 0;
    @endphp
    <div class="owner-operations owner-subscription-page">
        <header class="owner-operations-heading owner-enter">
            <h1>{{ __('owner.subscription') }}</h1>
        </header>

        @if(! $store->isApproved())
            <div class="alert {{ $store->status === 'pending' ? 'alert-warning' : 'alert-danger' }} owner-enter">
                <strong>{{ __('owner.'.$store->status) }}</strong>
                @if($store->status === 'rejected' && $store->rejection_reason)
                    <span> — {{ $store->rejection_reason }}</span>
                @endif
                <a href="{{ route('vendor.store.edit') }}" class="alert-link ms-2">{{ __('owner.store') }}</a>
            </div>
        @elseif(! $active)
            <div class="alert alert-warning owner-enter">{{ __('owner_operations.subscription_hidden') }}</div>
        @endif

        <div class="owner-subscription-grid owner-enter">
            <section class="owner-operations-panel owner-plan-card" aria-labelledby="current-plan-heading">
                <div class="owner-plan-header">
                    <span class="owner-plan-icon"><i class="bi bi-credit-card" aria-hidden="true"></i></span>
                    <h2 id="current-plan-heading">{{ __('owner_operations.current_plan') }}</h2>
                    @if($store->approved_at)
                        <span class="order-state {{ $active ? 'order-state--delivered' : 'order-state--expired' }}"><span aria-hidden="true"></span>{{ __($active ? 'owner_operations.active' : 'owner_operations.expired') }}</span>
                    @endif
                </div>

                @if(! $store->approved_at)
                    <h3>{{ __('owner_operations.awaiting_approval') }}</h3>
                    <p class="owner-plan-note">{{ __('owner_operations.trial_after_approval', ['days' => config('wishly.subscription.trial_days')]) }}</p>
                @else
                    <h3>{{ __($trial ? 'owner_operations.free_trial' : 'owner_operations.monthly_plan') }}</h3>
                    <div class="owner-plan-period">
                        @if($active)
                            <strong>{{ __('owner_operations.days_remaining', ['count' => $daysLeft]) }}</strong>
                        @else
                            <strong>{{ __('owner_operations.expired') }}</strong>
                        @endif
                        @if($end)
                            <span>{{ __($active ? 'owner_operations.active_until' : 'owner_operations.ended_on') }} <time datetime="{{ $end->toDateString() }}">{{ $end->copy()->locale(app()->getLocale())->translatedFormat('j M Y') }}</time></span>
                        @endif
                    </div>
                    @if($trial && $active && $trialLength > 0)
                        <progress class="owner-plan-progress" value="{{ round($trialProgress, 2) }}" max="100" aria-label="{{ __('owner_operations.trial_elapsed') }}"></progress>
                    @endif
                @endif
            </section>

            <section class="owner-operations-panel owner-renew-card" aria-labelledby="renew-plan-heading">
                <div class="owner-plan-header">
                    <span class="owner-plan-icon"><i class="bi bi-calendar-check" aria-hidden="true"></i></span>
                    <h2 id="renew-plan-heading">{{ __('owner_operations.monthly_offer') }}</h2>
                </div>
                <div class="owner-renew-price"><x-money :amount="$price" /> <small>{{ __('owner_operations.per_month') }}</small></div>
                <p class="owner-plan-note">{{ __('owner_operations.manual_renewal') }}</p>
                @if($store->isApproved())
                    <p class="owner-renew-explanation">{{ __($active ? 'owner_operations.renew_active' : 'owner_operations.renew_expired') }}</p>
                    <form method="POST" action="{{ route('vendor.subscription.renew') }}">
                        @csrf
                        <x-stripe-currency-note :amount="$price" />
                        <button class="btn btn-primary" type="submit"><i class="bi bi-credit-card" aria-hidden="true"></i> {{ __('owner_operations.pay_one_month') }}</button>
                    </form>
                @else
                    <p class="owner-renew-explanation">{{ __('owner_operations.renew_approval') }}</p>
                @endif
            </section>
        </div>

        <section class="owner-operations-panel owner-payment-history owner-enter" aria-labelledby="payment-history-heading">
            <div class="owner-payment-heading">
                <h2 id="payment-history-heading">{{ __('owner_operations.payment_history') }}</h2>
            </div>
            @if($history->isEmpty())
                <div class="owner-operations-empty owner-payment-empty">
                    <span class="owner-operations-empty-icon"><i class="bi bi-receipt" aria-hidden="true"></i></span>
                    <h3>{{ __('owner_operations.no_payments') }}</h3>
                    <p>{{ __('owner_operations.payment_hint') }}</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle owner-payment-table">
                        <caption class="visually-hidden">{{ __('owner_operations.payment_history') }}</caption>
                        <thead><tr><th scope="col">{{ __('owner_operations.payment_date') }}</th><th scope="col">{{ __('owner_operations.payment_amount') }}</th><th scope="col">{{ __('owner_operations.payment_status') }}</th></tr></thead>
                        <tbody>
                            @foreach($history as $payment)
                                <tr>
                                    <td>{{ ($payment->paid_at ?? $payment->created_at)->copy()->locale(app()->getLocale())->translatedFormat('j M Y') }}</td>
                                    <td><strong><x-money :amount="$payment->amount" /></strong></td>
                                    <td><x-status-badge :status="$payment->status" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
</x-layouts.owner>
