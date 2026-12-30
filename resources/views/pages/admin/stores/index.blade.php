<x-layouts.dashboard :title="__('admin_stores.title')" area="admin">
    <div class="admin-workspace admin-stores">
        <div class="admin-workspace-intro">
            <p class="mb-0">{{ __('admin_stores.intro') }}</p>
        </div>

        <nav class="admin-store-stat-grid" aria-label="{{ __('admin_stores.status_filters') }}">
            @foreach(['' => 'all', 'pending' => 'pending', 'approved' => 'approved', 'rejected' => 'rejected', 'suspended' => 'suspended'] as $key => $label)
                <a href="{{ route('admin.stores.index', array_filter(['status' => $key, 'q' => $search, 'governorate' => $governorate, 'subscription' => $subscription, 'sort' => $sort === 'review' ? '' : $sort], fn ($value) => $value !== '')) }}"
                   class="admin-store-stat {{ $status === $key ? 'is-selected' : '' }}" @if($status === $key) aria-current="page" @endif>
                    <span>{{ __('admin_stores.status.'.$label) }}</span>
                    <strong>{{ number_format($key === '' ? $counts->sum() : $counts->get($key, 0)) }}</strong>
                    <i class="bi bi-{{ ['all' => 'shop-window', 'pending' => 'clock-history', 'approved' => 'check-circle', 'rejected' => 'x-circle', 'suspended' => 'pause-circle'][$label] }}" aria-hidden="true"></i>
                </a>
            @endforeach
        </nav>

        <section class="admin-panel admin-store-directory">
            <div class="admin-section-head">
                <h2>{{ __('admin_stores.directory') }}</h2>
                <span class="admin-section-note">{{ trans_choice('admin_stores.results', $stores->total(), ['count' => number_format($stores->total())]) }}</span>
            </div>
            <form method="GET" action="{{ route('admin.stores.index') }}" class="admin-directory-filters">
                @if($status)<input type="hidden" name="status" value="{{ $status }}">@endif
                <div class="admin-directory-search">
                    <label for="store-q">{{ __('admin_stores.search') }}</label>
                    <div class="admin-search-field"><i class="bi bi-search" aria-hidden="true"></i><input id="store-q" name="q" value="{{ $search }}" class="form-control" placeholder="{{ __('admin_stores.search_placeholder') }}" maxlength="100" type="search"></div>
                </div>
                <div>
                    <label for="store-governorate">{{ __('admin_stores.governorate') }}</label>
                    <select id="store-governorate" name="governorate" class="form-select">
                        <option value="">{{ __('admin_stores.all_governorates') }}</option>
                        @foreach($governorates as $location)
                            <option value="{{ $location }}" @selected($governorate === $location)>{{ __($location) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="store-subscription">{{ __('admin_stores.subscription') }}</label>
                    <select id="store-subscription" name="subscription" class="form-select">
                        <option value="">{{ __('admin_stores.all_subscriptions') }}</option>
                        @foreach(['active', 'expired', 'not_started'] as $state)
                            <option value="{{ $state }}" @selected($subscription === $state)>{{ __('admin_stores.subscription_state.'.$state) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="store-sort">{{ __('admin_stores.sort') }}</label>
                    <select id="store-sort" name="sort" class="form-select">
                        @foreach(['review', 'newest', 'oldest', 'name'] as $order)
                            <option value="{{ $order }}" @selected($sort === $order)>{{ __('admin_stores.sort_order.'.$order) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="admin-directory-actions">
                    <button type="submit" class="btn admin-store-primary"><i class="bi bi-funnel" aria-hidden="true"></i> {{ __('admin_stores.apply') }}</button>
                    @if($search || $governorate || $subscription || $sort !== 'review' || $status)
                        <a href="{{ route('admin.stores.index') }}" class="btn admin-store-secondary">{{ __('admin_stores.reset') }}</a>
                    @endif
                </div>
            </form>

            <div class="table-responsive admin-directory-table">
                <table class="table mb-0">
                    <thead><tr>
                        <th scope="col">{{ __('admin_stores.store') }}</th>
                        <th scope="col">{{ __('admin_stores.owner') }}</th>
                        <th scope="col">{{ __('admin_stores.gifts') }}</th>
                        <th scope="col">{{ __('admin_stores.subscription') }}</th>
                        <th scope="col">{{ __('admin_stores.status_label') }}</th>
                        <th scope="col"><span class="visually-hidden">{{ __('admin_stores.details') }}</span></th>
                    </tr></thead>
                    <tbody>
                        @forelse($stores as $s)
                            @php($sub = !$s->subscription_ends_at ? 'not_started' : ($s->hasActiveSubscription() ? 'active' : 'expired'))
                            <tr>
                                <th scope="row">
                                    <a href="{{ route('admin.stores.show', $s) }}" class="admin-store-identity">
                                        <x-admin-store-logo :store="$s" />
                                        <span><strong>{{ $s->name }}</strong><small><i class="bi bi-geo-alt" aria-hidden="true"></i> {{ __($s->governorate ?? '') }}</small></span>
                                    </a>
                                </th>
                                <td><span class="admin-store-owner">{{ $s->owner?->full_name ?? '—' }}</span></td>
                                <td class="text-nowrap"><strong>{{ number_format($s->products_count) }}</strong></td>
                                <td><div class="admin-subscription-state admin-subscription-state--{{ $sub }}">{{ __('admin_stores.subscription_state.'.$sub) }}</div>@if($s->subscription_ends_at)<small class="admin-section-note">{{ $s->subscription_ends_at->translatedFormat('j M Y') }}</small>@endif</td>
                                <td><x-admin-store-status :status="$s->status" /><x-admin-store-visibility :store="$s" /></td>
                                <td class="text-end"><a class="admin-directory-link" href="{{ route('admin.stores.show', $s) }}">{{ __('admin_stores.'.($s->status === 'pending' ? 'review' : 'details')) }} <i class="bi bi-chevron-right admin-arrow" aria-hidden="true"></i></a></td>
                            </tr>
                        @empty
                            <tr><td colspan="6"><div class="admin-empty"><i class="bi bi-search" aria-hidden="true"></i>{{ __('admin_stores.no_results') }}</div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($stores->hasPages())
                <div class="admin-directory-pagination">{{ $stores->onEachSide(1)->links('pagination::bootstrap-5') }}</div>
            @endif
        </section>
    </div>
</x-layouts.dashboard>
