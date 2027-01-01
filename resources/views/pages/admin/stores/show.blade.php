<x-layouts.dashboard :title="__('admin_stores.details_title')" area="admin">
    @php
        $cover = \App\Support\StoreMedia::cover($store);
        $logo = \App\Support\StoreMedia::logo($store);
        $kpis = collect($insights['kpis'])->keyBy('label');
        $showInsights = $store->isApproved() || ($store->status === 'suspended' && ($store->approved_at || $insights['statuses']->sum() > 0));
        $needsReview = $store->status === 'pending' || ($store->status === 'suspended' && !$store->approved_at);
        $openOrders = $insights['statuses']->except('delivered')->sum();
        $sub = !$store->subscription_ends_at ? 'not_started' : ($store->hasActiveSubscription() ? 'active' : 'expired');
    @endphp
    <div class="admin-workspace admin-stores admin-store-detail">
        <a href="{{ route('admin.stores.index') }}" class="admin-back-link"><i class="bi bi-chevron-left admin-arrow" aria-hidden="true"></i>{{ __('admin_stores.back') }}</a>
        <section class="admin-panel admin-store-hero admin-store-branded">
            @if($cover)
                <button type="button" class="admin-store-cover" data-store-image="{{ $cover }}" aria-label="{{ __('admin_stores.view_cover') }}">
                    <img src="{{ $cover }}" alt="">
                    <i class="bi bi-arrows-fullscreen" aria-hidden="true"></i>
                </button>
            @else
                <div class="admin-store-cover admin-store-cover-empty" aria-hidden="true"></div>
            @endif
            <div class="admin-store-identity">
            <div class="admin-store-hero-title">
                @if($logo)
                    <button type="button" class="admin-store-brand-logo" data-store-image="{{ $logo }}" aria-label="{{ __('admin_stores.view_logo') }}">
                        <img src="{{ $logo }}" alt="">
                    </button>
                @else
                    <span class="admin-store-brand-logo"><i class="bi bi-shop" aria-hidden="true"></i></span>
                @endif
                <div class="min-w-0">
                    <h2>{{ $store->name }}</h2>
                    <div class="admin-store-meta">
                        <x-admin-store-status :status="$store->status" />
                        <x-admin-store-visibility :store="$store" />
                        <span><i class="bi bi-geo-alt" aria-hidden="true"></i> {{ __($store->governorate ?? '') }}</span>
                    </div>
                </div>
            </div>
            <div class="admin-store-hero-actions">
                @if($store->canSell())
                    <a href="{{ route('stores.show', $store) }}" target="_blank" rel="noopener" class="btn admin-store-secondary"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> {{ __('admin_stores.public_page') }}</a>
                @endif
            </div>
            </div>
        </section>
        <dialog class="admin-store-image-dialog" aria-label="{{ __('admin_stores.image_preview') }}">
            <button type="button" class="admin-store-image-close" aria-label="{{ __('admin_stores.close_preview') }}"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
            <img alt="{{ $store->name }}">
        </dialog>

        @if($showInsights)
        <section id="store-insights" class="admin-panel admin-store-activity">
            <div class="admin-section-head flex-wrap gap-2">
                <h2>{{ __('admin_stores.insights') }}</h2>
                <form action="{{ route('admin.stores.show', $store) }}#store-insights" method="GET" class="admin-range">
                    <label for="store-range" class="visually-hidden">{{ __('admin_dashboard.date_range') }}</label>
                    <select id="store-range" name="range" class="form-select form-select-sm" onchange="this.form.submit()">
                        @foreach(\App\Services\StatsService::RANGES as $key => $label)
                            <option value="{{ $key }}" @selected($range['key'] === $key)>{{ __('admin_dashboard.ranges.'.$key) }}</option>
                        @endforeach
                    </select>
                    <noscript><button class="btn btn-sm admin-store-secondary">{{ __('admin_stores.apply') }}</button></noscript>
                </form>
            </div>
            <div class="admin-store-summary">
                <div><span>{{ __('admin_stores.subscription') }}</span><strong>{{ __('admin_stores.subscription_state.'.$sub) }}</strong><small>{{ $store->subscription_ends_at?->translatedFormat('j M Y') ?? '—' }}</small></div>
                <div><span>{{ __('admin_stores.catalog_gifts') }}</span><strong>{{ number_format($store->products_count) }}</strong><a href="{{ route('admin.products.index', ['store' => $store->id]) }}">{{ __('admin_stores.view_gifts') }}</a></div>
                <div><span>{{ __('admin_stores.open_orders') }}</span><strong>{{ number_format($openOrders) }}</strong><a href="{{ route('admin.orders.index', ['store' => $store->id]) }}">{{ __('admin_stores.view_orders') }}</a></div>
                <div><span>{{ __('admin_stores.sales') }}</span><strong dir="ltr">{{ number_format((float) $kpis['Gift sales']['value'], 3) }} JOD</strong><small>{{ __('admin_dashboard.ranges.'.$range['key']) }}</small></div>
                <div><span>{{ __('admin_stores.sold') }}</span><strong>{{ number_format((float) $kpis['Gifts sold']['value']) }}</strong><small>{{ __('admin_dashboard.ranges.'.$range['key']) }}</small></div>
            </div>
            @if($store->blocked_products_count > 0)
                <a class="admin-store-attention" href="{{ route('admin.products.index', ['store' => $store->id, 'view' => 'blocked']) }}">{{ __('admin_stores.blocked_gifts', ['count' => $store->blocked_products_count]) }} <i class="bi bi-chevron-right admin-arrow" aria-hidden="true"></i></a>
            @endif
            <details class="admin-store-trend">
                <summary>{{ __('admin_stores.paid_trend') }}</summary>
                <x-admin-report :title="__('admin_stores.paid_trend')" :subtitle="__('admin_dashboard.activity_interval.'.$range['key'])"
                    :labels="$insights['activity']['labels']" :datasets="[['label' => __('admin_stores.sold'), 'data' => $insights['activity']['values']]]"
                    filename="store-paid-gifts" :label-heading="__('admin_dashboard.report.period')" :note="__('admin_dashboard.report.partial_period')" />
            </details>
        </section>
        @endif

        <div class="admin-panel admin-store-detail-grid">
            <section class="admin-store-profile">
                <h2>{{ __('admin_stores.application') }}</h2>
                <dl class="admin-store-dl">
                    <div><dt>{{ __('admin_stores.owner') }}</dt><dd>{{ $store->owner?->full_name ?? '—' }}<small dir="ltr">{{ $store->owner?->email }}</small></dd></div>
                    <div><dt>{{ __('admin_stores.phone') }}</dt><dd dir="ltr">{{ $store->phone ?: '—' }}</dd></div>
                    <div><dt>{{ __('admin_stores.address') }}</dt><dd>{{ $store->address ?: '—' }}, {{ __($store->governorate ?? '') }}</dd></div>
                    <div><dt>{{ __('admin_stores.applied') }}</dt><dd>{{ $store->created_at?->translatedFormat('j M Y') ?? '—' }}</dd></div>
                    @if($store->approved_at)<div><dt>{{ __('admin_stores.first_approval') }}</dt><dd>{{ $store->approved_at->translatedFormat('j M Y') }}</dd></div>@endif
                </dl>
                @if($store->description)
                    <div class="admin-store-description"><h3>{{ __('admin_stores.description') }}</h3><p dir="auto">{{ $store->description }}</p></div>
                @endif
            </section>

            <section class="admin-store-decision">
                <h2>{{ __('admin_stores.'.($store->isApproved() ? 'management' : ($store->status === 'suspended' ? 'suspension' : 'decision'))) }}</h2>
                <div class="admin-store-document">
                    <i class="bi bi-file-earmark-lock" aria-hidden="true"></i>
                    <div><strong>{{ __('admin_stores.document') }}</strong><small>{{ __('admin_stores.private_document') }}</small></div>
                    @if($documentAvailable)
                        <a href="{{ route('admin.stores.document', $store) }}" class="admin-panel-link">{{ __('admin_stores.download') }} <i class="bi bi-download" aria-hidden="true"></i></a>
                    @else
                        <span class="admin-subscription-state admin-subscription-state--expired">{{ __('admin_stores.not_uploaded') }}</span>
                    @endif
                </div>
                @error('decision')<div class="admin-store-rejection" role="alert">{{ $message }}</div>@enderror
                @if($store->rejection_reason)
                    <div class="admin-store-rejection"><strong>{{ __('admin_stores.last_feedback') }}</strong><p dir="auto" class="admin-feedback-text">{{ $store->rejection_reason }}</p></div>
                @endif
                @if($needsReview)
                    <form method="POST" action="{{ route('admin.stores.approve', $store) }}" class="admin-decision-form">
                        @csrf @method('PATCH')
                        <fieldset class="admin-review-checklist" data-review-checklist>
                            <legend>{{ __('admin_stores.review_checklist') }}</legend>
                            <div class="admin-review-progress" hidden><progress max="3" value="0" aria-label="{{ __('admin_stores.review_checklist') }}"></progress><output aria-live="polite">0 / 3</output></div>
                            <p class="admin-section-note">{{ __('admin_stores.review_help') }}</p>
                            @foreach(['details', 'document', 'activity'] as $check)
                                @php($blocked = ($check === 'details' && !$detailsComplete) || ($check === 'document' && !$documentAvailable))
                                <label class="admin-review-check">
                                    <input type="checkbox" name="review_{{ $check }}" value="1" class="form-check-input" required @checked(old('review_'.$check)) @disabled($blocked)>
                                    <span>{{ __('admin_stores.review_'.$check) }}@if($blocked)<small>{{ __('admin_stores.requirement_missing') }}</small>@endif</span>
                                </label>
                                @error('review_'.$check)<p class="text-danger small mb-0">{{ $message }}</p>@enderror
                            @endforeach
                        </fieldset>
                        @unless($documentAvailable && $detailsComplete)
                            <p class="admin-approval-block">{{ __('admin_stores.approve_blocked') }}</p>
                        @endunless
                        <button type="submit" class="btn admin-store-primary admin-review-submit" @disabled(!$documentAvailable || !$detailsComplete)><i class="bi bi-patch-check" aria-hidden="true"></i> {{ __('admin_stores.'.($store->status === 'suspended' ? 'reinstate' : 'approve')) }}</button>
                    </form>
                @elseif($store->status === 'suspended')
                    <form method="POST" action="{{ route('admin.stores.approve', $store) }}" class="admin-decision-form">
                        @csrf @method('PATCH')
                        <label class="admin-review-check"><input type="checkbox" class="form-check-input" name="review_reinstate" value="1" required><span>{{ __('admin_stores.review_reinstate') }}</span></label>
                        @error('review_reinstate')<p class="text-danger small mb-0">{{ $message }}</p>@enderror
                        <button type="submit" class="btn admin-store-primary w-100">{{ __('admin_stores.reinstate') }}</button>
                    </form>
                @elseif($store->status === 'rejected')
                    <p class="admin-approval-block">{{ __('admin_stores.await_resubmission') }}</p>
                @endif
                @if($store->status === 'pending' || $store->isApproved())
                    @include('pages.admin.stores._decision-form')
                @endif
            </section>
        </div>

        @if($store->sustainabilityClaims->isNotEmpty())
        <section class="admin-panel admin-store-sustainability">
            <div class="admin-section-head"><h2>{{ __('Sustainability badges') }}</h2><span class="admin-section-note">{{ $store->sustainabilityClaims->count() }}</span></div>
            <p class="admin-section-note mt-2 mb-3">{{ __('Approve only claims supported by the submitted information. Approval is a platform review, not an independent certification.') }}</p>
            @forelse($store->sustainabilityClaims as $claim)
                <div class="admin-claim-row">
                    <div class="d-flex align-items-center flex-wrap gap-2">
                        <strong>{{ __(\App\Models\StoreSustainabilityClaim::BADGES[$claim->badge]['label']) }}</strong>
                        <x-status-badge :status="$claim->status" />
                    </div>
                    <p class="small text-break mt-2 mb-2" dir="auto">{{ $claim->evidence }}</p>
                    @if($claim->status !== 'rejected')
                        <form class="d-flex gap-2 flex-wrap" method="POST" action="{{ route('admin.stores.sustainability.update', [$store, $claim]) }}">
                            @csrf @method('PATCH')
                            @if($claim->status === 'pending' && $store->isApproved())
                                <button class="btn admin-store-primary btn-sm" name="decision" value="approve" type="submit">{{ __('Approve badge') }}</button>
                            @endif
                            <button class="btn btn-outline-danger btn-sm" name="decision" value="reject" type="submit">{{ $claim->status === 'approved' ? __('Revoke badge') : __('Reject badge') }}</button>
                        </form>
                    @endif
                </div>
            @empty
                <p class="text-secondary mb-0">{{ __('No sustainability requests yet.') }}</p>
            @endforelse
        </section>
        @endif
    </div>
    <script src="{{ asset('js/admin-store-review.js') }}" defer></script>
    <script src="{{ asset('js/admin-store-images.js') }}" defer></script>
</x-layouts.dashboard>
