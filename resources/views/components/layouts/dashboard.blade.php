@props(['title', 'area' => 'vendor', 'actions' => null])
@php
    $user = auth()->user();
    $isAdmin = $area === 'admin';
    $links = $isAdmin ? [
        [__('admin_dashboard.nav.overview'), 'admin.dashboard', 'speedometer2', null],
        ['heading' => __('admin_dashboard.nav.marketplace')],
        [__('admin_dashboard.nav.stores'), 'admin.stores.index', 'shop', \App\Models\Store::where('status', 'pending')->count()],
        [__('admin_dashboard.nav.products'), 'admin.products.index', 'gift', null],
        [__('admin_dashboard.nav.categories'), 'admin.categories.index', 'grid', null],
        [__('admin_dashboard.nav.occasions'), 'admin.occasions.index', 'calendar-event', null],
        ['heading' => __('admin_dashboard.nav.operations')],
        [__('admin_dashboard.nav.orders'), 'admin.orders.index', 'truck', null],
        [__('admin_dashboard.nav.group_gifts'), 'admin.group-gifts.index', 'people', null],
        ['heading' => __('admin_dashboard.nav.community')],
        [__('admin_dashboard.nav.reviews'), 'admin.reviews.index', 'chat-square-heart', \App\Models\Review::whereIn('moderation_status', ['flagged', 'pending'])->count()],
        [__('admin_dashboard.nav.users'), 'admin.users.index', 'person-lines-fill', null],
    ] : [
        ['Overview', 'vendor.dashboard', 'speedometer2', null],
        ['Gifts', 'vendor.products.index', 'gift', null],
        ['Orders', 'vendor.orders.index', 'receipt', $user->store ? \App\Models\Order::where('status', 'paid')->whereHas('product', fn ($q) => $q->where('store_id', $user->store->id))->count() : null],
        ['Store profile', 'vendor.store.edit', 'shop-window', null],
        ['Subscription', 'vendor.subscription', 'credit-card-2-front', null],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ $isAdmin ? app()->getLocale() : 'en' }}" dir="{{ $isAdmin && app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    @include('partials.head', ['title' => $title])
    @vite('resources/js/dashboard.js')
    @if($isAdmin)<link rel="stylesheet" href="{{ asset('css/admin-dashboard.css') }}">@endif
</head>
<body>
    <a href="#main" class="skip-link">{{ $isAdmin ? __('Skip to content') : 'Skip to content' }}</a>
    <div class="dash {{ $isAdmin ? 'admin-area' : '' }}" data-dash>
        <aside class="dash-sidebar" aria-label="{{ $isAdmin ? __('admin_dashboard.navigation') : ucfirst($area).' navigation' }}">
            <a href="{{ route($isAdmin ? 'admin.dashboard' : 'vendor.dashboard') }}" class="text-decoration-none {{ $isAdmin ? 'admin-brand' : '' }}">
                @if($isAdmin)
                    <x-logo :size="32" />
                    <span class="admin-brand-role dash-label">{{ __('admin_auth.workspace') }}</span>
                @else
                    <x-logo light />
                @endif
            </a>
            @foreach($links as $link)
                @if(isset($link['heading']))
                    <div class="dash-heading">{{ $link['heading'] }}</div>
                @else
                    @php([$label, $route, $icon, $badge] = $link)
                    @php($active = request()->routeIs(str_replace('.index', '', $route).'*') && ($route !== 'vendor.dashboard' && $route !== 'admin.dashboard' || request()->routeIs($route)))
                    <a href="{{ route($route) }}" class="dash-link @if($active) active @endif" @if($active) aria-current="page" @endif title="{{ $label }}">
                        <i class="bi bi-{{ $icon }}" aria-hidden="true"></i><span class="dash-label">{{ $label }}</span>
                        @if($badge)<span class="badge rounded-pill bg-light text-dark">{{ $badge }}</span>@endif
                    </a>
                @endif
            @endforeach
            <div class="mt-auto pt-3 d-grid gap-1">
                <a href="{{ route('home') }}" @if($isAdmin) target="_blank" rel="noopener noreferrer" @endif class="dash-link" title="{{ $isAdmin ? __('admin_dashboard.site') : 'View site' }}"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i><span class="dash-label">{{ $isAdmin ? __('admin_dashboard.site') : 'View toGift' }}</span></a>
                @unless($isAdmin)
                <a href="{{ route('profile.edit') }}" class="dash-link" title="{{ $isAdmin ? __('admin_dashboard.settings') : 'Settings' }}"><i class="bi bi-gear" aria-hidden="true"></i><span class="dash-label">{{ $isAdmin ? __('admin_dashboard.settings') : 'Settings' }}</span></a>
                <form method="POST" action="{{ route('logout') }}">@csrf
                    <button class="dash-link w-100 border-0 bg-transparent" title="{{ $isAdmin ? __('admin_auth.sign_out') : 'Log out' }}"><i class="bi bi-box-arrow-right" aria-hidden="true"></i><span class="dash-label">{{ $isAdmin ? __('admin_auth.sign_out') : 'Log out' }}</span></button>
                </form>
                @endunless
            </div>
        </aside>
        <div class="dash-main">
            <div class="dash-topbar">
                <button class="btn btn-light btn-icon d-lg-none" data-sidebar-open aria-label="{{ $isAdmin ? __('admin_dashboard.open_navigation') : 'Open navigation' }}"><i class="bi bi-list" aria-hidden="true"></i></button>
                <button class="btn btn-light btn-icon d-none d-lg-inline-flex" data-sidebar-collapse aria-expanded="true" aria-label="{{ $isAdmin ? __('admin_dashboard.collapse_sidebar') : 'Collapse sidebar' }}"><i class="bi bi-layout-sidebar" aria-hidden="true"></i></button>
                <h1 class="h3 mb-0 me-auto">{{ $title }}</h1>
                {{ $actions }}
                @if($isAdmin)
                    <div class="admin-topbar-tools">
                    <form method="POST" action="{{ route('locale.update') }}" class="admin-language">
                        @csrf
                        <button type="submit" class="btn btn-light" name="locale" value="{{ app()->getLocale() === 'ar' ? 'en' : 'ar' }}" aria-label="{{ __('Language') }}">{{ app()->getLocale() === 'ar' ? 'EN' : 'العربية' }}</button>
                    </form>
                @endif
                @php($unread = $user->unreadNotifications()->count())
                <a href="{{ route('notifications.index') }}" class="btn btn-light btn-icon position-relative" aria-label="{{ $isAdmin ? __('admin_dashboard.notifications') : 'Notifications' }}{{ $unread ? ' ('.$unread.')' : '' }}">
                    <i class="bi bi-bell" aria-hidden="true"></i>@if($unread)<span class="nav-badge">{{ $unread }}</span>@endif
                </a>
                @if($isAdmin)
                    <details class="admin-account" data-admin-account>
                        <summary class="admin-account-trigger" aria-label="{{ __('admin_dashboard.account_menu') }}" title="{{ __('admin_dashboard.account_menu') }}">
                            <x-avatar :user="$user" :size="40" />
                            <i class="bi bi-chevron-down" aria-hidden="true"></i>
                        </summary>
                        <div class="admin-account-popover">
                            <div class="admin-account-identity">
                                <x-avatar :user="$user" :size="40" />
                                <div>
                                    <strong>{{ $user->full_name ?: $user->email }}</strong>
                                    <small>{{ $user->email }}</small>
                                    <span class="admin-account-role">{{ __('admin_auth.workspace') }}</span>
                                </div>
                            </div>
                            <a class="admin-account-item" href="{{ route('profile.edit') }}">
                                <i class="bi bi-gear" aria-hidden="true"></i>{{ __('admin_dashboard.settings') }}
                            </a>
                            <form method="POST" action="{{ route('logout') }}" class="admin-account-signout" data-admin-sign-out>
                                @csrf
                                <button type="submit" class="admin-account-item">
                                    <i class="bi bi-box-arrow-right" aria-hidden="true"></i>{{ __('admin_auth.sign_out') }}
                                </button>
                            </form>
                        </div>
                    </details>
                    </div>
                @else
                    <x-avatar :user="$user" :size="40" />
                @endif
            </div>
            <main id="main" tabindex="-1" class="page-enter">{{ $slot }}</main>
        </div>
        <div class="d-lg-none" data-sidebar-backdrop></div>
    </div>
    @include('partials.flash')
    @include('partials.confirm-modal')
</body>
</html>
