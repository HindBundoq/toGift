<x-layouts.owner :store="$store" :title="__('owner.settings')">
    <div class="store-studio owner-enter vendor-settings">
        <header class="vendor-settings-intro"><h1>{{ __('owner.settings') }}</h1><p>{{ __('vendor_settings.intro') }}</p></header>
        <div class="vendor-settings-grid">
            <nav class="owner-card vendor-settings-nav" aria-label="{{ __('owner.settings') }}">
                @foreach(['account'=>'person','security'=>'shield-lock','notifications'=>'bell','appearance'=>'palette','privacy'=>'lock'] as $section => $icon)
                    <a href="#settings-{{ $section }}" data-settings-tab="{{ $section }}"><i class="bi bi-{{ $icon }}" aria-hidden="true"></i> {{ __('vendor_settings.'.$section) }}</a>
                @endforeach
            </nav>
            <div class="vendor-settings-panels">
            <section id="settings-account" data-settings-panel="account" class="owner-card vendor-account-card" aria-labelledby="account-heading">
                <div class="vendor-settings-heading">
                    <span class="vendor-settings-icon"><i class="bi bi-person" aria-hidden="true"></i></span>
                    <h1 id="account-heading">{{ __('vendor_settings.account') }}</h1>
                </div>
                <form method="POST" action="{{ route('vendor.settings.update') }}" enctype="multipart/form-data">
                    @csrf @method('PATCH')
                    <div class="vendor-settings-profile">
                        <div class="vendor-avatar-picker" data-avatar-preview>
                            <x-avatar :user="$user" :size="76" />
                            <label for="vendor-avatar" class="vendor-avatar-camera" title="{{ __('Photo') }}"><i class="bi bi-camera" aria-hidden="true"></i><span class="visually-hidden">{{ __('Photo') }}</span></label>
                        </div>
                        <div class="vendor-settings-profile-copy">
                            <strong>{{ $user->full_name }}</strong>
                            <span>&#64;{{ $user->username }}</span>
                            @if($user->hasVerifiedEmail())
                                <span class="vendor-settings-verified"><i class="bi bi-check-circle-fill" aria-hidden="true"></i> {{ __('vendor_settings.verified') }}</span>
                            @endif
                        </div>
                    </div>
                    <input id="vendor-avatar" name="avatar" type="file" class="visually-hidden" accept="image/jpeg,image/png,image/webp" aria-label="{{ __('Photo') }}" aria-describedby="vendor-avatar-help">
                    <p id="vendor-avatar-help" class="form-text">{{ __('JPG, PNG or WebP, up to 2 MB.') }}</p>
                    @error('avatar')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    <div class="vendor-settings-fields">
                        <x-field name="first_name" :label="__('First name')" :value="$user->first_name" required maxlength="50" autocomplete="given-name" />
                        <x-field name="last_name" :label="__('Last name')" :value="$user->last_name" required maxlength="50" autocomplete="family-name" />
                        <x-field name="username" :label="__('Username')" :value="$user->username" required maxlength="30" minlength="3" autocomplete="username" dir="ltr" />
                        <x-field name="email" type="email" :label="__('Email')" :value="$user->email" required maxlength="255" autocomplete="email" dir="ltr" :help="__('vendor_settings.email_notice')" />
                    </div>
                    <div class="vendor-settings-actions">
                        <button class="btn btn-primary" type="submit">{{ __('owner.save') }}</button>
                    </div>
                </form>
            </section>

                <section id="settings-security" data-settings-panel="security" class="owner-card vendor-security-card" aria-labelledby="security-heading">
                    <div class="vendor-settings-heading">
                        <span class="vendor-settings-icon"><i class="bi bi-shield-lock" aria-hidden="true"></i></span>
                        <h2 id="security-heading">{{ __('Change password') }}</h2>
                    </div>
                    @if($user->google_id)
                        <p class="form-text">{{ __('vendor_settings.google_hint') }}</p>
                        <a href="{{ route('password.request') }}">{{ __('vendor_settings.reset') }}</a>
                    @endif
                    <form method="POST" action="{{ route('password.update') }}">
                        @csrf @method('PUT')
                        <x-field name="current_password" type="password" :label="__('Current password')" required reveal autocomplete="current-password" />
                        <x-field name="password" type="password" :label="__('New password')" required reveal autocomplete="new-password" />
                        <x-field name="password_confirmation" type="password" :label="__('Confirm new password')" required reveal autocomplete="new-password" />
                        <button class="btn btn-outline-primary w-100" type="submit">{{ __('Update password') }}</button>
                    </form>
                </section>
                <section id="settings-notifications" data-settings-panel="notifications" class="owner-card">
                    <h2>{{ __('vendor_settings.notifications') }}</h2>
                    <p>{{ __('vendor_settings.notifications_hint') }}</p>
                    <a class="btn btn-outline-primary" href="{{ route('vendor.notifications.index') }}">{{ __('owner.notifications') }}</a>
                </section>
                <section id="settings-appearance" data-settings-panel="appearance" class="owner-card">
                    <h2>{{ __('vendor_settings.appearance') }}</h2>
                    <fieldset><legend class="form-label">{{ __('vendor_settings.theme') }}</legend>
                        <div class="vendor-theme-options">
                        @foreach(['light'=>'sun','dark'=>'moon','system'=>'display'] as $mode => $icon)
                            <label><input type="radio" name="vendor_theme" value="{{ $mode }}" data-vendor-theme><i class="bi bi-{{ $icon }}" aria-hidden="true"></i> {{ __('vendor_settings.'.$mode) }}</label>
                        @endforeach
                        </div>
                    </fieldset>
                    <p class="form-text">{{ __('vendor_settings.device_hint') }}</p>
                    <form method="POST" action="{{ route('locale.update') }}" class="mt-4">@csrf
                        <label for="settings-locale" class="form-label">{{ __('vendor_settings.language') }}</label>
                        <select id="settings-locale" name="locale" class="form-select mb-3"><option value="en" @selected(app()->getLocale()==='en')>English</option><option value="ar" @selected(app()->getLocale()==='ar')>العربية</option></select>
                        <button class="btn btn-primary" type="submit">{{ __('owner.save') }}</button>
                    </form>
                </section>
                <section id="settings-privacy" data-settings-panel="privacy" class="owner-card">
                    <h2>{{ __('vendor_settings.privacy') }}</h2>
                    <p>{{ __('vendor_settings.privacy_hint') }}</p>
                    <a class="btn btn-outline-primary" href="{{ route('vendor.store.edit') }}">{{ __('owner.store') }}</a>
                @if($user->isPersonal())
                    <a class="owner-card vendor-settings-personal" href="{{ route('profile.edit') }}">
                        <span class="vendor-settings-icon"><i class="bi bi-person-circle" aria-hidden="true"></i></span>
                        <span>
                            <strong>{{ __('vendor_settings.personal_settings') }}</strong>
                            <small>{{ __('vendor_settings.personal_hint') }}</small>
                        </span>
                        <i class="bi bi-chevron-right vendor-settings-arrow" aria-hidden="true"></i>
                    </a>
                @endif
                </section>
            </div>
        </div>
    </div>
</x-layouts.owner>
