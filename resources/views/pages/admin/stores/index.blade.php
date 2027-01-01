<x-layouts.dashboard :title="__('admin_stores.title')" area="admin">
    <div class="admin-workspace admin-stores">
        <nav class="admin-store-stat-grid" aria-label="{{ __('admin_stores.status_filters') }}">
            @foreach(['' => 'all', 'pending' => 'pending', 'approved' => 'approved', 'rejected' => 'rejected', 'suspended' => 'suspended'] as $key => $label)
                <a href="{{ route('admin.stores.index', array_filter(['status' => $key, 'q' => $search, 'governorate' => $governorate, 'subscription' => $subscription, 'sort' => $sort === 'review' ? '' : $sort], fn ($value) => $value !== '')) }}"
                   class="admin-store-stat {{ $status === $key ? 'is-selected' : '' }}" @if($status === $key) aria-current="page" @endif>
                    <span>{{ __('admin_stores.status.'.$label) }}</span>
                    <strong>{{ number_format($key === '' ? $counts->sum() : $counts->get($key, 0)) }}</strong>
                </a>
            @endforeach
        </nav>

        <section class="admin-panel admin-store-directory">
            @php($extraCount = (int) ($governorate !== '') + (int) ($subscription !== '') + (int) ($sort !== 'review'))
            <form method="GET" action="{{ route('admin.stores.index') }}" role="search">
                @if($status)<input type="hidden" name="status" value="{{ $status }}">@endif
                <div class="row g-2 align-items-center">
                    <div class="col"><div class="input-group" style="max-width:420px">
                        <span class="input-group-text bg-white"><i class="bi bi-search" aria-hidden="true"></i></span>
                        <input id="store-q" name="q" value="{{ $search }}" class="form-control" aria-label="{{ __('admin_stores.search') }}" placeholder="{{ __('admin_stores.search_placeholder') }}" maxlength="100" type="search">
                    </div></div>
                    <div class="col-auto"><button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="collapse" data-bs-target="#store-filters" aria-controls="store-filters" aria-expanded="{{ $extraCount ? 'true' : 'false' }}"><i class="bi bi-sliders" aria-hidden="true"></i> {{ __('Filters') }} @if($extraCount) ({{ $extraCount }}) @endif</button>
                    <button type="submit" class="btn btn-primary btn-sm">{{ __('admin_stores.apply') }}</button></div>
                </div>
                <div id="store-filters" class="collapse {{ $extraCount ? 'show' : '' }}"><div class="row g-2 mt-1">
                <div class="col-md-4">
                    <label class="form-label small" for="store-governorate">{{ __('admin_stores.governorate') }}</label>
                    <select id="store-governorate" name="governorate" class="form-select form-select-sm">
                        <option value="">{{ __('admin_stores.all_governorates') }}</option>
                        @foreach($governorates as $location)
                            <option value="{{ $location }}" @selected($governorate === $location)>{{ __($location) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small" for="store-subscription">{{ __('admin_stores.subscription') }}</label>
                    <select id="store-subscription" name="subscription" class="form-select form-select-sm">
                        <option value="">{{ __('admin_stores.all_subscriptions') }}</option>
                        @foreach(['active', 'expired', 'not_started'] as $state)
                            <option value="{{ $state }}" @selected($subscription === $state)>{{ __('admin_stores.subscription_state.'.$state) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small" for="store-sort">{{ __('admin_stores.sort') }}</label>
                    <select id="store-sort" name="sort" class="form-select form-select-sm">
                        @foreach(['review', 'newest', 'oldest', 'name'] as $order)
                            <option value="{{ $order }}" @selected($sort === $order)>{{ __('admin_stores.sort_order.'.$order) }}</option>
                        @endforeach
                    </select>
                </div>
                </div></div>
                @if($search !== '' || $extraCount)
                    <a class="small d-inline-block mt-2" href="{{ route('admin.stores.index', $status ? ['status' => $status] : []) }}">{{ __('admin_stores.reset') }}</a>
                @endif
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
                            <tr data-store-row>
                                <th scope="row">
                                    <a href="{{ route('admin.stores.show', $s) }}" class="admin-store-identity" data-store-link>
                                        <x-admin-store-logo :store="$s" />
                                        <span><strong>{{ $s->name }}</strong><small>{{ __($s->governorate ?? '') }}</small></span>
                                    </a>
                                </th>
                                <td><span class="admin-store-owner">{{ $s->owner?->full_name ?? '—' }}</span></td>
                                <td class="text-nowrap"><strong>{{ number_format($s->products_count) }}</strong></td>
                                <td><div class="admin-subscription-state admin-subscription-state--{{ $sub }}">{{ __('admin_stores.subscription_state.'.$sub) }}</div>@if($s->subscription_ends_at)<small class="admin-section-note">{{ $s->subscription_ends_at->translatedFormat('j M Y') }}</small>@endif</td>
                                <td><x-admin-store-status :status="$s->status" /><small class="d-block admin-section-note">{{ __('admin_stores.visibility_short.'.($s->canSell() ? 'visible' : 'hidden')) }}</small></td>
                                <td class="text-end"><i class="bi bi-chevron-right admin-arrow" aria-hidden="true"></i></td>
                            </tr>
                        @empty
                            <tr><td colspan="6"><div class="admin-empty"><i class="bi bi-search" aria-hidden="true"></i>{{ __('admin_stores.no_results') }}</div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <x-admin.pagination :paginator="$stores" summary="admin_pagination.stores" />
        </section>
    </div>
    <script>
        document.querySelectorAll('[data-store-row]').forEach(row => {
            row.addEventListener('click', event => {
                if (event.target.closest('a, button, input, select') || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || window.getSelection()?.toString()) return;
                row.querySelector('[data-store-link]').click();
            });
        });
    </script>
</x-layouts.dashboard>
