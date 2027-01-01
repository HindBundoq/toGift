<x-layouts.dashboard title="Orders & delivery" area="admin">
    @php
        $extraCount = collect($filters)->only(['store', 'type', 'from', 'to'])->filter()->count();
        $hasFilters = collect($filters)->except('view')->filter()->isNotEmpty();
    @endphp
    <nav class="nav border-bottom mb-3 gap-3" aria-label="{{ __('Orders') }}">
        <a class="nav-link px-1 {{ !$archive ? 'fw-semibold text-cherry border-bottom border-2 border-secondary' : 'text-body-secondary' }}" @if(!$archive) aria-current="page" @endif href="{{ route('admin.orders.index') }}">{{ __('Current orders') }} ({{ $currentCount }})</a>
        <a class="nav-link px-1 {{ $archive ? 'fw-semibold text-cherry border-bottom border-2 border-secondary' : 'text-body-secondary' }}" @if($archive) aria-current="page" @endif href="{{ route('admin.orders.index', ['view' => 'archive']) }}">{{ __('Archived orders') }} ({{ $archiveCount }})</a>
    </nav>
    @if($archive)
        <p class="small text-body-secondary">{{ __('Completed and cancelled orders are archived after 90 days. Records are retained.') }}</p>
    @endif
    <form id="orders-filter" method="GET" action="{{ route('admin.orders.index') }}" class="mb-3">
        <input type="hidden" name="view" value="{{ $archive ? 'archive' : 'current' }}">
        <div class="row g-2 align-items-end">
            <div class="col-sm">
                <label for="order-search" class="form-label small">{{ __('Search orders') }}</label>
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-search" aria-hidden="true"></i></span>
                    <input id="order-search" type="search" class="form-control" name="search" maxlength="100" value="{{ $filters['search'] ?? '' }}" placeholder="{{ __('Order number or customer name') }}">
                </div>
            </div>
            <div class="col-sm-4 col-lg-3"><label for="order-status" class="form-label small">{{ __('Status') }}</label><select id="order-status" name="status" class="form-select form-select-sm"><option value="">{{ __('All statuses') }}</option>@foreach(['paid'=>'Paid','preparing'=>'Preparing','ready'=>'Ready for pickup','out_for_delivery'=>'Out for delivery','delivered'=>'Delivered','cancelled'=>'Cancelled','refunded'=>'Refunded'] as $value => $label)<option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ __($label) }}</option>@endforeach</select></div>
            <div class="col-auto">
                <button type="button" class="btn btn-outline-secondary" id="orders-more" aria-controls="orders-extra" aria-expanded="{{ $extraCount ? 'true' : 'false' }}" hidden><i class="bi bi-sliders" aria-hidden="true"></i> {{ __('Filters') }} @if($extraCount) ({{ $extraCount }}) @endif</button>
                <button type="submit" class="btn btn-primary" id="orders-apply">{{ __('Apply') }}</button>
            </div>
        </div>
        <div id="orders-extra" class="row g-2 mt-2">
            <div class="col-md-3"><label for="order-store" class="form-label small">{{ __('Store') }}</label><select id="order-store" name="store" class="form-select form-select-sm"><option value="">{{ __('All stores') }}</option>@foreach($stores as $store)<option value="{{ $store->id }}" @selected(($filters['store'] ?? '') == $store->id)>{{ $store->name }}</option>@endforeach</select></div>
            <div class="col-md-3"><label for="order-type" class="form-label small">{{ __('Order type') }}</label><select id="order-type" name="type" class="form-select form-select-sm"><option value="">{{ __('All types') }}</option><option value="individual" @selected(($filters['type'] ?? '') === 'individual')>{{ __('Individual') }}</option><option value="group" @selected(($filters['type'] ?? '') === 'group')>{{ __('Gift Together') }}</option></select></div>
            <div class="col-md-3"><label for="order-from" class="form-label small">{{ __('From date') }}</label><input id="order-from" type="date" name="from" class="form-control form-control-sm" value="{{ $filters['from'] ?? '' }}"></div>
            <div class="col-md-3"><label for="order-to" class="form-label small">{{ __('To date') }}</label><input id="order-to" type="date" name="to" class="form-control form-control-sm" value="{{ $filters['to'] ?? '' }}"></div>
        </div>
        @if($hasFilters)
            <div class="d-flex align-items-center justify-content-between mt-2">
                <span class="small text-body-secondary">{{ __('Matching orders: :count', ['count' => $orders->total()]) }}</span>
                <a class="small" href="{{ route('admin.orders.index', ['view' => $archive ? 'archive' : 'current']) }}">{{ __('Clear filters') }}</a>
            </div>
        @endif
        @if($errors->any())<p class="text-danger small mt-2 mb-0" role="alert">{{ $errors->first() }}</p>@endif
    </form>
    <script src="{{ asset('js/admin-orders-filters.js') }}" defer></script>
    <div class="table-card">
        <div class="table-responsive">
            <table class="table table-wishly table-hover table-sm align-middle small">
                <thead><tr><th scope="col">{{ __('Gift') }}</th><th scope="col">{{ __('Recipient') }}</th><th scope="col">{{ __('Date') }}</th><th scope="col">{{ __('Total') }}</th><th scope="col">{{ __('Status') }}</th><th scope="col"><span class="visually-hidden">{{ __('Actions') }}</span></th></tr></thead>
                <tbody>
                    @forelse($orders as $o)
                        <tr>
                            <td><div class="d-flex align-items-center gap-2">@if($photo = $o->product->photoUrls()[0] ?? null)<img src="{{ $photo }}" alt="" width="36" height="36" class="rounded object-fit-cover" loading="lazy">@endif<div>{{ $o->product->name }} @if($o->group_gift_id)<i class="bi bi-people-fill text-cherry" title="{{ __('Gift Together') }}" aria-label="{{ __('Gift Together') }}" role="img"></i>@endif<div class="small text-body-secondary">{{ $o->product->store->name }}</div></div></div></td>
                            <td>{{ $o->recipient->full_name }}<div class="small text-body-secondary">{{ $o->delivery_governorate }}</div></td>
                            <td class="text-nowrap">{{ $o->created_at->format('d M Y') }}</td>
                            <td class="text-nowrap"><x-money :amount="\App\Support\Money::fromFils($o->totalFils())" /></td>
                            <td><x-status-badge :status="$o->status" :label="$o->status === 'ready' ? 'Ready for pickup' : null" /></td>
                            <td><a class="btn border-0 text-body-secondary px-3 py-2" href="{{ route('admin.orders.show', $o) }}" title="{{ __('View order') }}" aria-label="{{ __('View order') }} {{ $o->number() }}"><i class="bi bi-eye" aria-hidden="true"></i></a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-secondary text-center py-4"><i class="bi bi-search d-block fs-4 mb-2" aria-hidden="true"></i>{{ __('No matching orders.') }} @if($hasFilters)<div class="mt-2"><a href="{{ route('admin.orders.index', ['view' => $archive ? 'archive' : 'current']) }}">{{ __('Clear filters') }}</a></div>@endif</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <x-admin.pagination :paginator="$orders" summary="admin_pagination.orders" />
</x-layouts.dashboard>
