<x-layouts.dashboard :title="__('admin_gifts.title')" area="admin">
    @php
        $extraCount = collect($filters)->filter()->count() + (int) (!$blocked && $status !== '');
        $hasFilters = $search !== '' || $extraCount > 0;
        $clearUrl = route('admin.products.index', $blocked ? ['view' => 'blocked'] : []);
    @endphp
    <nav class="nav border-bottom mb-3 gap-3" aria-label="{{ __('admin_gifts.title') }}">
        <a class="nav-link px-1 {{ !$blocked ? 'fw-semibold text-cherry border-bottom border-2 border-secondary' : 'text-body-secondary' }}" @if(!$blocked) aria-current="page" @endif href="{{ route('admin.products.index') }}">{{ __('admin_gifts.all_listings') }}</a>
        <a class="nav-link px-1 {{ $blocked ? 'fw-semibold text-cherry border-bottom border-2 border-secondary' : 'text-body-secondary' }}" @if($blocked) aria-current="page" @endif href="{{ route('admin.products.index', ['view' => 'blocked']) }}">{{ __('admin_gifts.blocked_listings') }}</a>
    </nav>
    <form method="GET" action="{{ route('admin.products.index') }}" class="mb-3" role="search">
        @if($blocked)<input type="hidden" name="view" value="blocked">@endif
        <div class="row g-2 align-items-center">
            <div class="col"><div class="input-group" style="max-width:420px">
                <span class="input-group-text bg-white"><i class="bi bi-search" aria-hidden="true"></i></span>
                <input name="q" type="search" value="{{ $search }}" class="form-control" aria-label="{{ __('admin_gifts.search') }}" placeholder="{{ __('admin_gifts.search_placeholder') }}">
            </div></div>
            <div class="col-auto"><button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="collapse" data-bs-target="#gift-filters" aria-controls="gift-filters" aria-expanded="{{ $extraCount ? 'true' : 'false' }}"><i class="bi bi-sliders" aria-hidden="true"></i> {{ __('Filters') }} @if($extraCount) ({{ $extraCount }}) @endif</button>
            <button type="submit" class="btn btn-primary btn-sm">{{ __('Apply') }}</button></div>
        </div>
        <div id="gift-filters" class="collapse {{ $extraCount ? 'show' : '' }}">
            <div class="row g-2 mt-1">
                @foreach(['store' => $stores, 'category' => $categories] as $key => $options)
                    <div class="col-md-4">
                        <label for="gift-{{ $key }}" class="form-label small">{{ __('admin_gifts.'.$key) }}</label>
                        <select id="gift-{{ $key }}" name="{{ $key }}" class="form-select form-select-sm">
                            <option value="">{{ __('admin_gifts.all_'.$key) }}</option>
                            @foreach($options as $option)
                                <option value="{{ $option->id }}" @selected((string) ($filters[$key] ?? '') === (string) $option->id)>{{ $option->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endforeach
                @unless($blocked)
                    <div class="col-md-4">
                        <label for="gift-status" class="form-label small">{{ __('admin_gifts.status') }}</label>
                        <select id="gift-status" name="status" class="form-select form-select-sm">
                            @foreach(['' => 'all_status', 'active' => 'active', 'inactive' => 'hidden', 'blocked' => 'blocked'] as $key => $label)
                                <option value="{{ $key }}" @selected($status === $key)>{{ __('admin_gifts.'.$label) }}</option>
                            @endforeach
                        </select>
                    </div>
                @endunless
            </div>
        </div>
        @if($hasFilters)<a class="small d-inline-block mt-2" href="{{ $clearUrl }}">{{ __('admin_gifts.clear') }}</a>@endif
        @if($errors->any())<p class="text-danger small mt-2" role="alert">{{ $errors->first() }}</p>@endif
    </form>
    <div class="table-card">
        <div class="table-responsive">
            <table class="table table-wishly table-hover table-sm align-middle small">
                <thead><tr><th scope="col">{{ __('admin_gifts.gift') }} / {{ __('admin_gifts.store') }}</th><th scope="col">{{ __('admin_gifts.category') }}</th><th scope="col">{{ __($blocked ? 'admin_gifts.block_reason' : 'admin_gifts.status') }}</th></tr></thead>
                <tbody>
                    @forelse($products as $p)
                        <tr data-gift-row style="cursor:pointer">
                            <td><div class="d-flex align-items-center gap-2"><span class="rounded overflow-hidden flex-shrink-0" style="width:36px;height:36px"><x-product-image :product="$p" alt="" class="w-100 h-100 object-fit-cover" /></span><div><a data-gift-link class="link-body-emphasis text-decoration-none fw-medium" href="{{ route('admin.products.show', $p) }}">{{ $p->name }}</a><div class="small text-body-secondary">{{ $p->store->name }}</div></div></div></td>
                            <td>{{ $p->category->name }}</td>
                            <td>
                                @if($blocked)
                                    <span class="text-break">{{ $p->blocked_reason ?? __('admin_gifts.reason_unavailable') }}</span>
                                @else
                                <span class="d-inline-flex align-items-center gap-2 text-nowrap">
                                    <span class="rounded-circle {{ match($p->status) { 'active' => 'bg-success', 'blocked' => 'bg-danger', default => 'bg-secondary' } }}" style="width:7px;height:7px" aria-hidden="true"></span>
                                    {{ __('admin_gifts.'.($p->status === 'inactive' ? 'hidden' : $p->status)) }}
                                </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-secondary text-center py-4"><i class="bi bi-search d-block fs-4 mb-2" aria-hidden="true"></i>{{ __('admin_gifts.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-admin.pagination :paginator="$products" summary="admin_gifts.pagination" />
    </div>
    <dialog id="gift-drawer" aria-labelledby="gift-drawer-title" style="position:fixed;inset-block:0;inset-inline-start:auto;inset-inline-end:0;margin:0;width:min(100%,540px);max-width:100%;height:100%;max-height:100%;border:0;padding:0;background:var(--bs-body-bg);color:var(--bs-body-color)">
        <div class="d-flex align-items-center justify-content-between border-bottom p-3">
            <h2 id="gift-drawer-title" class="h5 mb-0">{{ __('admin_gifts.details') }}</h2>
            <form method="dialog"><button class="btn-close" aria-label="{{ __('admin_gifts.close') }}"></button></form>
        </div>
        <div id="gift-drawer-content" class="p-3" aria-live="polite"></div>
    </dialog>
    <script>
        (() => {
            const drawer = document.getElementById('gift-drawer');
            const content = document.getElementById('gift-drawer-content');
            if (!drawer.showModal) return;
            let opener, pending;
            document.addEventListener('click', async event => {
                const row = event.target.closest('[data-gift-row]');
                if (!row || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button !== 0) return;
                const link = row.querySelector('[data-gift-link]');
                if (event.target.closest('a,button,input,select') && !event.target.closest('[data-gift-link]')) return;
                event.preventDefault();
                opener = link;
                pending?.abort();
                const controller = new AbortController();
                pending = controller;
                content.textContent = @json(__('admin_gifts.loading'));
                drawer.showModal();
                const url = new URL(link.href);
                url.searchParams.set('drawer', '1');
                try {
                    const response = await fetch(url, {signal: controller.signal, credentials: 'same-origin'});
                    if (!response.ok || response.redirected) throw new Error('Request failed');
                    const html = await response.text();
                    if (!controller.signal.aborted) content.innerHTML = html;
                } catch (error) {
                    if (!controller.signal.aborted) window.location.assign(link.href);
                }
            });
            drawer.addEventListener('close', () => {
                pending?.abort();
                content.replaceChildren();
                opener?.focus({preventScroll:true});
            });
        })();
    </script>
</x-layouts.dashboard>
