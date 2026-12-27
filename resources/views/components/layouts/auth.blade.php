@props(['title' => null, 'heading', 'sub' => null, 'wide' => false, 'theme' => null])
@php
    $themed = in_array($theme, ['signin', 'signup'], true);
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    @include('partials.head', ['title' => $title ?? $heading])
</head>
<body class="{{ $themed ? 'auth-screen auth-screen--'.$theme : 'aurora' }} min-vh-100 d-flex flex-column">
    <a href="#main" class="skip-link">{{ __('Skip to content') }}</a>
    @if($themed)
        <header class="auth-screen__header">
            <div class="auth-screen__links">
                <a href="{{ route('home') }}"><i class="bi bi-house" aria-hidden="true"></i> {{ __('Home') }}</a>
                <form method="POST" action="{{ route('locale.update') }}">
                    @csrf
                    <button type="submit" name="locale" value="{{ app()->getLocale() === 'ar' ? 'en' : 'ar' }}" aria-label="{{ __('Language') }}">
                        <i class="bi bi-globe2" aria-hidden="true"></i> {{ app()->getLocale() === 'ar' ? 'EN' : 'العربية' }}
                    </button>
                </form>
            </div>
        </header>
        <main id="main" class="auth-screen__main flex-grow-1">
            <div class="auth-shell">
                <div class="auth-panel">
                    <a class="auth-panel__brand" href="{{ route('home') }}" aria-label="{{ __('toGift home') }}"><x-logo :size="44" /></a>
                    <h1>{{ $heading }}</h1>
                    @if($sub)<p class="auth-panel__intro">{{ $sub }}</p>@endif
                    {{ $slot }}
                </div>
                <div class="auth-editorial" aria-hidden="true">
                    <img src="{{ asset('images/home-v2/joy.jpg') }}" alt="" width="1280" height="720" decoding="async">
                    <p class="auth-editorial__caption">{{ __('Make a wish. Share the joy.') }}</p>
                </div>
            </div>
        </main>
    @else
        {{-- Preserve the existing layout for vendor applications and password recovery. --}}
        <main id="main" class="flex-grow-1 d-flex align-items-center py-5">
            <div class="container" style="max-width:{{ $wide ? '820px' : '480px' }}">
                <a href="{{ route('home') }}" class="d-inline-block mb-4" aria-label="{{ __('toGift home') }}"><x-logo /></a>
                <div class="glass p-4 p-md-5 page-enter">
                    <h1 class="h3 mb-1">{{ $heading }}</h1>
                    @if($sub)<p class="text-secondary mb-4">{{ $sub }}</p>@endif
                    {{ $slot }}
                </div>
            </div>
        </main>
    @endif
    @include('partials.flash')
</body>
</html>
