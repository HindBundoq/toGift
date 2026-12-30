<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    @include('partials.head', ['title' => __('admin_auth.title')])
    <link rel="stylesheet" href="{{ asset('css/admin-auth.css') }}">
</head>
<body class="admin-auth">
    <a href="#main" class="skip-link">{{ __('Skip to content') }}</a>
    <header class="admin-auth-header">
        <div class="admin-auth-brand"><x-logo :size="38" /><span>{{ __('admin_auth.workspace') }}</span></div>
        <form method="POST" action="{{ route('locale.update') }}">
            @csrf
            <button type="submit" name="locale" value="{{ app()->getLocale() === 'ar' ? 'en' : 'ar' }}" class="admin-auth-language" aria-label="{{ __('Language') }}">
                <i class="bi bi-globe2" aria-hidden="true"></i> {{ app()->getLocale() === 'ar' ? 'English' : 'العربية' }}
            </button>
        </form>
    </header>
    <main id="main" class="admin-auth-main">
        <section class="admin-auth-card" aria-labelledby="admin-auth-title">
            <span class="admin-auth-icon"><i class="bi bi-shield-lock" aria-hidden="true"></i></span>
            <h1 id="admin-auth-title">{{ __('admin_auth.heading') }}</h1>
            <p class="admin-auth-description">{{ __('admin_auth.description') }}</p>
            @if(auth()->check())
                <p class="alert alert-warning" role="status">{{ __('admin_auth.session_notice') }}</p>
                <form method="POST" action="{{ route('logout') }}">@csrf
                    <button type="submit" class="btn btn-primary w-100">{{ __('admin_auth.sign_out') }}</button>
                </form>
            @else
                @if(session('status'))
                    <div class="alert alert-success" role="status">{{ session('status') }}</div>
                @endif
                <form method="POST" action="{{ route('admin.login.store') }}">
                    @csrf
                    <x-field name="email" type="email" :label="__('Email')" required autocomplete="username" dir="ltr" />
                    <x-field name="password" type="password" :label="__('Password')" :reveal="true" required autocomplete="current-password" />
                    <div class="admin-auth-recovery"><a href="{{ route('password.request') }}">{{ __('Forgot password?') }}</a></div>
                    <button type="submit" class="btn btn-primary w-100">{{ __('Sign in') }} <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
                </form>
            @endif
        </section>
    </main>
    @include('partials.flash')
</body>
</html>
