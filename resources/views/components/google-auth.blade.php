@props(['context' => 'personal', 'screen' => 'login'])
@if(config('services.google.client_id') && config('services.google.client_secret') && config('services.google.redirect'))
    <a class="btn auth-google" href="{{ route('google.redirect', ['context' => $context, 'screen' => $screen]) }}">
        <svg viewBox="0 0 48 48" aria-hidden="true" focusable="false">
            <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/>
            <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.24 5.49-4.81 7.16l7.73 6c4.5-4.16 7.12-10.28 7.12-17.63z"/>
            <path fill="#FBBC05" d="M10.53 28.59A14.4 14.4 0 0 1 9.76 24c0-1.59.27-3.13.76-4.59l-7.98-6.19A23.82 23.82 0 0 0 0 24c0 3.87.93 7.53 2.56 10.78z"/>
            <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.91-5.82l-7.73-6c-2.15 1.46-4.91 2.32-8.18 2.32-6.26 0-11.57-4.22-13.46-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/>
        </svg>
        {{ __('Continue with Google') }}
    </a>
    <div class="auth-google__divider">{{ __('or continue with email') }}</div>
@else
    <p class="auth-google__setup">{{ __('Google sign-in is not configured yet. Use email to continue.') }}</p>
@endif
