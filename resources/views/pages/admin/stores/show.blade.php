<x-layouts.dashboard :title="$store->name" area="admin">
    @php
        $kpis = collect($insights['kpis'])->keyBy('label');
        $showInsights = $store->isApproved() || $store->approved_at || $insights['statuses']->sum() > 0;
        $needsReview = $store->status === 'pending' || ($store->status === 'suspended' && !$store->approved_at);
        $sub = !$store->subscription_ends_at ? 'not_started' : ($store->hasActiveSubscription() ? 'active' : 'expired');
    @endphp
    <div class="admin-workspace admin-stores">
        <a href="{{ route('admin.stores.index') }}" class="admin-back-link"><i class="bi bi-chevron-left admin-arrow" aria-hidden="true"></i>{{ __('admin_stores.back') }}</a>
        <section class="admin-panel admin-store-hero">
            <div class="admin-store-hero-title">
                <x-admin-store-logo :store="$store" :large="true" />
                <div class="min-w-0">
                    <h2>{{ $store->name }}</h2>
                    <div class="admin-store-meta">
                        <x-admin-store-status :status="$store->status" />
                        <x-admin-store-visibility :store="$store" />
                        <span><i class="bi bi-geo-alt" aria-hidden="true"></i> {{ __($store->governorate ?? '') }}</span>
                        <span><i class="bi bi-people" aria-hidden="true"></i> {{ number_format($store->followers_count) }} {{ __('admin_stores.followers') }}</span>
                    </div>
                </div>
            </div>
            <div class="admin-store-hero-actions">
                @if($showInsights)
                    <a href="#store-insights" class="btn admin-store-secondary"><i class="bi bi-graph-up-arrow" aria-hidden="true"></i> {{ __('admin_stores.insights') }}</a>
                @endif
                @if($store->canSell())
                    <a href="{{ route('stores.show', $store) }}" class="btn admin-store-secondary"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> {{ __('admin_stores.public_page') }}</a>
                @endif
            </div>
        </section>

        <div class="admin-store-detail-grid">
            <section class="admin-panel admin-store-profile">
                <h2>{{ __('admin_stores.application') }}</h2>
                <dl class="admin-store-dl">
                    <div><dt>{{ __('admin_stores.owner') }}</dt><dd>{{ $store->owner?->full_name ?? '—' }}<small dir="ltr">{{ $store->owner?->email }}</small></dd></div>
                    <div><dt>{{ __('admin_stores.phone') }}</dt><dd dir="ltr">{{ $store->phone ?: '—' }}</dd></div>
                    <div><dt>{{ __('admin_stores.address') }}</dt><dd>{{ $store->address ?: '—' }}, {{ __($store->governorate ?? '') }}</dd></div>
                    <div><dt>{{ __('admin_stores.applied') }}</dt><dd>{{ $store->created_at?->translatedFormat('j M Y') ?? '—' }}</dd></div>
                    @if($store->approved_at)<div><dt>{{ __('admin_stores.first_approval') }}</dt><dd>{{ $store->approved_at->translatedFormat('j M Y') }}</dd></div>@endif
                    <div><dt>{{ __('admin_stores.catalog_gifts') }}</dt><dd>{{ number_format($store->products_count) }}</dd></div>
                    <div><dt>{{ __('admin_stores.subscription') }}</dt><dd><span class="admin-subscription-state admin-subscription-state--{{ $sub }}">{{ __('admin_stores.subscription_state.'.$sub) }}</span>@if($store->subscription_ends_at)<small>{{ $store->subscription_ends_at->translatedFormat('j M Y') }}</small>@endif</dd></div>
                </dl>
                @if($store->description)
                    <div class="admin-store-description"><h3>{{ __('admin_stores.description') }}</h3><p dir="auto">{{ $store->description }}</p></div>
                @endif
            </section>

            <section class="admin-panel admin-store-decision">
                <h2>{{ __('admin_stores.decision') }}</h2>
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
                        <fieldset class="admin-review-checklist">
                            <legend>{{ __('admin_stores.review_checklist') }}</legend>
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
                        <button type="submit" class="btn admin-store-primary w-100" @disabled(!$documentAvailable || !$detailsComplete)><i class="bi bi-patch-check" aria-hidden="true"></i> {{ __('admin_stores.'.($store->status === 'suspended' ? 'reinstate' : 'approve')) }}</button>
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

        @if($showInsights)
        <section id="store-insights" class="admin-section">
            <div class="admin-section-head">
                <div><h2>{{ __('admin_stores.insights') }}</h2><p class="admin-section-note">{{ __('admin_stores.insights_note') }}</p></div>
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
            <div class="admin-metric-grid">
                @foreach([
                    ['Gift sales', 'sales', 'cash-stack', true],
                    ['Gifts sold', 'sold', 'gift', true],
                    ['To prepare', 'prepare', 'clipboard-check', false],
                    ['Live gifts', 'catalog_active', 'box-seam', false],
                ] as [$key, $label, $icon, $period])
                    <article class="admin-metric {{ $key === 'Gift sales' ? 'admin-metric-featured' : '' }}">
                        <div class="admin-metric-heading"><span>{{ __('admin_stores.'.$label) }}</span><i class="admin-metric-icon bi bi-{{ $icon }}" aria-hidden="true"></i></div>
                        <strong class="admin-metric-value" @if($key === 'Gift sales') dir="ltr" @endif>{{ number_format((float) $kpis[$key]['value'], $key === 'Gift sales' ? 3 : 0) }}@if($key === 'Gift sales') <small>JOD</small>@endif</strong>
                        <span class="{{ $key === 'Gift sales' ? 'admin-comparison' : 'admin-section-note' }}">{{ $period ? __('admin_dashboard.ranges.'.$range['key']) : __('admin_dashboard.current_totals') }}</span>
                    </article>
                @endforeach
            </div>
            <div class="admin-chart-grid">
                <x-admin-report :title="__('admin_stores.paid_trend')" :subtitle="__('admin_dashboard.activity_interval.'.$range['key'])"
                    :labels="$insights['activity']['labels']" :datasets="[['label' => __('admin_stores.sold'), 'data' => $insights['activity']['values']]]"
                    filename="store-paid-gifts" :label-heading="__('admin_dashboard.report.period')" :note="__('admin_dashboard.report.partial_period')" />
                <section class="admin-panel admin-store-orders">
                    <h3>{{ __('admin_stores.order_status') }}</h3>
                    <p class="admin-section-note">{{ __('admin_stores.all_time') }}</p>
                    @foreach($insights['statuses'] as $state => $count)
                        <div class="admin-store-order-row"><span><i class="bi bi-{{ ['paid' => 'receipt', 'preparing' => 'box-seam', 'ready' => 'check2-square', 'out_for_delivery' => 'truck', 'delivered' => 'check-circle'][$state] }}" aria-hidden="true"></i> {{ __('admin_stores.order_state.'.$state) }}</span><strong>{{ number_format($count) }}</strong></div>
                    @endforeach
                </section>
            </div>
        </section>

        @else
            <div class="admin-panel admin-store-waiting"><i class="bi bi-graph-up" aria-hidden="true"></i><div><strong>{{ __('admin_stores.insights_waiting') }}</strong><p class="admin-section-note">{{ __('admin_stores.insights_waiting_help') }}</p></div></div>
        @endif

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
    </div>
</x-layouts.dashboard>
